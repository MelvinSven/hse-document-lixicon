@extends('layouts.app')

@section('title', 'Ubah Arsip Dokumen')
@section('heading', 'Ubah Arsip Dokumen')
@section('subheading', $record->original_filename.' · '.$record->humanFileSize())

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Master List', 'url' => route('sops.index')],
        ['label' => $record->form->sop->codeWithRevision(), 'url' => route('sops.show', $record->form->sop)],
        ['label' => $record->form->codeWithRevision(), 'url' => route('forms.show', $record->form)],
        ['label' => 'Ubah arsip dokumen'],
    ]])
@endsection

@section('actions')
    
@endsection

@section('content')
    <form action="{{ route('records.update', $record) }}" method="POST" class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        @method('PUT')

        <div>
            <label for="title" class="block text-sm font-medium text-ink-800">Judul</label>
            <input id="title" name="title" type="text" required value="{{ old('title', $record->title) }}"
                   class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="record_date" class="block text-sm font-medium text-ink-800">Tanggal arsip dokumen</label>
                <input id="record_date" name="record_date" type="date" required max="{{ now()->toDateString() }}"
                       value="{{ old('record_date', $record->record_date->toDateString()) }}"
                       class="tnum mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
                <p class="mt-1 text-xs text-ink-600">Saat formulir diisi dan ditandatangani, bukan saat diunggah.</p>
            </div>

            <div>
                <label for="template_revision" class="block text-sm font-medium text-ink-800">Revisi formulir</label>
                <input id="template_revision" name="template_revision" type="text"
                       value="{{ old('template_revision', $record->template_revision) }}"
                       class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
                <p class="mt-1 text-xs text-ink-600">Revisi formulir template yang dipakai saat pengisian.</p>
            </div>
        </div>

        <div>
            <label for="proyek" class="block text-sm font-medium text-ink-800">Proyek</label>
            <input id="proyek" name="proyek" type="text" value="{{ old('proyek', $record->proyek) }}"
                   class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
            <p class="mt-1 text-xs text-ink-600">Proyek tempat formulir terisi ini bernaung.</p>
        </div>

        <dl class="grid gap-x-6 gap-y-2 border-t border-ink-100 pt-4 text-sm sm:grid-cols-2">
            <div class="flex justify-between gap-4"><dt class="text-ink-600">Berkas</dt><dd class="truncate font-mono text-xs text-ink-800">{{ $record->original_filename }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-600">Ukuran</dt><dd class="tnum text-ink-800">{{ $record->humanFileSize() }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-600">Diunggah</dt><dd class="tnum text-ink-800">{{ $record->created_at->translatedFormat('d M Y H:i') }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-600">Diunggah oleh</dt><dd class="text-ink-800">{{ $record->uploader?->name ?? 'tidak diketahui' }}</dd></div>
        </dl>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan perubahan</button>
            <a href="{{ route('forms.show', $record->form) }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Batal</a>
        </div>
    </form>

    <form action="{{ route('records.destroy', $record) }}" method="POST" class="mt-6 max-w-2xl rounded-lg border border-red-200 bg-red-50 p-5"
          onsubmit="return confirm('Hapus arsip dokumen ini secara permanen? Berkas PDF dimusnahkan dan tidak ada catatan yang disimpan.');">
        @csrf
        @method('DELETE')
        <h2 class="text-sm font-semibold text-red-900">Hapus arsip dokumen</h2>
        <p class="mt-1 text-xs text-red-800">Permanen. Berkas PDF dihapus dari penyimpanan dan tidak ada catatan penghapusan yang disimpan — lihat SPEC.md §8.</p>
        <button type="submit" class="mt-3 rounded-md bg-red-700 px-3 py-1.5 text-sm font-medium text-white transition hover:bg-red-800">Hapus permanen</button>
    </form>
@endsection
