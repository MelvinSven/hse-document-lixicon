<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\RoleSopAccess;
use App\Models\Sop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SopController extends Controller
{
    /**
     * The landing screen: the master list itself, narrowed to this role.
     *
     * The forms come down with it, flattened, to feed the finder above the
     * table — typing a form or template name reaches the blank without drilling
     * into an SOP first. Flattened from the same visibleTo() result rather than
     * queried separately, so the finder cannot drift out of scope: if a row is
     * not in $sops, it cannot be in $forms either.
     *
     * 25 SOPs and ~72 forms at production scale, so loading the lot is cheaper
     * than the round trip it saves.
     */
    public function index(): View
    {
        $this->authorize('viewAny', Sop::class);

        $sops = Sop::visibleTo(Auth::user())
            ->withCount(['forms', 'records'])
            ->with([
                'forms' => fn ($query) => $query->orderBy('form_code')->orderBy('current_revision'),
                'forms.currentTemplate',
            ])
            ->orderBy('sop_code')
            // Revisions of one SOP sort together. Plain string order, so Rev.10
            // would land before Rev.2 — no SOP is near that yet.
            ->orderBy('current_revision')
            ->get();

        $forms = $sops->flatMap->forms;

        return view('sops.index', compact('sops', 'forms'));
    }

    public function create(): View
    {
        $this->authorize('create', Sop::class);

        return view('sops.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Sop::class);

        $data = $this->validated($request);

        $sop = Sop::create($data);
        ActivityLog::record('create', $sop, "Membuat SOP {$sop->codeWithRevision()} — {$sop->sop_name}");

        return redirect()->route('sops.show', $sop)->with('status', 'SOP dibuat.');
    }

    public function show(Sop $sop): View
    {
        $this->authorize('view', $sop);

        $forms = $sop->forms()
            ->with('currentTemplate')
            ->withCount('templates')
            ->orderBy('form_code')
            // Revisions of one form sort together, same plain string order the
            // SOP list uses — Rev.10 would land before Rev.2, and no form is
            // near that yet.
            ->orderBy('current_revision')
            ->get();

        return view('sops.show', compact('sop', 'forms'));
    }

    public function edit(Sop $sop): View
    {
        $this->authorize('update', $sop);

        return view('sops.edit', compact('sop'));
    }

    public function update(Request $request, Sop $sop): RedirectResponse
    {
        $this->authorize('update', $sop);

        $previousCode = $sop->sop_code;

        $sop->update($this->validated($request, $sop));
        ActivityLog::record('edit', $sop, "Mengubah SOP {$sop->codeWithRevision()} — {$sop->sop_name}");

        $this->cascadeGrants($previousCode, $sop->sop_code);

        return redirect()->route('sops.show', $sop)->with('status', 'SOP diperbarui.');
    }

    /**
     * Blocked while the SOP still holds forms. Deleting an SOP must never
     * quietly take a shelf of records with it.
     */
    public function destroy(Sop $sop): RedirectResponse
    {
        $this->authorize('delete', $sop);

        if ($sop->forms()->exists()) {
            return back()->withErrors([
                'sop' => 'SOP ini masih memiliki formulir. Hapus atau pindahkan terlebih dahulu.',
            ]);
        }

        $code = $sop->sop_code;
        $sop->delete();

        // Grants outlive a single revision, but not the last one. Leaving a row
        // behind would silently re-grant the code if it were ever recreated.
        if (! Sop::where('sop_code', $code)->exists()) {
            RoleSopAccess::where('sop_code', $code)->delete();
        }

        return redirect()->route('sops.index')->with('status', 'SOP dihapus.');
    }

    /**
     * Grants are keyed on the code string, with no foreign key to lean on, so a
     * rename has to carry them across by hand.
     *
     * The old code is dropped only once no SOP row carries it any more: two
     * revisions of one document share a code, and renaming the newer must not
     * revoke access to the older one still in force.
     */
    private function cascadeGrants(string $previousCode, string $currentCode): void
    {
        if ($previousCode === $currentCode) {
            return;
        }

        foreach (RoleSopAccess::where('sop_code', $previousCode)->pluck('role_id') as $roleId) {
            RoleSopAccess::firstOrCreate(['role_id' => $roleId, 'sop_code' => $currentCode]);
        }

        if (! Sop::where('sop_code', $previousCode)->exists()) {
            RoleSopAccess::where('sop_code', $previousCode)->delete();
        }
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
