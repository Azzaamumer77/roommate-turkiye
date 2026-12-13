<?php

namespace Database\Factories;

use App\Domains\Property\Models\Bed;
use App\Domains\Property\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Bed> */
class BedFactory extends Factory
{
    protected $model = Bed::class;

    public function definition(): array
    {
        return ['room_id' => Room::factory(), 'label' => 'Bed '.fake()->unique()->numberBetween(1, 100000)];
    }
}
