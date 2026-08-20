<?php

use App\Models\Sop;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SOP codes were entered with the revision welded on (SOP-HRD-01/Rev.1),
     * the way forms once were. Split them so an SOP behaves like a form: a
     * stable code, and a revision that moves.
     */
    public function up(): void
    {
        Schema::table('sops', function (Blueprint $table) {
            $table->string('current_revision')->default('Rev.0')->after('sop_code');
        });

        foreach (Sop::all() as $sop) {
            if (preg_match('#^(.*)/(Rev\.[0-9]+)$#i', $sop->sop_code, $match)) {
                $sop->update([
                    'sop_code' => $match[1],
                    'current_revision' => $match[2],
                ]);
            }
        }
    }

    /**
     * Lossy by necessity: nothing records which codes carried a suffix before
     * the split. Every code gets one welded back on, so IMM-01 and SOP-ABMS-04
     * — which never had one — come back as IMM-01/Rev.0. The alternative,
     * skipping Rev.0 rows, strips the suffix from the thirteen SOPs that
     * genuinely end in /Rev.0, which is the larger lie.
     */
    public function down(): void
    {
        foreach (Sop::all() as $sop) {
            $sop->update(['sop_code' => $sop->sop_code.'/'.$sop->current_revision]);
        }

        Schema::table('sops', function (Blueprint $table) {
            $table->dropColumn('current_revision');
        });
    }
};
