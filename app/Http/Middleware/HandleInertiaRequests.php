<?php

namespace App\Http\Middleware;

use App\Domains\Identity\Permission;
use App\Domains\Listing\ModerationQueue;
use App\Domains\Property\PublicLocation;
use App\Support\Locales;
use App\Support\WhatsApp;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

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
     * Signed-in pages are not to be kept by the browser. Photos and other
     * files keep their own caching rules.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = parent::handle($request, $next);

        $isPage = $response->headers->has('X-Inertia')
            || str_starts_with((string) $response->headers->get('Content-Type'), 'text/html');

        if ($isPage && $request->user()) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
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
        // Pages seen while signed in are encrypted in the browser's history.
        Inertia::encryptHistory($request->user() !== null);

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
            'moderationQueue' => fn () => $this->moderationQueue($request),
            'locale' => fn () => [
                'current' => app()->getLocale(),
                'dir' => Locales::direction(app()->getLocale()),
                'available' => array_map(
                    fn (string $code) => ['code' => $code, 'name' => config("locales.supported.$code.name")],
                    Locales::codes(),
                ),
            ],
            // Sent once, then kept by the browser. The key changes with the
            // language and when its file changes, which sends them again.
            'translations' => Inertia::once(fn () => trans('ui'))->as($this->translationsKey()),
            'map' => fn () => [
                'style' => config('maps.style_url'),
                'tiles' => config('maps.tile_url'),
                'attribution' => config('maps.attribution'),
                'cellLat' => PublicLocation::CELL_LAT,
                'cellLng' => PublicLocation::CELL_LNG,
                'radius' => PublicLocation::RADIUS_METRES,
            ],
            'preview' => (bool) config('app.preview'),
            'site' => fn () => [
                'email' => config('site.contact_email'),
                'phone' => config('site.contact_phone'),
                'whatsapp' => WhatsApp::digits(config('site.contact_phone')),
                'social' => (object) config('site.social'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /** The number on the admin menu. Counted for admin pages only. */
    private function moderationQueue(Request $request): ?int
    {
        if (! $request->is('admin', 'admin/*') || ! $request->user()?->checkPermissionTo(Permission::ManageListings->value)) {
            return null;
        }

        // The admin overview has already counted it.
        return $request->attributes->get('moderation.size') ?? ModerationQueue::size();
    }

    private function translationsKey(): string
    {
        $locale = app()->getLocale();
        $file = lang_path("$locale/ui.php");

        return "translations.$locale.".(is_file($file) ? filemtime($file) : 0);
    }
}
