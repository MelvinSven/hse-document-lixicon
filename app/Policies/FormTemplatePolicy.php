<?php

namespace App\Policies;

use App\Models\Form;
use App\Models\FormTemplate;
use App\Models\User;

/** Blanks follow their form, which follows its SOP. */
class FormTemplatePolicy
{
    public function view(User $user, FormTemplate $template): bool
    {
        return $user->canAccessSopCode($template->form?->sop?->sop_code);
    }

    public function create(User $user, Form $form): bool
    {
        return $user->canAccessSopCode($form->sop?->sop_code);
    }

    public function delete(User $user, FormTemplate $template): bool
    {
        return $user->canAccessSopCode($template->form?->sop?->sop_code);
    }
}
