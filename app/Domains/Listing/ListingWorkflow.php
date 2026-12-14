<?php

namespace App\Domains\Listing;

use App\Domains\Analytics\EventName;
use App\Domains\Analytics\EventRecorder;
use App\Domains\Listing\Models\Listing;
use App\Domains\Notify\Notifier;
use App\Domains\Property\Models\Bed;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\Room;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The only place a listing changes status. Who may ask is decided by policies;
 * what is possible is decided here.
 */
final class ListingWorkflow
{
    public function __construct(private readonly EventRecorder $events, private readonly Notifier $notifier) {}

    public function transition(Listing $listing, ListingStatus $to, ?User $actor = null, ?string $reason = null): Listing
    {
        return $this->locked($listing, function (Listing $listing) use ($to, $actor, $reason) {
            $from = $listing->status;

            if (! in_array($to, $from->next(), true)) {
                throw new ListingRuleViolation('transition');
            }
            if ($listing->archived_at !== null) {
                throw new ListingRuleViolation('archived');
            }
            if (in_array($to, [ListingStatus::Submitted, ListingStatus::Published], true)) {
                $this->assertMayOffer($listing);
            }

            if ($to === ListingStatus::Published) {
                if ($from === ListingStatus::Approved) {
                    $this->claim($listing);
                }
                $listing->published_at ??= now();
                if ($listing->expires_at === null || $listing->expires_at->isPast() || $from === ListingStatus::Approved) {
                    $listing->expires_at = now()->addDays((int) config('listings.lifetime_days'));
                }
            }

            if ($to === ListingStatus::Rented) {
                $this->beds($listing)->each->update(['occupancy_status' => 'occupied']);
            }

            $listing->status = $to;
            $listing->rejection_reason = $to === ListingStatus::Rejected ? $reason : null;
            $listing->save();

            if (! $to->holdsUnits()) {
                $this->release($listing);
            }

            $this->history($listing, $from, $to, $actor, $reason);

            if ($to === ListingStatus::Published) {
                $this->events->record(EventName::ListingPublished, $listing->id);
            }

            if ($actor !== null && $actor->id !== $listing->publisher_id) {
                match ($to) {
                    ListingStatus::Approved => $this->tell($listing, 'listing_approved'),
                    ListingStatus::Rejected => $this->tell($listing, 'listing_rejected', ['reason' => $reason ?? '—']),
                    default => null,
                };
            }

            return $listing;
        });
    }

    /** A moderator's hold: the status is kept, the offer disappears and its units are freed. */
    public function suspend(Listing $listing, User $actor, ?string $reason = null): Listing
    {
        return $this->locked($listing, function (Listing $listing) use ($actor, $reason) {
            $listing->suspended_at = now();
            $listing->save();
            $this->release($listing);
            $this->history($listing, $listing->status, $listing->status, $actor, $reason ?? 'suspended');
            $this->tell($listing, 'listing_suspended');

            return $listing;
        });
    }

    public function unsuspend(Listing $listing, User $actor): Listing
    {
        return $this->locked($listing, function (Listing $listing) use ($actor) {
            $from = $listing->status;
            $listing->suspended_at = null;
            // Another offer may have taken the units, so the publisher publishes again.
            if ($from->holdsUnits()) {
                $listing->status = ListingStatus::Approved;
            }
            $listing->save();
            $this->history($listing, $from, $listing->status, $actor, 'unsuspended');
            $this->tell($listing, 'listing_unsuspended');

            return $listing;
        });
    }

    public function archive(Listing $listing, User $actor): Listing
    {
        return $this->locked($listing, function (Listing $listing) use ($actor) {
            $listing->archived_at = now();
            $listing->save();
            $this->release($listing);
            $this->history($listing, $listing->status, $listing->status, $actor, 'archived');

            return $listing;
        });
    }

    /** Removes a home and every offer for it from the site. Records are kept. */
    public function archiveProperty(Property $property, User $actor): void
    {
        DB::transaction(function () use ($property, $actor) {
            $property->listings()->whereNull('archived_at')->get()
                ->each(fn (Listing $listing) => $this->archive($listing, $actor));
            $property->forceFill(['archived_at' => now()])->save();
        });
    }

    /** @param  array<string, string>  $params */
    private function tell(Listing $listing, string $kind, array $params = []): void
    {
        $this->notifier->send($listing->publisher, $kind, '/my/listings', ['listing' => $listing->title, ...$params]);
    }

