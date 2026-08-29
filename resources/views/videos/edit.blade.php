@extends('layouts.app')

@section('title', 'Ubah Video')
@section('heading', 'Ubah Video')

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Video', 'url' => route('videos.index')],
        ['label' => $video->title, 'url' => route('videos.index')],
        ['label' => 'Ubah'],
    ]])
@endsection

@section('content')
    {{-- Same component the add screen carries, seeded with the link on file:
         the preview answers the box as it is edited, so a link swapped for the
         wrong video is caught here rather than on the gallery. --}}
    <form x-data="videoForm({ url: @js(old('youtube_url', $video->youtube_url)) })"
          action="{{ route('videos.update', $video) }}" method="POST"
          class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        @method('PUT')
        @include('videos._fields', ['video' => $video])

        <div class="flex flex-wrap items-center gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan perubahan</button>
            <a href="{{ route('videos.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Batal</a>

            {{-- Submits the detached form below. Nothing is deleted on
                 YouTube — this archive never held the file. --}}
            @include('partials.action-delete-button', [
                'form' => 'video-delete',
                'label' => 'Hapus video ini',
            ])
        </div>

        <p class="text-xs text-ink-600">Menghapus hanya membuang entri di galeri; videonya tetap ada di YouTube.</p>
    </form>

    @include('partials.delete-form', [
        'id' => 'video-delete',
        'action' => route('videos.destroy', $video),
        'confirm' => 'Hapus video ini dari galeri?',
    ])
@endsection
