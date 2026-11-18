{{-- Proyek as free text with suggestions from names already on file.
     Expects: $id (the input's id; the input is always named proyek), $value,
     $projects; optional $required, $listId. --}}
<div x-data="projectSuggestions(@js($projects->values()), @js($value ?? ''))"
     class="combobox archive-combobox mt-1 w-full"
     x-on:click.outside="open = false" x-on:focusout="if (!$el.contains($event.relatedTarget)) open = false"
     x-on:basecoat:popover.document="open = false">
    <input id="{{ $id }}" x-ref="project" name="proyek" maxlength="255" autocomplete="off"
           value="{{ $value }}" @if ($required ?? false) required @endif x-model="query"
           role="combobox" aria-autocomplete="list" aria-controls="{{ $listId ?? $id."-list" }}"
           :aria-expanded="open" :aria-activedescendant="open && index >= 0 ? '{{ $id }}-option-' + index : null"
           x-on:focus="open = true" x-on:input="open = true; index = -1"
           x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)"
           x-on:keydown.enter="if (open && index >= 0) { $event.preventDefault(); choose(matches[index]); }"
           x-on:keydown.escape.stop.prevent="open = false" x-on:keydown.tab="open = false"
           placeholder="Pilih atau ketik nama proyek" class="input bg-white w-full">
    @include('partials.icon', ['name' => 'chevron-down', 'class' => 'combobox-trigger-icon h-4 w-4'])
    <div data-popover x-show="open" x-cloak :aria-hidden="!open">
        <div id="{{ $listId ?? $id."-list" }}" role="listbox" aria-label="Proyek">
            <template x-for="(project, position) in matches" :key="project">
                <button type="button" role="option" tabindex="-1" :id="'{{ $id }}-option-' + position"
                        :data-value="project" :data-project-index="position" :aria-selected="query === project"
                        x-on:mousedown.prevent x-on:click="choose(project)" x-on:mousemove="index = position"
                        :class="index === position ? 'active' : ''" x-text="project"></button>
            </template>
            <p x-show="!matches.length" role="status" class="px-3 py-2 text-sm text-ink-600">Nama proyek baru dapat langsung digunakan.</p>
        </div>
    </div>
</div>
