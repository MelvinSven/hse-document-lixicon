{{-- The uploads half of the master list's finder, on its own so the box can
     swap it in as you type (2026-08-26). Everything that answers the term lives
     in here — the result count, both empty states, the table and the pager —
     because anything left outside the swap target would go stale on the next
     keystroke.

     Fetched from sops.index with ?fragment=1, which returns this view and
     nothing else. That path runs the same authorize() and the same
     Record::visibleTo() the full page does; there is no second definition of
     who may see what.

     Expects: $records, $term --}}
<div class="mb-2 flex items-baseline justify-between gap-3">
    <h2 class="text-sm font-semibold text-ink-900">Unggahan</h2>
    @if ($term !== '')
        <p class="text-xs text-ink-600">{{ $records->total() }} hasil untuk "{{ $term }}"</p>
    @endif
</div>

@if ($term === '')
    @include('partials.empty', ['message' => 'Ketik untuk mencari formulir terisi yang sudah diunggah.'])
@elseif ($records->isEmpty())
    @include('partials.empty', ['message' => 'Tidak ada unggahan yang cocok dengan pencarian itu.'])
@else
    <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
        <table class="sheet min-w-full text-sm">
            <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                <tr>
                    <th class="px-3 py-2">Tanggal Rekaman</th>
                    <th class="px-3 py-2">Judul</th>
                    <th class="px-3 py-2">Formulir</th>
                    <th class="px-3 py-2">SOP</th>
                    <th class="px-3 py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($records as $record)
                    <tr class="transition">
                        <td class="tnum px-3 py-2 whitespace-nowrap text-ink-800">{{ $record->record_date->translatedFormat('d M Y') }}</td>
                        <td class="px-3 py-2">
                            <a href="{{ route('records.view', $record) }}" target="_blank" rel="noopener"
                               class="font-medium hover:text-accent hover:underline">{{ $record->title }}</a>
                            <span class="block truncate text-xs text-ink-400">{{ $record->original_filename }}</span>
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

    <div class="mt-4">{{ $records->links() }}</div>
@endif
