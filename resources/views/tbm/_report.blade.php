{{-- The report body, read the same on screen and on paper. Expects: $tbm.
     Photos are left to the caller: the screen opens them in the viewer, the
     print view lays them out on the page. --}}
@if ($tbm->partner_logo_path)
    <div class="mb-4 flex items-center gap-3 text-sm text-ink-600">
        <img src="{{ route('tbm.logo', $tbm) }}" alt="Logo perusahaan mitra" class="h-12 w-auto max-w-40 rounded border border-ink-200 bg-white object-contain p-1">
        <span>Logo perusahaan mitra</span>
    </div>
@endif
<dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
    @foreach ([
        'Nomor Dokumen' => $tbm->nomor_dokumen,
        'Nomor TBM' => $tbm->nomor_tbm,
        'Nama Proyek' => $tbm->proyek,
        'Tanggal TBM' => $tbm->tanggal->translatedFormat('l, d F Y'),
        'Lokasi TBM' => $tbm->lokasi,
        'Cuaca' => $tbm->cuaca,
    ] as $term => $value)
        <div class="flex gap-3 border-b border-ink-200 pb-2">
            <dt class="w-36 shrink-0 text-ink-600">{{ $term }}</dt>
            <dd class="min-w-0 break-words font-medium">{{ $value }}</dd>
        </div>
    @endforeach
</dl>

<h2 class="mt-8 text-base font-semibold">I. Materi Penyampaian</h2>
<ol class="mt-2 list-decimal space-y-1 ps-6 text-sm">
    @foreach ($tbm->materi as $item)
        <li class="whitespace-pre-line break-words">{{ $item }}</li>
    @endforeach
</ol>

<h2 class="mt-8 text-base font-semibold">II. Laporan Tenaga Kerja</h2>
<table class="mt-2 w-full border-collapse text-sm">
    <thead class="text-left text-xs font-semibold uppercase tracking-wide text-ink-600">
        <tr class="border-b border-ink-200"><th class="py-2">Kelompok</th><th class="py-2">Jabatan</th><th class="py-2 text-right">Jumlah</th></tr>
    </thead>
    <tbody>
        @foreach ($tbm->manpower as $group)
            @foreach ($group['rows'] as $row)
                <tr class="border-b border-ink-100">
                    <td class="py-1.5 pe-3 font-medium">{{ $loop->first ? $group['name'] : '' }}</td>
                    <td class="py-1.5 pe-3">{{ $row['jabatan'] }}</td>
                    <td class="tnum py-1.5 text-right">{{ $row['jumlah'] }}</td>
                </tr>
            @endforeach
            <tr class="border-b border-ink-200 bg-ink-50">
                <td></td>
                <td class="py-1.5 pe-3 text-ink-600">Subtotal</td>
                <td class="tnum py-1.5 text-right font-medium">{{ \App\Models\Tbm::groupTotal($group) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr><td></td><td class="py-2 pe-3 font-semibold">Total tenaga kerja</td><td class="tnum py-2 text-right font-semibold">{{ $tbm->totalManpower() }}</td></tr>
    </tfoot>
</table>

<h2 class="mt-8 text-base font-semibold">III. Dokumentasi</h2>
@if ($tbm->photos->isEmpty())
    <p class="mt-2 text-sm text-ink-600">Belum ada foto dokumentasi.</p>
@endif
