<?php

namespace App\Http\Controllers\Public;

use App\Domains\Identity\Permission;
use App\Domains\Listing\Models\Listing;
use App\Domains\Media\Models\PropertyPhoto;
use App\Domains\Media\PhotoLibrary;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves a property photo. Anyone may see the photos of a home with a public
 * listing; otherwise only its owner and staff who review it.
 */
class MediaController extends Controller
{
    public function __invoke(Request $request, PropertyPhoto $photo, string $variant, PhotoLibrary $photos): Response
    {
        $public = Listing::query()->visible()->where('property_id', $photo->property_id)->exists();

        abort_unless($public || $this->mayReview($request->user(), $photo), 404);
        abort_unless($photos->disk()->exists($photo->path($variant)), 404);

        return $photos->disk()->response($photo->path($variant), "$variant.webp", [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $public ? 'public, max-age=3600' : 'private, no-store',
        ]);
    }

    private function mayReview(?User $user, PropertyPhoto $photo): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->can('view', $photo->property)
            || ($user->can(Permission::ModerateListings->value)
                && Listing::query()->where('property_id', $photo->property_id)->exists());
    }
}
