<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Identity\Permission;
use App\Domains\Listing\ListingPresenter;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingReport;
use App\Domains\Messaging\Models\Inquiry;
use App\Domains\Messaging\Models\UserReport;
use App\Domains\Notify\Notifier;
use App\Domains\Property\Models\Property;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Locales;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Listings, properties, publishers and the moderation queue. Each screen is a
 * list of records with the actions the signed-in staff member may take.
 */
class MarketplaceController extends Controller
{
    private const PER_PAGE = 25;

    public function __construct(private readonly ListingPresenter $presenter, private readonly Notifier $notifier) {}

    public function listings(Request $request): Response
    {
        $status = $request->query('status');
        $query = Listing::query()->with(ListingPresenter::RELATIONS)->latest('id');

        if ($status === 'suspended') {
            $query->whereNotNull('suspended_at')->whereNull('archived_at');
        } elseif ($status === 'archived') {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at')
                ->when(ListingStatus::tryFrom((string) $status), fn (Builder $q) => $q->where('status', $status));
        }

        $this->search($query, $request, ['title'], 'publisher');
        $statuses = [...array_column(ListingStatus::cases(), 'value'), 'suspended', 'archived'];

        return $this->render($request, 'listings', $query->paginate(self::PER_PAGE)->withQueryString(), fn (Listing $l) => $this->listingRow($request, $l), $statuses);
    }

    public function moderation(Request $request): Response
    {
        $queue = Listing::query()->with(ListingPresenter::RELATIONS)
            ->where('status', ListingStatus::Submitted->value)->whereNull('archived_at')
            ->oldest('updated_at')->paginate(self::PER_PAGE);

        $reports = ListingReport::query()->with('listing.property.district', 'listing.property.neighborhood', 'listing.type')
            ->where('status', 'open')->oldest()->limit(50)->get()
            ->map(fn (ListingReport $r) => [
                'id' => $r->id,
                'title' => $r->listing->title,
                'details' => [__('ui')['report.'.$r->reason], $r->details, $r->created_at?->toDateString()],
                'badges' => [],
                'links' => [['label' => 'admin.view', 'url' => $this->publicUrl($r->listing)]],
                'actions' => $request->user()->can(Permission::ModerateListings->value) ? [
                    ['label' => 'admin.resolve', 'url' => "/admin/reports/{$r->id}", 'data' => ['status' => 'resolved']],
                    ['label' => 'admin.dismiss', 'url' => "/admin/reports/{$r->id}", 'data' => ['status' => 'dismissed']],
                ] : [],
            ]);

        return $this->render($request, 'moderation', $queue, fn (Listing $l) => $this->listingRow($request, $l), [], [...array_values($reports->all()), ...$this->userReports($request)]);
    }

    public function moderate(Request $request, Listing $listing, string $action, ListingWorkflow $workflow): RedirectResponse
    {
        Gate::authorize($action === 'archive' ? 'view' : 'moderate', $listing);
        $reason = $request->validate([
            'reason' => [Rule::requiredIf($action === 'reject'), 'nullable', 'string', 'max:500'],
        ])['reason'] ?? null;

        match ($action) {
            'approve' => $workflow->transition($listing, ListingStatus::Approved, $request->user()),
            'reject' => $workflow->transition($listing, ListingStatus::Rejected, $request->user(), $reason),
            'suspend' => $workflow->suspend($listing, $request->user(), $reason),
            'unsuspend' => $workflow->unsuspend($listing, $request->user()),
            'archive' => $workflow->archive($listing, $request->user()),
            default => abort(404),
        };

        return back();
    }

    public function report(Request $request, ListingReport $report): RedirectResponse
    {
        Gate::authorize('moderate', $report->listing);
        $data = $request->validate(['status' => ['required', Rule::in(['resolved', 'dismissed'])]]);

        $report->update([...$data, 'handled_by' => $request->user()->id, 'handled_at' => now()]);

        return back();
    }

    public function properties(Request $request): Response
    {
        $archived = $request->query('status') === 'archived';
        $query = Property::query()->with(['owner', 'district', 'province', 'type', 'residentsUpdatedBy', 'photos'])->withCount('listings', 'rooms')
            ->when($archived, fn (Builder $q) => $q->whereNotNull('archived_at'), fn (Builder $q) => $q->whereNull('archived_at'))
            ->latest('id');
        $this->search($query, $request, ['title'], 'owner');

        return $this->render($request, 'properties', $query->paginate(self::PER_PAGE)->withQueryString(), fn (Property $p) => [
            'id' => $p->id,
            'title' => $p->title,
            'image' => $p->photos->first()?->url('thumb'),
            'details' => [
                $p->type?->label(), $p->district->label().', '.$p->province->label(), $p->owner->name,
                $p->residents_total === null ? null : strtr(__('ui')['household.total'], [':count' => (string) $p->residents_total]),
                $p->residents_updated_at === null ? null : strtr(__('ui')['manage.residents_updated'], [
                    ':name' => $p->residentsUpdatedBy->name ?? '—', ':date' => $p->residents_updated_at->toDateString(),
                ]),
            ],
            'badges' => $p->is_sample ? ['listing.sample'] : [],
            'links' => $p->archived_at === null ? [['label' => 'manage.edit', 'url' => "/my/properties/{$p->id}/edit"]] : [],
            'actions' => $p->archived_at === null
                ? [['label' => 'admin.archive', 'url' => "/admin/properties/{$p->id}/archive", 'confirm' => true]]
                : [],
        ], ['archived']);
    }

