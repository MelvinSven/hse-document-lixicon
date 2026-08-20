<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An SOP reissued at a new revision is a separate controlled document, and
     * the master list has to show both while the old one is still in force.
     * Uniqueness therefore belongs on the pair, not on the code alone: one row
     * per code per revision.
     */
    public function up(): void
    {
        Schema::table('sops', function (Blueprint $table) {
            $table->dropUnique(['sop_code']);
            $table->unique(['sop_code', 'current_revision']);
        });
    }

    /**
     * Reversible only while no code is listed twice. If two revisions of one
     * SOP exist, restoring the single-column index would fail — retire one of
     * them first.
     */
    public function down(): void
    {
        Schema::table('sops', function (Blueprint $table) {
            $table->dropUnique(['sop_code', 'current_revision']);
            $table->unique('sop_code');
        });
    }
};
