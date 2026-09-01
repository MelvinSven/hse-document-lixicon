{{-- Labelled upload action for a table row or a card header.
     Expects: $action, $label, $name, $accept, $component.

     $name is the file field the controller validates ("template" for a blank,
     "document" for an SOP document); $accept filters the file dialog; and
     $component is the Alpine data that handles a drop on this button — one per
     accepted set, so the refusal message names the right types and the drop
     fills the right input when two upload forms share a page.

     A label wrapping a hidden file input: choosing a file submits immediately,
     so filing a document takes one click and one file dialog.

     The button is also its own drop target. Dropping an accepted file on it
     posts the same form, so drag and drop reaches every place this appears —
     the SOP and form tables included, where there is no room for a panel. --}}
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="relative inline"
      x-data="{{ $component }}()"
      x-on:dragover.prevent="over = true"
      x-on:dragleave.prevent="dragLeave($event)"
      x-on:drop.prevent.stop="drop($event)">
    @csrf
    <label title="{{ $label }}" aria-label="{{ $label }}"
           class="inline-flex h-7 cursor-pointer items-center gap-1.5 rounded border px-2 text-xs font-medium transition"
           {{-- The button is grey; the drag-over state is not. Grey says the
                slot is open, which is what this control means at rest, but a
                grey "drop here" highlight reads as disabled at the one moment
                the target has to answer. That state is the accent, the same
                answer the whole-card drop targets on sops/show, forms/show and
                records/index give. --}}
           :class="over
                ? 'border-accent bg-accent text-white'
                : 'border-act-upload-soft bg-white text-act-upload hover:border-act-upload hover:bg-act-upload hover:text-white'">
        <input type="file" name="{{ $name }}" class="sr-only" required
               accept="{{ $accept }}"
               onchange="this.form.submit()">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M7.5 7.5L12 3m0 0l4.5 4.5M12 3v13.5"/>
        </svg>
        Unggah
    </label>

    {{-- Only reachable by dropping the wrong thing; a click cannot produce it,
         the file dialog having filtered on accept already. --}}
    <span x-cloak x-show="error" x-text="error"
          class="absolute left-0 top-full z-10 mt-1 whitespace-nowrap rounded border border-red-200 bg-red-50 px-2 py-1 text-xs text-red-700"></span>
</form>
