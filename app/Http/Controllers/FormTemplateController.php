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
    private const MAX_UPLOAD_KB = 102400;

    public function store(Request $request, Form $form): RedirectResponse
    {
        $this->authorize('create', [FormTemplate::class, $form]);

        $request->validate([
            'template' => [
                'required', 'file', 'max:'.self::MAX_UPLOAD_KB,
                // PDF joined Word and Excel on 2026-08-28. Plenty of blanks
                // arrive from the printer as a PDF and are filled in by hand,
                // and refusing those forced a pointless conversion. Unlike a
                // record, no 'mimetypes' rule sits beside this: a blank is not
                // employee data, and three accepted formats make the sniffed
                // type one more thing to get wrong on a legitimate upload.
                'mimes:doc,docx,xls,xlsx,pdf',
            ],
        ], [
            'template.mimes' => 'Formulir template harus berupa berkas Word, Excel, atau PDF (.doc, .docx, .xls, .xlsx, .pdf).',
        ]);

        $file = $request->file('template');

        // Re-uploading a blank reissues it: the row below is Rev.0, this one is
        // Rev.1, and nobody has to remember to type that (2026-08-24).
        $revision = $form->nextTemplateRevision();

        $template = $form->templates()->create([
            'revision' => $revision,
            'file_path' => $file->store("templates/{$form->id}", 'local'),
            'original_filename' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType(),
            'uploaded_by' => Auth::id(),
        ]);

        ActivityLog::record(
            'upload',
            $template,
            "Mengunggah formulir template {$template->original_filename} ({$revision}) untuk {$form->codeWithRevision()}"
        );

        return back()->with('status', "Formulir template diunggah untuk {$form->codeWithRevision()} sebagai {$revision}.");
    }

    /**
     * Templates are blanks, not employee data, but they live on the private
     * disk with everything else, and are read through a route that checks the
     * caller's role against the owning SOP — a direct URL is not a way in.
     */
    public function download(FormTemplate $template): StreamedResponse
    {
        $this->authorize('view', $template);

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
        $this->authorize('delete', $template);

        Storage::disk('local')->delete($template->file_path);
        $template->delete();

        return back()->with('status', "Formulir template {$template->original_filename} dihapus.");
    }
}
