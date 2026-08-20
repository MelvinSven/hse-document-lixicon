@extends('layouts.app')

@section('title', 'Uploads')
@section('heading', 'Uploads')
@section('subheading', $records->total().' '.Str::plural('filled form', $records->total()).' filed')

@section('content')

<div x-data="uploader({
        urlTemplate: @js(route('records.store', ['form' => '__FORM__'])),
        csrf: @js(csrf_token()),
        revision: '',
        today: @js(now()->toDateString()),
        sops: @js($sops)
     })"
     x-on:dragover.prevent="dragging = true"
     x-on:dragleave.prevent="dragging = false"
     x-on:drop.prevent="dragging = false; add($event.dataTransfer.files)"
     class="mb-8 rounded-lg border border-ink-200 bg-white p-5 transition"
     :class="dragging ? 'border-accent ring-2 ring-accent/20' : ''">

    <div>
        <h2 class="text-sm font-semibold text-ink-900">Upload filled forms</h2>
        <p class="mt-0.5 text-xs text-ink-600">Scanned, signed PDFs. Choose the SOP and the form they were filled against, then add the files — 20 MB maximum per file.</p>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        {{-- Typeaheads rather than selects: a document controller who knows the
             code is faster typing it than scrolling for it. --}}
        @include('partials.combobox', [
            'prefix' => 'sop',
            'label' => 'SOP',
            'placeholder' => "'Search by code or name…'",
            'empty' => "'No SOP matches that search.'",
            'meta' => "item.forms_count + (item.forms_count === 1 ? ' form' : ' forms')",
            'disabled' => null,
        ])

        @include('partials.combobox', [
            'prefix' => 'form',
            'label' => 'Form',
            'placeholder' => "!sopId ? 'Select an SOP first…' : (forms.length ? 'Search by code or name…' : 'This SOP has no forms')",
            'empty' => "forms.length ? 'No form matches that search.' : 'This SOP has no forms.'",
            'meta' => "item.revision",
            'disabled' => '!sopId',
        ])
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <label class="rounded-md border border-ink-200 px-3 py-2 text-sm text-ink-800 transition"
               :class="formId ? 'cursor-pointer hover:bg-ink-50' : 'cursor-not-allowed opacity-50'">
            Choose files
            <input type="file" accept="application/pdf" multiple class="sr-only" :disabled="!formId"
                   x-on:change="add($event.target.files); $event.target.value = ''">
        </label>
        <p class="text-xs text-ink-400" x-show="!formId">Pick a form before adding files.</p>
    </div>

    <template x-if="files.length">
        <div class="mt-5 space-y-3">
            <template x-for="(item, i) in files" :key="item.key">
                <div class="grid gap-3 rounded-md border border-ink-100 bg-ink-50 p-3 sm:items-end">
                    <div>
                        <label class="block text-xs font-medium text-ink-600">Title</label>
                        <input type="text" x-model="item.title" :disabled="item.status === 'done'"
                               class="mt-1 w-full rounded border border-ink-200 px-2 py-1.5 text-sm disabled:bg-ink-100 disabled:text-ink-400">
                        <p class="mt-1 truncate text-xs text-ink-400" x-text="item.name"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600">Record date</label>
                        <input type="date" x-model="item.date" :max="today" :disabled="item.status === 'done'"
                               class="tnum mt-1 w-full rounded border border-ink-200 px-2 py-1.5 text-sm disabled:bg-ink-100 disabled:text-ink-400">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600">Revision</label>
                        <input type="text" x-model="item.revision" :disabled="item.status === 'done'"
                               class="mt-1 w-full rounded border border-ink-200 px-2 py-1.5 text-sm disabled:bg-ink-100 disabled:text-ink-400">
                    </div>
                    <div class="flex items-center gap-2 pb-1.5">
                        <span class="text-xs font-medium"
                              :class="{
                                  'text-ink-400': item.status === 'ready',
                                  'text-accent': item.status === 'uploading',
                                  'text-emerald-700': item.status === 'done',
                                  'text-red-700': item.status === 'error'
                              }"
                              x-text="statusLabel(item)"></span>
                        <button type="button" x-show="item.status !== 'uploading'" x-on:click="remove(i)"
                                class="text-xs text-ink-400 transition hover:text-red-700">Remove</button>
                    </div>
                    <p x-show="item.message" x-text="item.message" class="text-xs sm:col-span-4"
                       :class="item.status === 'error' ? 'text-red-700' : 'text-amber-700'"></p>
                </div>
            </template>

            <div class="flex items-center gap-3 pt-1">
                <button type="button" x-on:click="upload()" :disabled="busy || pending === 0 || !formId"
                        class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark disabled:cursor-not-allowed disabled:opacity-50">
                    <span x-text="busy ? 'Uploading…' : 'Upload ' + pending + ' file' + (pending === 1 ? '' : 's')"></span>
                </button>
                <button type="button" x-show="!busy" x-on:click="files = []" class="text-sm text-ink-600 hover:underline">Clear</button>
            </div>
        </div>
    </template>
