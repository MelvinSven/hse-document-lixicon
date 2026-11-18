@extends('layouts.app')
@section('title', 'Ubah TBM '.$tbm->nomor_tbm)
@section('heading', 'Ubah Laporan TBM')
@section('subheading', $tbm->nomor_tbm.' · '.$tbm->proyek)
@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Toolbox Meeting', 'url' => route('tbm.index')],
        ['label' => $tbm->nomor_tbm, 'url' => route('tbm.show', $tbm)],
        ['label' => 'Ubah'],
    ]])
@endsection
@section('content')
    @include('tbm._form', ['action' => route('tbm.update', $tbm), 'method' => 'PUT', 'deleteForm' => 'tbm-delete'])
    @include('partials.delete-form', [
        'id' => 'tbm-delete', 'action' => route('tbm.destroy', $tbm),
        'confirm' => 'Hapus laporan TBM ini beserta fotonya secara permanen?',
    ])

    {{-- Saved photos sit outside the report form: each kategori change and
         delete is its own request, and forms cannot nest. --}}
    @if ($tbm->photos->isNotEmpty())
        <section class="card mt-6 max-w-4xl gap-4 px-6">
            <h2 class="text-base font-semibold">Foto tersimpan</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($tbm->photos as $photo)
                    <div class="flex flex-col gap-2 rounded-md border border-ink-200 p-3">
                        <img src="{{ route('tbm.photos.thumbnail', $photo) }}" alt="{{ $photo->kategori }}" loading="lazy" class="aspect-[4/3] w-full rounded bg-ink-50 object-cover">
                        <form action="{{ route('tbm.photos.update', $photo) }}" method="POST" class="flex gap-2">
                            @csrf
                            @method('PUT')
                            <input name="kategori" value="{{ $photo->kategori }}" list="tbm-kategori" required maxlength="255" aria-label="Kategori foto" class="input min-w-0 flex-1 bg-white">
                            <button type="submit" class="rounded-md border border-ink-200 px-3 text-sm text-ink-800 hover:bg-ink-50">Simpan</button>
                        </form>
                        <div class="flex justify-end">
                            @include('partials.action-delete', ['action' => route('tbm.photos.destroy', $photo), 'confirm' => 'Hapus foto ini secara permanen?', 'label' => 'Hapus foto '.$photo->kategori])
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endsection
