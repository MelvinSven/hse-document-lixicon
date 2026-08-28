@extends('layouts.app')

@section('title', 'Unggahan')
@section('heading', 'Unggahan')
@section('subheading', 'Arsipkan formulir terisi hasil pindai ke formulir asalnya')

@section('content')

<div x-data="uploader({
        urlTemplate: @js(route('records.store', ['form' => '__FORM__'])),
        formUrlTemplate: @js(route('forms.show', ['form' => '__FORM__'])),
        csrf: @js(csrf_token()),
        today: @js(now()->toDateString()),
        sops: @js($sops),
        preselect: @js($preselect)
     })"
     x-on:dragover.prevent="dragging = true"
     x-on:dragleave.prevent="dragLeave($event)"
     x-on:drop.prevent="drop($event)"
     class="rounded-lg border bg-white p-5 transition"
     :class="dragging ? 'border-accent ring-2 ring-accent/20' : 'border-ink-200'">

    <div>
        <h2 class="text-sm font-semibold text-ink-900">Unggah formulir terisi</h2>
        <p class="mt-0.5 text-xs text-ink-600">PDF hasil pindai yang sudah ditandatangani. Pilih SOP dan formulirnya, lalu tambahkan berkas — maksimal 100 MB per berkas.</p>
        <p class="mt-1 text-xs text-ink-400">Seret berkas ke mana saja di dalam kartu ini, atau gunakan bidang unggah di bawah.</p>
    </div>

    {{-- Stacked, Formulir under SOP (2026-08-27). Side by side the two read
         as independent questions; stacked they read as the order they have to
         be answered in — the form picker stays disabled until a SOP is chosen. --}}
    <div class="mt-4 grid gap-4">
        {{-- Typeaheads rather than selects: a document controller who knows the
             code is faster typing it than scrolling for it. --}}
        @include('partials.combobox', [
            'prefix' => 'sop',
            'label' => 'SOP',
            'placeholder' => "'Cari berdasarkan kode atau nama…'",
            'empty' => "'Tidak ada SOP yang cocok dengan pencarian itu.'",
            'meta' => "item.forms_count + ' formulir'",
            'disabled' => null,
        ])

        @include('partials.combobox', [
            'prefix' => 'form',
            'label' => 'Formulir',
            'placeholder' => "!sopId ? 'Pilih SOP terlebih dahulu…' : (forms.length ? 'Cari berdasarkan kode atau nama…' : 'SOP ini tidak memiliki formulir')",
            'empty' => "forms.length ? 'Tidak ada formulir yang cocok dengan pencarian itu.' : 'SOP ini tidak memiliki formulir.'",
            'meta' => "item.revision",
            'disabled' => '!sopId',
        ])
    </div>

    {{-- The picker is a field rather than a button: the card has taken drops
         anywhere inside it all along, but nothing on the page drew the target.

         No drag handlers of its own. A drop here bubbles to the card, which
         already files it; a second handler on the zone would add every dropped
         scan twice. --}}
    <label class="mt-4 flex flex-col items-center justify-center rounded-lg border-2 border-dashed px-6 py-8 text-center transition has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-accent/40"
           :class="!formId
                ? 'cursor-not-allowed border-ink-200 bg-ink-50'
                : (dragging
                    ? 'cursor-pointer border-accent bg-accent/5'
                    : 'cursor-pointer border-ink-200 bg-white hover:border-accent hover:bg-accent/5')">

        <input type="file" accept="application/pdf" multiple class="sr-only" :disabled="!formId"
               x-on:change="add($event.target.files); $event.target.value = ''">

        <span class="mb-3 flex h-11 w-11 items-center justify-center rounded-xl transition"
              :class="formId && dragging ? 'bg-accent text-white' : 'bg-ink-100 text-ink-400'">
            @include('partials.icon', ['name' => 'upload', 'class' => 'h-6 w-6'])
        </span>

        <span x-cloak x-show="formId">
            <span class="block text-sm text-ink-800">
                Seret berkas ke sini atau <span class="font-medium text-accent">pilih dari komputer</span>
            </span>
            <span class="mt-0.5 block text-xs text-ink-400">PDF saja · maksimal 100 MB per berkas · boleh beberapa sekaligus</span>
        </span>

        {{-- The gate, stated where the click would have happened rather than
             beside it: the input is disabled until a form is chosen. --}}
        <span x-cloak x-show="!formId">
            <span class="block text-sm text-ink-600">Pilih formulir terlebih dahulu</span>
            <span class="mt-0.5 block text-xs text-ink-400">Berkas diarsipkan ke formulir yang dipilih di atas.</span>
        </span>
    </label>

    {{-- Only a drop can produce this: the file dialog filters on accept. --}}
    <p x-cloak x-show="notice" x-text="notice" class="mt-2 text-xs text-red-700"></p>

    <template x-if="files.length">
        <div class="mt-5 space-y-3">
            <template x-for="(item, i) in files" :key="item.key">
                <div class="grid gap-3 rounded-md border border-ink-100 bg-ink-50 p-3 sm:items-end">
                    <div>
                        <label class="block text-xs font-medium text-ink-600">Judul</label>
                        <input type="text" x-model="item.title" :disabled="item.status === 'done'"
                               class="mt-1 w-full rounded border border-ink-200 px-2 py-1.5 text-sm disabled:bg-ink-100 disabled:text-ink-400">
                        <p class="mt-1 truncate text-xs text-ink-400" x-text="item.name"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600">Tanggal arsip dokumen</label>
                        <input type="date" x-model="item.date" :max="today" :disabled="item.status === 'done'"
                               class="tnum mt-1 w-full rounded border border-ink-200 px-2 py-1.5 text-sm disabled:bg-ink-100 disabled:text-ink-400">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600">Proyek</label>
                        <input type="text" x-model="item.proyek" :disabled="item.status === 'done'"
                               class="mt-1 w-full rounded border border-ink-200 px-2 py-1.5 text-sm disabled:bg-ink-100 disabled:text-ink-400">
                    </div>
                    <div class="flex items-center gap-2 pb-1.5">
                        <span class="text-xs font-medium"
                              :class="{
                                  'text-ink-400': item.status === 'ready',
                                  'text-accent': item.status === 'uploading',
                                  'text-emerald-700': item.status === 'done',
                                  'text-red-700': item.status === 'error'
                              }"
                              x-text="statusLabel(item)"></span>
                        <button type="button" x-show="item.status !== 'uploading'" x-on:click="remove(i)"
                                class="text-xs text-ink-400 transition hover:text-red-700">Hapus</button>
                    </div>
                    <p x-show="item.message" x-text="item.message" class="text-xs sm:col-span-4"
                       :class="item.status === 'error' ? 'text-red-700' : 'text-amber-700'"></p>
                </div>
            </template>

            <div class="flex items-center gap-3 pt-1">
                <button type="button" x-on:click="upload()" :disabled="busy || pending === 0 || !formId"
                        class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark disabled:cursor-not-allowed disabled:opacity-50">
                    <span x-text="busy ? 'Mengunggah…' : 'Unggah ' + pending + ' berkas'"></span>
                </button>
                <button type="button" x-show="!busy" x-on:click="files = []" class="text-sm text-ink-600 hover:underline">Bersihkan</button>
            </div>
        </div>
    </template>
</div>

@endsection
