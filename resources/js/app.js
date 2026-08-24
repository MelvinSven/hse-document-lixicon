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

Alpine.data('uploader', ({ urlTemplate, csrf, revision, today, sops = [], preselect = null }) => {
    // File handles live outside Alpine's reactive state. A Proxy-wrapped File
    // fails FormData's brand check, so the raw handles are kept here by key.
    const blobs = new Map();
    let seq = 0;

    return {
        urlTemplate,
        csrf,
        revision,
        today,
        formId: null,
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
        // Set when a drop or a file dialog handed over something that is not a
        // PDF. Cleared by the next add() that takes everything it was given.
        notice: '',

        // Arriving from a form page, which already knows both answers. Replayed
        // through the same two calls a click makes, so the query text, the
        // revision prefill and the ids cannot drift from a hand-picked pair.
        init() {
            const sop = this.sops.find((s) => s.id === Number(preselect?.sop));

            if (!sop) {
                return;
            }

            this.selectSop(sop);

            const form = sop.forms.find((f) => f.id === Number(preselect.form));

            if (form) {
                this.selectForm(form);
            }
        },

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
            // Nothing to follow without a list to pick from.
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

        // Dropping onto a child element fires dragleave on the way in, so the
        // panel only stops highlighting once the pointer has actually left it.
        dragLeave(event) {
            if (!this.$el.contains(event.relatedTarget)) {
                this.dragging = false;
            }
        },

        drop(event) {
            this.dragging = false;
            this.add(event.dataTransfer.files);
        },

        add(list) {
            let skipped = 0;

            for (const file of list) {
                if (file.type !== 'application/pdf') {
                    // Dropped from a folder of mixed scans: take the PDFs and
                    // say what was left behind, rather than swallowing it.
                    skipped++;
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
                    proyek: '',
                    status: 'ready',
                    message: '',
                });
            }

            this.notice = skipped
                ? skipped + ' berkas dilewati — hanya PDF yang bisa diunggah di sini.'
                : '';
        },

        remove(index) {
            blobs.delete(this.files[index].key);
            this.files.splice(index, 1);
        },

        statusLabel(item) {
            return { ready: 'Siap', uploading: 'Mengunggah', done: 'Terunggah', error: 'Gagal' }[item.status];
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
                body.append('proyek', item.proyek);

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
                            'Unggahan gagal (' + response.status + ').';
                    }
                } catch {
                    item.status = 'error';
                    item.message = 'Kesalahan jaringan — berkas ini tidak terunggah.';
                }
            }

            // No reload once the batch lands: the filed scans are listed on
            // their own form, not here, so reloading would only wipe the
            // per-file "Terunggah" marks that are now the sole confirmation.
            this.busy = false;
        },
    };
});

/**
 * Drag and drop for a blank template.
 *
 * Attaches to anything that contains the upload form from
 * partials/action-upload-template — the button itself in a table row, or the
 * whole card on a form's page. The dropped file is handed to that form's file
 * input and the form is submitted, so a drop and a click travel the same
 * server-side path: same validation, same revision increment, same log entry.
 *
 * Word and Excel only, matching the input's accept list and the controller's
 * mimes rule. One file: a form has one blank, and silently uploading the first
 * of five dropped files would be a lie about what happened.
 */
const BLANK_EXTENSIONS = ['.doc', '.docx', '.xls', '.xlsx'];

Alpine.data('templateDrop', () => ({
    over: false,
    error: '',

    dragLeave(event) {
        if (!this.$el.contains(event.relatedTarget)) {
            this.over = false;
        }
    },

    drop(event) {
        this.over = false;
        this.error = '';

        const files = [...event.dataTransfer.files];

        // Refused rather than silently taking the first: the page navigates on
        // submit, so a warning shown alongside an upload would never be read.
        if (files.length > 1) {
            this.error = 'Seret satu berkas saja — satu formulir kosong per unggahan.';

            return;
        }

        const file = files.find((candidate) =>
            BLANK_EXTENSIONS.some((extension) => candidate.name.toLowerCase().endsWith(extension))
        );

        if (!file) {
            this.error = 'Hanya berkas Word atau Excel (.doc, .docx, .xls, .xlsx).';

            return;
        }

        const input = this.$el.querySelector('input[type=file][name=template]');

        if (!input) {
            return;
        }

        // A file input's FileList is not writable directly; a DataTransfer is
        // the supported way to build one.
        const transfer = new DataTransfer();
        transfer.items.add(file);
        input.files = transfer.files;

        input.form.submit();
    },
}));

/**
 * Instant form and template finder on the master list.
 *
 * The rows are rendered by Blade and this only hides the ones that do not
 * match — the download links, the file sizes and the SOP scoping all stay
 * server side, where they can be tested. Each row carries its own haystack in
 * data-hay, built in the Blade partial because the template's filename is not
 * known anywhere else.
 *
 * Matching follows the comboboxes: every whitespace-separated term has to
 * appear somewhere, in any order, so "hrd attendance" and "attendance hrd"
 * both land on the same blank. The shared matching() helper is not reused —
 * its haystack is fixed to an item's code and name, and the comboboxes depend
 * on that.
 */
Alpine.store('finder', { active: false });

Alpine.data('templateFinder', () => ({
    q: '',
    hays: [],

    init() {
        this.hays = [...this.$el.querySelectorAll('[data-hay]')].map((row) => row.dataset.hay);

        // The SOP table lives outside this component and steps aside while a
        // search is running, so the query has to be readable from there.
        this.$watch('q', (value) => {
            Alpine.store('finder').active = value.trim().length > 0;
        });
    },

    get terms() {
        return this.q.trim().toLowerCase().split(/\s+/).filter(Boolean);
    },

    matches(haystack) {
        return this.terms.every((term) => haystack.includes(term));
    },

    count() {
        return this.hays.filter((haystack) => this.matches(haystack)).length;
    },

    summary() {
        const found = this.count();

        return found + ' hasil';
    },

    clear() {
        this.q = '';
        this.$el.querySelector('#finder')?.focus();
    },
}));

window.Alpine = Alpine;
Alpine.start();
