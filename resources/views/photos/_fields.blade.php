<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="title" class="block text-sm font-medium text-ink-800">Judul foto</label>
        <input id="title" name="title" required maxlength="255" value="{{ old('title', $photo?->title) }}"
               placeholder="Dokumentasi pemasangan panel"
               class="input bg-white mt-1 w-full">
    </div>
    <div>
        <label for="activity_date" class="block text-sm font-medium text-ink-800">Tanggal kegiatan</label>
        <input id="activity_date" name="activity_date" type="date" required max="{{ now()->toDateString() }}"
               value="{{ old('activity_date', ($photo?->activity_date ?? now())->toDateString()) }}"
               class="input bg-white mt-1 w-full">
    </div>
    <div>
        <label for="proyek" class="block text-sm font-medium text-ink-800">Proyek <span class="font-normal text-ink-600">(opsional)</span></label>
        @include('partials.project-combobox', ['id' => 'proyek', 'listId' => 'photo-projects', 'value' => old('proyek', $photo?->proyek)])
    </div>
    <div class="sm:col-span-2">
        <label for="description" class="block text-sm font-medium text-ink-800">Deskripsi <span class="font-normal text-ink-600">(opsional)</span></label>
        <textarea id="description" name="description" rows="3" maxlength="5000"
                  class="textarea mt-1 w-full bg-white">{{ old('description', $photo?->description) }}</textarea>
    </div>
</div>
