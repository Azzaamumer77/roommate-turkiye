<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Http\Request;

it('sends translations once per language, and again when the language changes', function () {
    $headers = [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(Request::create('/')),
    ];

    $first = $this->get('/login', $headers)->assertOk();
    $key = collect($first->json('onceProps'))->keys()->first(fn (string $key) => str_starts_with($key, 'translations.tr.'));
    expect($key)->not->toBeNull()->and($first->json('props.translations'))->not->toBeEmpty();

    // The browser says it already has them.
    $known = [...$headers, 'X-Inertia-Except-Once-Props' => $key];
    expect($this->get('/register', $known)->assertOk()->json('props'))->not->toHaveKey('translations');

    // Another language has another key, so its strings are sent.
    expect($this->get('/en/hakkimizda', $known)->assertOk()->json('props.translations'))->not->toBeEmpty();
});
