<section x-data="photoUploader({ url: @js(route('photos.store', $album)), returnUrl: @js(route('photo-albums.show', $album)) })"
         class="mb-8 rounded-lg border border-ink-200 bg-white p-4 sm:p-6" aria-labelledby="upload-heading">
    <h2 id="upload-heading" class="text-base font-semibold">Tambah foto</h2>
    <p id="photo-help" class="mt-1 text-sm text-ink-600">JPG, PNG, atau WebP · maksimal 10 MB per foto dan 50 foto per batch.</p>
    <form action="{{ route('photos.store', $album) }}" method="POST" enctype="multipart/form-data"
          x-on:submit.prevent="upload()" class="mt-4 space-y-4">
        @csrf
        <div x-on:dragover.prevent x-on:drop.prevent="add($event.dataTransfer.files)" class="rounded-md border border-dashed border-ink-400 p-4 sm:p-6">
            <label for="photo-files" class="block text-sm font-medium text-ink-800">Pilih foto atau seret ke sini</label>
            <input id="photo-files" name="file" type="file" required accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                   x-bind:multiple="true" x-bind:required="false" x-bind:disabled="busy" aria-describedby="photo-help"
                   x-on:change="add($event.target.files); $event.target.value = ''"
                   class="mt-3 block w-full min-w-0 text-sm text-ink-600 file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-ink-200 file:bg-ink-50 file:px-3 file:py-2 file:text-ink-800 disabled:opacity-50">
        </div>
        <ul x-show="items.length" x-cloak class="divide-y divide-ink-200">
            <template x-for="item in items" :key="item.key">
                <li class="flex items-center gap-3 py-3">
                    <template x-if="item.preview"><img :src="item.preview" alt="" loading="lazy" class="h-14 w-14 shrink-0 rounded object-cover"></template>
                    <div class="min-w-0 flex-1">
                        <p x-text="item.name" class="break-words text-sm font-medium"></p>
                        <p x-text="({waiting: 'Siap diunggah', uploading: 'Mengunggah…', success: 'Tersimpan', error: 'Gagal', invalid: 'Tidak valid'})[item.status]" class="mt-1 text-xs text-ink-600"></p>
                        <p x-show="item.error" x-text="item.error" class="mt-1 text-xs text-red-700"></p>
                    </div>
                    <button type="button" x-show="item.status !== 'success'" :disabled="busy" x-on:click="remove(item.key)" :aria-label="'Hapus pilihan '+item.name" class="shrink-0 rounded-md border border-ink-200 px-3 py-2 text-xs text-ink-600 hover:bg-ink-50 disabled:opacity-50">Hapus</button>
                </li>
            </template>
        </ul>
        <p x-show="message" x-text="message" x-cloak role="status" class="text-sm text-ink-800"></p>
        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" :disabled="busy || !pending" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition hover:bg-accent-dark disabled:cursor-not-allowed disabled:opacity-50" x-text="busy ? 'Mengunggah…' : 'Unggah / coba lagi'">Unggah foto</button>
            <a href="{{ route('photo-albums.show', $album) }}" x-show="items.some(item => item.status === 'success') && !busy" x-cloak class="text-sm text-accent underline underline-offset-4">Lihat foto tersimpan</a>
            <span x-show="busy" x-cloak role="status" class="text-xs text-ink-600">Biarkan halaman ini terbuka sampai selesai.</span>
        </div>
    </form>
</section>
