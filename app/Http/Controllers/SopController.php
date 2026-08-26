<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Record;
use App\Models\RoleSopAccess;
use App\Models\Sop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SopController extends Controller
{
    /** Matching records per page, under the finder. */
    private const RECORDS_PER_PAGE = 25;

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
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Sop::class);

        $term = trim($request->string('q')->toString());

        // The uploads half on its own, for the finder's live search: the box
        // refetches this as you type rather than reloading the master list
        // (2026-08-26). Answered here rather than from a route of its own so
        // there is one authorize(), one records() and one categories() behind
        // both paths — a second definition of who may see what is exactly the
        // kind of thing that drifts.
        //
        // Short-circuits before the SOP and form load below: none of it reaches
        // the fragment, and it is the expensive half of this action.
        if ($request->boolean('fragment')) {
            return view('sops._records', [
                'term' => $term,
                'records' => $this->records($term, $this->categories()),
            ]);
        }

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
        $categories = $this->categories();

        return view('sops.index', [
            'sops' => $sops,
            'forms' => $forms,
            'categories' => $categories,
            'term' => $term,
            'records' => $this->records($term, $categories),
        ]);
    }

    /**
     * The record half of the finder, since the header search bar came out on
     * 2026-08-26 and this bar took its job over.
     *
     * Server side, unlike the form rows above it, and paginated: forms stop at
     * ~72 and are cheaper to send whole than to fetch, while the archive is
     * budgeted at 30,000 files (SPEC.md §5) and can never be.
     *
     * Record::matching() is the same definition /search runs, so the two screens
     * cannot answer one term differently.
     */
    private function records(string $term, ?Collection $categories): LengthAwarePaginator
    {
        if ($term === '') {
            // An empty paginator, not null: the view renders the same way with
            // no query as with one that found nothing.
            return new LengthAwarePaginator([], 0, self::RECORDS_PER_PAGE);
        }

        return Record::query()
            ->visibleTo(Auth::user())
            ->with(['form.sop', 'uploader'])
            ->matching($term, $this->categoryCodes($term, $categories))
            ->orderByDesc('record_date')
            ->paginate(self::RECORDS_PER_PAGE)
            // The term, and nothing else. withQueryString() would carry
            // ?fragment=1 into every page link, and following one of those from
            // the swapped-in markup would land the bare partial in the browser
            // as if it were a page.
            ->appends(['q' => $term]);
    }

    /**
     * SOP codes belonging to a role whose name matches the term, so that typing
     * "Finance" reaches the records under every SOP that role was granted.
     *
     * Empty for everyone but an Admin: $categories is null unless they built it,
     * which is the same gate the Kategori column hangs on.
     *
     * @return array<int, string>
     */
    private function categoryCodes(string $term, ?Collection $categories): array
    {
        if ($categories === null) {
            return [];
        }

        $needle = Str::lower($term);

        return $categories
            ->filter(fn (array $roles) => collect($roles)->contains(
                fn (string $role) => str_contains(Str::lower($role), $needle)
            ))
            ->keys()
            ->all();
    }

    /**
     * Which roles each SOP code is granted to, for the Kategori column — null
     * for everyone but an Admin, who is the only one who sees that column.
     *
     * Keyed on the code, not the SOP id, because that is what a grant is keyed
     * on: one entry covers every revision of the document.
     *
     * Full-access roles are left out. They reach every code without a grant, so
     * naming them on all 25 rows would say nothing about any of them, and the
     * role editor already treats them as outside this matrix.
     *
     * @return Collection<string, array<int, string>>|null
     */
    private function categories(): ?Collection
    {
        if (! Gate::allows('administer')) {
            return null;
        }

        return RoleSopAccess::with('role')
            ->get()
            ->groupBy('sop_code')
            ->map(fn ($grants) => $grants
                ->pluck('role.name')
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all());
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
