<?php

use App\Support\Locales;
use Illuminate\Support\Facades\File;

$strings = fn (string $locale): array => require lang_path("$locale/ui.php");

it('has the same interface keys and placeholders in all six languages', function () use ($strings) {
    $english = $strings('en');
    $placeholders = function (string $text): array {
        preg_match_all('/:(value|count|total|male|female|name|number)\b/', $text, $found);
        sort($found[0]);

        return $found[0];
    };

    expect(Locales::codes())->toBe(['tr', 'en', 'ur', 'ar', 'ru', 'es']);

    foreach (Locales::codes() as $locale) {
        $translated = $strings($locale);

        expect(array_keys($translated))->toBe(array_keys($english), "keys differ in $locale");

        foreach ($english as $key => $text) {
            expect(trim($translated[$key]))->not->toBeEmpty("$locale: $key is empty")
                ->and($placeholders($translated[$key]))->toBe($placeholders($text), "$locale: $key");
        }
    }
});

it('defines every literal key the interface asks for', function () use ($strings) {
    $english = $strings('en');
    $missing = [];

    foreach (File::allFiles(resource_path('js')) as $file) {
        preg_match_all('/\bt\(\s*([\'"])((?:(?!\1).)+)\1/', $file->getContents(), $found);

        foreach ($found[2] as $key) {
            if (! array_key_exists($key, $english)) {
                $missing[] = $file->getFilename().': '.$key;
            }
        }
    }

    expect($missing)->toBe([]);
});

it('defines every key built from a value', function () use ($strings) {
    $groups = [
        'category' => ['apartment', 'studio', 'private_room', 'shared_room', 'bed_space', 'dormitory', 'temporary'],
        'gender' => ['male', 'female', 'mixed'],
        'publisher' => ['owner', 'tenant', 'agent', 'provider'],
        'sort' => ['newest', 'price_asc', 'price_desc', 'match'],
        'amenity' => ['wifi', 'washer', 'heating', 'desk', 'kitchen'],
        'rule' => ['no_smoking', 'quiet_hours', 'pets_ok', 'no_overnight'],
        'match' => ['cleanliness', 'sleep', 'noise', 'guests', 'smoking'],
        'role' => ['super_admin', 'admin', 'moderator', 'analyst'],
        'admin' => ['overview', 'users', 'publishers', 'properties', 'listings', 'moderation', 'universities', 'nationalities', 'locations', 'analytics', 'market', 'settings'],
    ];

    foreach ($groups as $prefix => $values) {
        foreach ($values as $value) {
            expect($strings('en'))->toHaveKey("$prefix.$value");
        }
    }
});

it('translates validation messages in every language', function () {
    foreach (Locales::codes() as $locale) {
        $message = trans('validation.required', ['attribute' => 'x'], $locale);

        expect($message)->not->toBe('validation.required');

        if ($locale !== 'en') {
            expect($message)->not->toBe(trans('validation.required', ['attribute' => 'x'], 'en'));
        }
    }
});
