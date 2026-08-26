<?php

namespace Database\Factories;

use App\Models\Form;
use App\Models\Sop;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Form> */
class FormFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sop_id' => Sop::factory(),
            'form_code' => 'F-'.strtoupper(fake()->unique()->lexify('???')).'-01.01',
            'form_name' => fake()->sentence(2),
            'current_revision' => 'Rev.0',
        ];
    }
}
