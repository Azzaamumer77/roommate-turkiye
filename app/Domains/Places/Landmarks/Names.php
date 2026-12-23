<?php

namespace App\Domains\Places\Landmarks;

/** Name comparison that ignores case, Turkish letters and punctuation. */
final class Names
{
    /** "İstiklal Cd." and "Istiklal Caddesi" fold to comparable plain text. */
    public static function fold(string $text): string
    {
        $text = strtr($text, [
            'İ' => 'i', 'I' => 'i', 'ı' => 'i', 'Ş' => 's', 'ş' => 's', 'Ğ' => 'g', 'ğ' => 'g',
            'Ü' => 'u', 'ü' => 'u', 'Ö' => 'o', 'ö' => 'o', 'Ç' => 'c', 'ç' => 'c',
            'â' => 'a', 'Â' => 'a', 'î' => 'i', 'Î' => 'i', 'û' => 'u', 'Û' => 'u',
        ]);

        return trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($text)) ?? '');
    }

    /**
     * Every name a place goes by: name, official, alternative and old names.
     *
     * @param  array<string, string>  $tags
     * @return list<string>
     */
    public static function all(array $tags): array
    {
        $names = [];

        foreach (['name', 'name:tr', 'name:en', 'official_name', 'alt_name', 'int_name', 'short_name', 'loc_name', 'old_name'] as $key) {
            foreach (explode(';', $tags[$key] ?? '') as $name) {
                $name = trim($name);

                if ($name !== '') {
                    $names[] = $name;
                }
            }
        }

        return $names;
    }
}
