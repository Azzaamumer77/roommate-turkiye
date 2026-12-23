<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as Eloquent;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;

/** Rows per day for a dashboard chart, including the empty days. */
final class DailyCounts
{
    /**
     * @param  Builder|Eloquent<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  'created_at'|'occurred_at'  $column
     * @return list<array{date: string, value: int}>
     */
    public static function of(Builder|Eloquent $query, string $column = 'created_at', int $days = 14): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $query = $query instanceof Eloquent ? $query->toBase() : clone $query;
        // Written out per column: raw SQL is never built from a variable.
        $counts = $query->where($column, '>=', $from)
            ->selectRaw(match ($column) {
                'created_at' => 'date(created_at) as day, count(*) as total',
                'occurred_at' => 'date(occurred_at) as day, count(*) as total',
            })->groupBy('day')->pluck('total', 'day');

        return self::fill($counts, $days);
    }

    /**
     * @param  Collection<string, int|string>  $counts  totals keyed by day (Y-m-d)
     * @return list<array{date: string, value: int}>
     */
    public static function fill(Collection $counts, int $days = 14): array
    {
        $from = now()->subDays($days - 1)->startOfDay();

        return array_map(function (int $offset) use ($from, $counts) {
            $day = $from->copy()->addDays($offset)->toDateString();

            return ['date' => $day, 'value' => (int) ($counts[$day] ?? 0)];
        }, range(0, $days - 1));
    }
}
