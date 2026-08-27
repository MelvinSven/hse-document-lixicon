<?php

namespace App\Policies;

use App\Models\Sop;
use App\Models\SopDocument;
use App\Models\User;

/**
 * The SOP document follows its SOP for reading: a department that was granted
 * the code downloads the procedure it works to, on the master list and on the
 * SOP's own page. That is the whole point of putting it here — the register
 * used to name a document it could not hand you.
 *
 * Putting one on file, and taking it off again, is full access only. The
 * procedure is the controlled document every form beneath it derives from, so
 * it follows the register's own shape rather than the blank's: create() and
 * delete() are both a flat false, and the Gate::before bypass in
 * AppServiceProvider is what lets Admin and HRD through. Those roles never
 * reach either method.
 *
 * delete() deliberately does *not* copy FormTemplatePolicy::delete, which still
 * follows the SOP and so leaves a department able to delete a blank it cannot
 * replace (SPEC.md §11). Whoever may file this document is who may unfile it.
 */
class SopDocumentPolicy
{
    public function view(User $user, SopDocument $document): bool
    {
        return $user->canAccessSopCode($document->sop?->sop_code);
    }

    public function create(User $user, Sop $sop): bool
    {
        return false;
    }

    public function delete(User $user, SopDocument $document): bool
    {
        return false;
    }
}
