@extends('layouts.app')
@section('title', 'Ubah Album Foto')
@section('heading', 'Ubah Album Foto')
@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Dokumentasi Foto', 'url' => route('photo-albums.index')],
        ['label' => $album->title, 'url' => route('photo-albums.show', $album)],
        ['label' => 'Ubah'],
    ]])
@endsection
@section('content')
    <form action="{{ route('photo-albums.update', $album) }}" method="POST" class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        @method('PUT')
        @include('photo-albums._fields')
        <div class="flex flex-wrap items-center gap-2 pt-2">
            <button class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan perubahan</button>
            <a href="{{ route('photo-albums.show', $album) }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 hover:bg-ink-50">Batal</a>
            @include('partials.action-delete-button', ['form' => 'album-delete', 'label' => 'Hapus album ini'])
        </div>
        <p class="text-xs text-ink-600">Menghapus album juga menghapus seluruh fotonya secara permanen.</p>
    </form>
    @include('partials.delete-form', [
        'id' => 'album-delete', 'action' => route('photo-albums.destroy', $album),
        'confirm' => 'Hapus album ini beserta seluruh fotonya secara permanen?',
    ])
@endsection
