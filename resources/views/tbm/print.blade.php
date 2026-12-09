<!DOCTYPE html>
{{-- The paper copy, laid out after the company's Excel form
     "F-COMM-01.03.Rev.0 Form Toolbox Meeting" (2026-11-18): Times New Roman,
     the boxed header on every sheet, sections I–II on the report sheet and
     section III three photos to a documentation sheet. Labels stay in the
     form's own English.

     Styled here rather than with Tailwind on purpose: the sheet copies an
     Excel layout and owns its sizes in points and millimetres, and it must not
     change when the application's CSS does. --}}
@php
    $photoPages = $tbm->photos->chunk(3)->values();
    $pageCount = 1 + $photoPages->count();
    // "F-COMM-01.03.Rev.0" carries its revision; the header prints it apart.
    $revision = preg_match('/Rev\.?\s*([\w-]+)/i', $tbm->nomor_dokumen, $match) ? $match[1] : '-';
@endphp
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TBM {{ $tbm->nomor_tbm }} — PT Lixicon Indonesia</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        /* Browsers drop backgrounds when printing by default; keep the blue header fill. */
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; background: #e5e7eb; color: #000; font-family: "Times New Roman", Times, serif; }
        .toolbar { display: flex; justify-content: flex-end; gap: 8px; max-width: 210mm; margin: 16px auto; padding: 0 8px; }
        .toolbar button { font: 600 14px system-ui, sans-serif; background: #dc2626; color: #fff; border: 0; border-radius: 6px; padding: 8px 16px; cursor: pointer; }
        .sheet { width: 210mm; min-height: 297mm; margin: 0 auto 16px; padding: 10mm; background: #fff; box-shadow: 0 1px 4px rgb(0 0 0 / .2); }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; break-after: page; }
            .sheet:last-child { break-after: auto; }
        }

        /* The boxed header: logo | name and address | blank box, medium rules. */
        .head { display: grid; grid-template-columns: 32mm 1fr 32mm; border: 2px solid #000; }
        .head .logo { display: flex; align-items: center; justify-content: center; border-right: 2px solid #000; padding: 2mm; }
        .head .logo img { height: 26mm; width: auto; }
        .head .stamp { display: flex; align-items: center; justify-content: center; padding: 2mm; border-left: 2px solid #000; }
        .head .stamp img { height: 26mm; width: auto; max-width: 100%; object-fit: contain; }
        .head .title { text-align: center; font-weight: bold; padding-top: 1.5mm; }
        .head .title .big { font-size: 16pt; line-height: 1.25; }
        .head .title .addr { font-size: 12pt; line-height: 1.25; }
        .meta { display: grid; grid-template-columns: 29mm 1.6fr 21mm 1fr; margin-top: 2mm; border-top: 2px solid #000; font-size: 10pt; font-weight: bold; text-align: center; }
        .meta div { padding: .5mm 1mm; border-left: 2px solid #000; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .meta div:nth-child(4n+1) { border-left: 0; }
        .meta div:nth-child(-n+4) { border-bottom: 1px solid #000; }

        .report-title { margin: 6mm 0 5mm; text-align: center; font-size: 16pt; font-weight: bold; text-decoration: underline;}
        .section { display: grid; grid-template-columns: 10mm 1fr; margin-top: 4mm; font-size: 13pt; font-weight: bold; }
        .section .num { text-align: center; }
        .fields { display: grid; grid-template-columns: 30mm 6mm 1fr; row-gap: 1.5mm; margin: 0; }
        .fields dt { font-size: 13pt; font-weight: bold; }
        .fields dd { margin: 0; font-size: 11pt; font-weight: normal; overflow-wrap: anywhere; }
        .fields dd.date { font-size: 13pt; font-weight: bold; }
        .topics { margin: 2mm 0 0 10mm; padding: 0; list-style: none; font-size: 11pt; }
        .topics li { display: grid; grid-template-columns: 10mm 1fr; margin-bottom: 2.5mm; }
        .topics li span:first-child { text-align: center; }
        .topics li span:last-child { white-space: pre-line; overflow-wrap: anywhere; }

        .manpower { width: calc(100% - 4mm); margin: 3mm 0 0 4mm; border-collapse: collapse; font-size: 11pt; }
        .manpower td { padding: .8mm 0; vertical-align: top; }
        .manpower .letter { width: 8mm; text-align: right; padding-right: 2mm; }
        .manpower .no { width: 10mm; text-align: center; }
        .manpower .colon { width: 8mm; text-align: center; font-weight: bold; }
        .manpower .count { width: 22mm; text-align: center; }
        .manpower .unit { width: 22mm; text-align: center; font-weight: bold; }
        .manpower .total td { padding-top: 5mm; font-weight: bold; }
        .manpower .total .count { font-weight: normal; }

        .docs { width: 100%; margin-top: 3mm; border-collapse: collapse; }
        .docs th, .docs td { border: 1px solid #000; }
        .docs th { background: #b4c6e7; padding: 1mm; font-weight: bold; }
        .docs th:first-child { font-size: 14pt; }
        .docs th:last-child { width: 38mm; font-size: 13pt; }
        .docs .photo { height: 68mm; padding: 1mm; text-align: center; }
        .docs .photo img { max-width: 100%; height: 66mm; object-fit: contain; }
        .docs .remark { text-align: center; vertical-align: middle; font-size: 12pt; font-weight: bold; overflow-wrap: anywhere; padding: 1mm; }
        .docs tbody { break-inside: avoid; }
        .empty { margin: 3mm 0 0 10mm; font-size: 11pt; font-style: italic; }
    </style> 
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">Export ke PDF</button></div>

    @foreach (range(1, $pageCount) as $page)
        <section class="sheet">
            <header>
                <div class="head">
                    <div class="logo"><img src="{{ asset('lixicon-logo.png') }}" alt="Lixicon"></div>
                    <div>
                        <div class="title">
                            <div class="big">FORM TOOL BOX MEETING</div>
                            <div class="big">PT. LIXICON INDONESIA</div>
                            <div class="addr">Komplek Lytech Industrial Park, Blok A. No. 2, Batam,</div>
                            <div class="addr">Kepulauan Riau, 29431, Phone : (0778) 480 8800;480 8000</div>
                        </div>
                        <div class="meta">
                            <div>No. Dokumen</div><div>{{ $tbm->nomor_dokumen }}</div><div>Revision</div><div>{{ $revision }}</div>
                            <div>No. TBM</div><div>{{ $tbm->nomor_tbm }}</div><div>Page</div><div>{{ $page }}/{{ $pageCount }}</div>
                        </div>
                    </div>
                    <div class="stamp">
                        @if ($tbm->partner_logo_path)
                            <img src="{{ route('tbm.logo', $tbm) }}" alt="Logo perusahaan mitra">
                            
                        @else
                            <img src="{{ asset('lixicon-logo.png') }}" alt="Lixicon">
                        @endif
                    </div>
                </div>
            </header>

            @if ($page === 1)
                <div class="report-title">REPORT TOOL BOX MEETING</div>

                <div class="section"><span class="num">I.</span><dl class="fields">
                    <dt>Date</dt><dd class="date">:</dd><dd class="date">{{ $tbm->tanggal->locale('en')->translatedFormat('l, d F Y') }}</dd>
                    <dt>Project</dt><dd class="date">:</dd><dd>{{ $tbm->proyek }}</dd>
                    <dt>Location</dt><dd class="date">:</dd><dd>{{ $tbm->lokasi }}</dd>
                    <dt>Weather</dt><dd class="date">:</dd><dd>{{ $tbm->cuaca }}</dd>
                </dl></div>
                <div class="section"><span></span><span>Toolbox Topic:</span></div>
                <ol class="topics">
                    @foreach ($tbm->materi as $item)
                        <li><span>{{ $loop->iteration }}.</span><span>{{ $item }}</span></li>
                    @endforeach
                </ol>

                <div class="section"><span class="num">II.</span><span>Man Power Report and Ploting of Work</span></div>
                <table class="manpower">
                    @foreach ($tbm->manpower as $group)
                        <tr>
                            <td class="letter">{{ chr(65 + $loop->index) }}.</td>
                            <td colspan="2">{{ $group['name'] }}</td>
                            <td class="colon">:</td>
                            <td class="count">{{ \App\Models\Tbm::groupTotal($group) }}</td>
                            <td class="unit">MP</td>
                        </tr>
                        @foreach ($group['rows'] as $row)
                            <tr>
                                <td></td>
                                <td class="no">{{ $loop->iteration }}.</td>
                                <td>{{ $row['jabatan'] }}</td>
                                <td class="colon">:</td>
                                <td class="count">{{ $row['jumlah'] }}</td>
                                <td class="unit">MP</td>
                            </tr>
                        @endforeach
                    @endforeach
                    <tr class="total">
                        <td></td>
                        <td colspan="2">Total Man Power</td>
                        <td class="colon">:</td>
                        <td class="count">{{ $tbm->totalManpower() }}</td>
                        <td class="unit">MP</td>
                    </tr>
                </table>

                @if ($photoPages->isEmpty())
                    <div class="section"><span class="num">III.</span><span>Documentation Report</span></div>
                    <p class="empty">No documentation attached.</p>
                @endif
            @else
                <div class="section"><span class="num">III.</span><span>Documentation Report</span></div>
                <table class="docs">
                    @foreach ($photoPages[$page - 2] as $photo)
                        <tbody>
                            <tr><th>DOKUMENTASI</th><th>KETERANGAN</th></tr>
                            <tr>
                                <td class="photo"><img src="{{ route('tbm.photos.view', $photo) }}" alt="{{ $photo->kategori }}"></td>
                                <td class="remark">{{ $photo->kategori }}</td>
                            </tr>
                        </tbody>
                    @endforeach
                </table>
            @endif
        </section>
    @endforeach
</body>
</html>
