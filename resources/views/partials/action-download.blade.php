{{-- Labelled download action for a table row: icon plus the word, so the
     control names itself rather than relying on the arrow. Expects: $url, $label. --}}
<a href="{{ $url }}" title="{{ $label }}" aria-label="{{ $label }}"
   class="inline-flex h-7 items-center gap-1.5 rounded border border-act-download-soft bg-white px-2 text-xs font-medium text-act-download transition hover:border-act-download hover:bg-act-download hover:text-white">
    @include('partials.icon', ['name' => 'download', 'class' => 'h-4 w-4'])
    Unduh
</a>
