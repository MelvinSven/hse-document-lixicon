<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The SOP document itself — the signed procedure PDF the master list has
     * always named but never held. Forms hung off an SOP row that pointed at a
     * document living somewhere else entirely; this is where it lives now.
     *
     * Shaped like form_templates one level up: every upload is kept, and the
     * newest is the one offered for download. Re-uploading corrects the file on
     * file, it does not reissue the procedure — a new SOP revision is a new
     * `sops` row, which is what (sop_code, current_revision) is unique for.
     */
    public function up(): void
    {
        Schema::create('sop_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sop_id')->constrained()->cascadeOnDelete();
            // The SOP's revision at the moment of upload. Copied, not derived:
            // the row it was copied from can be renamed afterwards, and what
            // this document was filed against should not move with it.
            $table->string('revision');
            $table->string('file_path');
            $table->string('original_filename');
            $table->unsignedBigInteger('file_size');
            $table->string('mime_type', 150);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['sop_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sop_documents');
    }
};
