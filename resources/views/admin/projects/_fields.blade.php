{{-- Shared by the create and edit screens. Expects: $project (null when creating). --}}
<div>
    <label for="name" class="block text-sm font-medium text-ink-800">Nama Proyek</label>
    <input id="name" name="name" type="text" required maxlength="255"
           value="{{ old('name', $project?->name) }}"
           class="input bg-white mt-1 w-full">
    <p class="mt-1 text-xs text-ink-600">Akun HSE ditugaskan ke proyek dari layar Pengguna.</p>
</div>
