<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Blank templates — the Word or Excel document a user prints and fills in.
     * Every upload is kept: replacing a template files a new row rather than
     * overwriting the old one, so a record filed in 2026 can still be read
     * against the blank it was printed from.
     *
     * This reverses SPEC.md §9, which rejected template versioning.
     */
    public function up(): void
    {
        Schema::create('form_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained()->cascadeOnDelete();
            // The form's revision at the moment of upload. What makes the
            // history readable: Rev.0 blank, Rev.1 blank, and so on.
            $table->string('revision');
            $table->string('file_path');
            $table->string('original_filename');
            $table->unsignedBigInteger('file_size');
            $table->string('mime_type', 150);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['form_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_templates');
    }
};
