@extends('layouts.app')

@section('title', 'Aktivitas')
@section('heading', 'Aktivitas')
@section('subheading', 'Unggahan dan perubahan. Penghapusan tidak dicatat — lihat SPEC.md §8.')

@section('content')
    @if ($entries->isEmpty())
        @include('partials.empty', ['message' => 'Belum ada aktivitas yang tercatat.'])
    @else
        <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
            <table class="sheet min-w-full text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                    <tr>
                        <th class="px-3 py-2">Waktu</th>
                        <th class="px-3 py-2">Aksi</th>
                        <th class="px-3 py-2">Rincian</th>
                        <th class="px-3 py-2">Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($entries as $entry)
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

        <div class="mt-4">{{ $entries->links() }}</div>
    @endif
@endsection
