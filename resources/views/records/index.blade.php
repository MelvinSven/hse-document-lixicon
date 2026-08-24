@extends('layouts.app')

@section('title', 'Unggahan')
@section('heading', 'Unggahan')
@section('subheading', 'Arsipkan formulir terisi hasil pindai ke formulir asalnya')

@section('content')

<div x-data="uploader({
        urlTemplate: @js(route('records.store', ['form' => '__FORM__'])),
        csrf: @js(csrf_token()),
        revision: '',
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
        <p class="mt-0.5 text-xs text-ink-600">PDF hasil pindai yang sudah ditandatangani. Pilih SOP dan formulirnya, lalu tambahkan berkas — maksimal 20 MB per berkas.</p>
        <p class="mt-1 text-xs text-ink-400">Seret berkas ke mana saja di dalam kartu ini, atau gunakan tombol di bawah.</p>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2">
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

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <label class="rounded-md border border-ink-200 px-3 py-2 text-sm text-ink-800 transition"
               :class="formId ? 'cursor-pointer hover:bg-ink-50' : 'cursor-not-allowed opacity-50'">
            Pilih berkas
            <input type="file" accept="application/pdf" multiple class="sr-only" :disabled="!formId"
                   x-on:change="add($event.target.files); $event.target.value = ''">
        </label>
        <p class="text-xs text-ink-400" x-show="!formId">Pilih formulir sebelum menambahkan berkas.</p>
        {{-- Only a drop can produce this: the file dialog filters on accept. --}}
        <p x-cloak x-show="notice" x-text="notice" class="text-xs text-red-700"></p>
    </div>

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
                        <label class="block text-xs font-medium text-ink-600">Tanggal rekaman</label>
                        <input type="date" x-model="item.date" :max="today" :disabled="item.status === 'done'"
                               class="tnum mt-1 w-full rounded border border-ink-200 px-2 py-1.5 text-sm disabled:bg-ink-100 disabled:text-ink-400">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600">Revisi</label>
                        <input type="text" x-model="item.revision" :disabled="item.status === 'done'"
                               class="mt-1 w-full rounded border border-ink-200 px-2 py-1.5 text-sm disabled:bg-ink-100 disabled:text-ink-400">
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
