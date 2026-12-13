<?php

namespace App\Domains\Occupancy;

/**
 * Turns per-resident values into publishable counts without exposing individuals.
 * Only values from residents who consented may be passed in.
 */
final class AggregateSuppressor
{
    public function __construct(
        private readonly int $minContributors = 3,
        private readonly int $minGroup = 2,
    ) {}

    /**
     * @param  list<string>  $values  one entry per consenting resident
     * @return array{groups: list<array{key: string, count: int}>, other: int, contributors: int}|null
     */
    public function distribution(array $values): ?array
    {
        $contributors = count($values);

        if ($contributors < $this->minContributors) {
            return null;
        }

        $counts = array_count_values($values);
        arsort($counts);

        $groups = [];
        $other = 0;

        foreach ($counts as $key => $count) {
            if ($count >= $this->minGroup) {
                $groups[] = ['key' => (string) $key, 'count' => $count];
            } else {
                $other += $count;
            }
        }

        // A lone "other" could be worked out by subtraction, so hide everything.
        if ($groups === [] || ($other > 0 && $other < $this->minGroup)) {
            return null;
        }

        return ['groups' => $groups, 'other' => $other, 'contributors' => $contributors];
    }

    /**
     * Male/female split, shown only when neither side is small enough to single someone out.
     *
     * @return array{male: int, female: int}|null
     */
    public function genderSplit(int $male, int $female): ?array
    {
        foreach ([$male, $female] as $count) {
            if ($count > 0 && $count < $this->minGroup) {
                return null;
            }
        }

        return $male + $female >= $this->minContributors ? ['male' => $male, 'female' => $female] : null;
    }
}
