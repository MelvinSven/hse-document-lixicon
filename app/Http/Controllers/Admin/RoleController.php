<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\Sop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
        if ($role->has_full_access || $role->is_admin) {
            return redirect()->route('admin.roles.index')
                ->withErrors(['role' => "{$role->name} sudah menjangkau semua SOP. Tidak ada yang perlu diberikan."]);
        }

        return view('admin.roles.edit', [
            'role' => $role,
            'catalogue' => $this->catalogue(),
            'granted' => $role->sopCodes(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->has_full_access || $role->is_admin) {
            return back()->withErrors(['role' => 'Akses penuh tidak dapat dipersempit.']);
        }

        $validated = $request->validate([
            'sop_codes' => ['array'],
            'sop_codes.*' => ['string', 'max:255'],
        ]);

        $codes = $validated['sop_codes'] ?? [];
        $role->syncSopCodes($codes);

        ActivityLog::record('edit', $role, sprintf(
            'Set %s access to %d %s',
            $role->name,
            count($codes),
            count($codes) === 1 ? 'SOP' : 'SOPs'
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
