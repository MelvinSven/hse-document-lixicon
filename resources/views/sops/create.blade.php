@extends('layouts.app')

@section('title', 'Add SOP')
@section('heading', 'Add SOP')

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Master List', 'url' => route('sops.index')],
        ['label' => 'Add SOP'],
    ]])
@endsection

@section('content')
    <form action="{{ route('sops.store') }}" method="POST" class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        @include('sops._fields', ['sop' => null])

        <div class="flex gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Create SOP</button>
            <a href="{{ route('sops.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Cancel</a>
        </div>
    </form>
@endsection
