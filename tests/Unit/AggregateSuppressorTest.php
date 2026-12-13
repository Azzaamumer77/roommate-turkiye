<?php

use App\Domains\Occupancy\AggregateSuppressor;

$suppressor = fn () => new AggregateSuppressor(3, 2);

it('hides a breakdown with too few consenting residents', function () use ($suppressor) {
    expect($suppressor()->distribution(['koc', 'koc']))->toBeNull();
});

it('never names a group of one', function () use ($suppressor) {
    $result = $suppressor()->distribution(['koc', 'koc', 'ege', 'ytu']);

    expect($result['groups'])->toBe([['key' => 'koc', 'count' => 2]])
        ->and($result['other'])->toBe(2);
});

it('hides everything when one person could be found by subtraction', function () use ($suppressor) {
    expect($suppressor()->distribution(['koc', 'koc', 'koc', 'ege']))->toBeNull();
});

it('hides the gender split when one side is a single person', function () use ($suppressor) {
    expect($suppressor()->genderSplit(1, 4))->toBeNull()
        ->and($suppressor()->genderSplit(0, 4))->toBe(['male' => 0, 'female' => 4])
        ->and($suppressor()->genderSplit(2, 2))->toBe(['male' => 2, 'female' => 2]);
});
