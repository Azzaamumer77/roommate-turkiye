<?php

use App\Domains\Identity\StaffRole;
use Database\Seeders\RoleSeeder;
use Inertia\Support\SessionKey;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('ends the session and clears browser history on logout', function (bool $staff) {
    $account = user(['publisher_type' => 'owner']);
    if ($staff) {
        $account->assignRole(StaffRole::Admin->value);
    }

    $this->actingAs($account)->get('/dashboard')->assertOk()->assertHeader('Cache-Control', 'no-store, private');

    $token = session()->token();
    $this->post('/logout')->assertRedirect('/')->assertSessionHas(SessionKey::CLEAR_HISTORY, true);

    $this->assertGuest();
    expect(session()->token())->not->toBe($token);
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/admin')->assertRedirect('/login');
})->with(['publisher' => false, 'admin' => true]);

it('encrypts history only while signed in, and never logs out on a GET', function () {
    expect($this->get('/login')->inertiaPage()['encryptHistory'] ?? false)->toBeFalse();

    $this->actingAs(user());
    expect($this->get('/dashboard')->inertiaPage()['encryptHistory'] ?? false)->toBeTrue();

    $this->get('/logout')->assertMethodNotAllowed();
    $this->assertAuthenticated();
});
