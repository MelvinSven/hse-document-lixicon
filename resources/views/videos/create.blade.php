@extends('layouts.app')

@section('title', 'Tambah Video')
@section('heading', 'Tambah Video')

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Video', 'url' => route('videos.index')],
        ['label' => 'Tambah Video'],
    ]])
@endsection

@section('content')
    {{-- The whole form is one component, because the preview is a reading of
         the link field: paste a URL and the player appears beside it, so a
         wrong link is caught here rather than on the gallery. The parse is the
         same one Video::youtubeId does server side — this half is presentation,
         and the store route is what actually decides. --}}
    <form x-data="videoForm({ url: @js(old('youtube_url', '')) })"
          action="{{ route('videos.store') }}" method="POST"
          class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        @include('videos._fields', ['video' => null])

        <div class="flex gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan Video</button>
            <a href="{{ route('videos.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Batal</a>
        </div>
    </form>
@endsection
