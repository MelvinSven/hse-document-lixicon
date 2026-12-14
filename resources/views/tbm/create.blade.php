@extends('layouts.app')
@section('title', 'Buat Laporan TBM')
@section('heading', 'Buat Laporan TBM')
@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Toolbox Meeting', 'url' => route('tbm.index')],
        ['label' => 'Buat Laporan'],
    ]])
@endsection
@section('content')
    {{-- The account's own project's templates (2026-12-11). Gunakan reloads
         this page with ?template=ID, which the controller fills the form from. --}}
    @if ($projectName)
        <section class="card mb-6 max-w-4xl gap-3 px-6">
            <h2 class="text-base font-semibold">Template TBM {{ $projectName }}</h2>
            @if ($template)
                <p class="text-sm text-ink-800">Formulir diisi dari template <span class="font-medium">{{ $template->name }}</span>. Periksa Nomor TBM dan tanggal.</p>
            @endif
            @forelse ($templates as $item)
                @if ($loop->first)<ul class="divide-y divide-ink-200 rounded-md border border-ink-200">@endif
                <li class="flex items-center justify-between gap-3 px-3 py-2 text-sm">
                    <span class="min-w-0 truncate {{ $template?->is($item) ? 'font-medium' : '' }}">{{ $item->name }}</span>
                    <span class="flex shrink-0 items-center gap-1">
                        <a href="{{ route('tbm.create', ['template' => $item->id]) }}" class="rounded-md border border-ink-200 px-3 py-1 text-sm text-ink-800 hover:bg-ink-50">Gunakan</a>
                        @include('partials.action-delete', [
                            'action' => route('tbm.templates.destroy', $item),
                            'confirm' => 'Hapus template ini?',
                            'label' => 'Hapus template '.$item->name,
                        ])
                    </span>
                </li>
                @if ($loop->last)</ul>@endif
            @empty
                <p class="text-sm text-ink-600">Belum ada template. Isi laporan di bawah, lalu simpan sebagai template di akhir formulir.</p>
            @endforelse
        </section>
    @endif

    @include('tbm._form', ['action' => route('tbm.store'), 'method' => 'POST'])
@endsection
