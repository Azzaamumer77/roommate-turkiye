<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Analytics\UsageReport;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingReport;
use App\Domains\Messaging\Models\UserReport;
use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public const PLANNED = ['market'];

    public function overview(): Response
    {
        return Inertia::render('admin/overview', [
            'counts' => [
                'users' => User::count(),
                'published' => Listing::query()->visible()->count(),
                'pending' => Listing::query()->where('status', ListingStatus::Submitted->value)->whereNull('archived_at')->count(),
                'reports' => ListingReport::query()->where('status', 'open')->count() + UserReport::query()->where('status', 'open')->count(),
            ],
            'latest' => Listing::query()->visible()->with(['type', 'property.district'])->latest('published_at')->limit(5)->get()
                ->map(fn (Listing $l) => ['label' => $l->type->label().' · '.$l->property->district->label(), 'value' => (float) $l->rent]),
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

    public function analytics(UsageReport $report): Response
    {
        return Inertia::render('admin/analytics', $report->lastDays(30));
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
