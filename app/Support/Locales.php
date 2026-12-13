<?php

namespace App\Support;

final class Locales
{
    /** @return list<string> */
    public static function codes(): array
    {
        return array_map(strval(...), array_keys(config('locales.supported')));
    }

    /** @return list<string> Locales that carry a URL prefix (all except the default). */
    public static function prefixed(): array
    {
        return array_values(array_diff(self::codes(), [config('locales.default')]));
    }

    public static function isSupported(mixed $locale): bool
    {
        return is_string($locale) && in_array($locale, self::codes(), true);
    }

    public static function direction(string $locale): string
    {
        return config("locales.supported.$locale.dir", 'ltr');
    }

    /** Path of a public page in the given language. */
    public static function path(string $path, string $locale): string
    {
        $path = '/'.ltrim($path, '/');

        if ($locale === config('locales.default')) {
            return $path;
        }

        return rtrim('/'.$locale.$path, '/');
    }

    /** Remove a locale prefix from a path, if it has one. */
    public static function strip(string $path): string
    {
        $segments = explode('/', ltrim($path, '/'), 2);

        if (in_array($segments[0], self::prefixed(), true)) {
            return '/'.($segments[1] ?? '');
        }

        return '/'.ltrim($path, '/');
    }
}
