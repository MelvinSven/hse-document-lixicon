<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="title" class="block text-sm font-medium text-ink-800">Judul album</label>
        <input id="title" name="title" required maxlength="255" value="{{ old('title', $album?->title) }}"
               placeholder="Dokumentasi pemasangan panel"
               class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
    </div>
    <div>
        <label for="activity_date" class="block text-sm font-medium text-ink-800">Tanggal kegiatan</label>
        <input id="activity_date" name="activity_date" type="date" required max="{{ now()->toDateString() }}"
               value="{{ old('activity_date', ($album?->activity_date ?? now())->toDateString()) }}"
               class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
    </div>
    <div>
        <label for="proyek" class="block text-sm font-medium text-ink-800">Proyek <span class="font-normal text-ink-600">(opsional)</span></label>
        <input id="proyek" name="proyek" maxlength="255" list="photo-projects" value="{{ old('proyek', $album?->proyek) }}"
               placeholder="Pilih atau ketik nama proyek"
               class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
        <datalist id="photo-projects">
            @foreach ($projects as $project)<option value="{{ $project }}"></option>@endforeach
        </datalist>
    </div>
    <div class="sm:col-span-2">
        <label for="description" class="block text-sm font-medium text-ink-800">Deskripsi <span class="font-normal text-ink-600">(opsional)</span></label>
        <textarea id="description" name="description" rows="3" maxlength="5000"
                  class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">{{ old('description', $album?->description) }}</textarea>
    </div>
</div>
