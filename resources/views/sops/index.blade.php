@extends('layouts.app')

@section('title', 'Master List')
@section('heading', 'Master List')
@section('subheading', $sops->count().' '.($sops->count() === 1 ? 'SOP' : 'SOPs').' · '.$sops->sum('records_count').' '.Str::plural('record', $sops->sum('records_count')).' filed')

@section('actions')
    <a href="{{ route('sops.create') }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Add SOP</a>
@endsection

@section('content')
    @if ($sops->isEmpty())
        @include('partials.empty', ['message' => 'No SOPs yet. Add the first one to begin.'])
    @else
        <div class="overflow-hidden rounded-lg border border-ink-200 bg-white">
            <table class="sheet min-w-full text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                    <tr>
                        <th class="px-3 py-2">SOP Code</th>
                        <th class="px-3 py-2">SOP Name</th>
                        <th class="px-3 py-2 text-right">Forms</th>
                        <th class="px-3 py-2 text-right">Records</th>
                        <th class="px-3 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sops as $sop)
                        <tr class="transition">
                            <td class="px-3 py-2 font-mono text-xs text-ink-800">
                                <a href="{{ route('sops.show', $sop) }}" class="hover:text-accent hover:underline">{{ $sop->sop_code }}</a>
                            </td>
                            <td class="px-3 py-2">
                                <a href="{{ route('sops.show', $sop) }}" class="font-medium hover:text-accent hover:underline">{{ $sop->sop_name }}</a>
                            </td>
                            <td class="tnum px-3 py-2 text-right text-ink-600">{{ $sop->forms_count }}</td>
                            <td class="tnum px-3 py-2 text-right text-ink-600">{{ $sop->records_count }}</td>
                            <td class="px-3 py-2">
                                <div class="flex items-center justify-end gap-1">
                                    @include('partials.action-edit', [
                                        'url' => route('sops.edit', $sop),
                                        'label' => 'Edit '.$sop->sop_code,
                                    ])
                                    @include('partials.action-delete', [
                                        'action' => route('sops.destroy', $sop),
                                        'confirm' => 'Delete this SOP permanently?',
                                        'label' => 'Delete '.$sop->sop_code,
                                    ])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
