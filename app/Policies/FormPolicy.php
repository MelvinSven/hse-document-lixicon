<?php

namespace App\Policies;

use App\Models\Form;
use App\Models\Sop;
use App\Models\User;

/** A form is reachable exactly when its parent SOP is. */
class FormPolicy
{
    public function view(User $user, Form $form): bool
    {
        return $user->canAccessSopCode($form->sop?->sop_code);
    }

    public function create(User $user, Sop $sop): bool
    {
        return $user->canAccessSopCode($sop->sop_code);
    }

    public function update(User $user, Form $form): bool
    {
        return $user->canAccessSopCode($form->sop?->sop_code);
    }

    public function delete(User $user, Form $form): bool
    {
        return $user->canAccessSopCode($form->sop?->sop_code);
    }
}
