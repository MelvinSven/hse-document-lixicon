<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The `hr` account and the `hrd` account served the same department, so `hr` is
 * folded into `hrd`: HRD takes over the Admin role and inherits everything `hr`
 * uploaded and logged, then `hr` is deleted.
 *
 * Attribution moves with it — activity rows that read "hr" now read "HRD". The
 * alternative was `nullOnDelete` firing and losing the attribution outright.
 *
 * Written in PHP rather than SQL so it runs the same on MySQL and on the SQLite
 * used by the test suite, and guarded throughout: on a fresh install (or the
 * in-memory test database) neither account exists and this is a no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        $hr = DB::table('users')->where('username', 'hr')->first();

        if (! $hr) {
            return;
        }

        $hrd = DB::table('users')->where('username', 'hrd')->first();

        if ($hrd) {
            DB::table('records')->where('uploaded_by', $hr->id)->update(['uploaded_by' => $hrd->id]);
            DB::table('form_templates')->where('uploaded_by', $hr->id)->update(['uploaded_by' => $hrd->id]);
            DB::table('activity_logs')->where('user_id', $hr->id)->update(['user_id' => $hrd->id]);

            DB::table('users')->where('id', $hrd->id)->update([
                'role_id' => $hr->role_id,
            ]);
        }

        DB::table('users')->where('id', $hr->id)->delete();
    }

    /**
     * Not reversible: which rows were `hr`'s before the merge is not recorded,
     * and re-creating the account would need its own password back.
     */
    public function down(): void
    {
        //
    }
};
