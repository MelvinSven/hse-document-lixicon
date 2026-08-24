<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Follows the SOP rule one level down. A form reissued at a new revision is
     * a separate controlled document, and the master list has to show both
     * while the old one is still in force — a record filed last year was
     * completed on the old blank and has to keep pointing at it.
     *
     * Uniqueness therefore belongs on the triple: one row per code per revision
     * within an SOP.
     */
    /**
     * Widened before the old index is dropped, not after. MySQL leans on
     * (sop_id, form_code) to satisfy the sop_id foreign key — it is the
     * leftmost prefix — and refuses to drop it while nothing else covers that
     * column. The wider index has the same leftmost prefix, so creating it
     * first hands the constraint somewhere to land.
     */
    public function up(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->unique(['sop_id', 'form_code', 'current_revision']);
        });

        Schema::table('forms', function (Blueprint $table) {
            $table->dropUnique(['sop_id', 'form_code']);
        });
    }

    /**
     * Reversible only while no form code is listed twice under one SOP. If two
     * revisions of one form exist, restoring the narrower index would fail —
     * retire one of them first.
     */
    public function down(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->unique(['sop_id', 'form_code']);
        });

        Schema::table('forms', function (Blueprint $table) {
            $table->dropUnique(['sop_id', 'form_code', 'current_revision']);
        });
    }
};
