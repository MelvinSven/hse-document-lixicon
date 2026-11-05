@extends('layouts.app')
@section('title', 'Dokumentasi Foto')
@section('heading', 'Dokumentasi Foto')
@section('subheading', $asked ? $photos->total().' dari '.$total.' foto' : $total.' foto')
@section('actions')
    @can('photo.create')
        <a href="{{ route('photos.create') }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Unggah Foto</a>
    @endcan
@endsection
@section('content')
    <form method="GET" action="{{ route('photos.index') }}" x-data="{}" class="mb-6 flex flex-wrap items-center gap-3">
        <div class="min-w-0 basis-64 flex-1">
            <label for="photo-search" class="sr-only">Cari judul foto</label>
            <div class="relative">
                @include('partials.search-icon')
                <input id="photo-search" type="search" name="q" value="{{ $term }}" placeholder="Cari judul foto…"
                       class="input bg-white w-full ps-9">
            </div>
        </div>
        <div class="min-w-0 max-w-full">
            <label for="photo-project" class="sr-only">Proyek</label>
            <select id="photo-project" name="proyek" x-on:change="$el.form.submit()" class="max-w-full rounded-md border border-ink-200 bg-white py-2 pl-3 pr-8 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
                <option value="">Semua Proyek</option>
                @foreach ($projects as $project)<option value="{{ $project }}" @selected($proyek === $project)>{{ $project }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Cari</button>
        @if ($asked)<a href="{{ route('photos.index') }}" class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-600 hover:bg-ink-50">Bersihkan</a>@endif
    </form>
    @if ($photos->isEmpty())
        @include('partials.empty', ['icon' => 'photo', 'message' => $asked ? 'Tidak ada foto yang cocok dengan pencarian itu.' : 'Belum ada foto di galeri.'])
    @else
        @php
            $viewerPhotos = $photos->map(fn ($photo) => [
                'title' => $photo->title,
                'url' => route('photos.view', $photo),
                'download' => route('photos.download', $photo),
            ])->values();
        @endphp
        <div x-data="photoViewer(@js($viewerPhotos))">
            <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($photos as $photo)
                    <figure class="card min-w-0 gap-0 py-0">
                        <a href="{{ route('photos.view', $photo) }}" target="_blank" rel="noopener" x-on:click.prevent="open({{ $loop->index }}, $event)" aria-label="Perbesar {{ $photo->title }}" class="block aspect-[4/3] bg-ink-50 focus-visible:outline-2 focus-visible:outline-accent">
                            <img src="{{ route('photos.thumbnail', $photo) }}" alt="{{ $photo->title }}" loading="lazy" class="h-full w-full object-cover">
                        </a>
                        <figcaption class="flex flex-1 flex-col gap-2 p-4">
                            <h2 class="break-words text-sm font-semibold">{{ $photo->title }}</h2>
                            <p class="text-xs text-ink-600">{{ $photo->activity_date->translatedFormat('d M Y') }}</p>
                            @if ($photo->proyek)<p class="break-words text-xs text-ink-600">{{ $photo->proyek }}</p>@endif
                            @if ($photo->description)<p class="whitespace-pre-line break-words text-xs leading-relaxed text-ink-600">{{ $photo->description }}</p>@endif
                            <div class="mt-auto flex flex-wrap items-center gap-2 pt-2">
                                @include('partials.action-view', [
                                    'url' => route('photos.view', $photo), 'label' => 'Lihat '.$photo->title,
                                    'blank' => true, 'click' => 'open('.$loop->index.', $event)',
                                ])
                                @include('partials.action-download', ['url' => route('photos.download', $photo), 'label' => 'Unduh '.$photo->title])
                                @canany(['photo.edit', 'photo.delete'])
                                    <span class="ml-auto flex gap-1">
                                        @can('photo.edit')
                                            @include('partials.action-edit', ['url' => route('photos.edit', $photo), 'label' => 'Ubah foto '.$photo->title])
                                        @endcan
                                        @can('photo.delete')
                                            @include('partials.action-delete', ['action' => route('photos.destroy', $photo), 'confirm' => 'Hapus foto ini secara permanen?', 'label' => 'Hapus foto '.$photo->title])
                                        @endcan
                                    </span>
                                @endcanany
                            </div>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
            @include('photos._viewer')
        </div>
        <div class="mt-6">{{ $photos->links() }}</div>
    @endif
@endsection
