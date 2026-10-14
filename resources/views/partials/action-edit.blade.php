{{-- Icon-only edit action for a table row. Expects: $url, $label (used as tooltip
     and accessible name — an icon alone tells a screen reader nothing). --}}
<a href="{{ $url }}" title="{{ $label }}" aria-label="{{ $label }}"
   class="inline-flex h-7 w-7 items-center justify-center rounded border border-act-edit-soft bg-white text-act-edit transition hover:border-act-edit hover:bg-act-edit hover:text-white">
    @include('partials.icon', ['name' => 'edit', 'class' => 'h-4 w-4'])
</a>
