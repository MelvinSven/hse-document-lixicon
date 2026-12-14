@extends('layouts.app')

@section('title', 'Ubah proyek')
@section('heading', $project->name)

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Proyek', 'url' => route('admin.projects.index')],
        ['label' => $project->name],
    ]])
@endsection

@section('content')
    <form action="{{ route('admin.projects.update', $project) }}" method="POST" class="card max-w-2xl gap-5 overflow-visible px-6">
        @csrf
        @method('PUT')
        @include('admin.projects._fields', ['project' => $project])

        <div class="flex flex-wrap items-center gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan perubahan</button>
            <a href="{{ route('admin.projects.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Batal</a>
            @include('partials.action-delete-button', [
                'form' => 'project-delete',
                'label' => 'Hapus proyek ini',
            ])
        </div>
    </form>

    @include('partials.delete-form', [
        'id' => 'project-delete',
        'action' => route('admin.projects.destroy', $project),
        'confirm' => 'Hapus proyek ini? Penggunanya tetap ada, tanpa proyek.',
    ])
@endsection
