<?php

namespace App\Http\Controllers\Account;

use App\Domains\Analytics\EventName;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Messaging\Models\Inquiry;
use App\Domains\Property\Models\Property;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function overview(Request $request): Response
    {
        $user = $request->user();
        $properties = Property::query()->where('owner_id', $user->id)->whereNull('archived_at');
        $listings = fn (): Builder => Listing::query()->where('publisher_id', $user->id)->whereNull('archived_at');
        $publisher = $user->publisher_type !== null || (clone $properties)->exists();

        return Inertia::render('account/overview', [
            'publisher' => $publisher ? [
                'type' => $user->publisher_type,
                'verified' => $user->verified_publisher_at !== null,
                'suspended' => $user->publishing_suspended_at !== null,
                'properties' => (clone $properties)->count(),
                'active' => Listing::query()->visible()->where('publisher_id', $user->id)->count(),
                'pending' => $listings()->where('status', ListingStatus::Submitted->value)->count(),
                'drafts' => $listings()->whereIn('status', [ListingStatus::Draft->value, ListingStatus::Rejected->value])->count(),
                'free_beds' => DB::table('beds')->join('rooms', 'rooms.id', '=', 'beds.room_id')
                    ->whereIn('rooms.property_id', (clone $properties)->select('id'))
                    ->where('beds.is_available', true)->where('beds.occupancy_status', 'vacant')->count(),
                'views' => DB::table('events')->where('name', EventName::ListingViewed->value)
                    ->where('occurred_at', '>=', now()->subDays(30))
                    ->whereIn('listing_id', Listing::query()->where('publisher_id', $user->id)->select('id'))->count(),
                'new_inquiries' => Inquiry::query()->where('publisher_id', $user->id)->where('status', 'new')->count(),
            ] : null,
            'sent' => Inquiry::query()->where('seeker_id', $user->id)->count(),
        ]);
    }
}
