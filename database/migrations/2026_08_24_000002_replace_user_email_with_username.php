<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Accounts are departmental, not personal — nobody signs in as themselves,
     * they sign in as Finance. An address was never the identifier anyone typed
     * from memory, so the column becomes a username and the address goes.
     *
     * The backfill takes the local part of the existing address, which is what
     * these accounts were always called (finance@… signs in as "finance"), so
     * nobody is locked out by this running. Done in PHP rather than
     * SUBSTRING_INDEX so the same path runs on MySQL and on the SQLite the
     * tests use. Each phase is its own Schema::table call: SQLite rebuilds the
     * table for a change(), and a drop queued behind it in the same closure is
     * where that gets fragile.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->after('name');
        });

        $taken = [];

        foreach (DB::table('users')->select('id', 'email')->orderBy('id')->get() as $user) {
            $username = Str::lower(Str::before((string) $user->email, '@')) ?: 'user';

            // Two departments could in principle share a local part across
            // domains. Suffixing with the id keeps the unique index below
            // satisfiable without dropping anyone.
            if (in_array($username, $taken, true)) {
                $username .= '-'.$user->id;
            }

            $taken[] = $username;

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable(false)->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });

        // Explicitly, and before the column goes: SQLite refuses to drop a
        // column an index still points at, where MySQL would tidy up for it.
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email', 'email_verified_at']);
        });
    }

    /**
     * Best effort. The addresses themselves are gone; what comes back is the
     * column and a placeholder built from the username, enough for the schema
     * to load and not a claim that the old data survived.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->after('name');
            $table->timestamp('email_verified_at')->nullable()->after('email');
        });

        foreach (DB::table('users')->select('id', 'username')->get() as $user) {
            DB::table('users')->where('id', $user->id)->update([
                'email' => $user->username.'@example.invalid',
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
