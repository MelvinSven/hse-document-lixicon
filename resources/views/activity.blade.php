@extends('layouts.app')

@section('title', 'Activity')
@section('heading', 'Activity')
@section('subheading', 'Uploads and edits. Deletions are not recorded — see SPEC.md §8.')

@section('content')
    @if ($entries->isEmpty())
        @include('partials.empty', ['message' => 'No activity recorded yet.'])
    @else
        <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
            <table class="sheet min-w-full text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                    <tr>
                        <th class="px-3 py-2">When</th>
                        <th class="px-3 py-2">Action</th>
                        <th class="px-3 py-2">Detail</th>
                        <th class="px-3 py-2">By</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($entries as $entry)
                        <tr>
                            <td class="tnum px-3 py-2 whitespace-nowrap text-ink-600">{{ $entry->created_at->format('d M Y H:i') }}</td>
                            <td class="px-3 py-2">
                                <span class="rounded bg-ink-100 px-1.5 py-0.5 text-xs font-medium text-ink-800">{{ $entry->action }}</span>
                            </td>
                            <td class="px-3 py-2 text-ink-800">{{ $entry->description }}</td>
                            <td class="px-3 py-2 whitespace-nowrap text-ink-600">{{ $entry->user?->name ?? 'unknown' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $entries->links() }}</div>
    @endif
@endsection
