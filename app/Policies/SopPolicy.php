<?php

namespace App\Policies;

use App\Models\Sop;
use App\Models\User;

/**
 * Reading an SOP asks whether this user's role was granted its code. Writing one
 * does not ask anything: the master list is the controlled document register,
 * and only a role with full access changes what is on it.
 *
 * Those roles never reach any of these methods — the Gate::before in
 * AppServiceProvider short-circuits them — so a flat false here means
 * "everyone without full access".
 *
 * ⚠ If SOP writing is ever re-opened to *granted* department roles, two things
 * have to come back with it, both removed from SopController when this closed.
 * Neither applies to a full-access role, which already reaches every code and so
 * has nothing to escalate into:
 *
 *   - the auto-grant on create, without which a role files an SOP it cannot
 *     then see; and
 *   - the code-namespace guard, without which a role files "SOP-HSE-01 / Rev.9",
 *     collects the auto-grant on the code, and walks into every real HSE
 *     revision, form and record. Grants cover a whole code family.
 *
 * See SPEC.md §11.
 */
class SopPolicy
{
    /** The master list itself is open; its rows are filtered by Sop::visibleTo. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Sop $sop): bool
    {
        return $user->canAccessSopCode($sop->sop_code);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Sop $sop): bool
    {
        return false;
    }

    public function delete(User $user, Sop $sop): bool
    {
        return false;
    }
}
