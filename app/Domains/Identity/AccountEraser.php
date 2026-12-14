<?php

namespace App\Domains\Identity;

use App\Domains\Listing\Models\Listing;
use App\Domains\Media\PhotoLibrary;
use App\Domains\Property\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Deletes an account on its owner's request. Someone who never published is
 * removed entirely. A publisher's homes and listings cannot be removed without
 * breaking price and moderation history, so they are withdrawn and emptied and
 * the account is made anonymous. Abuse reports follow their own retention.
 */
final class AccountEraser
{
    public function __construct(private readonly PhotoLibrary $photos) {}

    public function erase(User $user): void
    {
        $properties = Property::query()->where('owner_id', $user->id)->with('photos')->get();

        DB::transaction(function () use ($user, $properties) {
            $this->forgetActivity($user);

            $listings = Listing::query()->where('publisher_id', $user->id)->get();
            if ($properties->isEmpty() && $listings->isEmpty()) {
                $user->delete();

                return;
            }

            foreach ($listings as $listing) {
                $listing->forceFill([
                    'title' => '—', 'description' => '—', 'rejection_reason' => null,
                    'archived_at' => $listing->archived_at ?? now(),
                ])->save();
            }
            foreach ($properties as $property) {
                $property->residentCounts()->delete();
                $property->forceFill([
                    'title' => '—', 'description' => null, 'address' => null, 'latitude' => null, 'longitude' => null,
                    'residents_total' => null, 'residents_updated_by' => null, 'residents_updated_at' => null,
                    'archived_at' => $property->archived_at ?? now(),
                ])->save();
            }
            $this->anonymise($user);
        });

        // Files go only once the records are safely changed.
        foreach ($properties as $property) {
            $property->photos->each(fn ($photo) => $this->photos->delete($photo));
        }
    }

    private function forgetActivity(User $user): void
    {
        $inquiries = DB::table('inquiries')->where('seeker_id', $user->id)->orWhere('publisher_id', $user->id);
        $urls = (clone $inquiries)->pluck('id')->map(fn ($id) => "/my/inquiries/$id")->all();
        DB::table('notifications')->whereIn('data->url', $urls)->delete();
        $inquiries->delete();

        $user->notifications()->delete();
        DB::table('user_blocks')->where('blocker_id', $user->id)->orWhere('blocked_id', $user->id)->delete();
        DB::table('events')->where('user_id', $user->id)->update(['user_id' => null]);
        DB::table('listing_reports')->where('reporter_id', $user->id)->update(['reporter_id' => null]);
        DB::table('sessions')->where('user_id', $user->id)->delete();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
    }

    private function anonymise(User $user): void
    {
        $user->passkeys()->delete();
        $user->syncRoles([]);
        $user->forceFill([
            'name' => 'Deleted account',
            'email' => "deleted-{$user->id}@invalid.invalid",
            'password' => Str::random(64),
            'phone' => null, 'publisher_type' => null, 'locale' => null, 'remember_token' => null,
            'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null,
            'email_verified_at' => null, 'verified_publisher_at' => null,
        ])->save();
    }
}
