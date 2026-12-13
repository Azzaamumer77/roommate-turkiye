<?php

use App\Domains\Identity\Permission;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ReferenceController;
use Illuminate\Support\Facades\Route;

$can = fn (Permission $permission) => 'permission:'.$permission->value;

Route::middleware(['auth', 'verified', $can(Permission::AccessAdmin)])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () use ($can) {
        Route::get('/', [AdminController::class, 'overview'])->name('overview');
        Route::get('users', [AdminController::class, 'users'])->middleware($can(Permission::ViewUsers))->name('users');
        Route::get('listings', [AdminController::class, 'listings'])->middleware($can(Permission::ManageListings))->name('listings');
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
