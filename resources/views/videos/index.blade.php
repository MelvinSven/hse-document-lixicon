@extends('layouts.app')

@section('title', 'Video')
@section('heading', 'Video')
@section('subheading', $videos->total().' video')

@section('actions')
    {{-- Admin only, and the route says so too. This just keeps a button off the
         page that would 403 anyway — the same rule the navigation bar follows
         for Aktivitas, Pengguna and Peran. --}}
    @can('administer')
        <a href="{{ route('videos.create') }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Tambah Video</a>
    @endcan
@endsection

@section('content')
    @if ($videos->isEmpty())
        @include('partials.empty', [
            'icon' => 'video',
            'message' => 'Belum ada video di galeri.',
        ])
    @else
        {{-- Cards rather than a sheet. This is the one screen of the archive
             that is not a register: a video is read by looking at it, so the
             player is the row and the metadata sits under it. That is also why
             .sheet is nowhere on this page. --}}
        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($videos as $video)
                {{-- One component per card, so two players on one screen keep
                     their own play state. --}}
                <article x-data="videoPlayer()"
                         class="flex flex-col overflow-hidden rounded-lg border border-ink-200 bg-white">
                    {{-- 16:9, which is what YouTube serves. Fixed by ratio
                         rather than by height so the frame never letterboxes as
                         the grid narrows. --}}
                    <div class="aspect-video w-full bg-ink-900">
                        {{-- src is built from the stored id, never from the
                             stored URL — see Video::embedUrl. allow lists
                             autoplay because the Putar button below drives the
                             player over postMessage, and fullscreen because the
                             Layar Penuh button asks the frame itself. --}}
                        <iframe x-ref="frame" x-on:load="listen()"
                                src="{{ $video->embedUrl() }}"
                                title="{{ $video->title }}"
                                loading="lazy"
                                referrerpolicy="strict-origin-when-cross-origin"
                                allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen
                                class="h-full w-full border-0"></iframe>
                    </div>

                    <div class="flex flex-1 flex-col gap-2 p-4">
                        <h2 class="text-sm font-semibold text-ink-900">{{ $video->title }}</h2>

                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-600">
                            <span class="tnum">{{ $video->video_date->translatedFormat('d M Y') }}</span>
                            <span class="text-ink-200">&middot;</span>
                            <span class="rounded bg-ink-50 px-1.5 py-0.5 text-ink-800">{{ $video->proyek }}</span>
                        </div>

                        @if ($video->description)
                            <p class="text-xs leading-relaxed text-ink-600">{{ $video->description }}</p>
                        @endif

                        {{-- Pushed to the bottom of the card, so a long
                             description and a short one still line their
                             controls up across a row. --}}
                        <div class="mt-auto flex flex-wrap items-center gap-1.5 pt-2">
                            {{-- Play and pause are one button. They are one
                                 state, and a pair of them would leave the dead
                                 one on screen at all times. The label follows
                                 the player rather than the last click: YouTube's
                                 own controls are still there under the pointer,
                                 and this listens for them — see videoPlayer. --}}
                            <button type="button" x-on:click="toggle()"
                                    :title="playing ? 'Jeda' : 'Putar'"
                                    class="inline-flex items-center gap-1.5 rounded border border-ink-200 bg-white px-2.5 py-1.5 text-xs text-ink-800 transition hover:border-accent hover:text-accent">
                                <span x-show="! playing">
                                    @include('partials.icon', ['name' => 'play', 'class' => 'h-3.5 w-3.5'])
                                </span>
                                <span x-show="playing" x-cloak>
                                    @include('partials.icon', ['name' => 'pause', 'class' => 'h-3.5 w-3.5'])
                                </span>
                                <span x-text="playing ? 'Jeda' : 'Putar'">Putar</span>
                            </button>

                            <button type="button" x-on:click="fullscreen()" title="Layar penuh"
                                    class="inline-flex items-center gap-1.5 rounded border border-ink-200 bg-white px-2.5 py-1.5 text-xs text-ink-800 transition hover:border-accent hover:text-accent">
                                @include('partials.icon', ['name' => 'fullscreen', 'class' => 'h-3.5 w-3.5'])
                                Layar Penuh
                            </button>

                            @can('administer')
                                {{-- Ubah beside Hapus, in the order the rest of
                                     the archive puts them: the correction
                                     before the removal. --}}
                                <span class="ml-auto flex items-center gap-1">
                                    @include('partials.action-edit', [
                                        'url' => route('videos.edit', $video),
                                        'label' => 'Ubah '.$video->title,
                                    ])
                                    @include('partials.action-delete', [
                                        'action' => route('videos.destroy', $video),
                                        'confirm' => 'Hapus video ini dari galeri?',
                                        'label' => 'Hapus '.$video->title,
                                    ])
                                </span>
                            @endcan
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $videos->links() }}</div>
    @endif
@endsection
