{{-- Labelled view action for a table row: icon plus the word, matching the
     download control beside it. Expects: $url, $label, and optionally $blank.

     $blank opens the target in a new tab, which is right for a PDF read inline
     — the archive page stays where it was — and wrong for a link to another
     page of this application, which should replace the current one. Default is
     same-tab, so a caller has to ask for the new window on purpose. --}}
<a href="{{ $url }}" title="{{ $label }}" aria-label="{{ $label }}"
   @if ($blank ?? false) target="_blank" rel="noopener" @endif
   class="inline-flex h-7 items-center gap-1.5 rounded border border-act-view-soft bg-white px-2 text-xs font-medium text-act-view transition hover:border-act-view hover:bg-act-view hover:text-white">
    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round"
              d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z"/>
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
    </svg>
    Lihat
</a>
