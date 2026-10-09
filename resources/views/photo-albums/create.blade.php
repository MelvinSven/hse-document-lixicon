@extends('layouts.app')
@section('title', 'Tambah Album Foto')
@section('heading', 'Tambah Album Foto')
@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Dokumentasi Foto', 'url' => route('photo-albums.index')],
        ['label' => 'Tambah Album'],
    ]])
@endsection
@section('content')
    <form action="{{ route('photo-albums.store') }}" method="POST" class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        <p class="text-sm text-ink-600">Simpan detail kegiatan, lalu unggah foto ke album ini.</p>
        @include('photo-albums._fields', ['album' => null])
        <div class="flex flex-wrap gap-2 pt-2">
            <button class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan dan unggah foto</button>
            <a href="{{ route('photo-albums.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 hover:bg-ink-50">Batal</a>
        </div>
    </form>
@endsection
