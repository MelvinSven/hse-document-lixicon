<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PhotoAlbumFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3), 'activity_date' => fake()->date(),
            'proyek' => null, 'description' => null, 'uploaded_by' => User::factory(),
        ];
    }
}
