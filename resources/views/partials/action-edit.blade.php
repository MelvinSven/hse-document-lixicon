{{-- Icon-only edit action for a table row. Expects: $url, $label (used as tooltip
     and accessible name — an icon alone tells a screen reader nothing). --}}
<a href="{{ $url }}" title="{{ $label }}" aria-label="{{ $label }}"
   class="inline-flex h-7 w-7 items-center justify-center rounded border border-act-edit-soft bg-white text-act-edit transition hover:border-act-edit hover:bg-act-edit hover:text-white">
    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round"
              d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 14.25v4.125A2.625 2.625 0 0116.875 21H5.625A2.625 2.625 0 013 18.375V7.125A2.625 2.625 0 015.625 4.5H9.75"/>
    </svg>
</a>
