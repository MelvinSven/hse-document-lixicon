@extends('layouts.app')

@section('title', 'Aktivitas')
@section('heading', 'Aktivitas')
@section('subheading', 'Unggahan dan perubahan. Penghapusan tidak dicatat — lihat SPEC.md §8.')

@section('content')
    @if ($entries->isEmpty())
        @include('partials.empty', ['message' => 'Belum ada aktivitas yang tercatat.'])
    @else
        {{-- Ids come from here rather than from the DOM: the page already knows
             which rows it drew. Strings, because that is what a checkbox value
             is, and x-model compares them as it finds them. --}}
        <div x-data="activityBulk(@js($entries->pluck('id')->map(fn ($id) => (string) $id)->all()))">
            {{-- Outside the table, deliberately. The cells carry their own per-row
                 delete forms, so a form wrapped around the table would be a
                 nested form; the checkboxes reach this one by id instead. --}}
            <form id="activity-bulk" method="POST" action="{{ route('activity.destroyMany') }}"
                  x-on:submit="confirmDelete($event)">
                @csrf
                @method('DELETE')
            </form>

            <div class="mb-3 flex flex-wrap items-center gap-3">
                <button type="submit" form="activity-bulk" :disabled="! selected.length"
                        class="rounded-md bg-red-700 px-3 py-2 text-sm font-medium text-white transition hover:bg-red-800 disabled:cursor-not-allowed disabled:opacity-40">
                    <span x-text="selected.length ? 'Hapus ' + selected.length + ' terpilih' : 'Hapus terpilih'"></span>
                </button>

                {{-- Says what the header tick box actually covers. The log
                     paginates at 50, and a "semua" that quietly meant every page
                     would be a trapdoor rather than a checkbox. --}}
                <p class="text-xs text-ink-600">
                    <span x-text="selected.length"></span> dari {{ $entries->count() }} entri di halaman ini dipilih
                    @if ($entries->hasPages())
                        <span class="text-ink-400">· {{ $entries->total() }} entri seluruhnya</span>
                    @endif
                </p>
            </div>

            <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
                <table class="sheet min-w-full text-sm">
                    <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                        <tr>
                            <th class="w-10 px-3 py-2">
                                {{-- indeterminate is a property with no attribute
                                     behind it, so x-effect sets it rather than a
                                     : binding. --}}
                                <input type="checkbox" aria-label="Pilih semua entri di halaman ini"
                                       class="h-4 w-4 rounded border-ink-200 text-accent focus:ring-accent"
                                       :checked="allSelected"
                                       x-effect="$el.indeterminate = someSelected"
                                       x-on:change="toggleAll($event.target.checked)">
                            </th>
                            <th class="px-3 py-2">Waktu</th>
                            {{-- "Jenis", not "Aksi": the control column below carries
                                 that name here as it does on every other table. --}}
                            <th class="px-3 py-2">Jenis</th>
                            <th class="px-3 py-2">Rincian</th>
                            <th class="px-3 py-2">Oleh</th>
                            {{-- No @can around it: the whole page is admin-only, so
                                 every reader of this table may also prune it. --}}
                            <th class="px-3 py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            <tr>
                                <td class="px-3 py-2">
                                    <input type="checkbox" form="activity-bulk" name="ids[]" value="{{ $entry->id }}"
                                           x-model="selected"
                                           aria-label="Pilih entri {{ $entry->created_at->translatedFormat('d M Y H:i') }}"
                                           class="h-4 w-4 rounded border-ink-200 text-accent focus:ring-accent">
                                </td>
                                <td class="tnum px-3 py-2 whitespace-nowrap text-ink-600">{{ $entry->created_at->translatedFormat('d M Y H:i') }}</td>
                                <td class="px-3 py-2">
                                    <span class="rounded bg-ink-100 px-1.5 py-0.5 text-xs font-medium text-ink-800">{{ $entry->action }}</span>
                                </td>
                                <td class="px-3 py-2 text-ink-800">{{ $entry->description }}</td>
                                <td class="px-3 py-2 whitespace-nowrap text-ink-600">{{ $entry->user?->name ?? 'tidak diketahui' }}</td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-1">
                                        @include('partials.action-delete', [
                                            'action' => route('activity.destroy', $entry),
                                            'confirm' => 'Hapus entri aktivitas ini secara permanen? Catatan ini tidak dapat dipulihkan.',
                                            'label' => 'Hapus entri aktivitas '.$entry->created_at->translatedFormat('d M Y H:i'),
                                        ])
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">{{ $entries->links() }}</div>
    @endif
@endsection
