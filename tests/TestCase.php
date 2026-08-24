<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * An account that administers the system: universal document access plus
     * accounts, the grant matrix and the activity log.
     *
     * updateOrCreate on the role, not a plain factory call: the
     * add_role_id_to_users_table migration already inserts an Admin role on the
     * 'admin' slug so the pre-existing shared account is not locked out, and a
     * second one would violate the unique index.
     */
    protected function admin(): User
    {
        $role = Role::updateOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Admin', 'is_admin' => true, 'has_full_access' => true]
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    /**
     * An account that reaches and writes every document but administers
     * nothing — the HRD shape, split out on 2026-08-24.
     */
    protected function fullAccessMember(string $slug = 'hrd'): User
    {
        $role = Role::updateOrCreate(
            ['slug' => $slug],
            ['name' => strtoupper($slug), 'is_admin' => false, 'has_full_access' => true]
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    /**
     * An account in a department role, granted the given SOP codes.
     *
     * @param  array<int, string>  $sopCodes
     */
    protected function member(array $sopCodes = [], string $slug = 'department'): User
    {
        $role = Role::updateOrCreate(
            ['slug' => $slug],
            ['name' => ucfirst($slug), 'is_admin' => false, 'has_full_access' => false]
        );

        foreach ($sopCodes as $code) {
            $role->sopAccess()->firstOrCreate(['sop_code' => $code]);
        }

        return User::factory()->create(['role_id' => $role->id]);
    }
}
