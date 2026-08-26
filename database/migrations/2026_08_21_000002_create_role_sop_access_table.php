<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per SOP code a role may reach.
     *
     * Keyed on sop_code, not sop_id: sops is unique on (sop_code,
     * current_revision), so reissuing an SOP creates a new row. A foreign key
     * to that row would silently drop the grant the day the document is
     * revised. The code names a document family, and access travels with it.
     *
     * The cost is no referential integrity — SopController cascades the code
     * itself when an SOP is renamed.
     */
    public function up(): void
    {
        Schema::create('role_sop_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->string('sop_code')->index();
            $table->timestamps();

            $table->unique(['role_id', 'sop_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_sop_access');
    }
};
