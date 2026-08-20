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
    <a href="{{ route('sops.edit', $sop) }}" class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 transition hover:bg-ink-50">Edit SOP</a>
    <a href="{{ route('forms.create', $sop) }}" class="rounded-md bg-accent px-3 py-2 text-sm font-medium text-white transition hover:bg-accent-dark">Add Form</a>
@endsection

@section('content')
    @if ($forms->isEmpty())
        @include('partials.empty', ['message' => 'This SOP has no forms yet.'])
    @else
        <div class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
            <table class="sheet min-w-full text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                    <tr>
                        <th class="px-3 py-2">Form Code</th>
                        <th class="px-3 py-2">Form Name</th>
                        <th class="px-3 py-2">Revision</th>
                        <th class="px-3 py-2">Template</th>
                        <th class="px-3 py-2"><span class="sr-only">Actions</span></th>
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
                                            'label' => 'Download blank '.$form->form_code.' ('.$form->currentTemplate->original_filename.')',
                                        ])
                                        @include('partials.action-delete', [
                                            'action' => route('templates.destroy', $form->currentTemplate),
                                            'confirm' => $form->templates_count > 1
                                                ? 'Delete the current template permanently? The previous version becomes the current one.'
                                                : 'Delete this template permanently? This form is left with no blank to print.',
                                            'label' => 'Delete blank '.$form->form_code.' ('.$form->currentTemplate->original_filename.')',
                                        ])
                                    @else
                                        <span class="text-xs text-ink-400">None</span>
                                    @endif
                                    @include('partials.action-upload-template', [
                                        'action' => route('templates.store', $form),
                                        'label' => 'Upload a blank for '.$form->form_code.' (Word or Excel)',
                                    ])
                                </div>
                            </td>
                            <td class="px-3 py-2">
                                <div class="flex items-center justify-end gap-1">
                                    @include('partials.action-edit', [
                                        'url' => route('forms.edit', $form),
                                        'label' => 'Edit '.$form->form_code,
                                    ])
                                    @include('partials.action-delete', [
                                        'action' => route('forms.destroy', $form),
                                        'confirm' => 'Delete this form permanently?',
                                        'label' => 'Delete '.$form->form_code,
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
