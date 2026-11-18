<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\Sop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The grant matrix. PRs/user-roles.md gives the Admin "the ability to define
 * SOP access for each role", and this is it — the seeded lists are a starting
 * point, not a fixture.
 */
class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::withCount(['sopAccess', 'users'])
            ->orderByDesc('is_admin')
            ->orderByDesc('has_full_access')
            ->orderBy('name')
            ->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function edit(Role $role): View|RedirectResponse
    {
        if ($role->is_admin) {
            return redirect()->route('admin.roles.index')
                ->withErrors(['role' => "{$role->name} sudah memiliki semua akses. Tidak ada yang perlu diberikan."]);
        }

        return view('admin.roles.edit', [
            'role' => $role,
            // A full-access role reaches every SOP already; only its gallery
            // access is left to set.
            'catalogue' => $role->has_full_access ? collect() : $this->catalogue(),
            'granted' => $role->sopCodes(),
            'media' => $role->mediaAccess(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->is_admin) {
            return back()->withErrors(['role' => 'Akses penuh tidak dapat dipersempit.']);
        }

        $validated = $request->validate([
            'sop_codes' => ['array'],
            'sop_codes.*' => ['string', 'max:255'],
            'media_access' => ['array'],
            'media_access.*' => ['string', Rule::in(Role::MEDIA_ABILITIES)],
            'can_tbm' => ['boolean'],
        ]);

        $role->update(['media_access' => array_values(array_unique($validated['media_access'] ?? []))]);

        if ($role->has_full_access) {
            ActivityLog::record('edit', $role, "Set {$role->name} video and photo access");

            return redirect()->route('admin.roles.index')->with('status', "Akses {$role->name} diperbarui.");
        }

        $codes = $validated['sop_codes'] ?? [];
        $role->syncSopCodes($codes);
        // An unticked checkbox posts nothing, which is how it is unset.
        $role->update(['can_tbm' => $request->boolean('can_tbm')]);

        ActivityLog::record('edit', $role, sprintf(
            'Set %s access to %d %s%s',
            $role->name,
            count($codes),
            count($codes) === 1 ? 'SOP' : 'SOPs',
            $role->can_tbm ? ' and TBM' : ''
        ));

        return redirect()->route('admin.roles.index')->with('status', "Akses {$role->name} diperbarui.");
    }

    /**
     * One entry per SOP code, not per SOP row: a grant covers every revision of
     * a document, so offering the revisions separately would imply a choice the
     * model does not have.
     */
    private function catalogue(): Collection
    {
        return Sop::orderBy('sop_code')
            ->orderBy('current_revision')
            ->get()
            ->groupBy('sop_code')
            ->map(fn ($revisions) => [
                'code' => $revisions->first()->sop_code,
                'name' => $revisions->first()->sop_name,
                'revisions' => $revisions->pluck('current_revision')->all(),
            ])
            ->values();
    }
}
