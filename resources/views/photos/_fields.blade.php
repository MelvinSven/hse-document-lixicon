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
        <div x-data="projectSuggestions(@js($projects->values()), @js(old('proyek', $photo?->proyek) ?? ''))"
             class="combobox archive-combobox mt-1 w-full"
             x-on:click.outside="open = false" x-on:focusout="if (!$el.contains($event.relatedTarget)) open = false"
             x-on:basecoat:popover.document="open = false">
            <input id="proyek" x-ref="project" name="proyek" maxlength="255" autocomplete="off"
                   value="{{ old('proyek', $photo?->proyek) }}" x-model="query"
                   role="combobox" aria-autocomplete="list" aria-controls="photo-projects"
                   :aria-expanded="open" :aria-activedescendant="open && index >= 0 ? 'photo-project-' + index : null"
                   x-on:focus="open = true" x-on:input="open = true; index = -1"
                   x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)"
                   x-on:keydown.enter="if (open && index >= 0) { $event.preventDefault(); choose(matches[index]); }"
                   x-on:keydown.escape.stop.prevent="open = false" x-on:keydown.tab="open = false"
                   placeholder="Pilih atau ketik nama proyek" class="input bg-white w-full">
            @include('partials.icon', ['name' => 'chevron-down', 'class' => 'combobox-trigger-icon h-4 w-4'])
            <div data-popover x-show="open" x-cloak :aria-hidden="!open">
                <div id="photo-projects" role="listbox" aria-label="Proyek">
                    <template x-for="(project, position) in matches" :key="project">
                        <button type="button" role="option" tabindex="-1" :id="'photo-project-' + position"
                                :data-value="project" :data-project-index="position" :aria-selected="query === project"
                                x-on:mousedown.prevent x-on:click="choose(project)" x-on:mousemove="index = position"
                                :class="index === position ? 'active' : ''" x-text="project"></button>
                    </template>
                    <p x-show="!matches.length" role="status" class="px-3 py-2 text-sm text-ink-600">Nama proyek baru dapat langsung digunakan.</p>
                </div>
            </div>
        </div>
    </div>
    <div class="sm:col-span-2">
        <label for="description" class="block text-sm font-medium text-ink-800">Deskripsi <span class="font-normal text-ink-600">(opsional)</span></label>
        <textarea id="description" name="description" rows="3" maxlength="5000"
                  class="textarea mt-1 w-full bg-white">{{ old('description', $photo?->description) }}</textarea>
    </div>
</div>
