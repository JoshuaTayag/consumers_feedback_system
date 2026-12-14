<?php

namespace Database\Factories\DataManagement;

use App\Models\DataManagement\District;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<District>
 */
class DistrictFactory extends Factory
{
    protected $model = District::class;

    public function definition(): array
    {
        return [
            'province_id' => 1,
            'district_name' => 'District '.fake()->unique()->numberBetween(1, 9999),
        ];
    }
}
