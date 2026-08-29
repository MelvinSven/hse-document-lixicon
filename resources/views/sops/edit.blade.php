@extends('layouts.app')

@section('title', 'Ubah SOP')
@section('heading', 'Ubah SOP')

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Master List', 'url' => route('sops.index')],
        ['label' => $sop->codeWithRevision(), 'url' => route('sops.show', $sop)],
        ['label' => 'Ubah'],
    ]])
@endsection

@section('content')
    <form action="{{ route('sops.update', $sop) }}" method="POST" class="max-w-2xl space-y-5 rounded-lg border border-ink-200 bg-white p-6">
        @csrf
        @method('PUT')
        @include('sops._fields', ['sop' => $sop])

        <div class="flex flex-wrap items-center gap-2 pt-2">
            <button type="submit" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Simpan perubahan</button>
            <a href="{{ route('sops.show', $sop) }}" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Batal</a>

            {{-- Submits the detached form below. The controller refuses while
                 the SOP still holds forms and answers withErrors, which
                 partials.flash renders — the button does not know that and
                 does not need to. --}}
            @include('partials.action-delete-button', [
                'form' => 'sop-delete',
                'label' => 'Hapus SOP ini',
            ])
        </div>

        <p class="text-xs text-ink-600">Penghapusan hanya bisa dilakukan selama SOP tidak memiliki formulir.</p>
    </form>

    @include('partials.delete-form', [
        'id' => 'sop-delete',
        'action' => route('sops.destroy', $sop),
        'confirm' => 'Hapus SOP ini secara permanen?',
    ])
@endsection
