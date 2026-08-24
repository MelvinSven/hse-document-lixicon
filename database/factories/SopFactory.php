<?php

namespace Database\Factories;

use App\Models\Sop;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sop> */
class SopFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sop_code' => 'SOP-'.strtoupper(fake()->unique()->lexify('???')).'-01',
            'current_revision' => 'Rev.0',
            'sop_name' => fake()->sentence(3),
        ];
    }
}
