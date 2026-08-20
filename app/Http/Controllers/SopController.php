<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Sop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SopController extends Controller
{
    /** The landing screen: the master list itself. */
    public function index(): View
    {
        $sops = Sop::withCount(['forms', 'records'])
            ->orderBy('sop_code')
            // Revisions of one SOP sort together. Plain string order, so Rev.10
            // would land before Rev.2 — no SOP is near that yet.
            ->orderBy('current_revision')
            ->get();

        return view('sops.index', compact('sops'));
    }

    public function create(): View
    {
        return view('sops.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $sop = Sop::create($data);
        ActivityLog::record('create', $sop, "Created SOP {$sop->codeWithRevision()} — {$sop->sop_name}");

        return redirect()->route('sops.show', $sop)->with('status', 'SOP created.');
    }

    public function show(Sop $sop): View
    {
        $forms = $sop->forms()->with('currentTemplate')->withCount('templates')->orderBy('form_code')->get();

        return view('sops.show', compact('sop', 'forms'));
    }

    public function edit(Sop $sop): View
    {
        return view('sops.edit', compact('sop'));
    }

    public function update(Request $request, Sop $sop): RedirectResponse
    {
        $sop->update($this->validated($request, $sop));
        ActivityLog::record('edit', $sop, "Edited SOP {$sop->codeWithRevision()} — {$sop->sop_name}");

        return redirect()->route('sops.show', $sop)->with('status', 'SOP updated.');
    }

    /**
     * Blocked while the SOP still holds forms. Deleting an SOP must never
     * quietly take a shelf of records with it.
     */
    public function destroy(Sop $sop): RedirectResponse
    {
        if ($sop->forms()->exists()) {
            return back()->withErrors([
                'sop' => 'This SOP still has forms. Delete or move them first.',
            ]);
        }

        $sop->delete();

        return redirect()->route('sops.index')->with('status', 'SOP deleted.');
    }

    private function validated(Request $request, ?Sop $sop = null): array
    {
        return $request->validate([
            'sop_code' => [
                'required', 'string', 'max:255',
                Rule::unique('sops', 'sop_code')
                    ->where(fn ($query) => $query->where('current_revision', $request->input('current_revision')))
                    ->ignore($sop),
            ],
            'current_revision' => ['required', 'string', 'max:255'],
            'sop_name' => ['required', 'string', 'max:255'],
        ]);
    }
}
