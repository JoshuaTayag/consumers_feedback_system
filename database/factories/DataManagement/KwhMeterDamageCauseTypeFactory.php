<?php

namespace Database\Factories\DataManagement;

use App\Models\DataManagement\KwhMeterDamageCauseType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KwhMeterDamageCauseType>
 */
class KwhMeterDamageCauseTypeFactory extends Factory
{
    protected $model = KwhMeterDamageCauseType::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
        ];
    }
}
