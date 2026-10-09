/** Raw File handles stay outside Alpine state, as in the record uploader. */
export function photoUploader({ url, returnUrl }) {
    const files = new Map();
    let controller;

    return {
        items: [], busy: false, message: '',
        get pending() { return this.items.some((item) => ['waiting', 'error'].includes(item.status)); },
        add(selected) {
            if (this.busy) return;
            this.message = '';
            const incoming = Array.from(selected);
            if (incoming.length + this.items.length > 50) {
                this.message = 'Maksimal 50 foto per batch. Hapus pilihan atau selesaikan batch ini terlebih dahulu.';
                return;
            }
            for (const file of incoming) {
                const key = crypto.randomUUID?.() ?? '10000000-1000-4000-8000-100000000000'
                    .replace(/[018]/g, (digit) => (digit ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> digit / 4).toString(16));
                const valid = /\.(jpe?g|png|webp)$/i.test(file.name) && file.size <= 10 * 1024 * 1024;
                files.set(key, file);
                this.items.push({
                    key, name: file.name, status: valid ? 'waiting' : 'invalid',
                    preview: valid ? URL.createObjectURL(file) : null,
                    error: valid ? '' : 'Pilih JPG, PNG, atau WebP berukuran maksimal 10 MB.',
                });
            }
        },
        remove(key) {
            if (this.busy) return;
            const item = this.items.find((entry) => entry.key === key);
            if (item?.preview) URL.revokeObjectURL(item.preview);
            files.delete(key);
            this.items = this.items.filter((entry) => entry.key !== key);
            this.message = '';
        },
        async upload() {
            if (this.busy || !this.items.length) return;
            this.busy = true;
            this.message = '';
            try {
                for (const item of this.items) {
                    if (['success', 'invalid'].includes(item.status)) continue;
                    item.status = 'uploading';
                    item.error = '';
                    const body = new FormData();
                    body.append('file', files.get(item.key));
                    body.append('upload_key', item.key);
                    controller = new AbortController();
                    const timeout = setTimeout(() => controller.abort(), 15 * 60 * 1000);
                    try {
                        const response = await fetch(url, {
                            method: 'POST', body, signal: controller.signal,
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                        });
                        const data = await response.json().catch(() => ({}));
                        if (!response.ok || !Number.isInteger(data.id)) {
                            item.status = 'error';
                            item.error = Object.values(data.errors ?? {}).flat()[0]
                                ?? ([401, 419].includes(response.status) || response.redirected ? 'Sesi berakhir. Muat ulang halaman dan masuk kembali.'
                                    : 'Foto gagal diunggah. Silakan coba lagi.');
                            continue;
                        }
                        item.status = 'success';
                    } catch (error) {
                        item.status = 'error';
                        item.error = error.name === 'AbortError'
                            ? 'Unggahan terhenti. Coba unggah lagi.'
                            : 'Koneksi terputus. Periksa koneksi internet, lalu coba unggah lagi.';
                    } finally {
                        clearTimeout(timeout);
                    }
                }
                const succeeded = this.items.filter((item) => item.status === 'success').length;
                this.message = `${succeeded} dari ${this.items.length} foto tersimpan.`;
                if (this.items.every((item) => item.status === 'success')) {
                    window.location.assign(returnUrl);
                }
            } finally {
                this.busy = false;
            }
        },
        destroy() {
            controller?.abort();
            for (const item of this.items) if (item.preview) URL.revokeObjectURL(item.preview);
        },
    };
}

/** A native dialog keeps keyboard focus inside the enlarged photo. */
export function photoViewer(photos) {
    let opener;
    return {
        photos, index: 0, opened: false,
        get current() { return this.photos[this.index] ?? {}; },
        open(index, event) {
            this.index = index;
            opener = event.currentTarget;
            this.$refs.dialog.showModal();
            this.opened = true;
        },
        close() { this.opened = false; this.$refs.dialog.close(); opener?.focus(); },
        previous() { if (this.index > 0) this.index--; },
        next() { if (this.index < this.photos.length - 1) this.index++; },
    };
}
