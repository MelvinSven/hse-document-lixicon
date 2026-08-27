<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="form_code" class="block text-sm font-medium text-ink-800">Kode Formulir</label>
        <input id="form_code" name="form_code" type="text" required
               value="{{ old('form_code', $form?->form_code) }}" placeholder="FRM-ENG-01-01"
               class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 font-mono text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
        <p class="mt-1 text-xs text-ink-600">Kode saja, tanpa akhiran revisi.</p>
    </div>

    <div>
        <label for="form_name" class="block text-sm font-medium text-ink-800">Nama Formulir</label>
        <input id="form_name" name="form_name" type="text" required
               value="{{ old('form_name', $form?->form_name) }}" placeholder="Matriks Kompetensi"
               class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
    </div>

    <div>
        <label for="current_revision" class="block text-sm font-medium text-ink-800">Revisi Saat Ini</label>
        <input id="current_revision" name="current_revision" type="text" required
               value="{{ old('current_revision', $form?->current_revision ?? 'Rev.0') }}"
               class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
        <p class="mt-1 text-xs text-ink-600">
            Mengisi otomatis revisi yang dicatat pada setiap unggahan baru. Untuk
            tetap memberlakukan formulir template lama bersama yang baru, tambahkan
            formulir itu lagi dengan kode sama pada revisi berbeda — keduanya tetap
            ada di Master List.
        </p>
    </div>
</div>
