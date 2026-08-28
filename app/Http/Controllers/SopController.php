<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Record;
use App\Models\RoleSopAccess;
use App\Models\Sop;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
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

        // Three controls, not one, since 2026-08-27: Kode SOP and Kategori came
        // out of the free-text box and became their own filters, leaving the box
        // to forms and SOP names. An exact code or an exact role name is a
        // pick-from-a-list question, and answering it by substring meant
        // "SOP-HSE-01" also matched every form code beneath it.
        $term = trim($request->string('q')->toString());
        $sopCode = trim($request->string('sop')->toString());
        $kategori = trim($request->string('kategori')->toString());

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
                'asked' => $this->asked($term, $sopCode, $kategori),
                'records' => $this->records($term, $sopCode, $kategori, $this->categories()),
            ]);
        }

        $sops = Sop::visibleTo(Auth::user())
            ->withCount(['forms', 'records'])
            ->with([
                'forms' => fn ($query) => $query->orderBy('form_code')->orderBy('current_revision'),
                'forms.currentTemplate',
                // The download action on every row of the master list. Eager
                // loaded rather than left to the view, which would ask 25 times.
                'currentDocument',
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
            // The Kode SOP filter's options, taken from the rows already loaded
            // rather than queried: a code this user cannot see must not be
            // offered, and $sops is the list that has been through visibleTo().
            // Distinct on the code, so an SOP held at two revisions is one
            // option — a grant covers the family, and so does this.
            'sopCodes' => $sops->pluck('sop_code')->unique()->sort()->values(),
            // Null for everyone but an Admin, same as $categories: the Kategori
            // filter is the grant matrix seen sideways.
            'categoryNames' => $this->categoryNames($categories),
            'term' => $term,
            'sopCode' => $sopCode,
            'kategori' => $kategori,
            'asked' => $this->asked($term, $sopCode, $kategori),
            'records' => $this->records($term, $sopCode, $kategori, $categories),
        ]);
    }

    /** Whether the finder was given anything at all to answer. */
    private function asked(string $term, string $sopCode, string $kategori): bool
    {
        return $term !== '' || $sopCode !== '' || $kategori !== '';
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
    private function records(string $term, string $sopCode, string $kategori, ?Collection $categories): LengthAwarePaginator
    {
        if (! $this->asked($term, $sopCode, $kategori)) {
            // An empty paginator, not null: the view renders the same way with
            // no query as with one that found nothing.
            return new LengthAwarePaginator([], 0, self::RECORDS_PER_PAGE);
        }

        $categoryCodes = $this->categoryCodes($kategori, $categories);

        return Record::query()
            ->visibleTo(Auth::user())
            ->with(['form.sop', 'uploader'])
            // Each control narrows what the ones before it left, so picking a
            // Kategori and typing a word answers both at once rather than
            // either. matching() keeps its whole term in one nested where —
            // see Record::scopeMatching, and do not flatten these into it.
            ->when($term !== '', fn (Builder $query) => $query->matching($term))
            ->when($sopCode !== '', fn (Builder $query) => $query->whereHas(
                'form.sop',
                fn (Builder $sop) => $sop->where('sop_code', $sopCode)
            ))
            // An unknown role name resolves to no codes, which must match
            // nothing rather than everything — whereIn on an empty list is
            // false, so the constraint is applied whenever a Kategori was asked
            // for at all, not only when it resolved.
            ->when($kategori !== '', fn (Builder $query) => $query->whereHas(
                'form.sop',
                fn (Builder $sop) => $sop->whereIn('sop_code', $categoryCodes)
            ))
            ->orderByDesc('record_date')
            ->paginate(self::RECORDS_PER_PAGE)
            // The three controls, and nothing else. withQueryString() would
            // carry ?fragment=1 into every page link, and following one of those
            // from the swapped-in markup would land the bare partial in the
            // browser as if it were a page.
            ->appends(array_filter([
                'q' => $term,
                'sop' => $sopCode,
                'kategori' => $kategori,
            ], fn (string $value) => $value !== ''));
    }

    /**
     * The SOP codes granted to the role the Kategori filter names.
     *
     * Matched on the whole name, not on a substring: the filter is a list to
     * pick from now (2026-08-27), so a partial answer would only ever come from
     * a hand-edited URL, and "HSE" quietly meaning "HSE and HSE Contractors" is
     * not something a picked option should do. Case-insensitive all the same —
     * the value travels through a query string.
     *
     * Empty for everyone but an Admin: $categories is null unless they built it,
     * which is the same gate the Kategori column hangs on.
     *
     * @return array<int, string>
     */
    private function categoryCodes(string $kategori, ?Collection $categories): array
    {
        if ($categories === null || $kategori === '') {
            return [];
        }

        $needle = Str::lower($kategori);

        return $categories
            ->filter(fn (array $roles) => collect($roles)->contains(
                fn (string $role) => Str::lower($role) === $needle
            ))
            ->keys()
            ->all();
    }

    /**
     * The Kategori filter's options: every role name that holds at least one
     * grant, sorted. Null for everyone but an Admin, so no role name reaches
     * another department's page source.
     *
     * @return Collection<int, string>|null
     */
    private function categoryNames(?Collection $categories): ?Collection
    {
        return $categories?->flatten()->unique()->sort()->values();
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

        $this->grantCreator($sop);

        return redirect()->route('sops.show', $sop)->with('status', 'SOP dibuat.');
    }

    public function show(Sop $sop): View
    {
        $this->authorize('view', $sop);

        // The panel above the form list shows every upload, not just the
        // newest: the current one is what people download, and the ones under
        // it are what says the procedure was corrected and when.
        $sop->load('documents.uploader');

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

        // The uploaded procedure goes with the SOP. The rows cascade; the files
        // on disk do not, and an orphaned PDF nobody can reach is just litter.
        // Same reasoning as FormController::destroy and its blanks.
        foreach ($sop->documents as $document) {
            Storage::disk('local')->delete($document->file_path);
        }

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

    /**
     * A department that files an SOP is granted its code. Without this it would
     * have created a document it cannot then see: Sop::visibleTo and
     * SopPolicy::view both read the grant table, and neither knows or cares who
     * typed the row in.
     *
     * Nothing to do for a full-access role — it reaches every code by bypass,
     * and a grant row would only put its name in the Kategori column, which is
     * meant to say which departments were *granted* a code.
     */
    private function grantCreator(Sop $sop): void
    {
        $user = Auth::user();

        if ($user === null || $user->role_id === null || $user->hasFullAccess()) {
            return;
        }

        RoleSopAccess::firstOrCreate(['role_id' => $user->role_id, 'sop_code' => $sop->sop_code]);
    }

    /**
     * The code-namespace guard, and the reason grantCreator above is not an
     * escalation. Grants cover a whole code family and sops is unique on
     * (sop_code, current_revision), so without this a department files
     * "SOP-HSE-01 / Rev.9", collects the auto-grant on SOP-HSE-01, and walks
     * into every real HSE revision, form and record beneath it.
     *
     * The rule: a code already carried by an SOP the caller cannot reach is
     * refused. A code nobody has filed is free — that opens a new family, and
     * the grant that follows hands back only what the caller just wrote. A code
     * the caller already holds is free too: that is a reissue of their own
     * document at a new revision, which is what uniqueness on the pair is for.
     *
     * Runs on update as well as store, because both validate through one
     * method. It is a no-op there today — only full-access roles rename, and
     * they can reach every code there is — but a rename onto a foreign code
     * reaches the same place through the grant cascade, so the guard belongs on
     * the path rather than on the action.
     */
    private function unclaimedCode(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (Auth::user()?->canAccessSopCode((string) $value)) {
                return;
            }

            if (Sop::where('sop_code', $value)->exists()) {
                $fail('Kode SOP ini sudah dimiliki dokumen lain. Gunakan kode baru.');
            }
        };
    }

    /**
     * A revision marker anywhere in the code or the name (2026-08-27). The
     * revision has a field of its own, and welding it on again gives the master
     * list two answers to one question — which is the split
     * add_current_revision_to_sops_table was written to undo.
     *
     * What is refused is a marker carrying a number — "Rev.1", "REV 2",
     * "Revisi 3", "Revision 4", "/Rev.0", "rev1" — in either the Indonesian or
     * the English spelling. Deliberately not a bare str_contains on "rev", and
     * deliberately not the bare word either:
     *
     *   - "Management Review" is a real SOP on the catalogue, and "Preview" and
     *     "Reversal" are names this must not reject. The lookbehind and the
     *     optional -isi/-ision endings are what tell those apart.
     *   - "SOP-REV-01" is a legitimate code whose middle segment happens to be
     *     those three letters. Requiring a digit, and allowing only "." or
     *     whitespace between, is what saves it: the hyphen before "01" is
     *     neither.
     */
    private function noRevisionMarker(string $label): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($label) {
            if (preg_match('/(?<!\p{L})rev(?:isi|ision)?\.?\s*\d/iu', (string) $value)) {
                $fail("{$label} tidak boleh memuat penanda revisi. Isi revisi pada kolom Revisi Saat Ini.");
            }
        };
    }

    private function validated(Request $request, ?Sop $sop = null): array
    {
        return $request->validate([
            'sop_code' => [
                'required', 'string', 'max:255',
                $this->noRevisionMarker('Kode SOP'),
                $this->unclaimedCode(),
                Rule::unique('sops', 'sop_code')
                    ->where(fn ($query) => $query->where('current_revision', $request->input('current_revision')))
                    ->ignore($sop),
            ],
            'current_revision' => ['required', 'string', 'max:255'],
            'sop_name' => ['required', 'string', 'max:255', $this->noRevisionMarker('Nama SOP')],
        ]);
    }
}
