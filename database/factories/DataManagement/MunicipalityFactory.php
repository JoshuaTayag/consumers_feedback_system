<?php

namespace Database\Factories\DataManagement;

use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Municipality>
 */
class MunicipalityFactory extends Factory
{
    protected $model = Municipality::class;

    public function definition(): array
    {
        return [
            'municipality_name' => fake()->unique()->city(),
            'district_id' => District::factory(),
        ];
    }
}
