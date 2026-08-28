@extends('layouts.app')

@section('title', 'Pencarian')
@section('heading', 'Pencarian')
@section('subheading', $term !== '' ? $results->total().' hasil untuk "'.$term.'"' : 'Mencari judul arsip dokumen, nama berkas, nama formulir, nama SOP, dan kode.')

@section('content')
    @if ($term === '')
        @include('partials.empty', ['message' => 'Halaman ini hanya menjawab lewat URL — gunakan kotak pencarian di Master List. PDF hasil pindai tidak memiliki lapisan teks, jadi pencarian mencakup detail arsip dokumen, bukan isi berkasnya.'])
    @elseif ($results->isEmpty())
        @include('partials.empty', ['message' => 'Tidak ada yang cocok dengan kata kunci itu.'])
    @else
        <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
            <table class="sheet min-w-full text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                    <tr>
                        <th class="px-3 py-2">Tanggal Arsip Dokumen</th>
                        <th class="px-3 py-2">Judul</th>
                        <th class="px-3 py-2">Formulir</th>
                        <th class="px-3 py-2">SOP</th>
                        <th class="px-3 py-2">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($results as $record)
                        <tr class="transition">
                            <td class="tnum px-3 py-2 whitespace-nowrap text-ink-800">{{ $record->record_date->translatedFormat('d M Y') }}</td>
                            <td class="px-3 py-2">
                                <a href="{{ route('records.view', $record) }}" target="_blank" rel="noopener"
                                   class="font-medium hover:text-accent hover:underline">{{ $record->title }}</a>
                            </td>
                            <td class="px-3 py-2">
                                <a href="{{ route('forms.show', $record->form) }}" class="hover:text-accent hover:underline">{{ $record->form->form_name }}</a>
                                <span class="block font-mono text-xs text-ink-400">{{ $record->form->form_code }}</span>
                            </td>
                            <td class="px-3 py-2">
                                <a href="{{ route('sops.show', $record->form->sop) }}" class="hover:text-accent hover:underline">{{ $record->form->sop->sop_name }}</a>
                                <span class="block font-mono text-xs text-ink-400">{{ $record->form->sop->codeWithRevision() }}</span>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                <div class="flex items-center gap-1">
                                    @include('partials.action-download', [
                                        'url' => route('records.download', $record),
                                        'label' => 'Unduh '.$record->title,
                                    ])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $results->links() }}</div>
    @endif
@endsection
