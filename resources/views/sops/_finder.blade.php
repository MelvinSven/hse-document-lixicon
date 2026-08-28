{{-- The search for the whole archive, since the header bar came out on
     2026-08-26. Two halves behind one box:

     Forms and their blanks filter as you type. Every row is rendered here,
     server side, and Alpine only decides which stay visible — that keeps the
     Blade partials, the policy-checked routes and the kind()/humanFileSize()
     helpers where they belong, and lets a test assert on the rows with a plain
     assertSee. Which also makes the scoping load-bearing: a row that reaches
     this markup is in the response whether it matches the query or not. $forms
     is flattened from the visibleTo() result in SopController::index for exactly
     that reason.

     Uploaded records cannot work that way — 30,000 files at five years, per
     SPEC.md §5 — so they are queried on the server. Enter stopped being
     required on 2026-08-26: the box now refetches them as you type, debounced,
     and swaps the answer into the block below. $records is still rendered here
     for the term the page arrived with, so the first answer needs no JS.

     Kode SOP and Kategori came out of the box on 2026-08-27 and became filters
     beside it. Both narrow *both* halves — the form rows through the data
     attributes below, the uploads through the query the fragment is fetched
     with — so the two never answer different questions.

     Kategori is an Admin control: $categories is null for everyone else, so
     neither the filter nor the row attribute puts a role name on their page.

     Expects: $forms, $records, $term, $sopCode, $kategori, $asked, $sopCodes,
     $categoryNames, $categories --}}
<div class="mb-6" x-data="templateFinder({
        term: @js($term),
        sop: @js($sopCode),
        kategori: @js($kategori),
        url: @js(route('sops.index')),
     })">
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

    {{-- Hidden until something is typed, so the master list is what greets you.
         x-cloak as well as x-show: before Alpine boots, the results would
         otherwise flash above the SOP table. --}}
    <div x-show="active" x-cloak class="mt-4">
        <div class="mb-2 flex items-baseline justify-between gap-3">
            <p class="text-xs text-ink-600" x-text="summary()"></p>
        </div>

        @if ($forms->isEmpty())
            @include('partials.empty', ['message' => 'Belum ada formulir di Master List.'])
        @else
            <div x-show="count()" class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
                <table class="sheet min-w-full text-sm">
                    <thead class="text-left text-xs font-semibold uppercase tracking-wide">
                        <tr>
                            <th class="px-3 py-2">Kode Formulir</th>
                            <th class="px-3 py-2">Nama Formulir</th>
                            <th class="px-3 py-2">SOP</th>
                            <th class="px-3 py-2">Formulir Template</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($forms as $form)
                            {{-- The haystack is built server side: the template's
                                 filename is not known anywhere else. Kategori is
                                 no longer in it — it is a filter now, and travels
                                 in its own attribute, exactly as the Kode SOP
                                 filter reads data-sop. --}}
                            <tr class="transition" x-show="matchesRow($el)"
                                data-sop="{{ $form->sop->sop_code }}"
                                @if ($categories !== null) data-kategori="{{ implode('|', $categories->get($form->sop->sop_code, [])) }}" @endif
                                data-hay="{{ Str::lower(implode(' ', array_filter([
                                    $form->codeWithRevision(),
                                    $form->form_name,
                                    $form->sop->sop_code,
                                    $form->sop->sop_name,
                                    $form->currentTemplate?->original_filename,
                                ]))) }}">
                                <td class="px-3 py-2 font-mono text-xs text-ink-800">
                                    <a href="{{ route('forms.show', $form) }}" class="hover:text-accent hover:underline">{{ $form->codeWithRevision() }}</a>
                                </td>
                                <td class="px-3 py-2">
                                    <a href="{{ route('forms.show', $form) }}" class="font-medium hover:text-accent hover:underline">{{ $form->form_name }}</a>
                                </td>
                                <td class="px-3 py-2">
                                    <a href="{{ route('sops.show', $form->sop) }}" class="hover:text-accent hover:underline">{{ $form->sop->sop_name }}</a>
                                    <span class="block font-mono text-xs text-ink-400">{{ $form->sop->codeWithRevision() }}</span>
                                </td>
                                <td class="px-3 py-2 whitespace-nowrap">
                                    @if ($form->currentTemplate)
                                        <div class="flex items-center gap-2">
                                            @include('partials.action-download', [
                                                'url' => route('templates.download', $form->currentTemplate),
                                                'label' => 'Unduh formulir template '.$form->codeWithRevision().' ('.$form->currentTemplate->original_filename.')',
                                            ])
                                            <span class="min-w-0">
                                                <span class="block truncate text-xs text-ink-800">{{ $form->currentTemplate->original_filename }}</span>
                                                <span class="block text-xs text-ink-400">{{ $form->currentTemplate->kind() }} · {{ $form->currentTemplate->humanFileSize() }}</span>
                                            </span>
                                        </div>
                                    @else
                                        {{-- Still listed. Finding the form is the point, and
                                             the upload sits one click behind its own page. --}}
                                        <span class="text-xs text-ink-400">Tidak ada</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div x-show="! count()" x-cloak>
                @include('partials.empty', ['message' => 'Tidak ada formulir atau formulir template yang cocok dengan pencarian itu.'])
            </div>
        @endif

        {{-- The swap target. Its contents answer whatever term was last fetched,
             which is why the result count sits inside the partial with them —
             see sops/_records. Rendered here server side for the term the page
             arrived with, so the answer is right before Alpine boots and stays
             right if the JS never runs at all. --}}
        <div class="mt-6 transition-opacity" x-ref="records" :class="{ 'opacity-50': searching }">
            @include('sops._records', ['records' => $records, 'term' => $term, 'asked' => $asked])
        </div>
    </div>
</div>
