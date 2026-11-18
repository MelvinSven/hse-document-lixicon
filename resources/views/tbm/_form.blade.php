{{-- The TBM form, shared by create and edit. Expects: $action, $method,
     $tbm (null on create), $projects, $jabatan, $kategori; optional
     $deleteForm, the id of the partials.delete-form drawn after it.

     Submitted by tbmForm in resources/js/tbm.js as JSON, then each new photo
     posts on its own; see that file. Inputs carry their names so FormData(form)
     is the whole report, and the photo inputs carry none so it is nothing else. --}}
@php
    $field = 'input mt-1 w-full bg-white';
    $label = 'block text-sm font-medium text-ink-800';
@endphp
<form action="{{ $action }}" method="POST" novalidate
      x-data="tbmForm(@js(['materi' => $tbm?->materi ?? [], 'groups' => $tbm?->manpower ?? []]))"
      x-on:submit.prevent="submit($el)"
      class="flex max-w-4xl flex-col gap-6">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <div x-show="errors.length" x-cloak role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <p class="font-medium">Laporan belum dapat disimpan:</p>
        <ul class="mt-1 list-disc ps-5"><template x-for="error in errors"><li x-text="error"></li></template></ul>
    </div>

    <section class="card gap-5 overflow-visible px-6">
        <h2 class="text-base font-semibold">Informasi TBM</h2>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="nomor_dokumen" class="{{ $label }}">Nomor Dokumen</label>
                <input id="nomor_dokumen" name="nomor_dokumen" required maxlength="255" value="{{ $tbm?->nomor_dokumen }}" placeholder="F-COMM-01.03.Rev.0" class="{{ $field }}">
            </div>
            <div>
                <label for="nomor_tbm" class="{{ $label }}">Nomor TBM</label>
                <input id="nomor_tbm" name="nomor_tbm" required maxlength="255" value="{{ $tbm?->nomor_tbm }}" class="{{ $field }}">
            </div>
            <div>
                <label for="tbm-proyek" class="{{ $label }}">Nama Proyek</label>
                @include('partials.project-combobox', ['id' => 'tbm-proyek', 'value' => $tbm?->proyek ?? '', 'required' => true])
            </div>
            <div>
                <label for="tanggal" class="{{ $label }}">Tanggal TBM</label>
                <input id="tanggal" name="tanggal" type="date" required value="{{ ($tbm?->tanggal ?? now())->toDateString() }}" class="{{ $field }}">
            </div>
            <div>
                <label for="lokasi" class="{{ $label }}">Lokasi TBM</label>
                <input id="lokasi" name="lokasi" required maxlength="255" value="{{ $tbm?->lokasi }}" class="{{ $field }}">
            </div>
            <div>
                <label for="cuaca" class="{{ $label }}">Cuaca</label>
                <input id="cuaca" name="cuaca" required maxlength="255" value="{{ $tbm?->cuaca }}" placeholder="Cerah" class="{{ $field }}">
            </div>
            {{-- Sent with the report itself: one small image, not a batch. --}}
            <div class="sm:col-span-2">
                <label for="partner_logo" class="{{ $label }}">Logo perusahaan mitra <span class="font-normal text-ink-600">(opsional)</span></label>
                <p id="partner-logo-help" class="mt-1 text-sm text-ink-600">Dicetak di kotak kanan kop laporan. JPG atau PNG, maksimal 5 MB.</p>
                <div class="mt-2 flex flex-wrap items-center gap-4">
                    @if ($tbm?->partner_logo_path)
                        <img src="{{ route('tbm.logo', $tbm) }}" alt="Logo perusahaan mitra saat ini" class="h-14 w-auto max-w-40 rounded border border-ink-200 bg-white object-contain p-1">
                        <label class="flex items-center gap-2 text-sm text-ink-800">
                            <input type="checkbox" name="remove_partner_logo" value="1" class="input"> Hapus logo
                        </label>
                    @endif
                    <input id="partner_logo" name="partner_logo" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="partner-logo-help"
                           class="input bg-white file:mr-3 file:cursor-pointer file:rounded-sm file:bg-ink-100 file:px-3">
                </div>
            </div>
        </div>
    </section>

    <section class="card gap-4 px-6">
        <h2 class="text-base font-semibold">I. Materi Penyampaian</h2>
        <ol class="flex flex-col gap-2">
            <template x-for="(item, i) in materi" :key="item.key">
                <li class="flex items-start gap-2">
                    <span class="tnum mt-2 w-6 shrink-0 text-right text-sm text-ink-600" x-text="(i + 1) + '.'"></span>
                    <textarea :name="'materi[' + i + ']'" x-model="item.text" rows="2" maxlength="2000" required
                              :aria-label="'Materi ' + (i + 1)" class="textarea w-full bg-white"></textarea>
                    <button type="button" x-on:click="removeMateri(i)" x-show="materi.length > 1" :aria-label="'Hapus materi ' + (i + 1)"
                            class="mt-1 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded border border-act-delete-soft bg-white text-act-delete transition hover:border-act-delete hover:bg-act-delete hover:text-white">
                        @include('partials.icon', ['name' => 'delete', 'class' => 'h-4 w-4'])
                    </button>
                </li>
            </template>
        </ol>
        <div><button type="button" x-on:click="addMateri()" class="rounded-md border border-ink-200 px-3 py-1.5 text-sm text-ink-800 hover:bg-ink-50">+ Tambah materi</button></div>
    </section>

    <section class="card gap-4 px-6">
        <h2 class="text-base font-semibold">II. Laporan Tenaga Kerja</h2>
        <datalist id="tbm-jabatan">@foreach ($jabatan as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
        <template x-for="(group, g) in groups" :key="group.key">
            <fieldset class="rounded-md border border-ink-200 p-4">
                <div class="flex items-end gap-2">
                    <div class="min-w-0 flex-1">
                        <label :for="'group-' + group.key" class="{{ $label }}">Nama kelompok</label>
                        <input :id="'group-' + group.key" :name="'groups[' + g + '][name]'" x-model="group.name" required maxlength="255" placeholder="PT Lixicon Indonesia" class="{{ $field }}">
                    </div>
                    <button type="button" x-on:click="removeGroup(g)" x-show="groups.length > 1"
                            class="rounded-md border border-act-delete-soft bg-white px-3 py-2 text-sm text-act-delete hover:border-act-delete hover:bg-act-delete hover:text-white">Hapus kelompok</button>
                </div>
                <table class="mt-3 w-full text-sm">
                    <thead class="text-left text-xs font-semibold uppercase tracking-wide text-ink-600">
                        <tr><th class="py-1">Jabatan</th><th class="w-28 py-1 text-right">Jumlah</th><th class="w-9"></th></tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, r) in group.rows" :key="row.key">
                            <tr>
                                <td class="py-1 pe-2"><input :name="'groups[' + g + '][rows][' + r + '][jabatan]'" x-model="row.jabatan" list="tbm-jabatan" required maxlength="255" aria-label="Jabatan" class="input w-full bg-white"></td>
                                <td class="py-1 pe-2"><input :name="'groups[' + g + '][rows][' + r + '][jumlah]'" x-model="row.jumlah" type="number" min="1" step="1" required aria-label="Jumlah" class="input tnum w-full bg-white text-right"></td>
                                <td class="py-1">
                                    <button type="button" x-on:click="removeRow(group, r)" x-show="group.rows.length > 1" aria-label="Hapus baris"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded border border-act-delete-soft bg-white text-act-delete transition hover:border-act-delete hover:bg-act-delete hover:text-white">
                                        @include('partials.icon', ['name' => 'delete', 'class' => 'h-4 w-4'])
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-ink-200">
                            <td class="py-2"><button type="button" x-on:click="addRow(group)" class="text-sm text-accent hover:underline">+ Tambah tenaga kerja</button></td>
                            <td class="tnum py-2 pe-2 text-right font-medium" x-text="'Subtotal ' + subtotal(group)"></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </fieldset>
        </template>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <button type="button" x-on:click="addGroup()" class="rounded-md border border-ink-200 px-3 py-1.5 text-sm text-ink-800 hover:bg-ink-50">+ Tambah kelompok</button>
            <p class="text-sm font-semibold">Total tenaga kerja: <span class="tnum" x-text="total"></span></p>
        </div>
    </section>

    <section class="card gap-4 px-6">
        <h2 class="text-base font-semibold">III. Dokumentasi</h2>
        @if ($tbm?->photos->isNotEmpty())
            <p class="text-sm text-ink-600">{{ $tbm->photos->count() }} foto tersimpan — kategori dan penghapusannya diatur di bawah formulir ini.</p>
        @endif
        <datalist id="tbm-kategori">@foreach ($kategori as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
        <div>
            <label for="tbm-photos" class="{{ $label }}">Tambah foto</label>
            <p id="tbm-photos-help" class="mt-1 text-sm text-ink-600">JPG atau PNG, maksimal 50 MB per foto. Foto diunggah setelah laporan disimpan.</p>
            <input id="tbm-photos" type="file" multiple accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="tbm-photos-help"
                   x-on:change="addPhotos($event.target.files); $event.target.value = ''"
                   class="input mt-3 bg-white file:mr-3 file:cursor-pointer file:rounded-sm file:bg-ink-100 file:px-3">
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" x-show="photos.length" x-cloak>
            <template x-for="(photo, i) in photos" :key="photo.key">
                <div class="flex flex-col gap-2 rounded-md border border-ink-200 p-3">
                    <img :src="photo.preview" :alt="photo.name" class="aspect-[4/3] w-full rounded bg-ink-50 object-cover">
                    <p class="truncate text-xs text-ink-600" x-text="photo.name"></p>
                    <input x-model="photo.kategori" list="tbm-kategori" maxlength="255" :disabled="photo.status === 'done'"
                           placeholder="Kategori, mis. Tampak Depan" aria-label="Kategori foto" class="input w-full bg-white">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span x-text="{ pending: 'Menunggu', uploading: 'Mengunggah…', done: 'Terunggah', error: 'Gagal' }[photo.status]"
                              :class="{ 'text-red-700': photo.status === 'error', 'text-green-700': photo.status === 'done', 'text-ink-600': ['pending', 'uploading'].includes(photo.status) }"></span>
                        <button type="button" x-on:click="removePhoto(i)" x-show="photo.status !== 'done' && !busy" class="text-act-delete hover:underline">Batalkan</button>
                    </div>
                    <p x-show="photo.message" x-text="photo.message" role="alert" class="text-xs text-red-700"></p>
                </div>
            </template>
        </div>
        <p x-show="notice" x-text="notice" x-cloak role="status" class="text-sm text-amber-800"></p>
    </section>

    <div class="flex flex-wrap items-center gap-2">
        <button type="submit" :disabled="busy" x-text="busy ? 'Menyimpan…' : 'Simpan laporan'"
                class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark disabled:cursor-not-allowed disabled:opacity-50">Simpan laporan</button>
        <a :href="redirect ?? @js($tbm ? route('tbm.show', $tbm) : route('tbm.index'))" class="rounded-md border border-ink-200 px-4 py-2 text-sm text-ink-800 hover:bg-ink-50"
           x-text="redirect ? 'Buka laporan' : 'Batal'">Batal</a>
        @isset($deleteForm)
            @include('partials.action-delete-button', ['form' => $deleteForm, 'label' => 'Hapus laporan'])
        @endisset
    </div>
</form>
