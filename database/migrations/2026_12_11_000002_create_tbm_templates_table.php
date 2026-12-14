<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saved TBM report templates, one set per project (2026-12-11): the header,
 * materi and manpower an HSE officer re-enters at every meeting on the same
 * site. `data` holds those Tbm attributes whole; a template goes with its
 * project, and a name saved twice in one project replaces the first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbm_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('data');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['project_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbm_templates');
    }
};
