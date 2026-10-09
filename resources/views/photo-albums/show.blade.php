@extends('layouts.app')
@section('title', $album->title)
@section('heading', $album->title)
@section('subheading', $album->activity_date->translatedFormat('d M Y').' · '.$album->photos->count().' foto')
@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Dokumentasi Foto', 'url' => route('photo-albums.index')],
        ['label' => $album->title],
    ]])
@endsection
@section('actions')
    @can('manage-photo-albums')
        <a href="{{ route('photo-albums.edit', $album) }}" class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 hover:bg-ink-50">Ubah album</a>
    @endcan
@endsection
@section('content')
    @if ($album->proyek || $album->description)
        <div class="mb-6 max-w-3xl space-y-2 break-words">
            @if ($album->proyek)<p class="text-sm text-ink-600">Proyek: <span class="font-medium text-ink-800">{{ $album->proyek }}</span></p>@endif
            @if ($album->description)<p class="whitespace-pre-line text-sm leading-relaxed text-ink-600">{{ $album->description }}</p>@endif
        </div>
    @endif
    @can('manage-photo-albums')
        @include('photo-albums._uploader')
    @endcan
    @if ($album->photos->isEmpty())
        @include('partials.empty', ['icon' => 'photo', 'message' => 'Belum ada foto di album ini.'])
    @else
        @php
            $viewerPhotos = $album->photos->map(fn ($photo) => [
                'name' => $photo->original_name,
                'url' => route('photos.view', $photo),
                'download' => route('photos.download', $photo),
            ])->values();
        @endphp
        <div x-data="photoViewer(@js($viewerPhotos))">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($album->photos as $photo)
                    <figure class="min-w-0 overflow-hidden rounded-lg border border-ink-200 bg-white">
                        <a href="{{ route('photos.view', $photo) }}" target="_blank" rel="noopener" x-on:click.prevent="open({{ $loop->index }}, $event)" aria-label="Perbesar {{ $photo->original_name }}" class="block aspect-[4/3] bg-ink-50 focus-visible:outline-2 focus-visible:outline-accent">
                            <img src="{{ route('photos.thumbnail', $photo) }}" alt="{{ $photo->original_name }}" loading="lazy" class="h-full w-full object-cover">
                        </a>
                        <figcaption class="space-y-3 p-3">
                            <p class="break-words text-xs text-ink-600">{{ $photo->original_name }}</p>
                            <div class="flex items-center justify-between gap-2">
                                @include('partials.action-download', ['url' => route('photos.download', $photo), 'label' => 'Unduh '.$photo->original_name])
                                @can('manage-photo-albums')
                                    @include('partials.action-delete', ['action' => route('photos.destroy', $photo), 'confirm' => 'Hapus foto ini secara permanen?', 'label' => 'Hapus '.$photo->original_name])
                                @endcan
                            </div>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
            <dialog x-ref="dialog" aria-label="Pratinjau foto" class="photo-dialog fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-6xl rounded-lg bg-ink-900 p-0 text-white"
                    x-on:click="if ($event.target === $refs.dialog) close()"
                    x-on:cancel.prevent="close()" x-on:keydown.left.prevent="previous()" x-on:keydown.right.prevent="next()">
                <div class="flex items-center justify-between gap-4 p-4">
                    <p x-text="current.name" class="min-w-0 break-words text-sm"></p>
                    <button type="button" autofocus x-on:click="close()" aria-label="Tutup pratinjau" class="shrink-0 rounded-md p-2 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white">
                        @include('partials.icon', ['name' => 'close', 'class' => 'h-5 w-5'])
                    </button>
                </div>
                <img :src="opened ? current.url : null" :alt="current.name" class="h-[60vh] w-full object-contain">
                <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="flex items-center gap-3">
                        <button type="button" x-on:click="previous()" :disabled="index === 0" aria-label="Foto sebelumnya" class="rounded-md border border-white/30 p-2 hover:bg-white/10 disabled:opacity-40">
                            @include('partials.icon', ['name' => 'chevron-left', 'class' => 'h-5 w-5'])
                        </button>
                        <span x-text="(index + 1)+' / '+photos.length" class="tnum text-sm" aria-live="polite"></span>
                        <button type="button" x-on:click="next()" :disabled="index === photos.length - 1" aria-label="Foto berikutnya" class="rounded-md border border-white/30 p-2 hover:bg-white/10 disabled:opacity-40">
                            @include('partials.icon', ['name' => 'chevron-right', 'class' => 'h-5 w-5'])
                        </button>
                    </div>
                    <a :href="current.download" class="rounded-md border border-white/30 px-3 py-2 text-sm hover:bg-white/10">Unduh foto asli</a>
                </div>
            </dialog>
        </div>
    @endif
@endsection
