<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PhotoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'photo_album_id' => null, 'upload_key' => fake()->uuid(),
            'title' => fake()->sentence(3), 'activity_date' => fake()->date(),
            'proyek' => null, 'description' => null,
            'original_name' => 'dokumentasi.jpg', 'file_path' => 'photos/'.fake()->uuid().'.jpg',
            'thumbnail_path' => null, 'file_size' => 1000, 'mime_type' => 'image/jpeg',
        ];
    }
}
