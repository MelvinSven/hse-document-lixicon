{{-- Typeahead picker over a list already on the page — no round trip, matching
     on code or name. Drives the Alpine state named after $prefix: {prefix}Query,
     {prefix}Open, {prefix}Index, {prefix}Id, {prefix}Matches, plus
     on{Prefix}Input / open{Prefix}List / move{Prefix} / choose{Prefix} /
     select{Prefix} / clear{Prefix}.

     Expects:
       $prefix      state prefix, 'sop' or 'form'
       $label       field label
       $placeholder Alpine expression for the placeholder
       $empty       Alpine expression for the no-matches line
       $meta        Alpine expression for the third line of an option, or null
       $disabled    Alpine expression, or null --}}
@php($cap = ucfirst($prefix))

<div>
    <label for="{{ $prefix }}" class="block text-xs font-medium text-ink-600">{{ $label }}</label>

    <div class="combobox archive-combobox mt-1 w-full"
         x-on:click.outside="{{ $prefix }}Open = false"
         x-on:focusout="if (!$el.contains($event.relatedTarget)) {{ $prefix }}Open = false"
         x-on:basecoat:popover.document="{{ $prefix }}Open = false">
        <input id="{{ $prefix }}" x-ref="{{ $prefix }}" type="text" autocomplete="off"
               x-model="{{ $prefix }}Query"
               :placeholder="{{ $placeholder }}"
               @if ($disabled) :disabled="{{ $disabled }}" @endif
               role="combobox" aria-controls="{{ $prefix }}-options" aria-autocomplete="list"
               :aria-expanded="{{ $prefix }}Open"
               :aria-activedescendant="{{ $prefix }}Open && {{ $prefix }}Matches.length ? '{{ $prefix }}-option-' + {{ $prefix }}Index : null"
               x-on:input="on{{ $cap }}Input()"
               x-on:focus="open{{ $cap }}List(); $event.target.select()"
               x-on:keydown.arrow-down.prevent="move{{ $cap }}(1)"
               x-on:keydown.arrow-up.prevent="move{{ $cap }}(-1)"
               x-on:keydown.enter.prevent="choose{{ $cap }}()"
               x-on:keydown.escape.stop.prevent="{{ $prefix }}Open = false"
               x-on:keydown.tab="{{ $prefix }}Open = false"
               class="input bg-white w-full ps-9 pe-8">
        @include('partials.search-icon')

        <button type="button" x-show="{{ $prefix }}Query" x-cloak x-on:click="clear{{ $cap }}(); $refs.{{ $prefix }}?.focus()"
                title="Bersihkan" aria-label="Bersihkan {{ $label }}"
                class="absolute right-1 top-1 flex h-7 w-7 items-center justify-center rounded-sm text-ink-600 hover:bg-ink-100 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
            @include('partials.icon', ['name' => 'close', 'class' => 'h-4 w-4'])
        </button>
        <span x-show="!{{ $prefix }}Query" class="pointer-events-none absolute right-2 top-2.5">
            @include('partials.icon', ['name' => 'chevron-down', 'class' => 'h-4 w-4 text-ink-600'])
        </span>

        <div data-popover x-show="{{ $prefix }}Open" x-cloak :aria-hidden="!{{ $prefix }}Open">
            <div id="{{ $prefix }}-options" role="listbox" aria-label="{{ $label }}">
                <template x-for="(item, index) in {{ $prefix }}Matches" :key="item.id">
                    <button type="button" role="option" tabindex="-1" :data-{{ $prefix }}-index="index"
                            :id="'{{ $prefix }}-option-' + index" :data-value="item.id"
                            :aria-selected="item.id === {{ $prefix }}Id"
                            x-on:mousedown.prevent x-on:click="select{{ $cap }}(item)" x-on:mousemove="{{ $prefix }}Index = index"
                            class="flex-col items-start text-left"
                            :class="index === {{ $prefix }}Index ? 'active' : ''">
                        <span class="font-mono text-xs text-ink-600" x-text="item.code"></span>
                        <span class="block text-sm" x-text="item.name"></span>
                        @if ($meta)
                            <span class="text-xs text-ink-600" x-text="{{ $meta }}"></span>
                        @endif
                    </button>
                </template>
                <p x-show="!{{ $prefix }}Matches.length" role="status" class="px-3 py-2 text-sm text-ink-600" x-text="{{ $empty }}"></p>
            </div>
        </div>
    </div>
</div>
