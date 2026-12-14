/**
 * The Toolbox Meeting Report form: materi and manpower groups are edited in
 * place, the report saves as JSON, then each photo posts on its own — the
 * records uploader's shape, so thirty site photos never share one request.
 *
 * Raw File handles stay outside Alpine's reactive state: a Proxy-wrapped File
 * fails FormData's brand check.
 *
 * A photo from the template the form started from has no File: it carries
 * its position in the template (`templatePhoto`) and the server copies it.
 */
const MAX_PHOTO_BYTES = 50 * 1024 * 1024;
const TIMEOUT_MS = 10 * 60 * 1000;

export function tbmForm({ materi = [], groups = [], tbmId = null, templateId = null, templatePhotos = [] } = {}) {
    const blobs = new Map();
    let seq = 0;
    const key = () => ++seq;
    const row = (r = {}) => ({ key: key(), jabatan: r.jabatan ?? '', jumlah: r.jumlah ?? 1 });
    const group = (g = {}) => ({ key: key(), name: g.name ?? '', rows: (g.rows?.length ? g.rows : [{}]).map(row) });

    return {
        materi: (materi.length ? materi : ['']).map((text) => ({ key: key(), text })),
        groups: (groups.length ? groups : [{}]).map(group),
        photos: templatePhotos.map((p) => ({ key: key(), name: p.name, kategori: p.kategori, preview: p.url, status: 'pending', message: '', templatePhoto: p.index })),
        tbmId,
        errors: [],
        notice: '',
        busy: false,
        updateUrl: null,
        photosUrl: null,
        redirect: null,
        templateName: '',
        templateNotice: '',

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
                this.tbmId = data.id;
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
                const body = this.photoBody(item);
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

        photoBody(item) {
            const body = new FormData();
            if (item.templatePhoto === undefined) {
                body.append('file', blobs.get(item.key));
            } else {
                body.append('template_id', templateId);
                body.append('template_photo', item.templatePhoto);
            }
            body.append('kategori', item.kategori);
            return body;
        },

        /**
         * The whole form as a project template; see TbmTemplateController. Photos
         * already on the server (the report's, the template's) are copied there;
         * the ones picked here post afterwards, one per request.
         */
        async saveTemplate(form, url) {
            this.errors = [];
            this.templateNotice = '';
            // Uploaded ones are already the report's (tbm_id) and copied from there.
            const pending = this.photos.filter((p) => p.status !== 'done');
            if (pending.some((p) => !p.kategori.trim())) {
                this.errors = ['Isi kategori untuk setiap foto.'];
                return;
            }
            this.busy = true;
            try {
                const body = new FormData(form);
                body.delete('_method');
                body.set('template_name', this.templateName.trim());
                if (this.tbmId) body.set('tbm_id', this.tbmId);
                pending.filter((p) => p.templatePhoto !== undefined).forEach((p, n) => {
                    body.append(`template_photos[${n}][index]`, p.templatePhoto);
                    body.append(`template_photos[${n}][kategori]`, p.kategori);
                });
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body,
                    signal: AbortSignal.timeout(TIMEOUT_MS),
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.errors = Object.values(data.errors ?? {}).flat();
                    if (!this.errors.length) this.errors = [data.message || 'Template gagal disimpan (' + response.status + ').'];
                    form.scrollIntoView({ behavior: 'smooth' });
                    return;
                }
                const csrf = form.querySelector('input[name=_token]').value;
                const failed = [];
                for (const item of pending.filter((p) => p.templatePhoto === undefined)) {
                    const photo = await fetch(data.photos_url, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                        body: this.photoBody(item),
                        signal: AbortSignal.timeout(TIMEOUT_MS),
                    }).catch(() => null);
                    if (!photo?.ok) failed.push(item.name);
                }
                if (failed.length) {
                    this.errors = ['Template tersimpan, tetapi foto ini gagal: ' + failed.join(', ') + '. Simpan template lagi untuk mencoba ulang.'];
                    form.scrollIntoView({ behavior: 'smooth' });
                    return;
                }
                this.templateNotice = data.message;
            } catch {
                this.errors = ['Kesalahan jaringan — template belum tersimpan. Coba lagi.'];
            } finally {
                this.busy = false;
            }
        },

        destroy() { this.photos.forEach((p) => URL.revokeObjectURL(p.preview)); },
    };
}
