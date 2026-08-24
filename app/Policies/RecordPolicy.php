<?php

namespace App\Policies;

use App\Models\Form;
use App\Models\Record;
use App\Models\User;

/**
 * The upload gate. The SOP and form comboboxes on the uploads page are already
 * filtered, but that is presentation — records.store posts a form id straight
 * from the client, so create() is what actually decides.
 */
class RecordPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Record $record): bool
    {
        return $user->canAccessSopCode($record->form?->sop?->sop_code);
    }

    public function create(User $user, Form $form): bool
    {
        return $user->canAccessSopCode($form->sop?->sop_code);
    }

    public function update(User $user, Record $record): bool
    {
        return $user->canAccessSopCode($record->form?->sop?->sop_code);
    }

    public function delete(User $user, Record $record): bool
    {
        return $user->canAccessSopCode($record->form?->sop?->sop_code);
    }
}
