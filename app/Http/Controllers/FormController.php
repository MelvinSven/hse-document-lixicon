<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\Sop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormController extends Controller
{
    public function create(Sop $sop): View
    {
        return view('forms.create', compact('sop'));
    }

    public function store(Request $request, Sop $sop): RedirectResponse
    {
        $form = $sop->forms()->create($this->validated($request));
        ActivityLog::record('create', $form, "Created form {$form->form_code} — {$form->form_name}");

        return redirect()->route('forms.show', $form)->with('status', 'Form created.');
    }

    public function show(Request $request, Form $form): View
    {
        $form->load('sop');

        $records = $form->records()
            ->with('uploader')
            ->when($request->string('q')->toString(), function ($query, $term) {
                $query->where('title', 'like', "%{$term}%");
            })
            ->orderByDesc('record_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('forms.show', compact('form', 'records'));
    }

    public function edit(Form $form): View
    {
        $form->load('sop');

        return view('forms.edit', compact('form'));
    }

    public function update(Request $request, Form $form): RedirectResponse
    {
        $form->update($this->validated($request, $form));
        ActivityLog::record('edit', $form, "Edited form {$form->form_code} — {$form->form_name}");

        return redirect()->route('forms.show', $form)->with('status', 'Form updated.');
    }

    public function destroy(Form $form): RedirectResponse
    {
        if ($form->records()->exists()) {
            return back()->withErrors([
                'form' => 'This form still holds records. Delete them first.',
            ]);
        }

        $sop = $form->sop;
        $form->delete();

        return redirect()->route('sops.show', $sop)->with('status', 'Form deleted.');
    }

    private function validated(Request $request, ?Form $form = null): array
    {
        return $request->validate([
            'form_code' => ['required', 'string', 'max:255', 'unique:forms,form_code'.($form ? ",{$form->id}" : '')],
            'form_name' => ['required', 'string', 'max:255'],
            'current_revision' => ['required', 'string', 'max:255'],
        ]);
    }
}
