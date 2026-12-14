<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Analytics\UsageReport;
use App\Domains\Identity\Permission;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingReport;
use App\Domains\Messaging\Models\UserReport;
use App\Domains\Property\Models\Property;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public const PLANNED = ['market'];

    public function overview(Request $request): Response
    {
        $seesUsers = $request->user()->can(Permission::ViewUsers->value);

        return Inertia::render('admin/overview', [
            'counts' => [
                'users' => User::count(),
                'publishers' => User::query()->where(fn ($q) => $q->whereNotNull('publisher_type')
                    ->orWhereIn('id', Property::query()->select('owner_id')))->count(),
                'published' => Listing::query()->visible()->count(),
                'pending' => Listing::query()->where('status', ListingStatus::Submitted->value)->whereNull('archived_at')->count(),
                'reports' => ListingReport::query()->where('status', 'open')->count() + UserReport::query()->where('status', 'open')->count(),
                'registrations' => User::query()->where('created_at', '>=', now()->subDays(7))->count(),
            ],
            'activity' => DB::table('listing_status_history')
                ->join('listings', 'listings.id', '=', 'listing_status_history.listing_id')
                ->orderByDesc('listing_status_history.id')->limit(8)
                ->get(['listing_status_history.id', 'listings.title', 'to_status', 'listing_status_history.created_at'])
                ->map(fn ($row) => ['id' => $row->id, 'title' => $row->title, 'status' => $row->to_status, 'date' => substr((string) $row->created_at, 0, 10)]),
            'newUsers' => $seesUsers
                ? User::query()->latest('id')->limit(5)->get()->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'date' => $u->created_at?->toDateString()])
                : [],
        ]);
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
