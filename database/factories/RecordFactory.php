<?php

namespace Database\Factories;

use App\Models\Form;
use App\Models\Record;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * The file columns are filled with a plausible path, not a real file. Tests that
 * actually stream bytes fake the disk and put one there themselves.
 *
 * @extends Factory<Record>
 */
class RecordFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->lexify('scan-????').'.pdf';

        return [
            'form_id' => Form::factory(),
            'title' => fake()->sentence(3),
            'record_date' => '2026-01-15',
            'template_revision' => 'Rev.0',
            'proyek' => 'Proyek Alpha',
            'file_path' => 'records/1/'.$name,
            'original_filename' => $name,
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
        ];
    }
}
