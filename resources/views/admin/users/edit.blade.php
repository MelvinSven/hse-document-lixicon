@extends('layouts.app')

@section('title', 'Ubah pengguna')
@section('heading', $user->name)
@section('subheading', $user->username)

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Pengguna', 'url' => route('admin.users.index')],
        ['label' => $user->name],
    ]])
@endsection

@section('content')
    <form action="{{ route('admin.users.update', $user) }}" method="POST" class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        @method('PUT')
        @include('admin.users._fields', ['user' => $user])

        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan perubahan</button>
            <a href="{{ route('admin.users.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Batal</a>
        </div>
    </form>

    @unless ($user->is(auth()->user()))
        <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="mt-6 max-w-xl"
              onsubmit="return confirm('Hapus akun ini?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-sm text-red-700 hover:underline">Hapus akun ini</button>
            <p class="mt-1 text-xs text-ink-600">Arsip dokumen yang mereka unggah tetap ada di arsip, tanpa pemilik.</p>
        </form>
    @endunless
@endsection
