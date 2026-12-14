<?php

namespace Database\Factories\DataManagement;

use App\Models\DataManagement\Area;
use App\Models\DataManagement\Feeder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feeder>
 */
class FeederFactory extends Factory
{
    protected $model = Feeder::class;

    public function definition(): array
    {
        return [
            'area_id' => Area::factory(),
            'feeder_name' => (string) fake()->unique()->numberBetween(1, 9999),
            'coverage_name' => fake()->city(),
        ];
    }
}
