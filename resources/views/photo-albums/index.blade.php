@extends('layouts.app')
@section('title', 'Dokumentasi Foto')
@section('heading', 'Dokumentasi Foto')
@section('subheading', $asked ? $albums->total().' dari '.$total.' album' : $total.' album')
@section('actions')
    @can('manage-photo-albums')
        <a href="{{ route('photo-albums.create') }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Tambah Album</a>
    @endcan
@endsection
@section('content')
    <form method="GET" action="{{ route('photo-albums.index') }}" x-data="{}" class="mb-6 flex flex-wrap items-center gap-3">
        <div class="min-w-0 basis-64 flex-1">
            <label for="album-search" class="sr-only">Cari judul album</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-600">
                    @include('partials.icon', ['name' => 'search', 'class' => 'h-[18px] w-[18px]'])
                </span>
                <input id="album-search" type="search" name="q" value="{{ $term }}" placeholder="Cari judul album…"
                       class="w-full rounded-md border border-ink-200 bg-white py-2 pl-10 pr-3 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
            </div>
        </div>
        <div class="min-w-0 max-w-full">
            <label for="album-project" class="sr-only">Proyek</label>
            <select id="album-project" name="proyek" x-on:change="$el.form.submit()" class="max-w-full rounded-md border border-ink-200 bg-white py-2 pl-3 pr-8 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
                <option value="">Semua Proyek</option>
                @foreach ($projects as $project)<option value="{{ $project }}" @selected($proyek === $project)>{{ $project }}</option>@endforeach
            </select>
        </div>
        <button class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Cari</button>
        @if ($asked)<a href="{{ route('photo-albums.index') }}" class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-600 hover:bg-ink-50">Bersihkan</a>@endif
    </form>
    @if ($albums->isEmpty())
        @include('partials.empty', ['icon' => 'photo', 'message' => $asked ? 'Tidak ada album yang cocok dengan pencarian itu.' : 'Belum ada album foto.'])
    @else
        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($albums as $album)
                <article class="flex min-w-0 flex-col overflow-hidden rounded-lg border border-ink-200 bg-white">
                    <a href="{{ route('photo-albums.show', $album) }}" aria-label="Buka album {{ $album->title }}" class="block aspect-[4/3] bg-ink-50 focus-visible:outline-2 focus-visible:outline-accent">
                        @if ($album->coverPhoto)
                            <img src="{{ route('photos.thumbnail', $album->coverPhoto) }}" alt="{{ $album->title }}" loading="lazy" class="h-full w-full object-cover">
                        @else
                            <span class="flex h-full flex-col items-center justify-center gap-2 text-ink-600">
                                @include('partials.icon', ['name' => 'photo', 'class' => 'h-10 w-10'])
                                <span class="text-sm">Belum ada foto</span>
                            </span>
                        @endif
                    </a>
                    <div class="flex flex-1 flex-col gap-2 p-4">
                        <h2 class="break-words text-sm font-semibold"><a href="{{ route('photo-albums.show', $album) }}" class="hover:text-accent">{{ $album->title }}</a></h2>
                        <p class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-ink-600"><span>{{ $album->activity_date->translatedFormat('d M Y') }}</span><span>{{ $album->photos_count }} foto</span></p>
                        @if ($album->proyek)<p class="break-words text-xs text-ink-600">{{ $album->proyek }}</p>@endif
                        <div class="mt-auto flex flex-wrap items-center gap-2 pt-2">
                            @include('partials.action-view', ['url' => route('photo-albums.show', $album), 'label' => 'Buka album '.$album->title])
                            @can('manage-photo-albums')
                                <span class="ml-auto flex gap-1">
                                    @include('partials.action-edit', ['url' => route('photo-albums.edit', $album), 'label' => 'Ubah album '.$album->title])
                                    @include('partials.action-delete', ['action' => route('photo-albums.destroy', $album), 'confirm' => 'Hapus album ini beserta seluruh fotonya secara permanen?', 'label' => 'Hapus album '.$album->title])
                                </span>
                            @endcan
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-6">{{ $albums->links() }}</div>
    @endif
@endsection
