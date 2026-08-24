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

{{-- The whole card is a drop target for a new blank: the button inside handles
     its own drop and stops the event, so a file only ever lands in one of them. --}}
<div class="mb-8 rounded-lg border bg-white p-5 transition"
     x-data="templateDrop()"
     x-on:dragover.prevent="over = true"
     x-on:dragleave.prevent="dragLeave($event)"
     x-on:drop.prevent="drop($event)"
     :class="over ? 'border-accent ring-2 ring-accent/20' : 'border-ink-200'">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-ink-900">Formulir kosong</h2>
            <p class="mt-0.5 text-xs text-ink-600">Dokumen Word atau Excel yang dicetak dan diisi staf. Setiap unggahan disimpan, sehingga rekaman lama tetap bisa dibaca bersama formulir kosong asalnya.</p>
            <p class="mt-1 text-xs text-ink-400">
                Unggahan berikutnya dicatat sebagai <span class="font-mono text-ink-600">{{ $form->nextTemplateRevision() }}</span> — revisi naik otomatis setiap kali formulir kosong diunggah ulang.
            </p>
            <p class="mt-1 text-xs text-ink-400" x-show="!error">Seret berkas ke kartu ini untuk mengunggah.</p>
            <p x-cloak x-show="error" x-text="error" class="mt-1 text-xs text-red-700"></p>
        </div>
        @include('partials.action-upload-template', [
            'action' => route('templates.store', $form),
            'label' => 'Unggah formulir kosong untuk '.$form->codeWithRevision().' (Word atau Excel)',
        ])
    </div>

    @if ($form->templates->isEmpty())
        <p class="mt-4 text-sm text-ink-600">Belum ada formulir kosong yang diunggah.</p>
    @else
        <table class="sheet mt-4 min-w-full text-sm">
            <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                <tr>
                    <th class="px-3 py-2">Berkas</th>
                    <th class="px-3 py-2">Jenis</th>
                    <th class="px-3 py-2">Revisi</th>
                    <th class="px-3 py-2 text-right">Ukuran</th>
                    <th class="px-3 py-2">Diunggah</th>
                    <th class="px-3 py-2"><span class="sr-only">Aksi</span></th>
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
                            <div class="flex items-center justify-end gap-1">
                                @include('partials.action-download', [
                                    'url' => route('templates.download', $template),
                                    'label' => 'Unduh '.$template->original_filename,
                                ])
                                @include('partials.action-delete', [
                                    'action' => route('templates.destroy', $template),
                                    'confirm' => $loop->first && $form->templates->count() > 1
                                        ? 'Hapus formulir kosong ini secara permanen? Versi sebelumnya akan menjadi yang terkini.'
                                        : 'Hapus formulir kosong ini secara permanen? Berkas dimusnahkan dan tidak ada catatan yang disimpan.',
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

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h2 class="text-sm font-semibold text-ink-900">{{ $records->total() }} rekaman</h2>
    <form method="GET" class="flex gap-2">
        <a href="{{ route('records.index', ['form' => $form->id]) }}" class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Unggah Dokumen</a>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Saring berdasarkan judul…"
               class="rounded-md border border-ink-200 px-3 py-1.5 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
        <button type="submit" class="rounded-md border border-ink-200 bg-white px-3 py-1.5 text-sm text-ink-800 transition hover:bg-ink-50">Saring</button>
    </form>
</div>

@if ($records->isEmpty())
    @include('partials.empty', ['message' => request('q') ? 'Tidak ada rekaman yang cocok dengan saringan itu.' : 'Belum ada rekaman yang diarsipkan untuk formulir ini.'])
@else
    <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
        <table class="sheet min-w-full text-sm">
            <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                <tr>
                    <th class="px-3 py-2">Tanggal Rekaman</th>
                    <th class="px-3 py-2">Judul</th>
                    <th class="px-3 py-2">Revisi</th>
                    <th class="px-3 py-2">Proyek</th>
                    <th class="px-3 py-2 text-right">Ukuran</th>
                    <th class="px-3 py-2">Diunggah</th>
                    <th class="px-3 py-2"><span class="sr-only">Aksi</span></th>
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
                        <td class="px-3 py-2 text-ink-600">{{ $record->template_revision ?? '—' }}</td>
                        <td class="px-3 py-2 text-ink-600">{{ $record->proyek ?? '—' }}</td>
                        <td class="tnum px-3 py-2 text-right whitespace-nowrap text-ink-600">{{ $record->humanFileSize() }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-xs text-ink-600">
                            {{ $record->created_at->translatedFormat('d M Y') }}
                            <span class="text-ink-400">· {{ $record->uploader?->name ?? 'tidak diketahui' }}</span>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1">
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
                                    'confirm' => 'Hapus rekaman ini secara permanen? Berkas PDF dimusnahkan dan tidak ada catatan yang disimpan.',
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
