<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\Sop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FormController extends Controller
{
    public function create(Sop $sop): View
    {
        $this->authorize('create', [Form::class, $sop]);

        return view('forms.create', compact('sop'));
    }

    public function store(Request $request, Sop $sop): RedirectResponse
    {
        $this->authorize('create', [Form::class, $sop]);

        $form = $sop->forms()->create($this->validated($request, $sop->id));
        ActivityLog::record('create', $form, "Membuat formulir {$form->codeWithRevision()} — {$form->form_name}");

        return redirect()->route('forms.show', $form)->with('status', 'Formulir dibuat.');
    }

    public function show(Request $request, Form $form): View
    {
        $this->authorize('view', $form);

        $form->load(['sop', 'templates.uploader']);

        // The projects this form actually holds uploads for, which is what the
        // filter offers. Queried rather than taken from a fixed list: proyek is
        // free text on the upload panel, so the only truthful set of options is
        // the one already in the table. Scoped to this form for the same reason
        // — offering a project no row here carries would answer every choice
        // with an empty table.
        $proyeks = $form->records()
            ->whereNotNull('proyek')
            ->where('proyek', '!=', '')
            ->distinct()
            ->orderBy('proyek')
            ->pluck('proyek');

        // Only a value the form really holds filters anything. An unknown one
        // is dropped rather than applied, so a stale bookmark or a hand-edited
        // query shows the whole list instead of an empty table with a filter
        // silently set to something that was never on offer.
        $proyek = $request->string('proyek')->toString();

        if (! $proyeks->contains($proyek)) {
            $proyek = '';
        }

        $records = $form->records()
            ->with('uploader')
            ->when($request->string('q')->toString(), function ($query, $term) {
                $query->where('title', 'like', "%{$term}%");
            })
            ->when($proyek !== '', fn ($query) => $query->where('proyek', $proyek))
            ->orderByDesc('record_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        // Set by the upload panel, which files scans one fetch at a time and
        // so has no redirect of its own to carry a flash message on.
        $uploaded = $request->integer('uploaded');

        if ($uploaded > 0) {
            session()->now('status', $uploaded === 1
                ? 'Formulir terisi diunggah.'
                : "{$uploaded} formulir terisi diunggah.");
        }

        return view('forms.show', compact('form', 'records', 'proyeks', 'proyek'));
    }

    public function edit(Form $form): View
    {
        $this->authorize('update', $form);

        $form->load('sop');

        return view('forms.edit', compact('form'));
    }

    public function update(Request $request, Form $form): RedirectResponse
    {
        $this->authorize('update', $form);

        $form->update($this->validated($request, $form->sop_id, $form));
        ActivityLog::record('edit', $form, "Mengubah formulir {$form->codeWithRevision()} — {$form->form_name}");

        return redirect()->route('forms.show', $form)->with('status', 'Formulir diperbarui.');
    }

    public function destroy(Form $form): RedirectResponse
    {
        $this->authorize('delete', $form);

        if ($form->records()->exists()) {
            return back()->withErrors([
                'form' => 'Formulir ini masih memiliki arsip dokumen. Hapus arsip dokumennya terlebih dahulu.',
            ]);
        }

        $sop = $form->sop;

        // Blank templates go with the form. The rows cascade; the files on disk
        // do not, and an orphaned .docx nobody can reach is just litter.
        foreach ($form->templates as $template) {
            Storage::disk('local')->delete($template->file_path);
        }

        $form->delete();

        return redirect()->route('sops.show', $sop)->with('status', 'Formulir dihapus.');
    }

    /**
     * A form code is unique within its SOP *at a given revision*, not across the
     * archive and not across revisions: two revisions of one SOP carry the same
     * form codes, and one SOP may hold the same form at two revisions while the
     * older blank is still in force.
     */
    private function validated(Request $request, int $sopId, ?Form $form = null): array
    {
        return $request->validate([
            'form_code' => [
                'required', 'string', 'max:255',
                Rule::unique('forms', 'form_code')
                    ->where(fn ($query) => $query->where('sop_id', $sopId)
                        ->where('current_revision', $request->input('current_revision')))
                    ->ignore($form),
            ],
            'form_name' => ['required', 'string', 'max:255'],
            'current_revision' => ['required', 'string', 'max:255'],
        ]);
    }
}
