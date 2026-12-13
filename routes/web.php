<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Public\EventController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ListingController;
use App\Http\Controllers\Public\LocaleController;
use App\Http\Controllers\Public\LocationController;
use App\Http\Controllers\Public\SavedController;
use App\Http\Controllers\Public\SearchController;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

// Public pages exist once without a prefix (Turkish) and once under /{locale}.
$public = function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('ilanlar', SearchController::class)->name('search');
    Route::get('ilan/{slug}', [ListingController::class, 'show'])->name('listings.show');
    Route::get('kaydedilenler', SavedController::class)->name('saved');
};

Route::group(['public_page' => true], $public);
Route::group([
    'public_page' => true,
    'prefix' => '{locale}',
    'as' => 'localized.',
    'where' => ['locale' => implode('|', Locales::prefixed())],
], $public);

Route::post('locale', LocaleController::class)->middleware('throttle:30,1')->name('locale.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [AccountController::class, 'overview'])->name('dashboard');
    Route::get('publish', [AccountController::class, 'publish'])->name('publish');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';

// Cascading location selectors.
Route::middleware('throttle:120,1')->controller(LocationController::class)->prefix('locations')->name('locations.')->group(function () {
    Route::get('districts', 'districts')->name('districts');
    Route::get('neighborhoods', 'neighborhoods')->name('neighborhoods');
});

Route::get('listing-cards', [SavedController::class, 'cards'])->middleware('throttle:60,1')->name('listings.cards');
Route::post('events', EventController::class)->middleware('throttle:60,1')->name('events');
Route::post('listings/{listing}/report', [ListingController::class, 'report'])->middleware('throttle:5,10')->name('listings.report');
