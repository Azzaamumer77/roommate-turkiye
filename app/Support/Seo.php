<?php

namespace App\Support;

/** Server-rendered meta tags, so link previews work without JavaScript. */
final class Seo
{
    /** @return array<string, mixed> */
    public static function page(string $path, string $title, string $description, ?string $image = null): array
    {
        $locale = app()->getLocale();
        $alternates = [];

        foreach (Locales::codes() as $code) {
            $alternates[$code] = url(Locales::path($path, $code));
        }

        return [
            'title' => $title,
            'description' => str($description)->limit(160)->toString(),
            'url' => $alternates[$locale],
            'alternates' => $alternates,
            'image' => url($image ?? '/images/site/hero.webp'),
            'locale' => config("locales.supported.$locale.og"),
        ];
    }
}
