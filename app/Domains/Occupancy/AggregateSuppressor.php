<?php

namespace App\Domains\Occupancy;

/**
 * Decides which reported figures may be published. A group smaller than the
 * minimum is never shown, "other" is never shown, and the household total is
 * withheld when subtracting a shown figure from it would reveal a small group.
 */
final class AggregateSuppressor
{
    public function __construct(private readonly int $minGroup = 3) {}

    /**
     * Each list maps a reference id to a number of residents. A person has one
     * university and one nationality, but may speak several languages.
     *
     * @param  array<int, int>  $universities
     * @param  array<int, int>  $nationalities
     * @param  array<int, int>  $languages
     * @return array{total: int|null, universities: array<int, int>, nationalities: array<int, int>, languages: array<int, int>}
     */
    public function publish(?int $total, array $universities, array $nationalities, array $languages): array
    {
        $shown = fn (array $groups): array => array_filter($groups, fn (int $count) => $count >= $this->minGroup);
        $universities = $shown($universities);
        $nationalities = $shown($nationalities);
        $languages = $shown($languages);

        // What a visitor could get by subtracting each shown figure from the total.
        $figures = [array_sum($universities), array_sum($nationalities), ...array_values($languages)];
        $reveals = $total !== null && array_filter(
            $figures,
            fn (int $figure) => $total - $figure > 0 && $total - $figure < $this->minGroup,
        ) !== [];

        return [
            'total' => $total !== null && $total >= $this->minGroup && ! $reveals ? $total : null,
            'universities' => $universities,
            'nationalities' => $nationalities,
            'languages' => $languages,
        ];
    }
}
