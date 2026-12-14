<?php

namespace Database\Factories\DataManagement;

use App\Models\DataManagement\MeterType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MeterType>
 */
class MeterTypeFactory extends Factory
{
    protected $model = MeterType::class;

    public function definition(): array
    {
        return [
            'meter_brand' => fake()->randomElement(['BRAND A', 'BRAND B']),
            'meter_code' => 'MC-'.fake()->unique()->numberBetween(1, 99999),
            'meter_description' => fake()->sentence(3),
            'meter_type' => 'SINGLE PHASE',
        ];
    }
}
