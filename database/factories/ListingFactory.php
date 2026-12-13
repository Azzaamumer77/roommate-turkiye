<?php

namespace Database\Factories;

use App\Domains\Listing\Models\Listing;
use App\Domains\Property\Models\Property;
use App\Domains\Reference\Models\ListingType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Listing> */
class ListingFactory extends Factory
{
    protected $model = Listing::class;

    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'publisher_id' => fn (array $a) => Property::query()->whereKey($a['property_id'])->valueOrFail('owner_id'),
            'listing_type_id' => fn () => (ListingType::query()->first() ?? ListingType::create(['code' => 'private_room']))->id,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'rent' => 10000,
            'available_from' => now()->addWeek()->toDateString(),
        ];
    }
}
