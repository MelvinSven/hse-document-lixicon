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
    @php($canDelete = ! $user->is(auth()->user()))

    <form action="{{ route('admin.users.update', $user) }}" method="POST" class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        @method('PUT')
        @include('admin.users._fields', ['user' => $user])

        <div class="flex flex-wrap items-center gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan perubahan</button>
            <a href="{{ route('admin.users.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Batal</a>

            {{-- Nobody deletes the account they are signed in as. The route
                 guards it too; this only keeps a button off the page that
                 would come straight back with an error. --}}
            @if ($canDelete)
                @include('partials.action-delete-button', [
                    'form' => 'user-delete',
                    'label' => 'Hapus akun ini',
                ])
            @endif
        </div>

        @if ($canDelete)
            <p class="text-xs text-ink-600">Arsip dokumen yang mereka unggah tetap ada di arsip, tanpa pemilik.</p>
        @endif
    </form>

    @if ($canDelete)
        @include('partials.delete-form', [
            'id' => 'user-delete',
            'action' => route('admin.users.destroy', $user),
            'confirm' => 'Hapus akun ini?',
        ])
    @endif
@endsection
