<?php

use App\Domains\Occupancy\AggregateSuppressor;

$publish = fn (?int $total, array $universities = [], array $nationalities = [], array $languages = []) => (new AggregateSuppressor(3))
    ->publish($total, $universities, $nationalities, $languages);

it('never shows a group smaller than three', function () use ($publish) {
    $result = $publish(10, [1 => 4, 2 => 2, 3 => 1], [7 => 2], [9 => 1]);

    expect($result['universities'])->toBe([1 => 4])
        ->and($result['nationalities'])->toBe([])
        ->and($result['languages'])->toBe([]);
});

it('withholds the total when subtraction would reveal a small group', function () use ($publish) {
    // 8 residents, 7 of them in shown universities: one person could be singled out.
    expect($publish(8, [1 => 4, 2 => 3])['total'])->toBeNull()
        ->and($publish(8, [], [1 => 6])['total'])->toBeNull()
        ->and($publish(8, [], [], [1 => 7])['total'])->toBeNull();
});

it('shows the total when every difference is nothing or at least three', function () use ($publish) {
    expect($publish(7, [1 => 4, 2 => 3])['total'])->toBe(7)
        ->and($publish(10, [1 => 4, 2 => 3])['total'])->toBe(10)
        ->and($publish(8, [1 => 2, 2 => 2])['total'])->toBe(8);
});

it('does not show a household of one or two', function () use ($publish) {
    expect($publish(2)['total'])->toBeNull()
        ->and($publish(null, [1 => 3])['total'])->toBeNull()
        ->and($publish(3)['total'])->toBe(3);
});
