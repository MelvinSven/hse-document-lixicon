@extends('layouts.app')
@section('title', 'Unggah Foto')
@section('heading', 'Unggah Foto')
@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Dokumentasi Foto', 'url' => route('photos.index')],
        ['label' => 'Unggah Foto'],
    ]])
@endsection
@section('content')
    <form action="{{ route('photos.store') }}" method="POST" enctype="multipart/form-data"
          x-data="photoForm()" x-on:submit="busy = true" x-on:pageshow.window="busy = false"
          class="card max-w-2xl gap-5 overflow-visible px-6">
        @csrf
        <div>
            <label for="photo-file" class="block text-sm font-medium text-ink-800">Foto</label>
            <p id="photo-help" class="mt-1 text-sm text-ink-600">Pilih satu foto JPG, PNG, atau WebP, maksimal 10 MB.</p>
            <input id="photo-file" x-ref="file" name="file" type="file" required
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-describedby="photo-help photo-error"
                   x-on:change="select($event.target.files)"
                   class="input mt-3 bg-white file:mr-3 file:cursor-pointer file:rounded-sm file:bg-ink-100 file:px-3">
            <p id="photo-error" x-text="error" x-show="error" x-cloak role="alert" class="mt-2 text-sm text-red-700"></p>
            <template x-if="preview"><img :src="preview" alt="Pratinjau foto yang dipilih" class="mt-4 max-h-72 w-full rounded-md bg-ink-50 object-contain"></template>
        </div>
        @include('photos._fields', ['photo' => null])
        <div class="flex flex-wrap gap-2 pt-2">
            <button type="submit" :disabled="busy" x-text="busy ? 'Mengunggah…' : 'Unggah foto'" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark disabled:cursor-not-allowed disabled:opacity-50">Unggah foto</button>
            <a href="{{ route('photos.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 hover:bg-ink-50">Batal</a>
        </div>
    </form>
@endsection
