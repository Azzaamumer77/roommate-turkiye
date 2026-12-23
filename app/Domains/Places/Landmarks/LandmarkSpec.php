<?php

namespace App\Domains\Places\Landmarks;

use App\Domains\Places\PlaceCategories;
use RuntimeException;

/**
 * The curated list (database/landmarks/*.php) and the questions asked of it:
 * "could this OpenStreetMap object be one of ours?" (a cheap test used while
 * reading the big file) and "is it really entry X?" (the strict test).
 */
final class LandmarkSpec
{
    /** Kinds a landmark may have, each with a translated label on the page. */
    public const KINDS = ['landmark', 'street', 'square', 'district', 'business_district', 'university', 'mall', 'hub', 'bridge'];

    /** Kinds that only make sense as a real shape: a lone centre point would mislead. */
    public const NEEDS_SHAPE = ['street', 'square', 'district', 'business_district'];

    /** Parts further than this from the main one are other places with the same name. */
    private const DEFAULT_SPAN = ['landmark' => 800, 'square' => 600, 'bridge' => 3000, 'mall' => 400, 'hub' => 800, 'street' => 6000, 'district' => 6000, 'business_district' => 6000, 'university' => 30000];

    /** @var array<string, true> */
    private array $exact = [];

    /** @var list<string> */
    private array $like = [];

    /** @param  array{area: string, within: array{float, float, float, float}, landmarks: list<array<string, mixed>>}  $spec */
    public function __construct(private readonly array $spec)
    {
        foreach ($spec['landmarks'] as $entry) {
            foreach ($entry['names'] ?? [] as $name) {
                $this->exact[Names::fold($name)] = true;
            }

            foreach ($entry['like'] ?? [] as $text) {
                $this->like[] = Names::fold($text);
            }
        }

        $this->like = array_values(array_unique($this->like));
    }

    public static function load(string $path): self
    {
        if (! is_file($path)) {
            throw new RuntimeException("Landmark list not found: {$path}");
        }

        /** @var array{area: string, within: array{float, float, float, float}, landmarks: list<array<string, mixed>>} $spec */
        $spec = include $path;

        foreach ($spec['landmarks'] as $entry) {
            if (! in_array($entry['kind'], self::KINDS, true) || ! in_array($entry['group'], PlaceCategories::GROUPS, true) || ! in_array($entry['tier'], [1, 2, 3], true)) {
                throw new RuntimeException("Invalid landmark entry: {$entry['slug']}");
            }
        }

        return new self($spec);
    }

    public function area(): string
    {
        return $this->spec['area'];
    }

    /** @return array{float, float, float, float} */
    public function within(): array
    {
        return $this->spec['within'];
    }

    /** @return list<array<string, mixed>> */
    public function entries(): array
    {
        return $this->spec['landmarks'];
    }

    /** @param  array<string, mixed>  $entry */
    public function span(array $entry): int
    {
        return (int) ($entry['span'] ?? self::DEFAULT_SPAN[$entry['kind']]);
    }

    /**
     * Cheap test used while reading the whole file: carries one of our names, or
     * is a notable thing with a Wikidata id (so the builder can look at it).
     *
     * @param  array<string, string>  $tags
     */
    public function candidate(array $tags): bool
    {
        if (! isset($tags['name']) && ! isset($tags['wikidata'])) {
            return false;
        }

        foreach (Names::all($tags) as $name) {
            $folded = Names::fold($name);

            if (isset($this->exact[$folded])) {
                return true;
            }

            foreach ($this->like as $text) {
                if ($text !== '' && str_contains($folded, $text)) {
                    return true;
                }
            }
        }

        return isset($tags['wikidata']) && self::notable($tags);
    }

    /**
     * Strict test: is this object the curated entry?
     *
     * @param  array<string, mixed>  $entry
     * @param  array<string, string>  $tags
     */
    public function matches(array $entry, array $tags, float $lat, float $lng): bool
    {
        $box = $entry['within'] ?? $this->within();

        if ($lat < $box[0] || $lat > $box[2] || $lng < $box[1] || $lng > $box[3]) {
            return false;
        }

        if (! TagRules::match($entry['tags'], $tags)) {
            return false;
        }

        // A curated Wikidata id, once checked against Wikidata's own label, pins the entry to one object.
        if (isset($entry['wikidata']) && ($tags['wikidata'] ?? null) !== $entry['wikidata']) {
            return false;
        }

        $exact = array_map(Names::fold(...), $entry['names'] ?? []);
        $like = array_map(Names::fold(...), $entry['like'] ?? []);
        $exclude = array_map(Names::fold(...), $entry['exclude'] ?? []);

        foreach (Names::all($tags) as $name) {
            $folded = Names::fold($name);
            $hit = in_array($folded, $exact, true);

            foreach ($like as $text) {
                $hit = $hit || ($text !== '' && str_contains($folded, $text));
            }

            if (! $hit) {
                continue;
            }

            foreach ($exclude as $text) {
                if ($text !== '' && str_contains($folded, $text)) {
                    continue 2;
                }
            }

            return true;
        }

        return false;
    }

    /** @param  array<string, string>  $tags */
    private static function notable(array $tags): bool
    {
        return isset($tags['tourism']) || isset($tags['historic'])
            || in_array($tags['man_made'] ?? '', ['tower', 'lighthouse', 'bridge'], true)
            || in_array($tags['amenity'] ?? '', ['university', 'place_of_worship', 'marketplace', 'theatre', 'museum'], true)
            || ($tags['shop'] ?? '') === 'mall' || ($tags['place'] ?? '') === 'square'
            || in_array($tags['leisure'] ?? '', ['stadium', 'park'], true);
    }
}
