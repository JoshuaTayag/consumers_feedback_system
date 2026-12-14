<?php

namespace Database\Factories\DataManagement;

use App\Models\DataManagement\Area;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Area>
 */
class AreaFactory extends Factory
{
    protected $model = Area::class;

    public function definition(): array
    {
        return [
            'name' => 'AREA '.fake()->unique()->numberBetween(1, 9999),
        ];
    }
}