</div>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h2 class="text-sm font-semibold text-ink-900">Filed records</h2>
    <form method="GET" class="flex gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Filter by title…"
               class="rounded-md border border-ink-200 px-3 py-1.5 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
        <button type="submit" class="rounded-md border border-ink-200 bg-white px-3 py-1.5 text-sm text-ink-800 transition hover:bg-ink-50">Filter</button>
    </form>
</div>

@if ($records->isEmpty())
    @include('partials.empty', ['message' => request('q') ? 'No records match that filter.' : 'Nothing filed yet. Upload a scanned form above.'])
@else
    <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
        <table class="sheet min-w-full text-sm">
            <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                <tr>
                    <th class="px-3 py-2">Record Date</th>
                    <th class="px-3 py-2">SOP</th>
                    <th class="px-3 py-2">Form</th>
                    <th class="px-3 py-2">Title</th>
                    <th class="px-3 py-2">Revision</th>
                    <!-- <th class="px-3 py-2">Uploaded</th> -->
                    <th class="px-3 py-2"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($records as $record)
                    <tr class="transition">
                        <td class="tnum px-3 py-2 whitespace-nowrap text-ink-800">{{ $record->record_date->format('d M Y') }}</td>
                        <td class="px-3 py-2">
                            <a href="{{ route('sops.show', $record->form->sop) }}" class="hover:text-accent hover:underline">{{ $record->form->sop->sop_name }}</a>
                            <span class="block font-mono text-xs text-ink-400">{{ $record->form->sop->codeWithRevision() }}</span>
                        </td>
                        <td class="px-3 py-2">
                            <a href="{{ route('forms.show', $record->form) }}" class="hover:text-accent hover:underline">{{ $record->form->form_name }}</a>
                            <span class="block font-mono text-xs text-ink-400">{{ $record->form->form_code }}</span>
                        </td>
                        <td class="px-3 py-2">
                            <a href="{{ route('records.view', $record) }}" target="_blank" rel="noopener"
                               class="font-medium hover:text-accent hover:underline">{{ $record->title }}</a>
                        </td>
                        <td class="px-3 py-2 text-ink-600">{{ $record->template_revision ?? '—' }}</td>
                        <!-- <td class="px-3 py-2 whitespace-nowrap text-xs text-ink-600">
                            {{ $record->created_at->format('d M Y') }}
                            <span class="text-ink-400">· {{ $record->uploader?->name ?? 'unknown' }}</span>
                        </td> -->
                        <td class="px-3 py-2 whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1">
                                @include('partials.action-download', [
                                    'url' => route('records.download', $record),
                                    'label' => 'Download '.$record->title,
                                ])
                                @include('partials.action-edit', [
                                    'url' => route('records.edit', $record),
                                    'label' => 'Edit '.$record->title,
                                ])
                                @include('partials.action-delete', [
                                    'action' => route('records.destroy', $record),
                                    'confirm' => 'Delete this record permanently? The PDF is destroyed and nothing is logged.',
                                    'label' => 'Delete '.$record->title,
                                ])
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $records->links() }}</div>
@endif

@endsection
