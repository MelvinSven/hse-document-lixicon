<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="sop_code" class="block text-sm font-medium text-ink-800">Kode SOP</label>
        <input id="sop_code" name="sop_code" type="text" required
               value="{{ old('sop_code', $sop?->sop_code) }}" placeholder="SOP-ENG-01"
               class="input bg-white mt-1 w-full font-mono">
        <p class="mt-1 text-xs text-ink-600">Kode saja, tanpa akhiran revisi.</p>
    </div>

    <div>
        <label for="current_revision" class="block text-sm font-medium text-ink-800">Revisi Saat Ini</label>
        <input id="current_revision" name="current_revision" type="text" required
               value="{{ old('current_revision', $sop?->current_revision ?? 'Rev.0') }}"
               class="input bg-white mt-1 w-full">
        <p class="mt-1 text-xs text-ink-600">Ubah revisi di sini, jangan mengganti kodenya.</p>
    </div>

    <div class="sm:col-span-2">
        <label for="sop_name" class="block text-sm font-medium text-ink-800">Nama SOP</label>
        <input id="sop_name" name="sop_name" type="text" required
               value="{{ old('sop_name', $sop?->sop_name) }}" placeholder="Pengendalian Desain &amp; Pengembangan"
               class="input bg-white mt-1 w-full">
        <p class="mt-1 text-xs text-ink-600">Nama saja, tanpa penanda revisi.</p>
    </div>
</div>
