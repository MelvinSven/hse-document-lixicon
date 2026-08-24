@extends('layouts.app')

@section('title', $sop->sop_name)
@section('heading', $sop->sop_name)
@section('subheading', $sop->sop_code.' · '.$sop->current_revision)

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Master List', 'url' => route('sops.index')],
        ['label' => $sop->codeWithRevision()],
    ]])
@endsection

@section('actions')
    {{-- Editing the SOP is Admin-only; adding a form to it is not. --}}
    @can('update', $sop)
        <a href="{{ route('sops.edit', $sop) }}" class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Ubah SOP</a>
    @endcan
    <a href="{{ route('forms.create', $sop) }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Tambah Formulir</a>
@endsection

@section('content')
    @if ($forms->isEmpty())
        @include('partials.empty', ['message' => 'SOP ini belum memiliki formulir.'])
    @else
        <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
            <table class="sheet min-w-full text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                    <tr>
                        <th class="px-3 py-2">Kode Formulir</th>
                        <th class="px-3 py-2">Nama Formulir</th>
                        <th class="px-3 py-2">Revisi</th>
                        <th class="px-3 py-2">Formulir Kosong</th>
                        <th class="px-3 py-2"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($forms as $form)
                        <tr class="transition">
                            <td class="px-3 py-2 font-mono text-xs text-ink-800">
                                <a href="{{ route('forms.show', $form) }}" class="hover:text-accent hover:underline">{{ $form->form_code }}</a>
                            </td>
                            <td class="px-3 py-2">
                                <a href="{{ route('forms.show', $form) }}" class="font-medium hover:text-accent hover:underline">{{ $form->form_name }}</a>
                            </td>
                            <td class="px-3 py-2 text-ink-600">{{ $form->current_revision }}</td>
                            <td class="px-3 py-2">
                                <div class="flex items-center gap-1">
                                    @if ($form->currentTemplate)
                                        @include('partials.action-download', [
                                            'url' => route('templates.download', $form->currentTemplate),
                                            'label' => 'Unduh formulir kosong '.$form->codeWithRevision().' ('.$form->currentTemplate->original_filename.')',
                                        ])
                                    @else
                                        <!-- <span class="text-xs text-ink-400">Tidak ada</span> -->
                                    @endif
                                    @include('partials.action-upload-template', [
                                        'action' => route('templates.store', $form),
                                        'label' => 'Unggah formulir kosong untuk '.$form->codeWithRevision().' (Word atau Excel)',
                                    ])
                                </div>
                            </td>
                            <td class="px-3 py-2">
                                <div class="flex items-center justify-end gap-1">
                                    @include('partials.action-edit', [
                                        'url' => route('forms.edit', $form),
                                        'label' => 'Ubah '.$form->codeWithRevision(),
                                    ])
                                    @include('partials.action-delete', [
                                        'action' => route('forms.destroy', $form),
                                        'confirm' => 'Hapus formulir ini secara permanen?',
                                        'label' => 'Hapus '.$form->codeWithRevision(),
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
