<?php

namespace App\Http\Controllers\Account;

use App\Domains\Listing\ListingPresenter;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Listing\Models\Listing;
use App\Domains\Property\Models\Bed;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\Room;
use App\Domains\Reference\Models\ListingType;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ListingController extends Controller
{
    /** Changes to these need a new review. Price and dates do not. */
    private const REVIEWED = ['title', 'description', 'listing_type_id', 'room_id', 'bed_id'];

    public function __construct(private readonly ListingWorkflow $workflow) {}

    public function index(Request $request, ListingPresenter $presenter): Response
    {
        $userId = $request->user()->id;

        return Inertia::render('account/listings', [
            'properties' => Property::query()->where('owner_id', $userId)->whereNull('archived_at')
                ->with(['district', 'province', 'photos'])->latest('id')->get()
                ->map(fn (Property $p) => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'image' => $p->photos->first()?->url('thumb'),
                    'place' => $p->district->label().', '.$p->province->label(),
                ]),
            'listings' => Listing::query()->where('publisher_id', $userId)->whereNull('archived_at')
                ->with(ListingPresenter::RELATIONS)->latest('id')->get()
                ->map(fn (Listing $l) => [
                    'id' => $l->id,
                    'title' => $l->title,
                    'image' => $l->property->photos->first()?->url('thumb'),
                    'slug' => $presenter->slug($l),
                    'rent' => (float) $l->rent,
                    'status' => $l->status->value,
                    'suspended' => $l->suspended_at !== null,
                    'reason' => $l->rejection_reason,
                    'expires_at' => $l->expires_at?->toDateString(),
                    'actions' => $this->actions($l),
                ]),
        ]);
    }

    public function create(Request $request): Response
    {
        $property = Property::findOrFail($request->integer('property'));
        $this->authorizeOffer($request, $property);

        return $this->form($property, null);
    }

    public function store(ListingRequest $request): RedirectResponse
    {
        $property = Property::findOrFail($request->integer('property_id'));
        $this->authorizeOffer($request, $property);

        $listing = new Listing($request->validated());
        $listing->property_id = $property->id;
        $listing->publisher_id = $request->user()->id;
        $listing->save();

        return to_route('my.listings');
    }

    public function edit(Listing $listing): Response
    {
        Gate::authorize('update', $listing);

        return $this->form($listing->property, $listing);
    }

    public function update(ListingRequest $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);
        abort_if($listing->status === ListingStatus::Rented, 403);

        DB::transaction(function () use ($request, $listing) {
            $listing->fill($request->validated());
            $review = $listing->isDirty(self::REVIEWED)
                && in_array($listing->status, [ListingStatus::Approved, ListingStatus::Published, ListingStatus::Paused], true);
            $listing->save();

            if ($review) {
                $this->workflow->transition($listing, ListingStatus::Submitted, $request->user(), 'edited');
            }
        });

        return to_route($listing->publisher_id === $request->user()->id ? 'my.listings' : 'admin.listings');
    }

    public function status(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('operate', $listing);
        $data = $request->validate(['to' => ['required', Rule::in($this->actions($listing))]]);
        $this->workflow->transition($listing, ListingStatus::from($data['to']), $request->user());

        return back();
    }

    /** Staff may edit other people's homes, but not offer them as their own. */
    private function authorizeOffer(Request $request, Property $property): void
    {
        Gate::authorize('update', $property);
        abort_unless($property->owner_id === $request->user()->id, 403);
    }

    /** @return list<string> the statuses the publisher may choose now */
    private function actions(Listing $listing): array
    {
        if ($listing->suspended_at !== null) {
            return [];
        }

        $allowed = array_filter($listing->status->next(), fn (ListingStatus $to) => match ($to) {
            // Editing is what sends a live listing back to review.
            ListingStatus::Submitted => in_array($listing->status, [ListingStatus::Draft, ListingStatus::Rejected, ListingStatus::Expired], true),
            ListingStatus::Published, ListingStatus::Paused, ListingStatus::Rented, ListingStatus::Draft => true,
            default => false,
        });

        return array_values(array_map(fn (ListingStatus $s) => $s->value, $allowed));
    }

    private function form(Property $property, ?Listing $listing): Response
    {
        return Inertia::render('account/listing-form', [
            'property' => ['id' => $property->id, 'title' => $property->title],
            'listing' => $listing === null ? null : [
                ...$listing->only(['id', 'listing_type_id', 'room_id', 'bed_id', 'title', 'description', 'text_locale', 'rent', 'deposit', 'commission', 'bills_included', 'min_stay_months', 'gender_preference', 'whatsapp']),
                'available_from' => $listing->available_from->toDateString(),
            ],
            'types' => ListingType::query()->active()->orderBy('position')->get()
                ->map(fn (ListingType $t) => ['id' => $t->id, 'code' => $t->code, 'name' => $t->label()]),
            'rooms' => $property->rooms()->with('beds')->get()->map(fn (Room $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'beds' => $r->beds->map(fn (Bed $b) => ['id' => $b->id, 'label' => $b->label]),
            ]),
        ]);
    }
}
