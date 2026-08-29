<?php

namespace Database\Factories;

use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Video> */
class VideoFactory extends Factory
{
    public function definition(): array
    {
        // Eleven characters of the id alphabet, which is what every parse in
        // the application is looking for.
        $id = fake()->unique()->regexify('[A-Za-z0-9_-]{11}');

        return [
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'video_date' => fake()->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
            'proyek' => fake()->company(),
            'youtube_url' => 'https://www.youtube.com/watch?v='.$id,
            'youtube_id' => $id,
        ];
    }
}