    /** Unit keys a listing covers: its bed, else its room's beds, else every unit of the property.
     *
     * @return list<string>
     */
    public function unitKeys(Listing $listing): array
    {
        if ($listing->bed_id !== null) {
            return ["bed:{$listing->bed_id}"];
        }

        $rooms = $listing->room_id !== null
            ? Room::with('beds')->whereKey($listing->room_id)->get()
            : Room::with('beds')->where('property_id', $listing->property_id)->get();

        if ($rooms->isEmpty()) {
            return ["property:{$listing->property_id}"];
        }

        return array_values($rooms->flatMap(fn (Room $room) => $room->beds->isEmpty()
            ? ["room:{$room->id}"]
            : $room->beds->map(fn (Bed $bed) => "bed:{$bed->id}")->all())->all());
    }

    /**
     * Runs a change with the property row locked, so two offers for the same
     * home cannot pass their checks at once.
     *
     * @param  callable(Listing): Listing  $change
     */
    private function locked(Listing $listing, callable $change): Listing
    {
        return DB::transaction(function () use ($listing, $change) {
            Property::query()->whereKey($listing->property_id)->lockForUpdate()->firstOrFail();

            return $change($listing->refresh());
        });
    }

    private function assertMayOffer(Listing $listing): void
    {
        $publisher = $listing->publisher;

        if ($listing->suspended_at !== null || $publisher->publishing_suspended_at !== null) {
            throw new ListingRuleViolation('suspended');
        }
        $required = config('listings.require_verified_publisher')
            || config("publishers.{$publisher->publisher_type}.requires_verification");
        if ($required && $publisher->verified_publisher_at === null) {
            throw new ListingRuleViolation('unverified_publisher');
        }
        if ($listing->property->archived_at !== null) {
            throw new ListingRuleViolation('archived');
        }
    }

    private function claim(Listing $listing): void
    {
        if ($this->beds($listing)->contains(fn (Bed $bed) => ! $bed->isFree())) {
            throw new ListingRuleViolation('unit_unavailable');
        }
        if ($listing->room_id !== null && ! $listing->room?->is_available) {
            throw new ListingRuleViolation('unit_unavailable');
        }

        // Compare with every live offer for this home: a whole-home offer clashes
        // with anything, a room offer with that room, a bed offer with that bed.
        $clash = Listing::query()
            ->whereKeyNot($listing->id)
            ->where('property_id', $listing->property_id)
            ->whereIn('status', [ListingStatus::Published->value, ListingStatus::Paused->value])
            ->whereNull('suspended_at')
            ->whereNull('archived_at')
            ->get()
            ->contains(fn (Listing $other) => $listing->room_id === null
                || $other->room_id === null
                || ($other->room_id === $listing->room_id
                    && ($listing->bed_id === null || $other->bed_id === null || $other->bed_id === $listing->bed_id)));

        if ($clash) {
            throw new ListingRuleViolation('double_booking');
        }

        try {
            DB::table('listing_units')->insert(array_map(
                fn (string $key) => ['unit_key' => $key, 'listing_id' => $listing->id],
                $this->unitKeys($listing),
            ));
        } catch (UniqueConstraintViolationException) {
            throw new ListingRuleViolation('double_booking');
        }
    }

    private function release(Listing $listing): void
    {
        DB::table('listing_units')->where('listing_id', $listing->id)->delete();
    }

    /** @return Collection<int, Bed> */
    private function beds(Listing $listing): Collection
    {
        return Bed::query()
            ->when($listing->bed_id !== null, fn ($q) => $q->whereKey($listing->bed_id))
            ->whereHas('room', fn ($q) => $q
                ->where('property_id', $listing->property_id)
                ->when($listing->room_id !== null, fn ($r) => $r->whereKey($listing->room_id)))
            ->lockForUpdate()
            ->get();
    }

    private function history(Listing $listing, ListingStatus $from, ListingStatus $to, ?User $actor, ?string $reason): void
    {
        DB::table('listing_status_history')->insert([
            'listing_id' => $listing->id,
            'from_status' => $from->value,
            'to_status' => $to->value,
            'actor_id' => $actor?->id,
            'reason' => $reason,
            'created_at' => now(),
        ]);

        $this->events->record(EventName::ListingStatusChanged, $listing->id, ['from' => $from->value, 'to' => $to->value]);
    }
}
