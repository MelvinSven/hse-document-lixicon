@extends('layouts.app')

@section('title', 'Proyek')
@section('heading', 'Proyek')
@section('subheading', $projects->count().' proyek')

@section('actions')
    <a href="{{ route('admin.projects.create') }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Tambah proyek</a>
@endsection

@section('content')
    <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
        <table class="sheet text-sm">
            <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                <tr>
                    <th class="px-3 py-2">Nama Proyek</th>
                    <th class="px-3 py-2">Pengguna</th>
                    <th class="px-3 py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($projects as $project)
                    <tr class="transition">
                        <td class="px-3 py-2 font-medium">{{ $project->name }}</td>
                        <td class="px-3 py-2">{{ $project->users->pluck('username')->join(', ') ?: '—' }}</td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-1">
                                @include('partials.action-edit', [
                                    'url' => route('admin.projects.edit', $project),
                                    'label' => 'Ubah '.$project->name,
                                ])
                                @include('partials.action-delete', [
                                    'action' => route('admin.projects.destroy', $project),
                                    'confirm' => 'Hapus proyek ini? Penggunanya tetap ada, tanpa proyek.',
                                    'label' => 'Hapus '.$project->name,
                                ])
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-3 py-6 text-center text-ink-600">Belum ada proyek.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
