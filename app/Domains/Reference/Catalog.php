<?php

namespace App\Domains\Reference;

use App\Domains\Reference\Models\ListingType;
use App\Domains\Reference\Models\Province;
use App\Domains\Reference\Models\University;

/** The option lists shared by the public and publisher screens. */
final class Catalog
{
    public function __construct(private readonly Options $options) {}

    /** @return list<array{id: int, name: string}> */
    public function provinces(): array
    {
        return $this->options->of(Province::query()->active());
    }

    /** @return list<array{id: int, name: string}> */
    public function universities(): array
    {
        return $this->options->of(University::query()->active());
    }

    /** @return list<string> listing type codes in display order */
    public function categories(): array
    {
        return array_values(ListingType::query()->active()->orderBy('position')->pluck('code')->all());
    }
}
