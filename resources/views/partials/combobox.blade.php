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

<div x-on:click.outside="{{ $prefix }}Open = false" class="relative">
    <label for="{{ $prefix }}" class="block text-xs font-medium text-ink-600">{{ $label }}</label>

    <div class="relative">
        <input id="{{ $prefix }}" x-ref="{{ $prefix }}" type="text" autocomplete="off"
               x-model="{{ $prefix }}Query"
               :placeholder="{{ $placeholder }}"
               @if ($disabled) :disabled="{{ $disabled }}" @endif
               role="combobox" aria-controls="{{ $prefix }}-options" aria-autocomplete="list"
               :aria-expanded="{{ $prefix }}Open"
               x-on:input="on{{ $cap }}Input()"
               x-on:focus="open{{ $cap }}List(); $event.target.select()"
               x-on:keydown.arrow-down.prevent="move{{ $cap }}(1)"
               x-on:keydown.arrow-up.prevent="move{{ $cap }}(-1)"
               x-on:keydown.enter.prevent="choose{{ $cap }}()"
               x-on:keydown.escape="{{ $prefix }}Open = false"
               class="mt-1 w-full rounded-md border border-ink-200 px-3 py-2 pr-8 text-sm disabled:bg-ink-100 disabled:text-ink-400 focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none"
               :class="{{ $prefix }}Id ? 'border-accent' : ''">

        <button type="button" x-show="{{ $prefix }}Query" x-on:click="clear{{ $cap }}(); $refs.{{ $prefix }}?.focus()"
                title="Bersihkan" aria-label="Bersihkan {{ $label }}"
                class="absolute inset-y-0 right-0 mt-1 flex w-8 items-center justify-center text-ink-400 transition hover:text-red-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <div x-show="{{ $prefix }}Open" x-cloak id="{{ $prefix }}-options" role="listbox"
         class="absolute z-10 mt-1 max-h-64 w-full overflow-y-auto rounded-md border border-ink-200 bg-white shadow-lg">
        <template x-for="(item, index) in {{ $prefix }}Matches" :key="item.id">
            <button type="button" role="option" :data-{{ $prefix }}-index="index"
                    :aria-selected="item.id === {{ $prefix }}Id"
                    x-on:click="select{{ $cap }}(item)" x-on:mousemove="{{ $prefix }}Index = index"
                    class="block w-full px-3 py-2 text-left transition"
                    :class="index === {{ $prefix }}Index ? 'bg-accent text-white' : 'hover:bg-ink-50'">
                <span class="block font-mono text-xs"
                      :class="index === {{ $prefix }}Index ? 'text-white' : 'text-ink-400'" x-text="item.code"></span>
                <span class="block text-sm" x-text="item.name"></span>
                @if ($meta)
                    <span class="block text-xs"
                          :class="index === {{ $prefix }}Index ? 'text-white/80' : 'text-ink-400'"
                          x-text="{{ $meta }}"></span>
                @endif
            </button>
        </template>
        <p x-show="!{{ $prefix }}Matches.length" class="px-3 py-2 text-sm text-ink-600" x-text="{{ $empty }}"></p>
    </div>
</div>
