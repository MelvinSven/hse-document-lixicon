@extends('layouts.app')

@section('title', $form->form_name)
@section('heading', $form->form_name)
@section('subheading', $form->form_code.' · '.$form->current_revision)

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Master List', 'url' => route('sops.index')],
        ['label' => $form->sop->codeWithRevision(), 'url' => route('sops.show', $form->sop)],
        ['label' => $form->codeWithRevision()],
    ]])
@endsection

@section('actions')
    {{-- Scanned records are filed from the Uploads page, which asks which form
         they belong to — so the link answers that question on the way over and
         both pickers arrive filled in. This page shows what has been filed. --}}
    <a href="{{ route('forms.edit', $form) }}" class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Ubah Formulir</a>
@endsection

@section('content')

@php($canIssueBlanks = auth()->user()->can('create', [App\Models\FormTemplate::class, $form]))

{{-- For a role that may issue a blank, the whole card is a drop target: the
     button inside handles its own drop and stops the event, so a file only ever
     lands in one of them.

     For everyone else the handlers come off entirely (2026-08-27). A drop that
     posts a request the policy will refuse is a trap, not a shortcut. The stub
     x-data keeps `over` and `error` defined for the bindings below, which are
     shared markup either way. --}}
<div class="mb-8 rounded-lg border bg-white p-5 transition"
     @if ($canIssueBlanks)
         x-data="templateDrop()"
         x-on:dragover.prevent="over = true"
         x-on:dragleave.prevent="dragLeave($event)"
         x-on:drop.prevent="drop($event)"
     @else
         x-data="{ over: false, error: '' }"
     @endif
     :class="over ? 'border-accent ring-2 ring-accent/20' : 'border-ink-200'">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-ink-900">Formulir template</h2>
            <p class="mt-0.5 text-xs text-ink-600">Dokumen Word atau Excel yang dicetak dan diisi staf. Setiap unggahan disimpan, sehingga arsip dokumen lama tetap bisa dibaca bersama formulir template asalnya.</p>
            {{-- Both lines describe uploading, so both go with the button. --}}
            @if ($canIssueBlanks)
                <p class="mt-1 text-xs text-ink-400">
                    Unggahan berikutnya dicatat sebagai <span class="font-mono text-ink-600">{{ $form->nextTemplateRevision() }}</span> — revisi naik otomatis setiap kali formulir template diunggah ulang.
                </p>
                <p class="mt-1 text-xs text-ink-400" x-show="!error">Seret berkas ke kartu ini untuk mengunggah.</p>
            @endif
            <p x-cloak x-show="error" x-text="error" class="mt-1 text-xs text-red-700"></p>
        </div>
        {{-- Blanks are controlled documents: only a full-access role issues
             one (2026-08-27). Hiding the button is not the rule — the rule is
             FormTemplatePolicy::create, which templates.store authorizes. --}}
        @can('create', [App\Models\FormTemplate::class, $form])
            @include('partials.action-upload', [
                'action' => route('templates.store', $form),
                'label' => 'Unggah formulir template untuk '.$form->codeWithRevision().' (Word atau Excel)',
                'name' => 'template',
                'accept' => '.doc,.docx,.xls,.xlsx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'component' => 'templateDrop',
            ])
        @endcan
    </div>

    @if ($form->templates->isEmpty())
        <p class="mt-4 text-sm text-ink-600">Belum ada formulir template yang diunggah.</p>
    @else
        <table class="sheet mt-4 min-w-full text-sm">
            <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                <tr>
                    <th class="px-3 py-2">Berkas</th>
                    <th class="px-3 py-2">Jenis</th>
                    <th class="px-3 py-2">Revisi</th>
                    <th class="px-3 py-2 text-right">Ukuran</th>
                    <th class="px-3 py-2">Diunggah</th>
                    <th class="px-3 py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($form->templates as $template)
                    <tr class="transition">
                        <td class="px-3 py-2">
                            {{ $template->original_filename }}
                            @if ($loop->first)
                                <span class="ml-2 rounded bg-emerald-50 px-1.5 py-0.5 text-xs font-medium text-emerald-800">Terkini</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-ink-600">{{ $template->kind() }}</td>
                        <td class="px-3 py-2 text-ink-600">{{ $template->revision }}</td>
                        <td class="tnum px-3 py-2 text-right whitespace-nowrap text-ink-600">{{ $template->humanFileSize() }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-xs text-ink-600">
                            {{ $template->created_at->translatedFormat('d M Y') }}
                            <span class="text-ink-400">· {{ $template->uploader?->name ?? 'tidak diketahui' }}</span>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <div class="flex items-center gap-1">
                                @include('partials.action-download', [
                                    'url' => route('templates.download', $template),
                                    'label' => 'Unduh '.$template->original_filename,
                                ])
                                @include('partials.action-delete', [
                                    'action' => route('templates.destroy', $template),
                                    'confirm' => $loop->first && $form->templates->count() > 1
                                        ? 'Hapus formulir template ini secara permanen? Versi sebelumnya akan menjadi yang terkini.'
                                        : 'Hapus formulir template ini secara permanen? Berkas dimusnahkan dan tidak ada catatan yang disimpan.',
                                    'label' => 'Hapus '.$template->original_filename,
                                ])
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

{{-- Search on the left with the count it answers, the upload action on the
     right where every other page keeps its primary action (2026-08-27). The
     link was inside the search form before, which also meant Enter in the box
     sat one tab stop away from a link that leaves the page. --}}
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-3">
        <h2 class="text-sm font-semibold text-ink-900">{{ $records->total() }} arsip dokumen</h2>
        <form method="GET" class="flex gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari berdasarkan judul…"
                   class="rounded-md border border-ink-200 px-3 py-1.5 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
            <button type="submit" class="rounded-md border border-ink-200 bg-white px-3 py-1.5 text-sm text-ink-800 transition hover:bg-ink-50">Cari</button>
        </form>
    </div>
    <a href="{{ route('records.index', ['form' => $form->id]) }}" class="bg-accent rounded-md border border-ink-200 px-3 py-2 text-sm text-white transition hover:bg-accent-dark">Unggah Dokumen</a>
</div>

@if ($records->isEmpty())
    @include('partials.empty', ['message' => request('q') ? 'Tidak ada arsip dokumen yang cocok dengan pencarian itu.' : 'Belum ada arsip dokumen yang diarsipkan untuk formulir ini.'])
@else
    <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
        <table class="sheet min-w-full text-sm">
            <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                <tr>
                    <th class="px-3 py-2">Tanggal Arsip Dokumen</th>
                    <th class="px-3 py-2">Judul</th>
                    <th class="px-3 py-2">Proyek</th>
                    <th class="px-3 py-2 text-right">Ukuran</th>
                    <th class="px-3 py-2">Diunggah</th>
                    <th class="px-3 py-2">Diunggah Oleh</th>
                    <th class="px-3 py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($records as $record)
                    <tr class="transition">
                        <td class="tnum px-3 py-2 whitespace-nowrap text-ink-800">{{ $record->record_date->translatedFormat('d M Y') }}</td>
                        <td class="px-3 py-2">
                            <a href="{{ route('records.view', $record) }}" target="_blank" rel="noopener"
                               class="font-medium hover:text-accent hover:underline">{{ $record->title }}</a>
                        </td>
                        <td class="px-3 py-2 text-ink-600">{{ $record->proyek ?? '—' }}</td>
                        <td class="tnum px-3 py-2 text-right whitespace-nowrap text-ink-600">{{ $record->humanFileSize() }}</td>
                        <td class="tnum px-3 py-2 whitespace-nowrap text-xs text-ink-600">{{ $record->created_at->translatedFormat('d M Y') }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-xs text-ink-600">{{ $record->uploader?->name ?? 'tidak diketahui' }}</td>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <div class="flex items-center gap-1">
                                @include('partials.action-download', [
                                    'url' => route('records.download', $record),
                                    'label' => 'Unduh '.$record->title,
                                ])
                                @include('partials.action-edit', [
                                    'url' => route('records.edit', $record),
                                    'label' => 'Ubah '.$record->title,
                                ])
                                @include('partials.action-delete', [
                                    'action' => route('records.destroy', $record),
                                    'confirm' => 'Hapus arsip dokumen ini secara permanen? Berkas PDF dimusnahkan dan tidak ada catatan yang disimpan.',
                                    'label' => 'Hapus '.$record->title,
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