    public function archiveProperty(Request $request, Property $property, ListingWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('update', $property);

        DB::transaction(function () use ($request, $property, $workflow) {
            $property->listings()->whereNull('archived_at')->get()
                ->each(fn (Listing $l) => $workflow->archive($l, $request->user()));
            $property->forceFill(['archived_at' => now()])->save();
        });

        return back();
    }

    public function publishers(Request $request): Response
    {
        $status = $request->query('status');
        $query = User::query()
            ->where(fn (Builder $q) => $q->whereNotNull('publisher_type')
                ->orWhereIn('id', Property::query()->select('owner_id')))
            ->when($status === 'suspended', fn (Builder $q) => $q->whereNotNull('publishing_suspended_at'))
            ->when($status === 'verified', fn (Builder $q) => $q->whereNotNull('verified_publisher_at'))
            ->latest('id');
        $seesEmail = $request->user()->can(Permission::ViewUsers->value);
        $this->search($query, $request, $seesEmail ? ['name', 'email'] : ['name']);
        $mayModerate = $request->user()->can(Permission::ModerateListings->value);

        return $this->render($request, 'publishers', $query->paginate(self::PER_PAGE)->withQueryString(), function (User $u) use ($request, $mayModerate, $seesEmail) {
            $url = "/admin/publishers/{$u->id}";
            $actions = ! $mayModerate || $u->id === $request->user()->id ? [] : [
                $u->verified_publisher_at === null
                    ? ['label' => 'admin.verify', 'url' => "$url/verify"]
                    : ['label' => 'admin.unverify', 'url' => "$url/unverify"],
                $u->publishing_suspended_at === null
                    ? ['label' => 'admin.suspend', 'url' => "$url/suspend", 'confirm' => true]
                    : ['label' => 'admin.unsuspend', 'url' => "$url/unsuspend"],
            ];

            return [
                'id' => $u->id,
                'title' => $u->name,
                'details' => [$seesEmail ? $u->email : null, $u->publisher_type === null ? null : __('ui')['publisher.'.$u->publisher_type]],
                'badges' => array_values(array_filter([
                    $u->verified_publisher_at !== null ? 'admin.verified_publisher' : null,
                    $u->publishing_suspended_at !== null ? 'status.suspended' : null,
                ])),
                'links' => [],
                'actions' => $actions,
            ];
        }, ['verified', 'suspended']);
    }

