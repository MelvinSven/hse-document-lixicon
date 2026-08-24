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

        <div x-data="{}" x-show="! $store.finder.active"
             class="overflow-hidden rounded-lg border border-ink-200 bg-white">
            <table class="sheet min-w-full text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                    <tr>
                        <th class="px-3 py-2">Kode SOP</th>
                        <th class="px-3 py-2">Nama SOP</th>
                        <th class="px-3 py-2">Revisi</th>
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
                            <td class="tnum px-3 py-2 text-right text-ink-600">{{ $sop->forms_count }}</td>
                            @if ($canWriteSops)
                                <td class="px-3 py-2">
                                    <div class="flex items-center justify-end gap-1">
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

    {{-- Outside the @if and outside the finder's swap: the one line worth
         reading on an empty archive, a full one, or a search that found
         nothing is the one that says who to ask.

         Recessed rather than white: a second white card directly under the
         sheet reads as more table. Tinted one step below the page keeps it
         legible without competing with the register above it. --}}
    <div class="mt-8 flex items-start gap-3 rounded-lg border border-ink-200 bg-ink-50 px-4 py-3.5">
        <svg class="mt-px h-5 w-5 shrink-0 text-accent" fill="none" viewBox="0 0 24 24"
             stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z"/>
        </svg>
        <p class="text-sm text-ink-600">
            {{-- One emphasis, on the question. Bolding IT Support as well left
                 the line reading in patches. --}}
            <span class="font-medium text-ink-900">Butuh bantuan?</span>
            hubungi tim IT Support jika mengalami kendala
        </p>
    </div>
@endsection
