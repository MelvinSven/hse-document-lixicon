@extends('layouts.app')

@section('title', 'Tambah pengguna')
@section('heading', 'Tambah pengguna')

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Pengguna', 'url' => route('admin.users.index')],
        ['label' => 'Tambah pengguna'],
    ]])
@endsection

@section('content')
    <form action="{{ route('admin.users.store') }}" method="POST" class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        @include('admin.users._fields', ['user' => null])

        <div class="flex gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan pengguna</button>
            <a href="{{ route('admin.users.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Batal</a>
        </div>
    </form>
@endsection