    public function publisher(Request $request, User $user, string $action): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 403);

        $change = match ($action) {
            'verify' => ['verified_publisher_at' => now()],
            'unverify' => ['verified_publisher_at' => null],
            'suspend' => ['publishing_suspended_at' => now()],
            'unsuspend' => ['publishing_suspended_at' => null],
            default => abort(404),
        };
        $user->forceFill($change)->save();
        $this->notifier->send($user, 'publisher_'.$action, '/my/listings');

        return back();
    }

    /**
     * Reports about people, raised from an inquiry.
     *
     * @return list<array<string, mixed>>
     */
    private function userReports(Request $request): array
    {
        $may = $request->user()->can(Permission::ModerateListings->value);

        return array_values(UserReport::query()->with('reported')->where('status', 'open')->oldest()->limit(50)->get()
            ->map(fn (UserReport $r) => [
                'id' => $r->id,
                'title' => $r->reported->name ?? '—',
                'details' => [__('ui')['report.user_'.$r->reason], $r->details, $r->created_at?->toDateString()],
                'badges' => $r->reported?->messaging_suspended_at !== null ? ['admin.messaging_suspended'] : [],
                'links' => $r->inquiry_id === null ? [] : [['label' => 'admin.view', 'url' => "/my/inquiries/{$r->inquiry_id}"]],
                'actions' => ! $may || $r->reported_id === $request->user()->id ? [] : [
                    ...($r->reported === null ? [] : [$r->reported->messaging_suspended_at === null
                        ? ['label' => 'admin.suspend_messaging', 'url' => "/admin/messaging/{$r->reported_id}/suspend", 'confirm' => true]
                        : ['label' => 'admin.restore_messaging', 'url' => "/admin/messaging/{$r->reported_id}/restore"]]),
                    ['label' => 'admin.resolve', 'url' => "/admin/user-reports/{$r->id}", 'data' => ['status' => 'resolved']],
                    ['label' => 'admin.dismiss', 'url' => "/admin/user-reports/{$r->id}", 'data' => ['status' => 'dismissed']],
                ],
            ])->all());
    }

    public function userReport(Request $request, UserReport $report): RedirectResponse
    {
        abort_if($report->reported_id === $request->user()->id, 403);
        $data = $request->validate(['status' => ['required', Rule::in(['resolved', 'dismissed'])]]);
        $report->update([...$data, 'handled_by' => $request->user()->id, 'handled_at' => now()]);

        return back();
    }

    public function messaging(Request $request, User $user, string $action): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 403);
        $user->forceFill(['messaging_suspended_at' => $action === 'suspend' ? now() : null])->save();

        return back();
    }

    /** Read-only list for support. */
    public function inquiries(Request $request): Response
    {
        $status = $request->query('status');
        $query = Inquiry::query()->with(['listing', 'seeker', 'publisher'])->latest('id')
            ->when(in_array($status, Inquiry::STATUSES, true), fn (Builder $q) => $q->where('status', $status));
        $this->search($query, $request, ['message'], 'seeker');

        return $this->render($request, 'inquiries', $query->paginate(self::PER_PAGE)->withQueryString(), fn (Inquiry $i) => [
            'id' => $i->id,
            'title' => $i->listing->title,
            'details' => [$i->seeker->name.' → '.$i->publisher->name, $i->created_at->toDateString()],
            'badges' => ["status.{$i->status}"],
            'links' => [['label' => 'admin.view', 'url' => "/my/inquiries/{$i->id}"]],
            'actions' => [],
        ], Inquiry::STATUSES);
    }

    /** @return array<string, mixed> */
    private function listingRow(Request $request, Listing $l): array
    {
        $user = $request->user();
        $url = "/admin/listings/{$l->id}";
        $actions = [];

        if ($l->archived_at === null) {
            if ($user->can('moderate', $l)) {
                if ($l->status === ListingStatus::Submitted) {
                    $actions[] = ['label' => 'admin.approve', 'url' => "$url/approve"];
                }
                if (in_array(ListingStatus::Rejected, $l->status->next(), true)) {
                    $actions[] = ['label' => 'admin.reject', 'url' => "$url/reject", 'reason' => true];
                }
                $actions[] = $l->suspended_at === null
                    ? ['label' => 'admin.suspend', 'url' => "$url/suspend", 'confirm' => true]
                    : ['label' => 'admin.unsuspend', 'url' => "$url/unsuspend"];
            }
            $actions[] = ['label' => 'admin.archive', 'url' => "$url/archive", 'confirm' => true];
        }

        $links = [['label' => 'admin.view', 'url' => $this->publicUrl($l)]];
        if ($l->archived_at === null && $l->status !== ListingStatus::Rented) {
            $links[] = ['label' => 'manage.edit', 'url' => "/my/listings/{$l->id}/edit"];
        }

        return [
            'id' => $l->id,
            'title' => $l->title,
            'image' => $l->property->photos->first()?->url('thumb'),
            'details' => [$l->type->label(), $l->property->district->label(), number_format((float) $l->rent, 0, ',', '.').' TL', $l->publisher->name],
            'badges' => array_values(array_filter([
                'status.'.$l->status->value,
                $l->suspended_at !== null ? 'status.suspended' : null,
                $l->is_sample ? 'listing.sample' : null,
            ])),
            'links' => $links,
            'actions' => $actions,
        ];
    }

    private function publicUrl(Listing $listing): string
    {
        return Locales::path('/ilan/'.$this->presenter->slug($listing), app()->getLocale());
    }

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  list<string>  $columns
     */
    private function search(Builder $query, Request $request, array $columns, ?string $person = null): void
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return;
        }
        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function (Builder $q) use ($columns, $person, $like) {
            foreach ($columns as $column) {
                $q->orWhere($column, 'like', $like);
            }
            if ($person !== null) {
                $q->orWhereHas($person, fn (Builder $p) => $p->where('name', 'like', $like)->orWhere('email', 'like', $like));
            }
        });
    }

    /**
     * @template TModel
     *
     * @param  LengthAwarePaginator<int, TModel>  $page
     * @param  callable(TModel): array<string, mixed>  $row
     * @param  list<string>  $statuses
     * @param  list<array<string, mixed>>  $reports
     */
    private function render(Request $request, string $section, LengthAwarePaginator $page, callable $row, array $statuses, array $reports = []): Response
    {
        return Inertia::render('admin/records', [
            'section' => $section,
            'rows' => array_map($row, $page->items()),
            'total' => $page->total(),
            'pages' => ['previous' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
            'filters' => ['q' => (string) $request->query('q', ''), 'status' => (string) $request->query('status', '')],
            'statuses' => $statuses,
            'reports' => $reports,
        ]);
    }
}
