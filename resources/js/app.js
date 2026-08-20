import './bootstrap';

import Alpine from 'alpinejs';

/**
 * Bulk upload panel.
 *
 * Files post one at a time rather than as a single multipart form: a batch of
 * 40 scans would otherwise depend on php.ini's max_file_uploads and
 * post_max_size, and one oversized file would fail the whole batch.
 */
/**
 * Typeahead matching: every term has to appear somewhere in the code or the
 * name, in any order. "hrd recruit" and "recruitment" both find SOP-HRD-01.
 */
const matching = (items, query) => {
    const terms = query.trim().toLowerCase().split(/\s+/).filter(Boolean);

    if (!terms.length) {
        return items;
    }

    return items.filter((item) => {
        const haystack = (item.code + ' ' + item.name).toLowerCase();

        return terms.every((term) => haystack.includes(term));
    });
};

Alpine.data('uploader', ({ urlTemplate, csrf, revision, today, formId = null, sops = [] }) => {
    // File handles live outside Alpine's reactive state. A Proxy-wrapped File
    // fails FormData's brand check, so the raw handles are kept here by key.
    const blobs = new Map();
    let seq = 0;

    return {
        urlTemplate,
        csrf,
        revision,
        today,
        // Set on a form's own page, chosen from the pickers on the upload list.
        formId,
        sopId: null,
        sops,
        // Both pickers are comboboxes: 24 SOPs and 13 forms under one of them
        // is past the point where a select beats typing three letters.
        sopQuery: '',
        sopOpen: false,
        sopIndex: 0,
        formQuery: '',
        formOpen: false,
        formIndex: 0,
        files: [],
        busy: false,
        dragging: false,

        // The store endpoint is per form, so it cannot be fixed until a form
        // is chosen.
        get url() {
            return this.urlTemplate.replace('__FORM__', this.formId);
        },

        get forms() {
            return this.sops.find((s) => s.id === Number(this.sopId))?.forms ?? [];
        },

        get sopMatches() {
            return matching(this.sops, this.sopQuery);
        },

        get formMatches() {
            return matching(this.forms, this.formQuery);
        },

        openSopList() {
            this.sopOpen = true;
            this.sopIndex = 0;
        },

        // Typing again abandons the current selection: the text in the box and
        // the SOP the upload posts against must never disagree.
        onSopInput() {
            this.sopOpen = true;
            this.sopIndex = 0;

            if (this.sopId !== null) {
                this.sopId = null;
                this.clearForm();
            }
        },

        // Picking a different SOP invalidates whichever form was selected.
        selectSop(sop) {
            this.sopId = sop.id;
            this.sopQuery = sop.label;
            this.sopOpen = false;
            this.clearForm();
        },

        clearSop() {
            this.sopId = null;
            this.sopQuery = '';
            this.sopOpen = false;
            this.clearForm();
        },

        moveSop(delta) {
            this.sopIndex = this.step('sop', this.sopMatches.length, delta);
        },

        chooseSop() {
            const sop = this.sopMatches[this.sopIndex];

            if (sop) {
                this.selectSop(sop);
            }
        },

        openFormList() {
            this.formOpen = true;
            this.formIndex = 0;
        },

        onFormInput() {
            this.formOpen = true;
            this.formIndex = 0;

            if (this.formId !== null) {
                this.formId = null;
                this.applyRevision();
            }
        },

        // The chosen form's current revision prefills every pending row that
        // the user has not already typed over.
        selectForm(form) {
            this.formId = form.id;
            this.formQuery = form.label;
            this.formOpen = false;
            this.applyRevision();
        },

        clearForm() {
            this.formId = null;
            this.formQuery = '';
            this.formOpen = false;
            this.applyRevision();
        },

        moveForm(delta) {
            this.formIndex = this.step('form', this.formMatches.length, delta);
        },

        chooseForm() {
            const form = this.formMatches[this.formIndex];

            if (form) {
                this.selectForm(form);
            }
        },

        // Wraps around the list and keeps the highlighted row in view.
        step(prefix, total, delta) {
            if (!total) {
                return 0;
            }

            this[`${prefix}Open`] = true;
            const next = (this[`${prefix}Index`] + delta + total) % total;

            this.$nextTick(() => {
                this.$el.querySelector(`[data-${prefix}-index="${next}"]`)?.scrollIntoView({ block: 'nearest' });
            });

            return next;
        },

        applyRevision() {
            // A form's own page fixes formId and ships no SOP list; there is no
            // selection to follow there.
            if (!this.sops.length) {
                return;
            }

            const form = this.forms.find((f) => f.id === Number(this.formId));
            const next = form?.revision ?? '';
            const previous = this.revision;
            this.revision = next;

            for (const item of this.files) {
                if (item.status !== 'done' && (item.revision === previous || item.revision === '')) {
                    item.revision = next;
                }
            }
        },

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
            if (!this.formId) {
                return;
            }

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
