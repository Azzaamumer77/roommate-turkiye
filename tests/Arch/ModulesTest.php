<?php

arch('domain modules do not depend on the delivery layer')
    ->expect('App\Domains')
    ->not->toUse(['App\Http', 'Inertia\Inertia']);

arch('no debugging calls')->expect(['dd', 'dump', 'ray'])->not->toBeUsed();
