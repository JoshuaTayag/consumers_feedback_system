<?php

namespace Database\Factories\DataManagement;

use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\Municipality;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barangay>
 */
class BarangayFactory extends Factory
{
    protected $model = Barangay::class;

    public function definition(): array
    {
        return [
            'barangay_name' => fake()->unique()->streetName(),
            'municipality_id' => Municipality::factory(),
        ];
    }
}
