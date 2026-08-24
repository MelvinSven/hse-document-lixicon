{{-- Labelled template upload for a table row. Expects: $action, $label.
     A label wrapping a hidden file input: choosing a file submits immediately,
     so uploading a blank takes one click and one file dialog.

     The button is also its own drop target. Dropping a Word or Excel file on it
     posts the same form, so drag and drop reaches every place this appears —
     the SOP table included, where there is no room for a panel. --}}
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="relative inline"
      x-data="templateDrop()"
      x-on:dragover.prevent="over = true"
      x-on:dragleave.prevent="dragLeave($event)"
      x-on:drop.prevent.stop="drop($event)">
    @csrf
    <label title="{{ $label }}" aria-label="{{ $label }}"
           class="inline-flex h-7 cursor-pointer items-center gap-1.5 rounded border px-2 text-xs font-medium transition"
           :class="over
                ? 'border-accent bg-accent text-white'
                : 'border-ink-200 bg-white text-ink-600 hover:border-accent hover:bg-accent hover:text-white'">
        <input type="file" name="template" class="sr-only" required
               accept=".doc,.docx,.xls,.xlsx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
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
