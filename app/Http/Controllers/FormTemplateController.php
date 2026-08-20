<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\FormTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Blank templates: the Word or Excel document a user downloads, prints, and
 * fills in by hand. The filled, signed, scanned result comes back as a Record.
 */
class FormTemplateController extends Controller
{
    /** Bytes/1024. Same ceiling as a scanned record. */
    private const MAX_UPLOAD_KB = 20480;

    public function store(Request $request, Form $form): RedirectResponse
    {
        $request->validate([
            'template' => [
                'required', 'file', 'max:'.self::MAX_UPLOAD_KB,
                'mimes:doc,docx,xls,xlsx',
            ],
        ], [
            'template.mimes' => 'The template must be a Word or Excel file (.doc, .docx, .xls, .xlsx).',
        ]);

        $file = $request->file('template');

        $template = $form->templates()->create([
            'revision' => $form->current_revision,
            'file_path' => $file->store("templates/{$form->id}", 'local'),
            'original_filename' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType(),
            'uploaded_by' => Auth::id(),
        ]);

        ActivityLog::record(
            'upload',
            $template,
            "Uploaded template {$template->original_filename} for {$form->form_code} ({$template->revision})"
        );

        return back()->with('status', "Template uploaded for {$form->form_code}.");
    }

    /**
     * Templates are blanks, not employee data, but they live on the private
     * disk with everything else and are read through an authenticated route.
     */
    public function download(FormTemplate $template): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($template->file_path), 404);

        return Storage::disk('local')->download($template->file_path, $template->original_filename);
    }

    /**
     * Hard delete, file and row together — a wrongly uploaded blank should not
     * linger in the history. Deleting the newest version promotes the one
     * beneath it: whatever remains most recent is what the master list offers.
     *
     * Not logged, matching every other deletion in this system (SPEC.md §8).
     */
    public function destroy(FormTemplate $template): RedirectResponse
    {
        Storage::disk('local')->delete($template->file_path);
        $template->delete();

        return back()->with('status', "Template {$template->original_filename} deleted.");
    }
}
