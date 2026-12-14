<?php

namespace Database\Factories\DataManagement;

use App\Models\DataManagement\Structure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Structure>
 */
class StructureFactory extends Factory
{
    protected $model = Structure::class;

    public function definition(): array
    {
        return [
            'structure_code' => 'STR-'.fake()->unique()->numberBetween(1, 99999),
            'remarks' => null,
            'status' => Structure::STATUS_ACTIVE,
        ];
    }
}
