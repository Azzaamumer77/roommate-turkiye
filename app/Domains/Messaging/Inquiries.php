<?php

namespace App\Domains\Messaging;

use App\Domains\Analytics\EventName;
use App\Domains\Analytics\EventRecorder;
use App\Domains\Listing\Models\Listing;
use App\Domains\Messaging\Models\Inquiry;
use App\Domains\Notify\Notifier;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** The only place inquiries and replies are written. */
final class Inquiries
{
    public function __construct(private readonly Blocks $blocks, private readonly Notifier $notifier) {}

    /**
     * @param  array{type: string, message: string, phone?: string|null, phone_on_whatsapp?: bool}  $data
     *
     * @throws ContactRefused
     */
    public function send(Listing $listing, User $seeker, array $data): Inquiry
    {
        $inquiry = DB::transaction(function () use ($listing, $seeker, $data) {
            // Locked so parallel requests cannot slip past the limits.
            $seeker = User::query()->lockForUpdate()->findOrFail($seeker->id);
            $this->assertMayContact($listing, $seeker);
            $this->assertWithinLimits($listing, $seeker);

            return Inquiry::create([
                'listing_id' => $listing->id,
                'publisher_id' => $listing->publisher_id,
                'seeker_id' => $seeker->id,
                'type' => $data['type'],
                'message' => $data['message'],
                'phone' => $data['phone'] ?? null,
                'phone_on_whatsapp' => ! empty($data['phone']) && ! empty($data['phone_on_whatsapp']),
            ]);
        });

        app(EventRecorder::class)->record(EventName::ContactRequested, $listing->id, ['type' => $data['type']]);

        $this->notifier->send($listing->publisher, 'inquiry_received', "/my/inquiries/{$inquiry->id}", ['listing' => $listing->title]);

        return $inquiry;
    }

    /** @throws ContactRefused */
    public function assertMayContact(Listing $listing, User $seeker): void
    {
        if (! $listing->isVisible()) {
            throw new ContactRefused('unavailable');
        }
        if ($listing->publisher_id === $seeker->id) {
            throw new ContactRefused('own_listing');
        }
        if ($seeker->messaging_suspended_at !== null || $this->blocks->between($listing->publisher_id, $seeker->id)) {
            throw new ContactRefused('not_allowed');
        }
    }

    /** @throws ContactRefused */
    public function reply(Inquiry $inquiry, User $publisher, string $body): void
    {
        if ($inquiry->status === 'closed') {
            throw new ContactRefused('closed');
        }
        if ($publisher->messaging_suspended_at !== null || $this->blocks->between($inquiry->publisher_id, $inquiry->seeker_id)) {
            throw new ContactRefused('not_allowed');
        }

        DB::transaction(function () use ($inquiry, $publisher, $body) {
            $inquiry->replies()->create(['sender_id' => $publisher->id, 'body' => $body]);
            $this->setStatus($inquiry, 'replied');
        });

        $this->notifier->send($inquiry->seeker, 'inquiry_reply', "/my/inquiries/{$inquiry->id}", ['listing' => $inquiry->listing->title]);
    }

    /** The retention period counts from when an inquiry was closed. */
    public function setStatus(Inquiry $inquiry, string $status): void
    {
        $inquiry->update(['status' => $status, 'closed_at' => $status === 'closed' ? ($inquiry->closed_at ?? now()) : null]);
    }

    private function assertWithinLimits(Listing $listing, User $seeker): void
    {
        $sent = fn () => Inquiry::query()->where('seeker_id', $seeker->id);

        if ($sent()->where('created_at', '>', now()->subMinutes(10))->count() >= config('contact.per_ten_minutes')
            || $sent()->where('created_at', '>', now()->subDay())->count() >= config('contact.per_day')
            || $sent()->where('created_at', '>', now()->subDay())->where('listing_id', $listing->id)->count() >= config('contact.per_listing_per_day')) {
            throw new ContactRefused('too_many');
        }
    }
}
