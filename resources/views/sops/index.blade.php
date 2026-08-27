@extends('layouts.app')

@section('title', 'Master List')
@section('heading', 'Master List')
@section('subheading', $sops->count().' SOP · '.$sops->sum('records_count').' arsip dokumen')

@section('actions')
    {{-- Any department may add to the register (PRs/user-roles.md line 15).
         Changing a row already on it is full-access only, and that gate is the
         Aksi column below, not this button. --}}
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
             of step and the table renders with mismatched column counts. Read
             off the first row rather than per row, which is the same answer:
             SopPolicy::update is a flat false and the Gate::before bypass a
             flat true, so nobody edits one SOP and not another. Not 'create' —
             every department may add an SOP, and none may edit one. --}}
        @php($canEditSops = auth()->user()->can('update', $sops->first()))
        {{-- Second flag, same rule: header and cells read it together. Not
             $canEditSops — that reaches every full-access role, and Kategori is
             the Admin's view of the grant matrix. --}}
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
                        <th class="px-3 py-2">Dokumen SOP</th>
                        @if ($canEditSops)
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
                            {{-- The procedure itself, one click from the register
                                 that names it. No @can around it: every row here
                                 has been through Sop::visibleTo, and
                                 SopDocumentPolicy::view asks the same question of
                                 the route behind the link. Filing one is
                                 Admin/HRD and lives on the SOP's own page — a
                                 file dialog does not belong on 25 rows. --}}
                            <td class="px-3 py-2 whitespace-nowrap">
                                @if ($sop->currentDocument)
                                    @include('partials.action-download', [
                                        'url' => route('documents.download', $sop->currentDocument),
                                        'label' => 'Unduh dokumen SOP '.$sop->codeWithRevision().' ('.$sop->currentDocument->original_filename.')',
                                    ])
                                @else
                                    <span class="text-xs text-ink-400">Tidak ada</span>
                                @endif
                            </td>
                            @if ($canEditSops)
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
