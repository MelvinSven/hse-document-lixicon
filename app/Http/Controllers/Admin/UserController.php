<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::with(['role', 'project'])
            ->orderBy('name')
            ->get();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.users.create', ['roles' => $this->roles(), 'projects' => $this->projects()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $user = User::create($data);
        ActivityLog::record('create', $user, "Menambah pengguna {$user->username} ({$user->role?->name})");

        return redirect()->route('admin.users.index')->with('status', "{$user->name} ditambahkan.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => $this->roles(),
            'projects' => $this->projects(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        // Blank means "leave it alone" — an admin editing somebody's role
        // should not have to know or reset their password to do it.
        if (($data['password'] ?? null) === null || $data['password'] === '') {
            unset($data['password']);
        }

        if ($error = $this->wouldStrandTheArchive($user, (int) $data['role_id'])) {
            return back()->withErrors(['role_id' => $error])->withInput();
        }

        $user->update($data);
        $user->load('role');
        ActivityLog::record('edit', $user, "Mengubah pengguna {$user->username} ({$user->role?->name})");

        return redirect()->route('admin.users.index')->with('status', "{$user->name} diperbarui.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(Auth::user())) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun yang sedang Anda gunakan.']);
        }

        if ($error = $this->wouldStrandTheArchive($user, null)) {
            return back()->withErrors(['user' => $error]);
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'Pengguna dihapus.');
    }

    /**
     * Nothing in this application can grant admin except an admin. Removing the
     * last one leaves an archive nobody can administer and no way back in short
     * of a seeder run against the production database.
     *
     * $newRoleId is null when the user is being deleted outright.
     */
    private function wouldStrandTheArchive(User $user, ?int $newRoleId): ?string
    {
        if (! $user->isAdmin()) {
            return null;
        }

        if ($newRoleId !== null && Role::whereKey($newRoleId)->value('is_admin')) {
            return null;
        }

        $remaining = User::whereHas('role', fn ($query) => $query->where('is_admin', true))
            ->whereKeyNot($user->getKey())
            ->count();

        return $remaining > 0
            ? null
            : 'Ini akun admin terakhir. Naikkan pengguna lain menjadi admin terlebih dahulu.';
    }

    private function roles(): Collection
    {
        return Role::orderByDesc('is_admin')->orderByDesc('has_full_access')->orderBy('name')->get();
    }

    private function projects(): Collection
    {
        return Project::orderBy('name')->get();
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user)],
            'role_id' => ['required', Rule::exists('roles', 'id')],
            'project_id' => ['nullable', Rule::exists('projects', 'id')],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
        ]);
    }
}
