@extends('layouts.app')
@section('title', 'Toolbox Meeting')
@section('heading', 'Toolbox Meeting Report')
@section('subheading', $asked ? $tbms->total().' dari '.$total.' laporan' : $total.' laporan')
@section('actions')
    <a href="{{ route('tbm.create') }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Buat Laporan TBM</a>
@endsection
@section('content')
    <form method="GET" action="{{ route('tbm.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <div class="min-w-0 max-w-full">
            <label for="tbm-project" class="block text-xs font-medium text-ink-600">Proyek</label>
            <select id="tbm-project" name="proyek" onchange="this.form.submit()" class="mt-1 max-w-full rounded-md border border-ink-200 bg-white py-2 pl-3 pr-8 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
                <option value="">Semua Proyek</option>
                @foreach ($projects as $project)<option value="{{ $project }}" @selected($proyek === $project)>{{ $project }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="tbm-dari" class="block text-xs font-medium text-ink-600">Dari tanggal</label>
            <input id="tbm-dari" type="date" name="dari" value="{{ $dari }}" class="input mt-1 bg-white">
        </div>
        <div>
            <label for="tbm-sampai" class="block text-xs font-medium text-ink-600">Sampai tanggal</label>
            <input id="tbm-sampai" type="date" name="sampai" value="{{ $sampai }}" class="input mt-1 bg-white">
        </div>
        <button type="submit" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Terapkan</button>
        @if ($asked)<a href="{{ route('tbm.index') }}" class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-600 hover:bg-ink-50">Bersihkan</a>@endif
    </form>

    @if ($tbms->isEmpty())
        @include('partials.empty', ['icon' => 'tbm', 'message' => $asked ? 'Tidak ada laporan TBM yang cocok dengan filter itu.' : 'Belum ada laporan TBM.'])
    @else
        <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
            <table class="sheet text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                    <tr>
                        <th class="px-3 py-2">Tanggal</th>
                        <th class="px-3 py-2">Nomor TBM</th>
                        <th class="px-3 py-2">Proyek</th>
                        <th class="px-3 py-2">Lokasi</th>
                        <th class="px-3 py-2 text-right">Tenaga kerja</th>
                        <th class="px-3 py-2 text-right">Foto</th>
                        <th class="px-3 py-2">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tbms as $tbm)
                        <tr class="transition">
                            <td class="tnum whitespace-nowrap px-3 py-2">{{ $tbm->tanggal->translatedFormat('d M Y') }}</td>
                            <td class="px-3 py-2 font-medium">{{ $tbm->nomor_tbm }}</td>
                            <td class="px-3 py-2">{{ $tbm->proyek }}</td>
                            <td class="px-3 py-2 text-ink-600">{{ $tbm->lokasi }}</td>
                            <td class="tnum px-3 py-2 text-right">{{ $tbm->totalManpower() }}</td>
                            <td class="tnum px-3 py-2 text-right text-ink-600">{{ $tbm->photos_count }}</td>
                            <td class="px-3 py-2">
                                <div class="flex items-center gap-1">
                                    @include('partials.action-view', ['url' => route('tbm.show', $tbm), 'label' => 'Lihat TBM '.$tbm->nomor_tbm])
                                    @include('partials.action-edit', ['url' => route('tbm.edit', $tbm), 'label' => 'Ubah TBM '.$tbm->nomor_tbm])
                                    @include('partials.action-delete', ['action' => route('tbm.destroy', $tbm), 'confirm' => 'Hapus laporan TBM ini beserta fotonya secara permanen?', 'label' => 'Hapus TBM '.$tbm->nomor_tbm])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $tbms->links() }}</div>
    @endif
@endsection
