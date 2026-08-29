{{-- The one search box the whole archive is read through, since the header bar
     came out on 2026-08-26: one free-text box and two filters, above the master
     list they narrow.

     The box is a substring question; Kode SOP and Kategori are equality ones
     (2026-08-27) — an exact code or an exact role name is a pick-from-a-list
     question, and answering it by substring meant "SOP-HSE-01" also matched
     every form code beneath it. All three narrow every block below: the SOP
     rows and the form rows through the data attributes they carry, the uploads
     through the query their fragment is fetched with — so no two blocks ever
     answer different questions.

     Kategori is an Admin control: $categories is null for everyone else, so
     neither the filter nor a row attribute puts a role name on their page.

     The controls only; the answers are in sops/_finder-results, with the master
     list's own table between them. Both halves sit inside the
     x-data="templateFinder(...)" wrapper in sops/index — this partial is not the
     component root and cannot be included on its own.

     Expects: $term, $sopCode, $kategori, $sopCodes, $categoryNames --}}
<div class="mb-6">
    {{-- Still a real GET form. Alpine intercepts the submit and flushes the
         debounce instead, but with no JS at all Enter reloads the master list
         with ?q= and the server answers exactly as it did before. --}}
    <form method="GET" action="{{ route('sops.index') }}" x-on:submit.prevent="searchNow()"
          class="flex flex-wrap items-center gap-3">
        <div class="min-w-64 flex-1">
            <label for="finder" class="sr-only">Cari formulir atau nama SOP</label>
            <div class="relative">
                {{-- The glyph turns colour once the box is answering something, so
                     the one control that drives this whole screen shows whether it
                     is doing anything. --}}
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 transition"
                      :class="q.trim() ? 'text-sop-600' : 'text-ink-400'">
                    @include('partials.icon', ['name' => 'search', 'class' => 'h-[18px] w-[18px]'])
                </span>
                {{-- name="q" as well as x-model: the name is what the no-JS submit
                     posts, x-model is what drives the live filter and the fetch.
                     Same for the two selects beside it. --}}
                <input id="finder" type="search" name="q" x-model="q" value="{{ $term }}" autocomplete="off"
                       placeholder="Cari nama formulir, nama SOP, nama unggahan…"
                       class="w-full rounded-md border border-ink-200 bg-white py-2 pl-10 pr-3 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
            </div>
        </div>

        {{-- Codes are picked, not typed. Every option here has been through
             visibleTo(), so the list itself says nothing a department could not
             already read off the table below. --}}
        <div>
            <label for="finder-sop" class="sr-only">Kode SOP</label>
            <select id="finder-sop" name="sop" x-model="sopCode"
                    class="rounded-md border border-ink-200 bg-white py-2 pl-3 pr-8 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
                <option value="">Semua Kode SOP</option>
                @foreach ($sopCodes as $code)
                    <option value="{{ $code }}" @selected($sopCode === $code)>{{ $code }}</option>
                @endforeach
            </select>
        </div>

        @if ($categoryNames !== null)
            <div>
                <label for="finder-kategori" class="sr-only">Kategori</label>
                <select id="finder-kategori" name="kategori" x-model="kategori"
                        class="rounded-md border border-ink-200 bg-white py-2 pl-3 pr-8 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
                    <option value="">Semua Kategori</option>
                    @foreach ($categoryNames as $name)
                        <option value="{{ $name }}" @selected($kategori === $name)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        {{-- A real submit, always on screen (2026-08-27). The two selects
             answer on change and the box answers as you type, so this is never
             the only way through — but a form with three controls and no button
             reads as broken, and a select is the one control people expect to
             confirm. Alpine intercepts the submit and flushes the debounce
             instead of queueing a second fetch behind it; with no JS at all this
             is a plain GET and the server answers exactly the same way. --}}

        <button type="button" x-show="active" x-cloak x-on:click="clear()"
                class="rounded-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-600 transition hover:bg-ink-50 hover:text-ink-900">Bersihkan</button>
    </form>
</div>
