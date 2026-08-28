<?php

namespace App\Policies;

use App\Models\Form;
use App\Models\FormTemplate;
use App\Models\User;

/**
 * Blanks follow their form, which follows its SOP — for reading and for
 * deleting. Issuing one does not: a blank is the controlled document a whole
 * department prints from, and only a full-access role puts a new one on file
 * (2026-08-27, PRs/revision-2.md).
 *
 * Those roles never reach create() — the Gate::before in AppServiceProvider
 * short-circuits them — so the flat false there means "everyone without full
 * access", the same shape SopPolicy::update carries.
 *
 * delete() is deliberately left where it was, because the brief moved uploading
 * and nothing else. It is worth knowing that this leaves a department able to
 * delete a blank it can no longer replace.
 */
class FormTemplatePolicy
{
    public function view(User $user, FormTemplate $template): bool
    {
        return $user->canAccessSopCode($template->form?->sop?->sop_code);
    }

    public function create(User $user, Form $form): bool
    {
        return false;
    }

    public function delete(User $user, FormTemplate $template): bool
    {
        return $user->canAccessSopCode($template->form?->sop?->sop_code);
    }
}
