@extends('layouts.app')
@section('title', 'TBM '.$tbm->nomor_tbm)
@section('heading', 'Laporan TBM '.$tbm->nomor_tbm)
@section('subheading', $tbm->proyek.' · '.$tbm->tanggal->translatedFormat('d M Y'))
@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Toolbox Meeting', 'url' => route('tbm.index')],
        ['label' => $tbm->nomor_tbm],
    ]])
@endsection
@section('actions')
    <a href="{{ route('tbm.print', $tbm) }}" target="_blank" rel="noopener" class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 hover:bg-ink-50">Cetak</a>
    <a href="{{ route('tbm.edit', $tbm) }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Ubah</a>
    @include('partials.action-delete-button', ['form' => 'tbm-delete', 'label' => 'Hapus'])
@endsection
@section('content')
    <article class="card max-w-4xl gap-0 px-6">
        @include('tbm._report')
        @if ($tbm->photos->isNotEmpty())
            @php
                $viewerPhotos = $tbm->photos->map(fn ($photo) => [
                    'title' => $photo->kategori,
                    'url' => route('tbm.photos.view', $photo),
                    'download' => route('tbm.photos.download', $photo),
                ])->values();
            @endphp
            <div x-data="photoViewer(@js($viewerPhotos))" class="mt-3">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($tbm->photos as $photo)
                        <figure class="min-w-0">
                            <a href="{{ route('tbm.photos.view', $photo) }}" target="_blank" rel="noopener" x-on:click.prevent="open({{ $loop->index }}, $event)"
                               aria-label="Perbesar foto {{ $photo->kategori }}" class="block aspect-[4/3] overflow-hidden rounded-md bg-ink-50 focus-visible:outline-2 focus-visible:outline-accent">
                                <img src="{{ route('tbm.photos.thumbnail', $photo) }}" alt="{{ $photo->kategori }}" loading="lazy" class="h-full w-full object-cover">
                            </a>
                            <figcaption class="mt-1 break-words text-sm font-medium">{{ $photo->kategori }}</figcaption>
                        </figure>
                    @endforeach
                </div>
                @include('photos._viewer')
            </div>
        @endif
    </article>
    @include('partials.delete-form', [
        'id' => 'tbm-delete', 'action' => route('tbm.destroy', $tbm),
        'confirm' => 'Hapus laporan TBM ini beserta fotonya secara permanen?',
    ])
@endsection
