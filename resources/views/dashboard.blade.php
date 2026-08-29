@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'Ringkasan arsip tanggal '.now()->translatedFormat('l, d F Y'))



@section('content')
    {{-- Every figure below is scoped by the same visibleTo() the listings use.
         A count is a disclosure: an archive-wide total on a department's screen
         would say how much another department has filed. --}}
    {{-- Each tile wears the hue of the thing it counts, the same one its
         navigation link and page heading wear — see layouts/app.blade.php. The
         two record tiles share green on purpose: they count the same thing, and
         a fourth colour here would say they were four different subjects. The
         glyph is what tells them apart. --}}
    @php($tiles = [
        [
            'label' => 'Total SOP',
            'value' => $sopCount,
            'hint' => 'Setiap SOP dalam Master List',
            'icon' => 'register',
            'chip' => 'bg-sop-600',
        ],
        [
            'label' => 'Total Formulir',
            'value' => $formCount,
            'hint' => 'Di seluruh SOP yang dapat Anda akses',
            'icon' => 'form',
            'chip' => 'bg-form-600',
        ],
        [
            'label' => 'Total Arsip Dokumen',
            'value' => $recordCount,
            'hint' => $storageUsed.' terpakai',
            'icon' => 'archive',
            'chip' => 'bg-record-600',
        ],
        [
            'label' => 'Arsip Dokumen Bulan Ini',
            'value' => $recordsThisMonth,
            'hint' => 'Diunggah selama '.now()->translatedFormat('F Y'),
            'icon' => 'calendar',
            'chip' => 'bg-record-600',
        ],
    ])

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($tiles as $tile)
            <div class="rounded-lg border border-ink-200 bg-white px-4 py-3.5">
                <div class="flex justify-between">
                    <p class="text-lg font-medium text-black">{{ $tile['label'] }}</p>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-white {{ $tile['chip'] }}">
                        @include('partials.icon', ['name' => $tile['icon'], 'class' => 'h-6 w-6'])
                    </span>
                </div>
                {{-- Proportional figures, deliberately not .tnum: tabular widths
                     make a three-digit number look loose at this size. Tabular
                     stays in the tables, where digits line up down a column. --}}
                <p class=" text-3xl font-semibold tracking-tight text-ink-900">{{ number_format($tile['value'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-ink-400">{{ $tile['hint'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 overflow-hidden rounded-lg border border-ink-200 bg-white">
        <div class="flex items-center justify-between gap-3 border-b border-ink-200 px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-record-600 text-white">
                    @include('partials.icon', ['name' => 'upload', 'class' => 'h-[18px] w-[18px]'])
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-ink-900">Unggahan terbaru</h2>
                    <p class="mt-0.5 text-xs text-ink-600">Arsip dokumen terbaru</p>
                </div>
            </div>
            {{-- No action button here. Filing is what /unggahan is for, and the
                 navigation bar already carries it; this panel reports. --}}
        </div>

        @if ($recentRecords->isEmpty())
            <p class="px-4 py-10 text-center text-sm text-ink-600">Belum ada arsip dokumen yang diunggah.</p>
        @else
            <div class="overflow-x-auto">
                {{-- sheet-quiet: this table sits inside a titled panel, so the
                     accent band would be a second heading. See app.css. --}}
                <table class="sheet sheet-quiet min-w-full text-sm">
                    <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                        <tr>
                            <th class="px-3 py-2">Judul</th>
                            <th class="px-3 py-2">SOP</th>
                            <th class="px-3 py-2">Formulir</th>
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
                                </td>
                                <td class="px-3 py-2">
                                    <a href="{{ route('sops.show', $record->form->sop) }}" class="hover:text-accent hover:underline">{{ $record->form->sop->sop_name }}</a>
                                </td>
                                {{-- The form this scan was filed against, linked to
                                     its own page — where the rest of what was filed
                                     under it is listed, and where its blank sits
                                     (2026-08-27). The blank itself was here first;
                                     the page it lives on is the more useful answer,
                                     and it carried the record's form code twice.

                                     Which is why the code came out from under Judul:
                                     this column says it, once. --}}
                                <td class="px-3 py-2">
                                    <a href="{{ route('forms.show', $record->form) }}" class="hover:text-accent hover:underline">{{ $record->form->form_name }}</a>
                                    <span class="block font-mono text-xs text-ink-400">{{ $record->form->codeWithRevision() }}</span>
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
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-log-600 text-white">
                        @include('partials.icon', ['name' => 'clock', 'class' => 'h-[18px] w-[18px]'])
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-ink-900">Aktivitas terbaru</h2>
                        <p class="mt-0.5 text-xs text-ink-600">Unggahan dan perubahan terbaru</p>
                    </div>
                </div>
                <a href="{{ route('activity') }}" class="shrink-0 text-xs font-medium text-accent hover:underline">Lihat semua &rarr;</a>
            </div>

            @if ($activity->isEmpty())
                <p class="px-4 py-10 text-center text-sm text-ink-600">Belum ada aktivitas yang tercatat.</p>
            @else
                <div class="overflow-x-auto">
                    {{-- sheet-quiet: this table sits inside a titled panel, so
                         the accent band would be a second heading. See
                         app.css. --}}
                    <table class="sheet sheet-quiet min-w-full text-sm">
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
        {{-- Help is not an area of the archive, so it keeps the accent rather
             than borrowing a hue that means something else. --}}
        <span class="mt-px shrink-0 text-accent">
            @include('partials.icon', ['name' => 'help'])
        </span>
        <p class="text-sm text-ink-600">
            {{-- One emphasis, on the question. Bolding IT Support as well left
                 the line reading in patches. --}}
            <span class="font-medium text-ink-900">Butuh bantuan?</span>
            hubungi tim IT Support jika mengalami kendala
        </p>
    </div>
@endsection
