{{-- Labelled download action for a table row: icon plus the word, so the
     control names itself rather than relying on the arrow. Expects: $url, $label. --}}
<a href="{{ $url }}" title="{{ $label }}" aria-label="{{ $label }}"
   class="inline-flex h-7 items-center gap-1.5 rounded border border-act-download-soft bg-white px-2 text-xs font-medium text-act-download transition hover:border-act-download hover:bg-act-download hover:text-white">
    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round"
              d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
    </svg>
    Unduh
</a>
