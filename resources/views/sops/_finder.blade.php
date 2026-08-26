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

     Kategori is searchable too, and only for an Admin: $categories is null for
     everyone else, so no role name reaches their page source.

     Expects: $forms, $records, $term, $categories --}}
<div class="mb-6" x-data="templateFinder({
        term: @js($term),
        url: @js(route('sops.index')),
     })">
    {{-- Still a real GET form. Alpine intercepts the submit and flushes the
         debounce instead, but with no JS at all Enter reloads the master list
         with ?q= and the server answers exactly as it did before. --}}
    <form method="GET" action="{{ route('sops.index') }}" x-on:submit.prevent="searchNow()">
        <label for="finder" class="sr-only">Cari SOP, formulir, unggahan{{ $categories === null ? '' : ' atau kategori' }}</label>
        <div class="relative">
            {{-- name="q" as well as x-model: the name is what the no-JS submit
                 posts, x-model is what drives the live filter and the fetch. --}}
            <input id="finder" type="search" name="q" x-model="q" value="{{ $term }}" autocomplete="off"
                   placeholder="Cari kode SOP, nama formulir, nama unggahan{{ $categories === null ? '' : ', kategori' }}…"
                   class="w-full rounded-md border border-ink-200 bg-white px-3 py-2 pr-16 text-sm focus:border-accent focus:ring-1 focus:ring-accent focus:outline-none">
            <button type="button" x-show="q.trim()" x-cloak x-on:click="clear()"
                    class="absolute inset-y-0 right-0 px-3 text-xs text-ink-400 transition hover:text-ink-800">Bersihkan</button>
        </div>
    </form>

    {{-- Hidden until something is typed, so the master list is what greets you.
         x-cloak as well as x-show: before Alpine boots, the results would
         otherwise flash above the SOP table. --}}
    <div x-show="q.trim()" x-cloak class="mt-4">
        <div class="mb-2 flex items-baseline justify-between gap-3">
            <h2 class="text-sm font-semibold text-ink-900">Formulir dan formulir kosong</h2>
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
                            <th class="px-3 py-2">Formulir Kosong</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($forms as $form)
                            {{-- The haystack is built server side: the template's
                                 filename is not known anywhere else. --}}
                            <tr class="transition" x-show="matches($el.dataset.hay)"
                                data-hay="{{ Str::lower(implode(' ', array_filter([
                                    $form->codeWithRevision(),
                                    $form->form_name,
                                    $form->sop->sop_code,
                                    $form->sop->sop_name,
                                    $form->currentTemplate?->original_filename,
                                    $categories === null ? null : implode(' ', $categories->get($form->sop->sop_code, [])),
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
                                                'label' => 'Unduh formulir kosong '.$form->codeWithRevision().' ('.$form->currentTemplate->original_filename.')',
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
                @include('partials.empty', ['message' => 'Tidak ada formulir atau formulir kosong yang cocok dengan pencarian itu.'])
            </div>
        @endif

        {{-- The swap target. Its contents answer whatever term was last fetched,
             which is why the result count sits inside the partial with them —
             see sops/_records. Rendered here server side for the term the page
             arrived with, so the answer is right before Alpine boots and stays
             right if the JS never runs at all. --}}
        <div class="mt-6 transition-opacity" x-ref="records" :class="{ 'opacity-50': searching }">
            @include('sops._records', ['records' => $records, 'term' => $term])
        </div>
    </div>
</div>
