<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\Record;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecordController extends Controller
{
    /** Bytes. Mirrors SPEC.md §7.7. */
    private const MAX_UPLOAD_KB = 20480;

    /**
     * One file per request. The upload screen posts each scan separately so a
     * 40-file batch never depends on php.ini's max_file_uploads or
     * post_max_size, and each file reports its own success or failure.
     */
    public function store(Request $request, Form $form): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.self::MAX_UPLOAD_KB],
            'title' => ['required', 'string', 'max:255'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'template_revision' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();

        $duplicate = $form->records()
            ->where('original_filename', $originalName)
            ->exists();

        $path = $file->store("records/{$form->id}", 'local');

        $record = $form->records()->create([
            'title' => $validated['title'],
            'record_date' => $validated['record_date'],
            'template_revision' => ($validated['template_revision'] ?? null) ?: $form->current_revision,
            'file_path' => $path,
            'original_filename' => $originalName,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType(),
            'uploaded_by' => Auth::id(),
        ]);

        ActivityLog::record('upload', $record, "Uploaded \"{$record->title}\" to {$form->form_code}");

        return response()->json([
            'id' => $record->id,
            'title' => $record->title,
            'duplicate_filename' => $duplicate,
            'message' => $duplicate
                ? "Uploaded. Note: a file named {$originalName} already exists under this form."
                : 'Uploaded.',
        ], 201);
    }

    /** Inline view. Files are never publicly linked; every read passes auth. */
    public function view(Record $record): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($record->file_path), 404);

        return Storage::disk('local')->response(
            $record->file_path,
            $record->original_filename,
            ['Content-Type' => 'application/pdf'],
            'inline'
        );
    }

    public function download(Record $record): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($record->file_path), 404);

        return Storage::disk('local')->download($record->file_path, $record->original_filename);
    }

    public function edit(Record $record): View
    {
        $record->load('form.sop');

        return view('records.edit', compact('record'));
    }

    public function update(Request $request, Record $record): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'template_revision' => ['nullable', 'string', 'max:255'],
        ]);

        $record->update($validated);
        ActivityLog::record('edit', $record, "Edited record \"{$record->title}\"");

        return redirect()->route('forms.show', $record->form)->with('status', 'Record updated.');
    }

    /**
     * Hard delete, file and row together, with nothing retained afterwards.
     * Decided in the grilling session and recorded in SPEC.md §8 as a known
     * audit exposure. Do not soften this without changing the spec first.
     */
    public function destroy(Record $record): RedirectResponse
    {
        $form = $record->form;

        Storage::disk('local')->delete($record->file_path);
        $record->delete();

        return redirect()->route('forms.show', $form)->with('status', 'Record deleted permanently.');
    }
}
