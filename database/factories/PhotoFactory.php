<?php

namespace Database\Factories;

use App\Models\PhotoAlbum;
use Illuminate\Database\Eloquent\Factories\Factory;

class PhotoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'photo_album_id' => PhotoAlbum::factory(), 'upload_key' => fake()->uuid(),
            'original_name' => 'dokumentasi.jpg', 'file_path' => 'photos/'.fake()->uuid().'.jpg',
            'thumbnail_path' => null, 'file_size' => 1000, 'mime_type' => 'image/jpeg',
        ];
    }
}
