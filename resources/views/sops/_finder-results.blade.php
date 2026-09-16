{{-- The answers half of the master list's finder: the form rows, and the
     uploads block under them.

     Split out of sops/_finder on 2026-08-29, when the master list's own SOP
     table stopped being swapped out and started narrowing with everything else.
     The three blocks answer one term in the order the screen reads — the SOP
     rows first, on the table the page is named after, then the forms beneath
     them, then the uploads — and the SOP table sits between the box and this
     partial. Two files, one Alpine component: the x-data lives on the wrapper
     in sops/index, so everything here is still inside templateFinder's scope.

     Form rows are marked data-row="form". The component counts and filters by
     that marker rather than by data-hay alone, because the SOP rows above carry
     a haystack too and are not this block's to count.

     Every form row is rendered here, server side, and Alpine only decides which
     stay visible — that keeps the Blade partials, the policy-checked routes and
     the kind()/humanFileSize() helpers where they belong, and lets a test assert
     on the rows with a plain assertSee. Which also makes the scoping
     load-bearing: a row that reaches this markup is in the response whether it
     matches the query or not. $forms is flattened from the visibleTo() result in
     SopController::index for exactly that reason.

     Uploaded records cannot work that way — 30,000 files at five years, per
     SPEC.md §5 — so they are queried on the server and swapped in as you type.
     $records is still rendered here for the term the page arrived with, so the
     first answer needs no JS.

     Expects: $forms, $records, $term, $asked, $categories --}}
{{-- Hidden until something is typed, so the master list alone is what greets
     you. x-cloak as well as x-show: before Alpine boots this block would
     otherwise flash under a master list that is still showing every row. --}}
<div x-show="active" x-cloak class="mt-6">
    {{-- Labelled since 2026-08-29, when the SOP table above stopped being
         swapped out and started narrowing with the rest: three blocks answer
         one term now — the SOP rows above, the forms here and the uploads under
         them — so each says which half it is counting. --}}
    <div class="mb-2 flex items-baseline justify-between gap-3">
        <h2 class="text-sm font-semibold text-ink-900">Formulir</h2>
        <p class="text-xs text-ink-600" x-text="summary()"></p>
    </div>

    @if ($forms->isEmpty())
        @include('partials.empty', ['message' => 'Belum ada formulir di Master List.'])
    @else
        <div x-show="count()" class="overflow-x-auto rounded-lg border border-ink-200 bg-white">
            <table class="sheet text-sm">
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
                            data-row="form"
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
                                        {{-- Lihat only for a PDF blank, as on
                                             the two pages this column mirrors. --}}
                                        @if ($form->currentTemplate->isPdf())
                                            @include('partials.action-view', [
                                                'url' => route('templates.view', $form->currentTemplate),
                                                'label' => 'Lihat formulir template '.$form->codeWithRevision().' ('.$form->currentTemplate->original_filename.')',
                                                'blank' => true,
                                            ])
                                        @endif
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
