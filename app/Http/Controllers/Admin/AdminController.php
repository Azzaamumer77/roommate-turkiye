<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Analytics\EventName;
use App\Domains\Analytics\UsageReport;
use App\Domains\Identity\Permission;
use App\Domains\Listing\ListingBreakdown;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingSummary;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\ModerationQueue;
use App\Domains\Messaging\Models\Inquiry;
use App\Domains\Property\Models\Property;
use App\Domains\Reference\Models\ListingType;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\DailyCounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public const PLANNED = ['market'];

    public function overview(Request $request): Response
    {
        $user = $request->user();
        $seesUsers = $user->can(Permission::ViewUsers->value);
        $seesListings = $user->can(Permission::ManageListings->value);
        $seesUsage = $user->can(Permission::ViewAnalytics->value);

        // Counted once here; the menu badge reuses them.
        $pending = ModerationQueue::pending();
        $reports = ModerationQueue::openReports();
        $request->attributes->set('moderation.size', $pending + $reports);

        $people = User::query()->toBase()->selectRaw(
            'count(*) as total, sum(created_at >= ?) as week, '
            .'sum(publisher_type is not null or id in (select owner_id from properties)) as publishers, '
            .'sum(publisher_type is not null and verified_publisher_at is null and publishing_suspended_at is null) as unverified',
            [now()->subDays(7)],
        )->first();
        $visible = Listing::query()->visible()->toBase()->selectRaw('count(*) as total, count(distinct publisher_id) as publishers')->first();

        return Inertia::render('admin/overview', [
            'counts' => [
                'users' => (int) $people->total,
                'publishers' => (int) $people->publishers,
                'published' => (int) $visible->total,
                'pending' => $pending,
                'reports' => $reports,
                'registrations' => (int) $people->week,
            ],
            'activity' => DB::table('listing_status_history')
                ->join('listings', 'listings.id', '=', 'listing_status_history.listing_id')
                ->orderByDesc('listing_status_history.id')->limit(8)
                ->get(['listing_status_history.id', 'listings.title', 'to_status', 'listing_status_history.created_at'])
                ->map(fn ($row) => ['id' => $row->id, 'title' => $row->title, 'status' => $row->to_status, 'date' => substr((string) $row->created_at, 0, 10)]),
            'newUsers' => $seesUsers
                ? User::query()->latest('id')->limit(5)->get()->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'date' => $u->created_at?->toDateString()])
                : [],
            'market' => $seesListings ? $this->marketFigures((int) $visible->total, (int) $visible->publishers, (int) $people->unverified) : null,
            'newInquiries' => $user->can(Permission::SupportInquiries->value)
                ? Inquiry::query()->where('status', 'new')->count() : null,
            'registrationDays' => $seesUsers || $seesUsage ? DailyCounts::of(User::query()) : null,
            'engagement' => $seesListings || $seesUsage ? $this->engagement() : null,
        ]);
    }

    /**
     * Stored listings and properties, without archived ones.
     *
     * @return array<string, mixed>
     */
    private function marketFigures(int $visible, int $activePublishers, int $unverified): array
    {
        $listings = fn () => Listing::query()->whereNull('archived_at');
        $breakdown = ListingBreakdown::of($listings(), $visible);
        // A small lookup table: read once and reused for the chart and the recent list.
        $types = ListingType::query()->get()->keyBy('id');
        $byType = $listings()->toBase()->groupBy('listing_type_id')->selectRaw('listing_type_id, count(*) as total')->pluck('total', 'listing_type_id');

        return [
            'activePublishers' => $activePublishers,
            'unverifiedPublishers' => $unverified,
            'listingDays' => DailyCounts::of(Listing::query()),
            'recent' => $listings()->with(['property.district', 'property.photos'])->latest()->latest('id')->limit(6)->get()
                ->map(fn (Listing $l) => ListingSummary::of($l->setRelation('type', $types[$l->listing_type_id]))),
            'properties' => Property::query()->whereNull('archived_at')->count(),
            'listings' => $breakdown['total'],
            'suspended' => $breakdown['suspended'],
            'rejected' => $breakdown['counts'][ListingStatus::Rejected->value],
            'expired' => $breakdown['counts'][ListingStatus::Expired->value],
            'statuses' => $breakdown['statuses'],
            'types' => $byType->map(fn ($total, $id) => ['label' => $types->get($id)?->label() ?? '—', 'value' => (int) $total])
                ->sortByDesc('value')->values(),
            // The longest-waiting first, as in the moderation queue.
            'queue' => $listings()->where('status', ListingStatus::Submitted->value)->oldest('updated_at')->limit(5)->get()
                ->map(fn (Listing $l) => ['id' => $l->id, 'title' => $l->title, 'date' => $l->updated_at?->toDateString()]),
        ];
    }

    /**
     * Listing views from recorded events, and contact requests from the stored
     * enquiries themselves. Counts only.
     *
     * @return array<string, mixed>
     */
    private function engagement(): array
    {
        return [
            'viewDays' => DailyCounts::of(DB::table('events')->where('name', EventName::ListingViewed->value), 'occurred_at'),
            'contactDays' => DailyCounts::of(Inquiry::query()),
        ];
    }

    public function users(Request $request): Response
    {
        $term = trim((string) $request->query('q', ''));
        $like = '%'.addcslashes($term, '%_\\').'%';

        return Inertia::render('admin/users', [
            'q' => $term,
            'assignable' => StaffController::assignable($request->user()),
            'self' => $request->user()->id,
            'users' => User::query()
                ->with('roles:id,name')
                ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)))
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'verified' => $user->email_verified_at !== null,
                    'publisher_type' => $user->publisher_type,
                    'roles' => $user->roles->pluck('name'),
                    'created_at' => $user->created_at?->toDateString(),
                ]),
        ]);
    }

    public function activity(): Response
    {
        return Inertia::render('admin/activity', [
            'rows' => DB::table('admin_actions')
                ->leftJoin('users', 'users.id', '=', 'actor_id')
                ->orderByDesc('admin_actions.id')
                ->paginate(30, ['admin_actions.id', 'users.name as actor', 'action', 'target', 'details', 'admin_actions.created_at']),
        ]);
    }

    public function analytics(UsageReport $report): Response
    {
        return Inertia::render('admin/analytics', $report->lastDays(30));
    }

    public function settings(): Response
    {
        return Inertia::render('admin/settings', [
            'locales' => array_column(config('locales.supported'), 'name'),
            'privacy' => config('privacy'),
            // Set in the server environment; shown so staff can check them.
            'rules' => [
                'listing_days' => config('listings.lifetime_days'),
                'verify_all' => (bool) config('listings.require_verified_publisher'),
                'publishers' => config('publishers'),
                'staff_two_factor' => (bool) config('security.staff_two_factor'),
                'retention' => (bool) config('contact.retention.enabled'),
                'university_distances' => (bool) config('maps.university_distances'),
            ],
        ]);
    }

    public function planned(string $section): Response
    {
        return Inertia::render('admin/planned', ['section' => $section]);
    }
}
