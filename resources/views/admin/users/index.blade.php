@extends('layouts.app')

@section('title', 'Pengguna')
@section('heading', 'Pengguna')
@section('subheading', $users->count().' akun')

@section('actions')
    <a href="{{ route('admin.roles.index') }}" class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Peran</a>
    <a href="{{ route('admin.users.create') }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Tambah pengguna</a>
@endsection

@section('content')
    <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
        <table class="sheet text-sm">
            <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                {{-- No Nama column. Accounts are departmental, so a name is
                     the department's and Peran already says which (2026-08-27).
                     The field itself stays: it is what the archive attributes an
                     upload and a log entry to. --}}
                <tr>
                    <th class="px-3 py-2">Nama Pengguna</th>
                    <th class="px-3 py-2">Peran</th>
                    <th class="px-3 py-2">Proyek</th>
                    <th class="px-3 py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr class="transition">
                        <td class="px-3 py-2 font-medium">{{ $user->username }}</td>
                        <td class="px-3 py-2">
                            {{ $user->role?->name ?? '—' }}
                            @unless ($user->role)
                                <span class="block text-xs text-red-700">Tanpa peran: akun ini tidak dapat mengakses apa pun.</span>
                            @endunless
                        </td>
                        <td class="px-3 py-2">{{ $user->project?->name ?? '—' }}</td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-1">
                                @include('partials.action-edit', [
                                    'url' => route('admin.users.edit', $user),
                                    'label' => 'Ubah '.$user->username,
                                ])
                                @unless ($user->is(auth()->user()))
                                    @include('partials.action-delete', [
                                        'action' => route('admin.users.destroy', $user),
                                        'confirm' => 'Hapus akun ini? Unggahan mereka tetap ada di arsip.',
                                        'label' => 'Hapus '.$user->username,
                                    ])
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
