{{-- The delete control on an edit screen, sitting in the card's own button row
     beside Simpan perubahan. It was a red text link under the card until
     2026-08-29, which read as a footnote rather than as one of the two things
     this screen can do.

     It submits the detached form drawn by partials.delete-form, by id — see
     that file for why the two halves are apart.

     ml-auto, so it sits at the far end of the row rather than next to Save: the
     two are not a pair, and a permanent delete one pixel from the button
     everybody clicks is a trap. The confirm() on the form is still the guard;
     this is only about not inviting the mistake.

     Outlined rather than filled, for the same reason — red enough to be read as
     destructive, quiet enough not to compete with the primary action. It fills
     on hover, which is when the intent is already there.

     Expects: $form (the detached form's id), $label. --}}
<button type="submit" form="{{ $form }}"
        class="ml-auto rounded-md border border-act-delete-soft bg-white px-4 py-2 text-sm font-medium text-act-delete transition hover:border-act-delete hover:bg-act-delete hover:text-white">{{ $label }}</button>
