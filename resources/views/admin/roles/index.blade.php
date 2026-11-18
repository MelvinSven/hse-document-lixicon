@extends('layouts.app')

@section('title', 'Peran')
@section('heading', 'Peran')
@section('subheading', 'SOP mana yang boleh dibuka, diunggahi, dan diubah tiap departemen, serta akses galeri Video dan Foto.')

@section('actions')
    <!-- <a href="{{ route('admin.users.index') }}" class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Pengguna</a> -->
@endsection

@section('content')
    <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
        <table class="sheet text-sm">
            <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                <tr>
                    <th class="px-3 py-2">Peran</th>
                    <th class="px-3 py-2 text-right">SOP</th>
                    <th class="px-3 py-2 text-center">TBM</th>
                    <th class="px-3 py-2 text-right">Pengguna</th>
                    <th class="px-3 py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($roles as $role)
                    <tr class="transition">
                        <td class="px-3 py-2 font-medium">{{ $role->name }}</td>
                        <td class="tnum px-3 py-2 text-right text-ink-600">
                            {{ $role->has_full_access || $role->is_admin ? 'Semua' : $role->sop_access_count }}
                        </td>
                        <td class="px-3 py-2 text-center text-ink-600">{{ $role->has_full_access || $role->is_admin || $role->can_tbm ? '✓' : '–' }}</td>
                        <td class="tnum px-3 py-2 text-right text-ink-600">{{ $role->users_count }}</td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-1">
                                @if ($role->is_admin)
                                    <span class="text-xs text-ink-400">Akses penuh</span>
                                @else
                                    @include('partials.action-edit', [
                                        'url' => route('admin.roles.edit', $role),
                                        'label' => 'Ubah akses untuk '.$role->name,
                                    ])
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
