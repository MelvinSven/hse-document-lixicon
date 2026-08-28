<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\Record;
use App\Models\Sop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecordController extends Controller
{
    /** Bytes/1024. Mirrors SPEC.md §7.7. */
    private const MAX_UPLOAD_KB = 102400;

    /**
     * The upload screen. Nothing but the panel that files scans: it has to ask
     * which SOP and which form each one belongs to, so it carries the two
     * dependent comboboxes. The filed records themselves are listed on the form
     * they belong to, where the rest of that form's context already sits.
     *
     * A form page links here with ?form=, which preselects both pickers so the
     * question is not asked twice. The answer is looked up in the payload below
     * rather than fetched: an id nobody may reach simply finds nothing, and the
     * page opens with the pickers empty instead of refusing to open.
     *
     * The SOP payload behind the comboboxes is scoped, but that is presentation
     * only — store() posts a form id straight from the client, so
     * RecordPolicy::create is the gate that actually holds.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Record::class);

        $user = Auth::user();

        // Every SOP is listed, including those with no forms yet — an empty form
        // select says more than a missing SOP.
        $sops = Sop::visibleTo($user)
            ->with(['forms' => fn ($query) => $query->orderBy('form_code')->orderBy('current_revision')])
            ->orderBy('sop_code')
            ->orderBy('current_revision')
            ->get()
            ->map(fn (Sop $sop) => [
                'id' => $sop->id,
                'code' => $sop->codeWithRevision(),
                'name' => $sop->sop_name,
                'label' => $sop->codeWithRevision().' — '.$sop->sop_name,
                'forms_count' => $sop->forms->count(),
                // Code and label carry the revision, as the SOP entries above do:
                // one SOP can hold the same form at two revisions, and picking
                // between them has to be possible by sight and by typing.
                'forms' => $sop->forms->map(fn (Form $form) => [
                    'id' => $form->id,
                    'code' => $form->codeWithRevision(),
                    'name' => $form->form_name,
                    'label' => $form->codeWithRevision().' — '.$form->form_name,
                    'revision' => $form->current_revision,
                ])->values(),
            ]);

        // Both ids, so the picker has no second lookup to do: the SOP the form
        // sits under is decided here, where the payload is already in hand.
        $requested = $request->integer('form');
        $preselect = null;

        if ($requested) {
            foreach ($sops as $sop) {
                if ($sop['forms']->contains('id', $requested)) {
                    $preselect = ['sop' => $sop['id'], 'form' => $requested];
                    break;
                }
            }
        }

        return view('records.index', compact('sops', 'preselect'));
    }

    /**
     * One file per request. The upload screen posts each scan separately so a
     * 40-file batch never depends on php.ini's max_file_uploads or
     * post_max_size, and each file reports its own success or failure.
     */
    public function store(Request $request, Form $form): JsonResponse
    {
        $this->authorize('create', [Record::class, $form]);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.self::MAX_UPLOAD_KB],
            'title' => ['required', 'string', 'max:255'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'template_revision' => ['nullable', 'string', 'max:255'],
            'proyek' => ['nullable', 'string', 'max:255'],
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
            'proyek' => $validated['proyek'] ?? null,
            'file_path' => $path,
            'original_filename' => $originalName,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType(),
            'uploaded_by' => Auth::id(),
        ]);

        ActivityLog::record('upload', $record, "Mengunggah \"{$record->title}\" ke {$form->codeWithRevision()}");

        return response()->json([
            'id' => $record->id,
            'title' => $record->title,
            'duplicate_filename' => $duplicate,
            'message' => $duplicate
                ? "Terunggah. Catatan: berkas bernama {$originalName} sudah ada pada formulir ini."
                : 'Terunggah.',
        ], 201);
    }

    /** Inline view. Files are never publicly linked; every read passes auth. */
    public function view(Record $record): StreamedResponse
    {
        $this->authorize('view', $record);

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
        $this->authorize('view', $record);

        abort_unless(Storage::disk('local')->exists($record->file_path), 404);

        return Storage::disk('local')->download($record->file_path, $record->original_filename);
    }

    public function edit(Record $record): View
    {
        $this->authorize('update', $record);

        $record->load('form.sop');

        return view('records.edit', compact('record'));
    }

    public function update(Request $request, Record $record): RedirectResponse
    {
        $this->authorize('update', $record);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'template_revision' => ['nullable', 'string', 'max:255'],
            'proyek' => ['nullable', 'string', 'max:255'],
        ]);

        $record->update($validated);
        ActivityLog::record('edit', $record, "Mengubah arsip dokumen \"{$record->title}\"");

        return redirect()->route('forms.show', $record->form)->with('status', 'Arsip dokumen diperbarui.');
    }

    /**
     * Hard delete, file and row together, with nothing retained afterwards.
     * Decided in the grilling session and recorded in SPEC.md §8 as a known
     * audit exposure. Do not soften this without changing the spec first.
     */
    public function destroy(Record $record): RedirectResponse
    {
        $this->authorize('delete', $record);

        $form = $record->form;

        Storage::disk('local')->delete($record->file_path);
        $record->delete();

        return redirect()->route('forms.show', $form)->with('status', 'Arsip dokumen dihapus permanen.');
    }
}
