<?php

namespace Database\Factories;

use App\Domains\Property\Models\Property;
use App\Domains\Reference\Models\District;
use App\Domains\Reference\Models\PropertyType;
use App\Domains\Reference\Models\Province;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Property> */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    public function definition(): array
    {
        // Creates its own small location tree when no reference data is loaded.
        $district = fn () => District::query()->first() ?? District::create([
            'code' => (string) Str::ulid(),
            'name' => 'Kadıköy',
            'province_id' => (Province::query()->first() ?? Province::create(['code' => '34', 'name' => 'İstanbul']))->id,
        ]);

        return [
            'owner_id' => User::factory(),
            'property_type_id' => fn () => (PropertyType::query()->first() ?? PropertyType::create(['code' => 'apartment']))->id,
            'title' => fake()->sentence(3),
            'district_id' => fn () => $district()->id,
            'province_id' => fn (array $a) => District::query()->whereKey($a['district_id'])->valueOrFail('province_id'),
            'total_rooms' => 3,
            'bedrooms' => 2,
            'bathrooms' => 1,
        ];
    }
}
