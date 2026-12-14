<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Listing\Models\Listing;
use App\Domains\Property\Models\Property;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('sends protective headers, and transport security only over https', function () {
    $response = $this->get('/login');

    $response->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeaderMissing('Strict-Transport-Security');
    expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");

    $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
});

it('limits repeated registration and password reset requests from one address', function (string $uri) {
    foreach (range(1, 5) as $i) {
        expect($this->post($uri, [])->status())->not->toBe(429);
    }

    $this->post($uri, [])->assertStatus(429);
})->with(['/register', '/forgot-password']);

it('can require staff to have a second factor', function () {
    $admin = staff(StaffRole::Admin);
    config(['security.staff_two_factor' => true]);

    $this->actingAs($admin)->get('/admin')->assertRedirect(route('security.edit'));

    $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
    $this->actingAs($admin)->get('/admin')->assertOk();
});

it('shows publisher email addresses only to staff who may see users', function () {
    $publisher = user(['publisher_type' => 'owner']);

    $this->actingAs(staff(StaffRole::Moderator))->get('/admin/publishers')->assertOk()->assertDontSee($publisher->email);
    $this->actingAs(staff(StaffRole::Admin))->get('/admin/publishers')->assertOk()->assertSee($publisher->email);
});

it('removes an account that never published', function () {
    $seeker = user();

    $this->actingAs($seeker)->delete('/settings/profile', ['password' => 'password'])->assertRedirect('/');

    expect(User::find($seeker->id))->toBeNull();
});

it('withdraws and anonymises a publisher who deletes their account', function () {
    $publisher = user(['publisher_type' => 'owner', 'phone' => '+905550000000']);
    $listing = publishedFlat($publisher);
    $listing->property->forceFill(['address' => 'Secret Street 1', 'latitude' => 41.0123, 'longitude' => 29.0456])->save();
    $seeker = user();
    $this->actingAs($seeker)->post("/listings/{$listing->id}/inquiries", ['message' => 'Is the room still available for October?']);

    $this->actingAs($publisher)->delete('/settings/profile', ['password' => 'password'])->assertSessionHasNoErrors()->assertRedirect('/');

    $this->assertGuest();
    $publisher = $publisher->fresh();
    expect($publisher->email)->toEndWith('@invalid.invalid')->and($publisher->phone)->toBeNull();
    $property = Property::find($listing->property_id);
    expect($property->address)->toBeNull()
        ->and($property->latitude)->toBeNull()
        ->and($property->public_latitude)->toBeNull()
        ->and($property->archived_at)->not->toBeNull()
        ->and(Listing::query()->visible()->count())->toBe(0);
    $this->assertDatabaseCount('inquiries', 0);
});

it('hides university distances until the positions are trusted', function () {
    seedSamples();
    $listing = Listing::query()->visible()->firstOrFail();
    $listing->property->forceFill(['latitude' => 41.0422, 'longitude' => 29.0083])->save();
    config(['maps.university_distances' => false]);

    $props = $this->get(listingUrl($listing))->assertOk()->viewData('page')['props'];

    expect(json_encode($props))->not->toMatch('/"km":\d/');
});

it('refuses to call a development setup ready for production', function () {
    seedSamples();

    $this->artisan('app:check-production')
        ->expectsOutputToContain('Sample listings are present')
        ->assertFailed();
});
