<?php

namespace App\Http\Controllers\Account;

use App\Domains\Analytics\EventName;
use App\Domains\Listing\ListingBreakdown;
use App\Domains\Listing\ListingPresenter;
use App\Domains\Listing\ListingSummary;
use App\Domains\Listing\Models\Listing;
use App\Domains\Messaging\Models\Inquiry;
use App\Domains\Property\Models\Property;
use App\Domains\Reference\Models\ListingType;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\DailyCounts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** The signed-in person's own figures. Every query is limited to their id; nothing is cached across people. */
class AccountController extends Controller
{
    private const SUMMARY_RELATIONS = ['property.district', 'property.photos'];

    public function overview(Request $request): Response
    {
        $user = $request->user();
        $publisher = $user->publisher_type !== null
            || Property::query()->where('owner_id', $user->id)->whereNull('archived_at')->exists();

        if ($publisher) {
            return Inertia::render('account/overview', ['publisher' => $this->publisher($user), 'seeker' => null, 'sent' => 0]);
        }

        $sent = Inquiry::query()->where('seeker_id', $user->id)->toBase()
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $types = ListingType::query()->get()->keyBy('id');

        return Inertia::render('account/overview', [
            'publisher' => null,
            'sent' => (int) $sent->sum(),
            'seeker' => [
                'replied' => (int) ($sent['replied'] ?? 0),
                'recent' => $this->inquiries(Inquiry::query()->where('seeker_id', $user->id), 'publisher'),
                'newest' => Listing::query()->visible()->with([...self::SUMMARY_RELATIONS, 'property.neighborhood'])
                    ->latest('published_at')->limit(4)->get()
                    ->map(fn (Listing $l) => [
                        ...ListingSummary::of($l->setRelation('type', $types[$l->listing_type_id])),
                        'slug' => app(ListingPresenter::class)->slug($l),
                    ]),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function publisher(User $user): array
    {
        $properties = fn (): Builder => Property::query()->where('owner_id', $user->id)->whereNull('archived_at');
        $own = Listing::query()->where('publisher_id', $user->id)->whereNull('archived_at');
        $received = fn (): Builder => Inquiry::query()->where('publisher_id', $user->id);
        $visible = Listing::query()->visible()->where('publisher_id', $user->id)->count();
        $breakdown = ListingBreakdown::of(clone $own, $visible);
        $counts = $breakdown['counts'];

        // One query for views, saves and phone clicks, by day.
        $events = DB::table('events')
            ->whereIn('name', [EventName::ListingViewed->value, EventName::ListingFavorited->value, EventName::PhoneClicked->value])
            ->whereIn('listing_id', Listing::query()->where('publisher_id', $user->id)->select('id'))
            ->where('occurred_at', '>=', now()->subDays(30)->startOfDay())
            ->selectRaw('name, date(occurred_at) as day, count(*) as total')->groupBy('name', 'day')->get();
        $of = fn (EventName $name) => $events->where('name', $name->value)->pluck('total', 'day');

        // One for the last 30 days by day, one for what is still unread.
        $inquiryDays = $received()->where('created_at', '>=', now()->subDays(30)->startOfDay())->toBase()
            ->selectRaw('date(created_at) as day, count(*) as total')->groupBy('day')->pluck('total', 'day');

        return [
            'type' => $user->publisher_type,
            'verified' => $user->verified_publisher_at !== null,
            'suspended' => $user->publishing_suspended_at !== null,
            'properties' => $properties()->count(),
            'listings' => $breakdown['total'],
            'active' => $visible,
            'held' => $breakdown['suspended'],
            'pending' => $counts['submitted'],
            'drafts' => $counts['draft'] + $counts['rejected'],
            'paused' => $counts['paused'],
            'rented' => $counts['rented'],
            'free_beds' => DB::table('beds')->join('rooms', 'rooms.id', '=', 'beds.room_id')
                ->whereIn('rooms.property_id', $properties()->select('id'))
                ->where('beds.is_available', true)->where('beds.occupancy_status', 'vacant')->count(),
            'views' => (int) $of(EventName::ListingViewed)->sum(),
            'favorites' => (int) $of(EventName::ListingFavorited)->sum(),
            'phone_clicks' => (int) $of(EventName::PhoneClicked)->sum(),
            'inquiries' => (int) $inquiryDays->sum(),
            'new_inquiries' => $received()->where('status', 'new')->count(),
            'viewDays' => DailyCounts::fill($of(EventName::ListingViewed)),
            'inquiryDays' => DailyCounts::fill($inquiryDays),
            'statuses' => $breakdown['statuses'],
            'recent' => $this->recent($own),
            'activity' => DB::table('listing_status_history')
                ->join('listings', 'listings.id', '=', 'listing_status_history.listing_id')
                ->where('listings.publisher_id', $user->id)
                ->orderByDesc('listing_status_history.created_at')->orderByDesc('listing_status_history.id')->limit(6)
                ->get(['listing_status_history.id', 'listings.title', 'to_status', 'listing_status_history.created_at'])
                ->map(fn ($row) => ['id' => $row->id, 'title' => $row->title, 'status' => $row->to_status, 'date' => substr((string) $row->created_at, 0, 10)]),
            'messages' => $this->inquiries($received(), 'seeker'),
        ];
    }

    /**
     * @param  Builder<Listing>  $own
     * @return list<array<string, mixed>>
     */
    private function recent(Builder $own): array
    {
        $types = ListingType::query()->get()->keyBy('id');

        return array_values((clone $own)->with(self::SUMMARY_RELATIONS)->latest('updated_at')->latest('id')->limit(5)->get()
            ->map(fn (Listing $l) => ListingSummary::of($l->setRelation('type', $types[$l->listing_type_id])))->all());
    }

    /**
     * The latest enquiries, without message text or contact details.
     *
     * @param  Builder<Inquiry>  $query
     * @return list<array<string, mixed>>
     */
    private function inquiries(Builder $query, string $other): array
    {
        return array_values($query->with([$other, 'listing:id,title'])->latest()->latest('id')->limit(5)->get()
            ->map(fn (Inquiry $i) => [
                'id' => $i->id,
                'listing' => $i->listing->title,
                'name' => $other === 'seeker' ? $i->seeker->name : $i->publisher->name,
                'status' => $i->status,
                'date' => $i->created_at->toDateString(),
            ])->all());
    }
}
