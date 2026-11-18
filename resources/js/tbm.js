/**
 * The Toolbox Meeting Report form: materi and manpower groups are edited in
 * place, the report saves as JSON, then each photo posts on its own — the
 * records uploader's shape, so thirty site photos never share one request.
 *
 * Raw File handles stay outside Alpine's reactive state: a Proxy-wrapped File
 * fails FormData's brand check.
 */
const MAX_PHOTO_BYTES = 50 * 1024 * 1024;
const TIMEOUT_MS = 10 * 60 * 1000;

export function tbmForm({ materi = [], groups = [] } = {}) {
    const blobs = new Map();
    let seq = 0;
    const key = () => ++seq;
    const row = (r = {}) => ({ key: key(), jabatan: r.jabatan ?? '', jumlah: r.jumlah ?? 1 });
    const group = (g = {}) => ({ key: key(), name: g.name ?? '', rows: (g.rows?.length ? g.rows : [{}]).map(row) });

    return {
        materi: (materi.length ? materi : ['']).map((text) => ({ key: key(), text })),
        groups: (groups.length ? groups : [{}]).map(group),
        photos: [],
        errors: [],
        notice: '',
        busy: false,
        updateUrl: null,
        photosUrl: null,
        redirect: null,

        addMateri() { this.materi.push({ key: key(), text: '' }); },
        removeMateri(i) { this.materi.splice(i, 1); },
        addGroup() { this.groups.push(group()); },
        removeGroup(i) { this.groups.splice(i, 1); },
        addRow(g) { g.rows.push(row()); },
        removeRow(g, i) { g.rows.splice(i, 1); },
        subtotal(g) { return g.rows.reduce((sum, r) => sum + (parseInt(r.jumlah, 10) || 0), 0); },
        get total() { return this.groups.reduce((sum, g) => sum + this.subtotal(g), 0); },

        addPhotos(list) {
            this.notice = '';
            for (const file of list) {
                if (!/\.(jpe?g|png)$/i.test(file.name) || file.size > MAX_PHOTO_BYTES) {
                    this.notice = 'Sebagian berkas dilewati: hanya JPG atau PNG, maksimal 50 MB per foto.';
                    continue;
                }
                const k = key();
                blobs.set(k, file);
                this.photos.push({ key: k, name: file.name, kategori: '', preview: URL.createObjectURL(file), status: 'pending', message: '' });
            }
        },
        removePhoto(i) {
            const [item] = this.photos.splice(i, 1);
            URL.revokeObjectURL(item.preview);
            blobs.delete(item.key);
        },

        async submit(form) {
            this.errors = [];
            if (this.photos.some((p) => p.status !== 'done' && !p.kategori.trim())) {
                this.errors = ['Isi kategori untuk setiap foto.'];
                return;
            }
            this.busy = true;
            try {
                // Every click saves the report, so an edit made after a failed photo
                // is kept; after the first save it updates the report it created
                // instead of filing a second one.
                if (!(await this.save(form))) return;
                if (await this.uploadPhotos(form)) window.location = this.redirect;
            } finally {
                this.busy = false;
            }
        },

        async save(form) {
            try {
                const body = new FormData(form);
                if (this.updateUrl) body.set('_method', 'PUT');
                const response = await fetch(this.updateUrl ?? form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body,
                    signal: AbortSignal.timeout(TIMEOUT_MS),
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.errors = Object.values(data.errors ?? {}).flat();
                    if (!this.errors.length) this.errors = [data.message || 'Laporan gagal disimpan (' + response.status + ').'];
                    form.scrollIntoView({ behavior: 'smooth' });
                    return false;
                }
                this.updateUrl = data.update_url;
                this.photosUrl = data.photos_url;
                this.redirect = data.redirect;
                return true;
            } catch {
                this.errors = ['Kesalahan jaringan — laporan belum tersimpan. Coba lagi.'];
                return false;
            }
        },

        async uploadPhotos(form) {
            const csrf = form.querySelector('input[name=_token]').value;
            for (const item of this.photos) {
                if (item.status === 'done') continue;
                item.status = 'uploading';
                item.message = '';
                const body = new FormData();
                body.append('file', blobs.get(item.key));
                body.append('kategori', item.kategori);
                try {
                    const response = await fetch(this.photosUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                        body,
                        signal: AbortSignal.timeout(TIMEOUT_MS),
                    });
                    const data = await response.json().catch(() => ({}));
                    item.status = response.ok ? 'done' : 'error';
                    item.message = response.ok ? '' : Object.values(data.errors ?? {}).flat().join(' ') || data.message || 'Unggahan gagal (' + response.status + ').';
                } catch {
                    item.status = 'error';
                    item.message = 'Kesalahan jaringan — foto ini tidak terunggah.';
                }
            }
            const failed = this.photos.some((p) => p.status === 'error');
            if (failed) this.notice = 'Laporan sudah tersimpan, tetapi ada foto yang gagal. Klik Simpan lagi untuk mencoba ulang, atau Batalkan foto yang ditolak.';
            return !failed;
        },

        destroy() { this.photos.forEach((p) => URL.revokeObjectURL(p.preview)); },
    };
}
