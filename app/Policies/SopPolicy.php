<?php

namespace App\Policies;

use App\Models\Sop;
use App\Models\User;

/**
 * Reading an SOP asks whether this user's role was granted its code.
 *
 * Adding one asks only that the user has a role at all. Editing and deleting
 * ask nothing: the master list is the controlled document register, and once a
 * document is on it, only a role with full access changes what it says.
 *
 * Those roles never reach any of these methods — the Gate::before in
 * AppServiceProvider short-circuits them — so a flat false below means
 * "everyone without full access".
 *
 * ⚠ create() being open is what makes two guards in SopController load-bearing.
 * Neither matters to a full-access role, which already reaches every code and so
 * has nothing to escalate into; both are the whole defence for a department:
 *
 *   - SopController::grantCreator, without which a role files an SOP it cannot
 *     then see; and
 *   - SopController::unclaimedCode, without which a role files
 *     "SOP-HSE-01 / Rev.9", collects that auto-grant on the code, and walks into
 *     every real HSE revision, form and record. Grants cover a whole code family.
 *
 * Re-opening update() would need the second guard to hold on rename as well —
 * it already runs there, because both paths validate through one method.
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

    /**
     * Any department may add to the register (PRs/user-roles.md line 15,
     * re-opened 2026-08-27). *Which* codes it may use is the namespace guard's
     * question, not this one — there is no SOP here to ask about yet.
     *
     * A user with no role is denied, the same way every other check fails
     * closed on a nullable role_id.
     */
    public function create(User $user): bool
    {
        return $user->role_id !== null;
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
