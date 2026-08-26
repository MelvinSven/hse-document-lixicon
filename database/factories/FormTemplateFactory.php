<?php

namespace Database\Factories;

use App\Models\Form;
use App\Models\FormTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FormTemplate> */
class FormTemplateFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->lexify('blank-????').'.docx';

        return [
            'form_id' => Form::factory(),
            'revision' => 'Rev.0',
            'file_path' => 'templates/1/'.$name,
            'original_filename' => $name,
            'file_size' => 2048,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];
    }
}
