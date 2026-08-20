{{-- Icon-only template upload for a table row. Expects: $action, $label.
     A label wrapping a hidden file input: choosing a file submits immediately,
     so uploading a blank takes one click and one file dialog. --}}
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="inline">
    @csrf
    <label title="{{ $label }}" aria-label="{{ $label }}"
           class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded border border-ink-200 bg-white text-ink-600 transition hover:border-accent hover:bg-accent hover:text-white">
        <input type="file" name="template" class="sr-only" required
               accept=".doc,.docx,.xls,.xlsx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
               onchange="this.form.submit()">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M7.5 7.5L12 3m0 0l4.5 4.5M12 3v13.5"/>
        </svg>
    </label>
</form>
