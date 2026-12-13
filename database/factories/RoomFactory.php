<?php

namespace Database\Factories;

use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Room> */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        return ['property_id' => Property::factory(), 'name' => 'Room '.fake()->unique()->numberBetween(1, 100000), 'capacity' => 2];
    }
}
