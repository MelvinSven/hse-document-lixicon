@extends('layouts.app')

@section('title', 'Edit Form')
@section('heading', 'Edit Form')
@section('subheading', $form->form_code)

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Master List', 'url' => route('sops.index')],
        ['label' => $form->sop->codeWithRevision(), 'url' => route('sops.show', $form->sop)],
        ['label' => $form->form_code, 'url' => route('forms.show', $form)],
        ['label' => 'Edit'],
    ]])
@endsection

@section('content')
    <form action="{{ route('forms.update', $form) }}" method="POST" class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        @method('PUT')
        @include('forms._fields', ['form' => $form])

        <div class="flex gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Save changes</button>
            <a href="{{ route('forms.show', $form) }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Cancel</a>
        </div>
    </form>

    <form action="{{ route('forms.destroy', $form) }}" method="POST" class="mt-6 max-w-2xl"
          onsubmit="return confirm('Delete this form permanently?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-sm text-red-700 hover:underline">Delete this form</button>
        <p class="mt-1 text-xs text-ink-600">Only possible while the form holds no records.</p>
    </form>
@endsection
