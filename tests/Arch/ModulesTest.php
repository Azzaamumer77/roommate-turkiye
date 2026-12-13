<?php

arch('domain modules do not depend on the delivery layer')
    ->expect('App\Domains')
    ->not->toUse(['App\Http', 'Inertia\Inertia']);

arch('only the delivery layer touches preview data')
    ->expect('App\Domains\Preview')
    ->toOnlyBeUsedIn(['App\Http', 'App\Domains\Preview']);

arch('no debugging calls')->expect(['dd', 'dump', 'ray'])->not->toBeUsed();
