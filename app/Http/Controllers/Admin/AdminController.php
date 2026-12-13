<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Preview\PreviewCatalog;
use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public const PLANNED = ['publishers', 'properties', 'moderation', 'universities', 'nationalities', 'locations', 'market'];

    public function overview(PreviewCatalog $catalog): Response
    {
        return Inertia::render('admin/overview', [
            'registeredUsers' => User::count(),
            'listings' => array_slice($catalog->all(), 0, 5),
        ]);
    }

    /** Real accounts, read only. */
    public function users(): Response
    {
        return Inertia::render('admin/users', [
            'users' => User::query()
                ->with('roles:id,name')
                ->latest('id')
                ->paginate(20)
                ->through(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'verified' => $user->email_verified_at !== null,
                    'publisher_type' => $user->publisher_type,
                    'roles' => $user->roles->pluck('name'),
                    'created_at' => $user->created_at?->toDateString(),
                ]),
        ]);
    }

    public function listings(PreviewCatalog $catalog): Response
    {
        return Inertia::render('admin/listings', ['listings' => $catalog->all()]);
    }

    public function analytics(): Response
    {
        return Inertia::render('admin/analytics');
    }

    public function settings(): Response
    {
        return Inertia::render('admin/settings', [
            'locales' => array_column(config('locales.supported'), 'name'),
            'privacy' => config('privacy'),
        ]);
    }

    public function planned(string $section): Response
    {
        return Inertia::render('admin/planned', ['section' => $section]);
    }
}
