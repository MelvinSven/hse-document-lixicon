/** One native file input, with a preview URL rather than a reactive File. */
export function photoForm() {
    return {
        preview: '', error: '', busy: false,
        select(files) {
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = '';
            this.error = '';
            if (!files.length) return;
            const file = files[0];
            if (files.length !== 1 || !/\.(jpe?g|png|webp)$/i.test(file.name) || file.size > 10 * 1024 * 1024) {
                this.error = 'Pilih satu foto JPG, PNG, atau WebP berukuran maksimal 10 MB.';
                this.$refs.file.value = '';
                return;
            }
            this.preview = URL.createObjectURL(file);
        },
        destroy() { if (this.preview) URL.revokeObjectURL(this.preview); },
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
