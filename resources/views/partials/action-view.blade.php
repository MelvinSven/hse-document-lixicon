{{-- Labelled view action for a table row: icon plus the word, matching the
     download control beside it. Expects: $url, $label, and optionally $blank.

     $blank opens the target in a new tab, which is right for a PDF read inline
     — the archive page stays where it was — and wrong for a link to another
     page of this application, which should replace the current one. Default is
     same-tab, so a caller has to ask for the new window on purpose.

     Optional $click is an Alpine expression for an inline viewer. The href
     still supplies a normal read when JavaScript is unavailable. --}}
<a href="{{ $url }}" title="{{ $label }}" aria-label="{{ $label }}"
   @if ($blank ?? false) target="_blank" rel="noopener" @endif
   @isset($click) x-on:click.prevent="{{ $click }}" @endisset
   class="inline-flex h-7 items-center gap-1.5 rounded border border-act-view-soft bg-white px-2 text-xs font-medium text-act-view transition hover:border-act-view hover:bg-act-view hover:text-white">
    @include('partials.icon', ['name' => 'eye', 'class' => 'h-4 w-4'])
    Lihat
</a>
