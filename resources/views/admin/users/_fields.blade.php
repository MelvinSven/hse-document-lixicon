{{-- Shared by the create and edit screens. Expects: $user (null when creating), $roles, $projects. --}}
<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="name" class="block text-sm font-medium text-ink-800">Nama</label>
        <input id="name" name="name" type="text" required
               value="{{ old('name', $user?->name) }}" placeholder="Finance"
               class="input bg-white mt-1 w-full">
    </div>

    <div>
        <label for="username" class="block text-sm font-medium text-ink-800">Nama Pengguna</label>
        <input id="username" name="username" type="text" required autocomplete="username"
               value="{{ old('username', $user?->username) }}" placeholder="finance"
               class="input bg-white mt-1 w-full">
    </div>

    <div>
        <label for="role_id" class="block text-sm font-medium text-ink-800">Peran</label>
        <select id="role_id" name="role_id" required
                class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
            @foreach ($roles as $role)
                <option value="{{ $role->id }}" @selected(old('role_id', $user?->role_id) == $role->id)>
                    {{ $role->name }}{{ $role->has_full_access || $role->is_admin ? ' — semua SOP' : '' }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-ink-600">Menentukan SOP mana yang dapat diakses akun ini.</p>
    </div>

    <div>
        <label for="project_id" class="block text-sm font-medium text-ink-800">Proyek</label>
        <select id="project_id" name="project_id"
                class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
            <option value="">— Tidak ada —</option>
            @foreach ($projects as $project)
                <option value="{{ $project->id }}" @selected(old('project_id', $user?->project_id) == $project->id)>{{ $project->name }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-ink-600">Proyek tempat akun HSE ini ditugaskan.</p>
    </div>

    <div>
        <label for="password" class="block text-sm font-medium text-ink-800">Kata Sandi</label>
        <input id="password" name="password" type="password" autocomplete="new-password" @required(! $user)
               class="input bg-white mt-1 w-full">
        <p class="mt-1 text-xs text-ink-600">
            {{ $user ? 'Kosongkan untuk mempertahankan kata sandi saat ini.' : 'Minimal 8 karakter.' }}
        </p>
    </div>
</div>
