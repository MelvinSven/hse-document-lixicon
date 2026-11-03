@extends('layouts.app')

@section('title', $sop->sop_name)
@section('heading', $sop->sop_name)
@section('subheading', $sop->sop_code.' · '.$sop->current_revision)

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Master List', 'url' => route('sops.index')],
        ['label' => $sop->codeWithRevision()],
    ]])
@endsection

@section('actions')
    {{-- Editing the SOP is Admin-only. Adding a form to it is not, and that
         button sits under the Dokumen SOP card with the list it adds to, the
         way the form page keeps Unggah Dokumen over its record table. --}}
    @can('update', $sop)
        <a href="{{ route('sops.edit', $sop) }}" class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Ubah SOP</a>
    @endcan
@endsection

@section('content')
    @php($canFileDocument = auth()->user()->can('create', [App\Models\SopDocument::class, $sop]))

    {{-- Above the form list on purpose: the procedure is what the forms below
         it derive from, so it is read first and filed first.

         For a role that may file one, the whole card is a drop target — the
         button inside handles its own drop and stops the event, so a file only
         ever lands in one of them. For everyone else the handlers come off
         entirely, the same way the blank-template card does it: a drop that
         posts a request the policy will refuse is a trap, not a shortcut. The
         stub x-data keeps `over` and `error` defined for the bindings below,
         which are shared markup either way. --}}
    <div class="card mb-8 gap-0 overflow-visible p-5 transition"
         @if ($canFileDocument)
             x-data="documentDrop()"
             x-on:dragover.prevent="over = true"
             x-on:dragleave.prevent="dragLeave($event)"
             x-on:drop.prevent="drop($event)"
         @else
             x-data="{ over: false, error: '' }"
         @endif
         :class="over ? 'ring-2 ring-accent/30' : ''">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-ink-900">Dokumen SOP</h2>
                <p class="mt-0.5 text-xs text-ink-600">Prosedur yang sudah discan dalam bentuk PDF.</p>
                @if ($canFileDocument)
                    
                    <p class="mt-1 text-xs text-ink-400" x-show="!error">Seret dokumen ke kartu ini untuk mengunggah.</p>
                @endif
                <p x-cloak x-show="error" x-text="error" class="mt-1 text-xs text-red-700"></p>
            </div>
            {{-- Admin and HRD only. Hiding the button is not the rule — the rule
                 is SopDocumentPolicy::create, which documents.store
                 authorizes. --}}
            @if ($canFileDocument)
                @include('partials.action-upload', [
                    'action' => route('documents.store', $sop),
                    'label' => 'Unggah dokumen SOP untuk '.$sop->codeWithRevision().' (PDF)',
                    'name' => 'document',
                    'accept' => '.pdf,application/pdf',
                    'component' => 'documentDrop',
                ])
            @endif
        </div>

        @if ($sop->documents->isEmpty())
            <p class="mt-4 text-sm text-ink-600">Belum ada dokumen SOP yang diunggah.</p>
        @else
            <div class="mt-4 overflow-x-auto rounded-lg border border-ink-200 bg-white">
                <table class="sheet text-sm">
                    <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                        <tr>
                            <th class="px-3 py-2">Berkas</th>
                            <th class="px-3 py-2">Revisi</th>
                            <th class="px-3 py-2 text-right">Ukuran</th>
                            <th class="px-3 py-2">Diunggah</th>
                            <th class="px-3 py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sop->documents as $document)
                            <tr class="transition">
                                <td class="px-3 py-2">
                                    {{ $document->original_filename }}
                                    @if ($loop->first)
                                        <span class="ml-2 rounded bg-emerald-50 px-1.5 py-0.5 text-xs font-medium text-emerald-800">Terkini</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-ink-600">{{ $document->revision }}</td>
                                <td class="tnum px-3 py-2 text-right whitespace-nowrap text-ink-600">{{ $document->humanFileSize() }}</td>
                                <td class="px-3 py-2 whitespace-nowrap text-xs text-ink-600">
                                    {{ $document->created_at->translatedFormat('d M Y') }}
                                    <span class="text-ink-400">· {{ $document->uploader?->name ?? 'tidak diketahui' }}</span>
                                </td>
                                <td class="px-3 py-2 whitespace-nowrap">
                                    <div class="flex items-center gap-1">
                                        {{-- Unconditional: reaching this page means
                                             SopPolicy::view held, and reading the
                                             procedure is what everyone granted the
                                             code is here for. Lihat opens it in the
                                             browser's reader, Unduh saves a copy —
                                             reading is the common case, so it comes
                                             first. --}}
                                        @include('partials.action-view', [
                                            'url' => route('documents.view', $document),
                                            'label' => 'Lihat '.$document->original_filename,
                                            'blank' => true,
                                        ])
                                        @include('partials.action-download', [
                                            'url' => route('documents.download', $document),
                                            'label' => 'Unduh '.$document->original_filename,
                                        ])
                                        {{-- Whoever files the document unfiles it —
                                             SopDocumentPolicy::delete, unlike the
                                             blank's, does not follow the SOP. --}}
                                        @can('delete', $document)
                                            @include('partials.action-delete', [
                                                'action' => route('documents.destroy', $document),
                                                'confirm' => $loop->first && $sop->documents->count() > 1
                                                    ? 'Hapus dokumen SOP ini secara permanen? Versi sebelumnya akan menjadi yang terkini.'
                                                    : 'Hapus dokumen SOP ini secara permanen? Berkas dimusnahkan dan tidak ada catatan yang disimpan.',
                                                'label' => 'Hapus '.$document->original_filename,
                                            ])
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Outside the @if below, so the button is there on an SOP with no forms
         yet — which is exactly when it is most needed. --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-semibold text-ink-900">{{ $forms->count() }} formulir</h2>
        <div class="flex items-center gap-2">
            {{-- Many forms at once, each read off its blank's filename. Issues
                 blanks, so full access only — FormController::import holds
                 the rule; this keeps a button out of sight that would 403. --}}
            @can('create', [App\Models\FormTemplate::class, $sop->forms()->make()])
                <label x-data="formImport({ url: @js(route('forms.import', $sop)), csrf: @js(csrf_token()) })"
                       title="Pilih beberapa formulir template bernama &quot;F-XXX.01.Rev.0 - Nama Formulir.docx&quot;"
                       class="cursor-pointer rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 transition hover:bg-ink-50"
                       :class="busy && 'pointer-events-none opacity-60'">
                    <input type="file" multiple class="sr-only"
                           accept=".doc,.docx,.xls,.xlsx,.pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/pdf"
                           x-on:change="upload($event.target)">
                    <span x-text="busy ? 'Mengimpor…' : 'Impor Formulir'">Impor Formulir</span>
                    <template x-teleport="#form-import-results">
                        <ul x-show="results.length" class="mb-4 space-y-1 rounded-lg border border-ink-200 bg-white p-3 text-xs">
                            <template x-for="result in results">
                                <li class="flex gap-2">
                                    <span class="font-medium"
                                          :class="{ 'text-ink-400': result.status === 'waiting', 'text-emerald-700': result.status === 'done', 'text-red-700': result.status === 'error' }"
                                          x-text="{ waiting: 'Menunggu', done: 'OK', error: 'Gagal' }[result.status]"></span>
                                    <span class="text-ink-800" x-text="result.name"></span>
                                    <span class="text-ink-600" x-text="result.message"></span>
                                </li>
                            </template>
                        </ul>
                    </template>
                </label>
            @endcan
            <a href="{{ route('forms.create', $sop) }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Tambah Formulir</a>
        </div>
    </div>
    <div id="form-import-results"></div>

    @if ($forms->isEmpty())
        @include('partials.empty', ['message' => 'SOP ini belum memiliki formulir.'])
    @else
        <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
            <table class="sheet text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                    <tr>
                        <th class="px-3 py-2">Kode Formulir</th>
                        <th class="px-3 py-2">Nama Formulir</th>
                        <th class="px-3 py-2">Revisi</th>
                        <th class="px-3 py-2">Formulir Template</th>
                        <th class="px-3 py-2">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($forms as $form)
                        <tr class="transition">
                            <td class="px-3 py-2 font-mono text-xs text-ink-800">
                                <a href="{{ route('forms.show', $form) }}" class="hover:text-accent hover:underline">{{ $form->form_code }}</a>
                            </td>
                            <td class="px-3 py-2">
                                <a href="{{ route('forms.show', $form) }}" class="font-medium hover:text-accent hover:underline">{{ $form->form_name }}</a>
                            </td>
                            <td class="px-3 py-2 text-ink-600">{{ $form->current_revision }}</td>
                            <td class="px-3 py-2">
                                <div class="flex items-center gap-1">
                                    @if ($form->currentTemplate)
                                        {{-- Lihat only for a PDF blank, as on
                                             the form's own page: Word and Excel
                                             download however they are served. --}}
                                        @if ($form->currentTemplate->isPdf())
                                            @include('partials.action-view', [
                                                'url' => route('templates.view', $form->currentTemplate),
                                                'label' => 'Lihat formulir template '.$form->codeWithRevision().' ('.$form->currentTemplate->original_filename.')',
                                                'blank' => true,
                                            ])
                                        @endif
                                        @include('partials.action-download', [
                                            'url' => route('templates.download', $form->currentTemplate),
                                            'label' => 'Unduh formulir template '.$form->codeWithRevision().' ('.$form->currentTemplate->original_filename.')',
                                        ])
                                    @else
                                        <!-- <span class="text-xs text-ink-400">Tidak ada</span> -->
                                    @endif
                                    {{-- Only a full-access role issues a blank
                                         (2026-08-27); FormTemplatePolicy::create
                                         is the rule, this only keeps a button
                                         out of sight that would 403. --}}
                                    @can('create', [App\Models\FormTemplate::class, $form])
                                        @include('partials.action-upload', [
                                            'action' => route('templates.store', $form),
                                            'label' => 'Unggah formulir template untuk '.$form->codeWithRevision().' (Word, Excel, atau PDF)',
                                            'name' => 'template',
                                            'accept' => '.doc,.docx,.xls,.xlsx,.pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/pdf',
                                            'component' => 'templateDrop',
                                        ])
                                    @endcan
                                </div>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                <div class="flex items-center gap-1">
                                    {{-- The form's own page, which the code and
                                         the name already link to. A named
                                         control beside Ubah and Hapus is what
                                         people look for in an Aksi column; the
                                         two links stay because a table of names
                                         that are not clickable reads as dead.
                                         Same tab: this is a page of this
                                         application, not a file. --}}
                                    @include('partials.action-view', [
                                        'url' => route('forms.show', $form),
                                        'label' => 'Lihat formulir '.$form->codeWithRevision(),
                                    ])
                                    @include('partials.action-edit', [
                                        'url' => route('forms.edit', $form),
                                        'label' => 'Ubah '.$form->codeWithRevision(),
                                    ])
                                    @include('partials.action-delete', [
                                        'action' => route('forms.destroy', $form),
                                        'confirm' => 'Hapus formulir ini secara permanen?',
                                        'label' => 'Hapus '.$form->codeWithRevision(),
                                    ])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
