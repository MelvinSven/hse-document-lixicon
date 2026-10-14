{{-- Icon-only delete action for a table row. Expects: $action, $confirm, $label.
     Same POST + _method + confirm() pattern as the delete panels on the edit
     screens; the destroy controllers guard non-empty SOPs and forms themselves
     and return withErrors, which partials.flash renders. --}}
<form method="POST" action="{{ $action }}" class="inline"
      onsubmit="return confirm('{{ $confirm }}');">
    @csrf
    @method('DELETE')
    <button type="submit" title="{{ $label }}" aria-label="{{ $label }}"
            class="inline-flex h-7 w-7 items-center justify-center rounded border border-act-delete-soft bg-white text-act-delete transition hover:border-act-delete hover:bg-act-delete hover:text-white">
        @include('partials.icon', ['name' => 'delete', 'class' => 'h-4 w-4'])
    </button>
</form>
