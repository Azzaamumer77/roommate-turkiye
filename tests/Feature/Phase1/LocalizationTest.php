<?php

use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Support\Facades\Notification;

it('serves public pages in each language with the right direction', function (string $locale, string $dir) {
    seedSamples();
    $prefix = $locale === 'tr' ? '' : "/$locale";

    foreach (['/', '/ilanlar', '/kaydedilenler', listingUrl(sampleListing('bed_space', 'Bornova'))] as $path) {
        $response = $this->followingRedirects()->get(rtrim($prefix.$path, '/') ?: '/');

        $response->assertOk()->assertSee('<html lang="'.$locale.'" dir="'.$dir.'"', false);
    }
})->with([['tr', 'ltr'], ['en', 'ltr'], ['ur', 'rtl'], ['ar', 'rtl'], ['ru', 'ltr'], ['es', 'ltr']]);

it('uses Turkish by default and sends a saved preference to its own home page', function () {
    $this->get('/')->assertOk()->assertSee('lang="tr"', false);
    $this->withCookie('locale', 'ar')->get('/')->assertRedirect('/ar');
});

it('keeps a shared link in its own language whatever the visitor prefers', function () {
    $this->withCookie('locale', 'ru')->get('/es/ilanlar')->assertOk()->assertSee('lang="es"', false);
});

it('saves the chosen language and returns to the same page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withHeader('X-Inertia', 'true')
        ->post('/locale', ['locale' => 'ar', 'path' => '/en/ilanlar?gender=female'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', '/ar/ilanlar?gender=female')
        ->assertCookie('locale', 'ar');

    expect($user->refresh()->locale)->toBe('ar');
});

it('refuses unknown languages and off-site paths', function (array $payload, string $field) {
    $this->post('/locale', $payload)->assertSessionHasErrors($field);
})->with([
    [['locale' => 'de'], 'locale'],
    [['locale' => 'en', 'path' => '//evil.example'], 'path'],
    [['locale' => 'en', 'path' => 'https://evil.example'], 'path'],
]);

it('stores the registration language and translates the verification email', function () {
    Notification::fake();

    $this->withCookie('locale', 'ur')->post('/register', [
        'name' => 'Sample',
        'email' => 'sample@example.test',
        'password' => 'a-long-Passw0rd!',
        'password_confirmation' => 'a-long-Passw0rd!',
    ])->assertSessionHasNoErrors();

    $user = User::firstWhere('email', 'sample@example.test');
    expect($user->locale)->toBe('ur');
    Notification::assertSentTo($user, QueuedVerifyEmail::class);

    app()->setLocale('ur');
    expect((new QueuedVerifyEmail)->toMail($user)->subject)->not->toBe('Verify Email Address');
});

it('returns form errors in the visitor language', function () {
    $this->withCookie('locale', 'ru')->post('/register', [])->assertSessionHasErrors([
        'email' => trans('validation.required', ['attribute' => trans('validation.attributes.email', [], 'ru')], 'ru'),
    ]);
});
