@extends('layouts.app')
@section('title', 'Ubah Foto')
@section('heading', 'Ubah Foto')
@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Dokumentasi Foto', 'url' => route('photos.index')],
        ['label' => 'Ubah Foto'],
    ]])
@endsection
@section('content')
    <form action="{{ route('photos.update', $photo) }}" method="POST" class="card max-w-2xl gap-5 overflow-visible px-6">
        @csrf
        @method('PUT')
        <img src="{{ route('photos.thumbnail', $photo) }}" alt="{{ $photo->title }}" class="max-h-64 w-full rounded-md bg-ink-50 object-contain">
        @include('photos._fields')
        <div class="flex flex-wrap items-center gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan perubahan</button>
            <a href="{{ route('photos.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 hover:bg-ink-50">Batal</a>
            @can('photo.delete')
                @include('partials.action-delete-button', ['form' => 'photo-delete', 'label' => 'Hapus foto ini'])
            @endcan
        </div>
    </form>
    @can('photo.delete')
        @include('partials.delete-form', [
            'id' => 'photo-delete', 'action' => route('photos.destroy', $photo),
            'confirm' => 'Hapus foto ini secara permanen?',
        ])
    @endcan
@endsection
