<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('requires a verified account to publish', function () {
    $this->get('/publish')->assertRedirect('/login');
    $this->actingAs(User::factory()->unverified()->create())->get('/publish')->assertRedirect('/email/verify');
    $this->actingAs(User::factory()->create())->get('/publish')->assertRedirect('/my/onboarding');
    $this->actingAs(User::factory()->create(['publisher_type' => 'owner']))->get('/publish')->assertOk();
});

it('saves phone, language and publisher type on the profile', function () {
    $user = User::factory()->create();
    $data = ['name' => $user->name, 'email' => $user->email, 'phone' => '+90 532 000 00 00', 'locale' => 'es', 'publisher_type' => 'tenant'];

    $this->actingAs($user)->patch('/settings/profile', $data)->assertSessionHasNoErrors();

    expect($user->refresh()->only('phone', 'locale', 'publisher_type'))
        ->toBe(['phone' => '+90 532 000 00 00', 'locale' => 'es', 'publisher_type' => 'tenant']);
});

it('rejects invalid profile values', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/settings/profile', ['name' => 'x', 'email' => $user->email, 'phone' => '<script>', 'locale' => 'de', 'publisher_type' => 'king'])
        ->assertSessionHasErrors(['phone', 'locale', 'publisher_type']);
});

it('cannot grant a staff role through registration or profile input', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch('/settings/profile', ['name' => 'x', 'email' => $user->email, 'roles' => ['admin']]);

    expect($user->refresh()->roles)->toHaveCount(0);
});

it('keeps the admin panel away from guests and ordinary users', function (string $path) {
    $this->get($path)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
})->with(['/admin', '/admin/users', '/admin/listings', '/admin/analytics', '/admin/settings', '/admin/moderation']);

it('opens every admin screen to an administrator', function () {
    $admin = User::factory()->create()->assignRole('admin');

    foreach (['', '/users', '/listings', '/analytics', '/settings', '/publishers', '/market'] as $section) {
        $this->actingAs($admin)->get("/admin$section")->assertOk();
    }
});

it('limits each staff role to its own sections', function (string $role, array $allowed, array $denied) {
    $staff = User::factory()->create()->assignRole($role);

    foreach ($allowed as $path) {
        $this->actingAs($staff)->get($path)->assertOk();
    }
    foreach ($denied as $path) {
        $this->actingAs($staff)->get($path)->assertForbidden();
    }
})->with([
    ['moderator', ['/admin', '/admin/listings'], ['/admin/users', '/admin/analytics', '/admin/settings']],
    ['analyst', ['/admin', '/admin/analytics'], ['/admin/users', '/admin/listings', '/admin/settings']],
]);

it('grants a role from the command line', function () {
    $user = User::factory()->create();

    $this->artisan('user:grant-role', ['email' => $user->email, 'role' => 'admin'])->assertSuccessful();
    $this->artisan('user:grant-role', ['email' => $user->email, 'role' => 'emperor'])->assertFailed();

    expect($user->refresh()->hasRole('admin'))->toBeTrue();
});
