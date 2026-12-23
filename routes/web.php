<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\InquiryController;
use App\Http\Controllers\Account\ListingController as MyListingController;
use App\Http\Controllers\Account\NotificationController;
use App\Http\Controllers\Account\OnboardingController;
use App\Http\Controllers\Account\PhotoController;
use App\Http\Controllers\Account\PropertyController;
use App\Http\Controllers\Account\UnitController;
use App\Http\Controllers\Public\EventController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\InfoController;
use App\Http\Controllers\Public\ListingCardController;
use App\Http\Controllers\Public\ListingController;
use App\Http\Controllers\Public\LocaleController;
use App\Http\Controllers\Public\LocationController;
use App\Http\Controllers\Public\MediaController;
use App\Http\Controllers\Public\NearbyPlacesController;
use App\Http\Controllers\Public\SavedController;
use App\Http\Controllers\Public\SearchController;
use App\Http\Middleware\EnsurePublisherType;
use App\Http\Middleware\RecordPageView;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

// Public pages exist once without a prefix (Turkish) and once under /{locale}.
$public = function () {
    Route::get('/', HomeController::class)->name('home')->middleware(RecordPageView::class);
    Route::get('ilanlar', SearchController::class)->name('search')->middleware(RecordPageView::class);
    Route::get('ilan/{slug}', [ListingController::class, 'show'])->name('listings.show')->middleware(RecordPageView::class);
    Route::get('kaydedilenler', SavedController::class)->name('saved');
    foreach (InfoController::PAGES as $slug => $page) {
        Route::get($slug, InfoController::class)->name("info.$page");
    }
};

Route::group(['public_page' => true], $public);
Route::group([
    'public_page' => true,
    'prefix' => '{locale}',
    'as' => 'localized.',
    'where' => ['locale' => implode('|', Locales::prefixed())],
], $public);

Route::post('locale', LocaleController::class)->middleware('throttle:30,1,locale')->name('locale.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [AccountController::class, 'overview'])->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';

// What publishers manage.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('publish', [PropertyController::class, 'create'])->middleware(EnsurePublisherType::class)->name('publish');
    Route::get('my/onboarding', [OnboardingController::class, 'edit'])->name('my.onboarding');
    Route::post('my/onboarding', [OnboardingController::class, 'update'])->name('my.onboarding.update');

    Route::prefix('my')->name('my.')->group(function () {
        Route::controller(MyListingController::class)->group(function () {
            Route::get('listings', 'index')->name('listings');
            Route::get('listings/create', 'create')->name('listings.create');
            Route::post('listings', 'store')->middleware('throttle:20,60,create')->name('listings.store');
            Route::get('listings/{listing}/edit', 'edit')->name('listings.edit');
            Route::patch('listings/{listing}', 'update')->name('listings.update');
            Route::post('listings/{listing}/status', 'status')->name('listings.status');
        });
        Route::controller(PropertyController::class)->group(function () {
            Route::post('properties', 'store')->middleware(['throttle:20,60,create', EnsurePublisherType::class])->name('properties.store');
            Route::get('properties/{property}/edit', 'edit')->name('properties.edit');
            Route::patch('properties/{property}', 'update')->name('properties.update');
            Route::delete('properties/{property}', 'destroy')->name('properties.destroy');
        });
        Route::controller(PhotoController::class)->group(function () {
            Route::post('properties/{property}/photos', 'store')->middleware('throttle:60,1,photos')->name('photos.store');
            Route::patch('properties/{property}/photos/order', 'order')->name('photos.order');
            Route::delete('photos/{photo}', 'destroy')->name('photos.destroy');
        });
        Route::controller(UnitController::class)->group(function () {
            Route::post('properties/{property}/rooms', 'storeRoom')->name('rooms.store');
            Route::patch('rooms/{room}', 'updateRoom')->name('rooms.update');
            Route::delete('rooms/{room}', 'destroyRoom')->name('rooms.destroy');
            Route::post('rooms/{room}/beds', 'storeBed')->name('beds.store');
            Route::patch('beds/{bed}', 'updateBed')->name('beds.update');
            Route::delete('beds/{bed}', 'destroyBed')->name('beds.destroy');
        });
    });
});

// Cascading location selectors.
Route::middleware('throttle:120,1,locations')->controller(LocationController::class)->prefix('locations')->name('locations.')->group(function () {
    Route::get('districts', 'districts')->name('districts');
    Route::get('neighborhoods', 'neighborhoods')->name('neighborhoods');
    Route::get('center', 'center')->name('center');
});

Route::get('listings/{listing}/nearby', NearbyPlacesController::class)->middleware('throttle:60,1,nearby')->name('listings.nearby');
Route::get('listing-cards', ListingCardController::class)->middleware('throttle:60,1,cards')->name('listings.cards');
Route::get('media/{photo}/{variant}.webp', MediaController::class)->whereIn('variant', ['large', 'card', 'thumb'])->name('media');
Route::post('events', EventController::class)->middleware('throttle:60,1,events')->name('events');
Route::post('listings/{listing}/report', [ListingController::class, 'report'])->middleware('throttle:5,10,report')->name('listings.report');

// Contact requests and notifications.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('listings/{listing}/inquiries', [InquiryController::class, 'store'])->middleware('throttle:30,10,inquiries')->name('inquiries.store');

    Route::prefix('my')->name('my.')->controller(InquiryController::class)->group(function () {
        Route::get('inbox', 'index')->name('inbox');
        Route::get('inquiries/{inquiry}', 'show')->name('inquiries.show');
        Route::middleware('throttle:30,10,replies')->group(function () {
            Route::post('inquiries/{inquiry}/reply', 'reply')->name('inquiries.reply');
            Route::post('inquiries/{inquiry}/report', 'report')->name('inquiries.report');
        });
        Route::post('inquiries/{inquiry}/status', 'status')->name('inquiries.status');
        Route::match(['post', 'delete'], 'inquiries/{inquiry}/block', 'block')->name('inquiries.block');
    });

    Route::prefix('notifications')->name('notifications.')->controller(NotificationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('read-all', 'readAll')->name('read-all');
        Route::post('{notification}/open', 'open')->whereUuid('notification')->name('open');
    });
});
