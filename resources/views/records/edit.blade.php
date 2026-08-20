@extends('layouts.app')

@section('title', 'Edit Record')
@section('heading', 'Edit Record')
@section('subheading', $record->original_filename.' · '.$record->humanFileSize())

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Master List', 'url' => route('sops.index')],
        ['label' => $record->form->sop->sop_code, 'url' => route('sops.show', $record->form->sop)],
        ['label' => $record->form->form_code, 'url' => route('forms.show', $record->form)],
        ['label' => 'Edit record'],
    ]])
@endsection

@section('actions')
    <a href="{{ route('records.view', $record) }}" target="_blank" rel="noopener"
       class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Open PDF</a>
@endsection

@section('content')
    <form action="{{ route('records.update', $record) }}" method="POST" class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        @method('PUT')

        <div>
            <label for="title" class="block text-sm font-medium text-ink-800">Title</label>
            <input id="title" name="title" type="text" required value="{{ old('title', $record->title) }}"
                   class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="record_date" class="block text-sm font-medium text-ink-800">Record date</label>
                <input id="record_date" name="record_date" type="date" required max="{{ now()->toDateString() }}"
                       value="{{ old('record_date', $record->record_date->toDateString()) }}"
                       class="tnum mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
                <p class="mt-1 text-xs text-ink-600">When the form was filled and signed, not when it was uploaded.</p>
            </div>

            <div>
                <label for="template_revision" class="block text-sm font-medium text-ink-800">Template revision</label>
                <input id="template_revision" name="template_revision" type="text"
                       value="{{ old('template_revision', $record->template_revision) }}"
                       class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
                <p class="mt-1 text-xs text-ink-600">Which revision of the blank form this was completed on.</p>
            </div>
        </div>

        <dl class="grid gap-x-6 gap-y-2 border-t border-ink-100 pt-4 text-sm sm:grid-cols-2">
            <div class="flex justify-between gap-4"><dt class="text-ink-600">File</dt><dd class="truncate font-mono text-xs text-ink-800">{{ $record->original_filename }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-600">Size</dt><dd class="tnum text-ink-800">{{ $record->humanFileSize() }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-600">Uploaded</dt><dd class="tnum text-ink-800">{{ $record->created_at->format('d M Y H:i') }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-600">Uploaded by</dt><dd class="text-ink-800">{{ $record->uploader?->name ?? 'unknown' }}</dd></div>
        </dl>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Save changes</button>
            <a href="{{ route('forms.show', $record->form) }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Cancel</a>
        </div>
    </form>

    <form action="{{ route('records.destroy', $record) }}" method="POST" class="mt-6 max-w-2xl rounded-lg border border-red-200 bg-red-50 p-5"
          onsubmit="return confirm('Delete this record permanently? The PDF is destroyed and nothing is logged.');">
        @csrf
        @method('DELETE')
        <h2 class="text-sm font-semibold text-red-900">Delete record</h2>
        <p class="mt-1 text-xs text-red-800">Permanent. The PDF is removed from storage and no deletion entry is kept — see SPEC.md §8.</p>
        <button type="submit" class="mt-3 rounded-md bg-red-700 px-3 py-1.5 text-sm font-medium text-white transition hover:bg-red-800">Delete permanently</button>
    </form>
@endsection
