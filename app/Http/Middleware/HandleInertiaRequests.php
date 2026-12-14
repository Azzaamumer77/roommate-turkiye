<?php

namespace App\Http\Middleware;

use App\Domains\Identity\Permission;
use App\Domains\Property\PublicLocation;
use App\Support\Locales;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'isStaff' => (bool) $request->user()?->checkPermissionTo(Permission::AccessAdmin->value),
                // For showing menus only; every route checks permissions itself.
                'permissions' => $request->user()?->getAllPermissions()->pluck('name') ?? [],
                'roles' => $request->user()?->getRoleNames() ?? [],
                'canSupport' => (bool) $request->user()?->checkPermissionTo(Permission::SupportInquiries->value),
            ],
            'unread' => fn () => $request->user()?->unreadNotifications()->count() ?? 0,
            'locale' => fn () => [
                'current' => app()->getLocale(),
                'dir' => Locales::direction(app()->getLocale()),
                'available' => array_map(
                    fn (string $code) => ['code' => $code, 'name' => config("locales.supported.$code.name")],
                    Locales::codes(),
                ),
            ],
            'translations' => fn () => trans('ui'),
            'map' => fn () => [
                'style' => config('maps.style_url'),
                'tiles' => config('maps.tile_url'),
                'attribution' => config('maps.attribution'),
                'cellLat' => PublicLocation::CELL_LAT,
                'cellLng' => PublicLocation::CELL_LNG,
                'radius' => PublicLocation::RADIUS_METRES,
            ],
            'preview' => (bool) config('app.preview'),
            'site' => fn () => ['email' => config('site.contact_email'), 'social' => (object) config('site.social')],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
