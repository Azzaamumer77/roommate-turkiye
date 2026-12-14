<?php

use App\Domains\Identity\Permission;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\MarketplaceController;
use App\Http\Controllers\Admin\ReferenceController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Middleware\RecordAdminAction;
use Illuminate\Support\Facades\Route;

$can = fn (Permission $permission) => 'permission:'.$permission->value;

Route::middleware(['auth', 'verified', $can(Permission::AccessAdmin), 'staff.2fa', RecordAdminAction::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () use ($can) {
        Route::get('/', [AdminController::class, 'overview'])->name('overview');
        Route::get('users', [AdminController::class, 'users'])->middleware($can(Permission::ViewUsers))->name('users');
        Route::middleware([$can(Permission::ViewUsers), 'throttle:20,60,staff'])->controller(StaffController::class)->group(function () {
            Route::post('users/invite', 'invite')->name('users.invite');
            Route::post('users/{user}/role', 'role')->name('users.role');
        });
        Route::get('activity', [AdminController::class, 'activity'])->middleware($can(Permission::ManageSettings))->name('activity');
        Route::middleware($can(Permission::ManageListings))->controller(MarketplaceController::class)->group(function () {
            Route::get('listings', 'listings')->name('listings');
            Route::post('listings/{listing}/{action}', 'moderate')->whereIn('action', ['approve', 'reject', 'suspend', 'unsuspend', 'archive'])->name('listings.action');
            Route::get('properties', 'properties')->name('properties');
            Route::post('properties/{property}/archive', 'archiveProperty')->name('properties.archive');
            Route::get('publishers', 'publishers')->name('publishers');
            Route::get('moderation', 'moderation')->name('moderation');
        });
        Route::middleware($can(Permission::ModerateListings))->controller(MarketplaceController::class)->group(function () {
            Route::post('publishers/{user}/{action}', 'publisher')->whereIn('action', ['verify', 'unverify', 'suspend', 'unsuspend'])->name('publishers.action');
            Route::post('reports/{report}', 'report')->name('reports.update');
            Route::post('user-reports/{report}', 'userReport')->name('user-reports.update');
            Route::post('messaging/{user}/{action}', 'messaging')->whereIn('action', ['suspend', 'restore'])->name('messaging');
        });
        Route::get('inquiries', [MarketplaceController::class, 'inquiries'])->middleware($can(Permission::SupportInquiries))->name('inquiries');
        Route::get('analytics', [AdminController::class, 'analytics'])->middleware($can(Permission::ViewAnalytics))->name('analytics');
        Route::get('settings', [AdminController::class, 'settings'])->middleware($can(Permission::ManageSettings))->name('settings');
        Route::middleware($can(Permission::ManageReference))->controller(ReferenceController::class)->group(function () {
            Route::get('locations', 'locations')->name('locations');
            Route::get('universities', 'universities')->name('universities');
            Route::get('nationalities', 'nationalities')->name('nationalities');
            Route::get('reference/{kind}', 'show')->name('reference.show');
            Route::post('reference/{kind}', 'store')->name('reference.store');
            Route::patch('reference/{kind}/{id}', 'update')->whereNumber('id')->name('reference.update');
        });
        Route::get('{section}', [AdminController::class, 'planned'])
            ->whereIn('section', AdminController::PLANNED)
            ->name('planned');
    });
