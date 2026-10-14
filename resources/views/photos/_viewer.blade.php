            <dialog x-ref="dialog" aria-label="Pratinjau foto" class="photo-dialog fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-6xl rounded-lg bg-ink-900 p-0 text-white"
                    x-on:click="if ($event.target === $refs.dialog) close()"
                    x-on:cancel.prevent="close()" x-on:keydown.left.prevent="previous()" x-on:keydown.right.prevent="next()">
                <div class="flex items-center justify-between gap-4 p-4">
                    <p x-text="current.title" class="min-w-0 break-words text-sm"></p>
                    <button type="button" autofocus x-on:click="close()" aria-label="Tutup pratinjau" class="shrink-0 rounded-md p-2 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white">
                        @include('partials.icon', ['name' => 'close', 'class' => 'h-5 w-5'])
                    </button>
                </div>
                <img :src="opened ? current.url : null" :alt="current.title" class="h-[60vh] w-full object-contain">
                <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="flex items-center gap-3">
                        <button type="button" x-on:click="previous()" :disabled="index === 0" aria-label="Foto sebelumnya" class="rounded-md border border-white/30 p-2 hover:bg-white/10 disabled:opacity-40">
                            @include('partials.icon', ['name' => 'chevron-left', 'class' => 'h-5 w-5'])
                        </button>
                        <span x-text="(index + 1)+' / '+photos.length" class="tnum text-sm" aria-live="polite"></span>
                        <button type="button" x-on:click="next()" :disabled="index === photos.length - 1" aria-label="Foto berikutnya" class="rounded-md border border-white/30 p-2 hover:bg-white/10 disabled:opacity-40">
                            @include('partials.icon', ['name' => 'chevron-right', 'class' => 'h-5 w-5'])
                        </button>
                    </div>
                    <a :href="current.download" class="rounded-md border border-white/30 px-3 py-2 text-sm hover:bg-white/10">Unduh foto asli</a>
                </div>
            </dialog>