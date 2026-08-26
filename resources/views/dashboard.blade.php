@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'Ringkasan arsip yang dapat Anda akses · '.now()->translatedFormat('l, d F Y'))

@section('actions')
    <a href="{{ route('records.index') }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Unggah rekaman</a>
@endsection

@section('content')
    {{-- Every figure below is scoped by the same visibleTo() the listings use.
         A count is a disclosure: an archive-wide total on a department's screen
         would say how much another department has filed. --}}
    @php($tiles = [
        [
            'label' => 'Total SOP',
            'value' => $sopCount,
            'hint' => 'Setiap revisi dihitung terpisah',
        ],
        [
            'label' => 'Total formulir',
            'value' => $formCount,
            'hint' => 'Di seluruh SOP yang dapat Anda akses',
        ],
        [
            'label' => 'Total rekaman terarsip',
            'value' => $recordCount,
            'hint' => $storageUsed.' terpakai',
        ],
        [
            'label' => 'Rekaman bulan ini',
            'value' => $recordsThisMonth,
            'hint' => 'Diunggah selama '.now()->translatedFormat('F Y'),
        ],
    ])

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($tiles as $tile)
            {{-- Proportional figures, deliberately not .tnum: tabular widths make
                 a three-digit number look loose at this size. Tabular stays in
                 the tables, where digits have to line up down a column. --}}
            <div class="rounded-lg border border-ink-200 bg-white px-4 py-3.5">
                <p class="text-xs font-medium text-ink-600">{{ $tile['label'] }}</p>
                <p class="mt-1 text-3xl font-semibold tracking-tight text-ink-900">{{ number_format($tile['value'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-ink-400">{{ $tile['hint'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 overflow-hidden rounded-lg border border-ink-200 bg-white">
        <div class="flex items-center justify-between gap-3 border-b border-ink-200 px-4 py-3">
            <div>
                <h2 class="text-sm font-semibold text-ink-900">Unggahan terbaru</h2>
                <p class="mt-0.5 text-xs text-ink-600">Rekaman yang terakhir masuk ke arsip.</p>
            </div>
            <a href="{{ route('records.index') }}" class="shrink-0 text-xs font-medium text-accent hover:underline">Unggah &rarr;</a>
        </div>

        @if ($recentRecords->isEmpty())
            <p class="px-4 py-10 text-center text-sm text-ink-600">Belum ada rekaman yang diunggah.</p>
        @else
            <div class="overflow-x-auto">
                <table class="sheet min-w-full text-sm">
                    <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                        <tr>
                            <th class="px-3 py-2">Judul</th>
                            <th class="px-3 py-2">SOP</th>
                            <th class="px-3 py-2">Oleh</th>
                            <th class="px-3 py-2">Diunggah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentRecords as $record)
                            <tr class="transition">
                                <td class="px-3 py-2">
                                    <a href="{{ route('records.view', $record) }}" target="_blank" rel="noopener"
                                       class="font-medium hover:text-accent hover:underline">{{ $record->title }}</a>
                                    <span class="block font-mono text-xs text-ink-400">{{ $record->form->codeWithRevision() }}</span>
                                </td>
                                <td class="px-3 py-2">
                                    <a href="{{ route('sops.show', $record->form->sop) }}" class="hover:text-accent hover:underline">{{ $record->form->sop->sop_name }}</a>
                                </td>
                                <td class="px-3 py-2 whitespace-nowrap text-ink-600">{{ $record->uploader?->name ?? 'tidak diketahui' }}</td>
                                <td class="tnum px-3 py-2 whitespace-nowrap text-ink-600">{{ $record->created_at->translatedFormat('d M Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Admin only, and on 'administer' rather than on full access: the log's
         subjects are polymorphic and cannot be scoped per role, so HRD reaches
         every document without reaching this. Same gate as /activity. --}}
    @if (! is_null($activity))
        <div class="mt-6 overflow-hidden rounded-lg border border-ink-200 bg-white">
            <div class="flex items-center justify-between gap-3 border-b border-ink-200 px-4 py-3">
                <div>
                    <h2 class="text-sm font-semibold text-ink-900">Aktivitas terbaru</h2>
                    <p class="mt-0.5 text-xs text-ink-600">Unggahan dan perubahan. Penghapusan tidak dicatat — lihat SPEC.md §8.</p>
                </div>
                <a href="{{ route('activity') }}" class="shrink-0 text-xs font-medium text-accent hover:underline">Lihat semua &rarr;</a>
            </div>

            @if ($activity->isEmpty())
                <p class="px-4 py-10 text-center text-sm text-ink-600">Belum ada aktivitas yang tercatat.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="sheet min-w-full text-sm">
                        <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                            <tr>
                                <th class="px-3 py-2">Waktu</th>
                                <th class="px-3 py-2">Jenis</th>
                                <th class="px-3 py-2">Rincian</th>
                                <th class="px-3 py-2">Oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activity as $entry)
                                <tr>
                                    <td class="tnum px-3 py-2 whitespace-nowrap text-ink-600">{{ $entry->created_at->translatedFormat('d M Y H:i') }}</td>
                                    <td class="px-3 py-2">
                                        <span class="rounded bg-ink-100 px-1.5 py-0.5 text-xs font-medium text-ink-800">{{ $entry->action }}</span>
                                    </td>
                                    <td class="px-3 py-2 text-ink-800">{{ $entry->description }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap text-ink-600">{{ $entry->user?->name ?? 'tidak diketahui' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- Moved off the master list on 2026-08-26. It belongs on the screen a user
         opens when something is wrong, not under the register they came to read.

         Recessed rather than white: a second white card directly under the
         panels above reads as more of them. Tinted one step below the page keeps
         it legible without competing with them. --}}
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
