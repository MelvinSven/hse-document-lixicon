@extends('layouts.app')

@section('title', 'Master List')
@section('heading', 'Master List')
@section('subheading', $sops->count().' SOP · '.$sops->sum('records_count').' rekaman terarsip')

@section('actions')
    {{-- The master list is the controlled document register: only an Admin
         changes what is on it. Forms below it stay open to their department. --}}
    @can('create', App\Models\Sop::class)
        <a href="{{ route('sops.create') }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Tambah SOP</a>
    @endcan
@endsection

@section('content')
    @include('sops._finder', ['forms' => $forms])

    @if ($sops->isEmpty())
        @include('partials.empty', ['message' => 'Belum ada SOP. Tambahkan yang pertama untuk memulai.'])
    @else
        {{-- Swapped out while the finder has a query. No x-cloak here: the SOP
             table is the default view, so it should be visible before Alpine
             boots and stay visible if the JS never runs at all. --}}
        {{-- One flag drives the header and the cells together: let them fall out
             of step and the table renders with mismatched column counts. --}}
        @php($canWriteSops = auth()->user()->can('create', App\Models\Sop::class))
        {{-- Second flag, same rule: header and cells read it together. Not
             $canWriteSops — the Gate::before hands that to every full-access
             role, and Kategori is the Admin's view of the grant matrix. --}}
        @php($showKategori = ! is_null($categories))

        <div x-data="{}" x-show="! $store.finder.active"
             class="overflow-hidden rounded-lg border border-ink-200 bg-white">
            <table class="sheet min-w-full text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                    <tr>
                        <th class="px-3 py-2">Kode SOP</th>
                        <th class="px-3 py-2">Nama SOP</th>
                        <th class="px-3 py-2">Revisi</th>
                        @if ($showKategori)
                            <th class="px-3 py-2">Kategori</th>
                        @endif
                        <th class="px-3 py-2 text-right">Formulir</th>
                        @if ($canWriteSops)
                            <th class="px-3 py-2">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sops as $sop)
                        <tr class="transition">
                            <td class="px-3 py-2 font-mono text-xs text-ink-800">
                                <a href="{{ route('sops.show', $sop) }}" class="hover:text-accent hover:underline">{{ $sop->sop_code }}</a>
                            </td>
                            <td class="px-3 py-2">
                                <a href="{{ route('sops.show', $sop) }}" class="font-medium hover:text-accent hover:underline">{{ $sop->sop_name }}</a>
                            </td>
                            <td class="px-3 py-2 text-ink-600">{{ $sop->current_revision }}</td>
                            @if ($showKategori)
                                {{-- Keyed on the code: a grant covers every revision,
                                     so two rows of one SOP list the same roles. --}}
                                @php($roles = $categories[$sop->sop_code] ?? [])
                                <td class="px-3 py-2 text-ink-600">
                                    @forelse ($roles as $role)
                                        <span class="mr-1 inline-block rounded bg-ink-50 px-1.5 py-0.5 text-xs text-ink-800">{{ $role }}</span>
                                    @empty
                                        <span class="text-ink-400">&mdash;</span>
                                    @endforelse
                                </td>
                            @endif
                            <td class="tnum px-3 py-2 text-right text-ink-600">{{ $sop->forms_count }}</td>
                            @if ($canWriteSops)
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-1">
                                        @include('partials.action-edit', [
                                            'url' => route('sops.edit', $sop),
                                            'label' => 'Ubah '.$sop->codeWithRevision(),
                                        ])
                                        @include('partials.action-delete', [
                                            'action' => route('sops.destroy', $sop),
                                            'confirm' => 'Hapus SOP ini secara permanen?',
                                            'label' => 'Hapus '.$sop->codeWithRevision(),
                                        ])
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
