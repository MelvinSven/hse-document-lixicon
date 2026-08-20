@extends('layouts.app')

@section('title', 'Add Form')
@section('heading', 'Add Form')
@section('subheading', 'Under '.$sop->codeWithRevision().' — '.$sop->sop_name)

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Master List', 'url' => route('sops.index')],
        ['label' => $sop->codeWithRevision(), 'url' => route('sops.show', $sop)],
        ['label' => 'Add Form'],
    ]])
@endsection

@section('content')
    <form action="{{ route('forms.store', $sop) }}" method="POST" class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        @include('forms._fields', ['form' => null])

        <div class="flex gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Create Form</button>
            <a href="{{ route('sops.show', $sop) }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Cancel</a>
        </div>
    </form>
@endsection
