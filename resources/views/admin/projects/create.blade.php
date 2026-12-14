@extends('layouts.app')

@section('title', 'Tambah proyek')
@section('heading', 'Tambah proyek')

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Proyek', 'url' => route('admin.projects.index')],
        ['label' => 'Tambah proyek'],
    ]])
@endsection

@section('content')
    <form action="{{ route('admin.projects.store') }}" method="POST" class="card max-w-2xl gap-5 overflow-visible px-6">
        @csrf
        @include('admin.projects._fields', ['project' => null])

        <div class="flex gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan proyek</button>
            <a href="{{ route('admin.projects.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Batal</a>
        </div>
    </form>
@endsection
