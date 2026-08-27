<?php

namespace Database\Factories;

use App\Models\Sop;
use App\Models\SopDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SopDocument> */
class SopDocumentFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->lexify('prosedur-????').'.pdf';

        return [
            'sop_id' => Sop::factory(),
            'revision' => 'Rev.0',
            'file_path' => 'sop-documents/1/'.$name,
            'original_filename' => $name,
            'file_size' => 2048,
            'mime_type' => 'application/pdf',
        ];
    }
}
