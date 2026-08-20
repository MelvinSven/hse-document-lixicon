@extends('layouts.app')

@section('title', 'Search')
@section('heading', 'Search')
@section('subheading', $term !== '' ? $results->total().' '.Str::plural('result', $results->total()).' for "'.$term.'"' : 'Search across record titles, form names, SOP names, and codes.')

@section('content')
    @if ($term === '')
        @include('partials.empty', ['message' => 'Type a search term in the bar above. Scanned PDFs hold no text layer, so the search covers record details rather than the contents of the files.'])
    @elseif ($results->isEmpty())
        @include('partials.empty', ['message' => 'Nothing matched that term.'])
    @else
        <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
            <table class="sheet min-w-full text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                    <tr>
                        <th class="px-3 py-2">Record Date</th>
                        <th class="px-3 py-2">Title</th>
                        <th class="px-3 py-2">Form</th>
                        <th class="px-3 py-2">SOP</th>
                        <th class="px-3 py-2"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($results as $record)
                        <tr class="transition">
                            <td class="tnum px-3 py-2 whitespace-nowrap text-ink-800">{{ $record->record_date->format('d M Y') }}</td>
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
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                <a href="{{ route('records.download', $record) }}" class="text-xs text-ink-600 hover:text-accent hover:underline">Download</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $results->links() }}</div>
    @endif
@endsection
