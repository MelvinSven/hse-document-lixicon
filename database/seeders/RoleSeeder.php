<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * The nine departments from PRs/user-roles.md, plus Admin.
     *
     * Four codes in that document do not match the catalogue and are corrected
     * here: IMM 01 -> IMM-01, SOP-COM-01 -> SOP-COMC-01 (the only commercial
     * SOP), SOP-COMM -> SOP-COMM-01, SOP-ABMS-3 -> SOP-ABMS-03.
     *
     * SOP-DOC-01, SOP-MRO-01, SOP-NCR-01 and SOP-IA-01 appear in no department's
     * list and stay admin-only. Admin can hand them out in the role editor.
     *
     * Finance and HSE overlapping on the ABMS codes is intentional.
     *
     * Two flags, split on 2026-08-24. has_full_access reaches every SOP and
     * writes it; is_admin adds account management, the grant matrix and the
     * activity log. HRD holds the first only. Admin holds both — is_admin
     * implies full access in User::hasFullAccess(), so the flag is set here for
     * the role list, not because anything depends on it.
     */
    private const ROLES = [
        ['name' => 'Admin', 'slug' => 'admin', 'is_admin' => true, 'has_full_access' => true, 'codes' => []],
        ['name' => 'Management', 'slug' => 'management', 'is_admin' => false, 'codes' => [
            'IMM-01', 'SOP-MR-01', 'SOP-MOC-01',
        ]],
        ['name' => 'Commercial', 'slug' => 'commercial', 'is_admin' => false, 'codes' => [
            'SOP-COMC-01',
        ]],
        ['name' => 'Finance', 'slug' => 'finance', 'is_admin' => false, 'codes' => [
            'SOP-ABMS-01', 'SOP-ABMS-02', 'SOP-ABMS-03', 'SOP-ABMS-04',
        ]],
        ['name' => 'Purchasing', 'slug' => 'purchasing', 'is_admin' => false, 'codes' => [
            'SOP-PRC-01',
        ]],
        // Full access without administration: HRD reads and writes the whole
        // master list, but does not manage accounts or read the activity log.
        // The grants below are moot while that flag is set, and are kept as the
        // fallback if it is ever cleared.
        ['name' => 'HRD', 'slug' => 'hrd', 'is_admin' => false, 'has_full_access' => true, 'codes' => [
            'SOP-HRD-01', 'SOP-HRD-02', 'SOP-HRD-03',
        ]],
        ['name' => 'HSE', 'slug' => 'hse', 'is_admin' => false, 'codes' => [
            'SOP-HSE-01', 'SOP-HSE-02', 'SOP-HSE-03', 'SOP-HSE-04',
            'SOP-COMM-01', 'SOP-ABMS-01', 'SOP-ABMS-02', 'SOP-ABMS-03',
        ]],
        ['name' => 'Project', 'slug' => 'project', 'is_admin' => false, 'codes' => [
            'SOP-PRO-01', 'SOP-ENG-01',
        ]],
        ['name' => 'Facility', 'slug' => 'facility', 'is_admin' => false, 'codes' => [
            'SOP-MTN-01', 'SOP-STR-01',
        ]],
    ];

    /**
     * The roles themselves are kept current on every run. Their grants are not:
     * once a role has any, the Admin owns that list, and resetting it to this
     * file would quietly undo whatever they configured in the role editor. Same
     * reasoning as the guard in PrototypeSeeder.
     */
    public function run(): void
    {
        foreach (self::ROLES as $entry) {
            $role = Role::updateOrCreate(
                ['slug' => $entry['slug']],
                [
                    'name' => $entry['name'],
                    'is_admin' => $entry['is_admin'],
                    'has_full_access' => $entry['has_full_access'] ?? false,
                ]
            );

            if ($entry['codes'] === [] || $role->sopAccess()->exists()) {
                continue;
            }

            foreach ($entry['codes'] as $code) {
                $role->sopAccess()->create(['sop_code' => $code]);
            }
        }
    }
}
