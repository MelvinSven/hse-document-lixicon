<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Toolbox Meeting Reports. Filled in on screen rather than scanned, so the
 * report is data: materi and the manpower groups are JSON on the row because
 * they are only ever read and written whole, with the report they belong to.
 *
 * Access is its own checkbox on the role (can_tbm), not an SOP grant
 * (2026-11-18).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->boolean('can_tbm')->default(false)->after('has_full_access');
        });

        Schema::create('tbms', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_dokumen');
            $table->string('nomor_tbm');
            $table->string('proyek')->index();
            $table->date('tanggal')->index();
            $table->string('lokasi');
            $table->string('cuaca');
            $table->json('materi');
            $table->json('manpower');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tbm_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tbm_id')->constrained()->cascadeOnDelete();
            $table->string('kategori');
            $table->string('original_name');
            $table->string('file_path');
            $table->string('thumbnail_path')->nullable();
            $table->unsignedBigInteger('file_size');
            $table->string('mime_type');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbm_photos');
        Schema::dropIfExists('tbms');
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('can_tbm');
        });
    }
};
