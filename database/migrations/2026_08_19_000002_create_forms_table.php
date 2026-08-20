<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            // Restricted, not cascaded: an SOP holding forms cannot be silently
            // destroyed along with the records filed beneath it.
            $table->foreignId('sop_id')->constrained()->restrictOnDelete();
            $table->string('form_code')->unique();
            $table->string('form_name')->index();
            $table->string('current_revision')->default('Rev.0');
            $table->unsignedSmallInteger('retention_years')->default(5);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forms');
    }
};
