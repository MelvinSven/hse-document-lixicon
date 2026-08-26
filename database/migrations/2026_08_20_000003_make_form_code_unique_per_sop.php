<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Follows the SOP change: an SOP reissued at a new revision brings its
     * forms with it, under the same codes. A form code therefore identifies a
     * form within its SOP, not across the whole archive.
     */
    public function up(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->dropUnique(['form_code']);
            $table->unique(['sop_id', 'form_code']);
        });
    }

    /**
     * Reversible only while no form code appears under two SOPs.
     */
    public function down(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->dropUnique(['sop_id', 'form_code']);
            $table->unique('form_code');
        });
    }
};
