<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Sop;
use App\Models\SopDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The SOP document: the signed procedure PDF a master-list row stands for.
 *
 * Distinct from a blank template, which is the Word or Excel form printed from
 * a procedure, and from a record, which is one of those forms filled in and
 * scanned back. This is the procedure itself.
 */
class SopDocumentController extends Controller
{
    /** Bytes/1024. Same ceiling as a scanned record and a blank template. */
    private const MAX_UPLOAD_KB = 102400;

    public function store(Request $request, Sop $sop): RedirectResponse
    {
        $this->authorize('create', [SopDocument::class, $sop]);

        $request->validate([
            'document' => [
                'required', 'file', 'max:'.self::MAX_UPLOAD_KB,
                // Both rules, as records.store carries them: mimes reads the
                // extension, mimetypes the sniffed type, and a .pdf that is not
                // one has no business on a register of controlled documents.
                'mimes:pdf', 'mimetypes:application/pdf',
            ],
        ], [
            'document.mimes' => 'Dokumen SOP harus berupa berkas PDF.',
            'document.mimetypes' => 'Dokumen SOP harus berupa berkas PDF.',
        ]);

        $file = $request->file('document');

        $document = $sop->documents()->create([
            // The SOP's own revision, not one past it. Re-uploading corrects
            // the file; issuing a new edition of the procedure is a new SOP row
            // — see SopDocument's docblock.
            'revision' => $sop->current_revision,
            'file_path' => $file->store("sop-documents/{$sop->id}", 'local'),
            'original_filename' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType(),
            'uploaded_by' => Auth::id(),
        ]);

        ActivityLog::record(
            'upload',
            $document,
            "Mengunggah dokumen SOP {$document->original_filename} untuk {$sop->codeWithRevision()}"
        );

        return back()->with('status', "Dokumen SOP diunggah untuk {$sop->codeWithRevision()}.");
    }

    /**
     * Inline view, as records.view is for a scan: the procedure opens in the
     * browser's own PDF reader rather than landing in the downloads folder.
     * Reading one is the common case — a form is filled against the procedure
     * beside it — and saving a copy of a controlled document is not.
     *
     * Same authorize() and same private disk as download() below. The
     * Content-Type is fixed rather than taken from the stored mime_type: only
     * PDFs reach this table, and echoing a client-supplied type back as a
     * header is how an upload starts deciding how it is rendered.
     */
    public function view(SopDocument $document): StreamedResponse
    {
        $this->authorize('view', $document);

        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->response(
            $document->file_path,
            $document->original_filename,
            ['Content-Type' => 'application/pdf'],
            'inline'
        );
    }

    /**
     * The half of this feature everybody uses. Like a blank, the file sits on
     * the private disk and is read through a route that checks the caller's
     * role against the owning SOP — the master list narrows what is listed, and
     * this is what stops a guessed id reaching past it.
     */
    public function download(SopDocument $document): StreamedResponse
    {
        $this->authorize('view', $document);

        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_filename);
    }

    /**
     * Hard delete, file and row together, and deleting the newest promotes the
     * one beneath it — whatever remains most recent is what the master list
     * offers. Not logged, matching every other deletion here (SPEC.md §8).
     */
    public function destroy(SopDocument $document): RedirectResponse
    {
        $this->authorize('delete', $document);

        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return back()->with('status', "Dokumen SOP {$document->original_filename} dihapus.");
    }
}
