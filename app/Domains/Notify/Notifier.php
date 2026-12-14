<?php

namespace App\Domains\Notify;

use App\Domains\Identity\Permission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

final class Notifier
{
    /** Kinds that are also sent by email. */
    private const BY_EMAIL = ['inquiry_received', 'inquiry_reply', 'listing_approved', 'listing_rejected', 'listing_suspended'];

    /**
     * Sent once the surrounding change is saved. A delivery failure is logged
     * and never undoes the action that caused it.
     *
     * @param  array<string, string>  $params
     */
    public function send(User $to, string $kind, string $url, array $params = []): void
    {
        DB::afterCommit(function () use ($to, $kind, $url, $params) {
            try {
                $notification = new SiteNotification($kind, $url, $params, in_array($kind, self::BY_EMAIL, true));
                $to->notify($notification->locale($to->locale ?? config('locales.default')));
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    /** @param  array<string, string>  $params */
    public function moderators(string $kind, array $params = []): void
    {
        User::query()->whereHas('roles.permissions', fn ($q) => $q->where('name', Permission::ModerateListings->value))
            ->get()
            ->each(fn (User $user) => $this->send($user, $kind, '/admin/moderation', $params));
    }
}
