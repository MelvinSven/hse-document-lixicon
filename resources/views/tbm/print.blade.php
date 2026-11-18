<!DOCTYPE html>
{{-- The paper copy: no navigation, A4 margins, photos laid out on the page.
     A plain layout until the company's Excel template is matched (2026-11-18). --}}
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TBM {{ $tbm->nomor_tbm }} — PT Lixicon Indonesia</title>
    @vite(['resources/css/app.css'])
    <style>@page { size: A4; margin: 15mm; } @media print { .no-print { display: none; } }</style>
</head>
<body class="bg-white text-ink-900 antialiased">
    <main class="mx-auto max-w-3xl px-4 py-8 print:p-0">
        <div class="no-print mb-6 flex justify-end">
            <button type="button" onclick="window.print()" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white hover:bg-accent-dark">Cetak</button>
        </div>
        <header class="mb-6 flex items-center gap-4 border-b-2 border-ink-900 pb-4">
            <img src="{{ asset('lixicon-logo.png') }}" alt="" class="h-12 w-auto">
            <div>
                <p class="text-xs tracking-wide text-ink-600">PT LIXICON INDONESIA</p>
                <h1 class="text-xl font-semibold">Toolbox Meeting Report</h1>
            </div>
        </header>
        @include('tbm._report')
        <div class="mt-3 grid grid-cols-2 gap-4">
            @foreach ($tbm->photos as $photo)
                <figure class="break-inside-avoid">
                    <img src="{{ route('tbm.photos.thumbnail', $photo) }}" alt="{{ $photo->kategori }}" class="aspect-[4/3] w-full rounded object-cover">
                    <figcaption class="mt-1 text-sm font-medium">{{ $photo->kategori }}</figcaption>
                </figure>
            @endforeach
        </div>
    </main>
</body>
</html>
