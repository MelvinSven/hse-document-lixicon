import './bootstrap';

import Alpine from 'alpinejs';

/**
 * Bulk upload panel.
 *
 * Files post one at a time rather than as a single multipart form: a batch of
 * 40 scans would otherwise depend on php.ini's max_file_uploads and
 * post_max_size, and one oversized file would fail the whole batch.
 */
Alpine.data('uploader', ({ url, csrf, revision, today }) => {
    // File handles live outside Alpine's reactive state. A Proxy-wrapped File
    // fails FormData's brand check, so the raw handles are kept here by key.
    const blobs = new Map();
    let seq = 0;

    return {
        url,
        csrf,
        revision,
        today,
        files: [],
        busy: false,
        dragging: false,

        get pending() {
            return this.files.filter((f) => f.status !== 'done' && f.status !== 'uploading').length;
        },

        add(list) {
            for (const file of list) {
                if (file.type !== 'application/pdf') {
                    continue;
                }

                const key = ++seq;
                blobs.set(key, file);

                this.files.push({
                    key,
                    name: file.name,
                    title: file.name.replace(/\.pdf$/i, '').replace(/[_-]+/g, ' ').trim(),
                    date: this.today,
                    revision: this.revision,
                    status: 'ready',
                    message: '',
                });
            }
        },

        remove(index) {
            blobs.delete(this.files[index].key);
            this.files.splice(index, 1);
        },

        statusLabel(item) {
            return { ready: 'Ready', uploading: 'Uploading', done: 'Uploaded', error: 'Failed' }[item.status];
        },

        async upload() {
            this.busy = true;

            for (const item of this.files) {
                if (item.status === 'done') {
                    continue;
                }

                item.status = 'uploading';
                item.message = '';

                const body = new FormData();
                body.append('file', blobs.get(item.key));
                body.append('title', item.title);
                body.append('record_date', item.date);
                body.append('template_revision', item.revision);

                try {
                    const response = await fetch(this.url, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': this.csrf, Accept: 'application/json' },
                        body,
                    });

                    const data = await response.json().catch(() => ({}));

                    if (response.ok) {
                        item.status = 'done';
                        item.message = data.duplicate_filename ? data.message : '';
                    } else {
                        item.status = 'error';
                        item.message =
                            Object.values(data.errors ?? {}).flat().join(' ') ||
                            data.message ||
                            'Upload failed (' + response.status + ').';
                    }
                } catch {
                    item.status = 'error';
                    item.message = 'Network error — this file was not uploaded.';
                }
            }

            this.busy = false;

            if (this.files.length && this.files.every((f) => f.status === 'done')) {
                setTimeout(() => window.location.reload(), 800);
            }
        },
    };
});

window.Alpine = Alpine;
Alpine.start();
