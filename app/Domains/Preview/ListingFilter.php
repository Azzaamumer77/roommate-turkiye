<?php

namespace App\Domains\Preview;

/** Filters and sorts the sample listings the way the Phase 2 query will. */
final class ListingFilter
{
    /**
     * @param  list<array<string, mixed>>  $listings
     * @param  array<string, mixed>  $filters  validated input
     * @return list<array<string, mixed>>
     */
    public function apply(array $listings, array $filters): array
    {
        $result = array_values(array_filter($listings, fn (array $l) => $this->matches($l, $filters)));

        usort($result, match ($filters['sort'] ?? 'newest') {
            'price_asc' => fn (array $a, array $b) => $a['rent'] <=> $b['rent'],
            'price_desc' => fn (array $a, array $b) => $b['rent'] <=> $a['rent'],
            'match' => fn (array $a, array $b) => ($b['match'] ?? -1) <=> ($a['match'] ?? -1),
            default => fn (array $a, array $b) => $b['id'] <=> $a['id'],
        });

        return $result;
    }

    /**
     * @param  array<string, mixed>  $l
     * @param  array<string, mixed>  $f
     */
    private function matches(array $l, array $f): bool
    {
        foreach (['province', 'district', 'neighborhood', 'category', 'gender'] as $key) {
            if (isset($f[$key]) && $l[$key] !== $f[$key]) {
                return false;
            }
        }

        $minimums = ['rent_min' => 'rent', 'match_min' => 'match'];
        $maximums = ['rent_max' => 'rent', 'deposit_max' => 'deposit', 'commission_max' => 'commission'];

        foreach ($minimums as $filter => $field) {
            if (isset($f[$filter]) && ($l[$field] === null || $l[$field] < (int) $f[$filter])) {
                return false;
            }
        }

        foreach ($maximums as $filter => $field) {
            if (isset($f[$filter]) && $l[$field] > (int) $f[$filter]) {
                return false;
            }
        }

        foreach (['bills_included', 'furnished'] as $flag) {
            if (! empty($f[$flag]) && ! $l[$flag]) {
                return false;
            }
        }

        if (isset($f['available_by']) && $l['available_from'] > $f['available_by']) {
            return false;
        }

        if (isset($f['university'])) {
            // Resident data counts only if it is already publishable, so a
            // search can never reveal a suppressed university.
            $published = array_column($l['household']['universities']['groups'] ?? [], 'key');

            return in_array($f['university'], [...$l['universities'], ...$published], true);
        }

        return true;
    }
}
