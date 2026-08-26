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
 * How long one file may take before the panel gives up on it.
 *
 * A fetch with no signal waits forever. If the server goes away mid-request —
 * `php artisan serve` restarted, laptop asleep, Wi-Fi dropped — the promise
 * never settles, `busy` never clears and the panel sits on "Mengunggah…" with
 * every button disabled. That is indistinguishable from a frozen page, and it
 * has no way out but a reload.
 *
 * Five minutes is well past a 20 MB scan (SPEC.md §7.7) on any link this runs
 * over, so a file that hits it is stuck, not slow.
 */
const UPLOAD_TIMEOUT_MS = 5 * 60 * 1000;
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

Alpine.data('uploader', ({ urlTemplate, formUrlTemplate, csrf, today, sops = [], preselect = null }) => {
    // File handles live outside Alpine's reactive state. A Proxy-wrapped File
    // fails FormData's brand check, so the raw handles are kept here by key.
    const blobs = new Map();
    let seq = 0;

    return {
        urlTemplate,
        formUrlTemplate,
        csrf,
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
        // through the same two calls a click makes, so the query text and the
        // ids cannot drift from a hand-picked pair.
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

        // Where a clean batch lands: the form the scans were filed against,
        // which is the page that lists them.
        get formUrl() {
            return this.formUrlTemplate.replace('__FORM__', this.formId);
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
            }
        },

        selectForm(form) {
            this.formId = form.id;
            this.formQuery = form.label;
            this.formOpen = false;
        },

        clearForm() {
            this.formId = null;
            this.formQuery = '';
            this.formOpen = false;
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

            // try/finally, not a bare assignment at the end: busy gates every
            // button on the panel, so anything that escapes this loop would
            // leave the whole thing disabled with no way back but a reload.
            try {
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
                    // No revision posted: the server files every scan under the
                    // current revision of the form it was filed against.
                    // Correcting one afterwards is the edit screen's job.
                    body.append('proyek', item.proyek);

                    try {
                        const response = await fetch(this.url, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': this.csrf, Accept: 'application/json' },
                            body,
                            signal: AbortSignal.timeout(UPLOAD_TIMEOUT_MS),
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
                    } catch (error) {
                        item.status = 'error';
                        item.message =
                            error?.name === 'TimeoutError'
                                ? 'Server tidak menjawab — berkas ini tidak terunggah. Periksa apakah server masih berjalan, lalu coba lagi.'
                                : 'Kesalahan jaringan — berkas ini tidak terunggah.';
                    }
                }
            } finally {
                this.busy = false;
            }

            // Off to the form the scans were filed against, where they are now
            // listed — a better confirmation than the per-file marks this
            // leaves behind, and the page the user was headed for anyway.
            //
            // Only on a clean batch. An error or a duplicate-filename warning
            // is reported per file and nowhere else, so navigating away from
            // one would throw away the only copy of it.
            if (this.landed) {
                window.location.href = this.formUrl + '?uploaded=' + this.landed;
            }
        },

        /**
         * How many files this batch filed, or 0 if any of them still wants
         * reading: a failure, or an upload that landed on a duplicate filename.
         */
        get landed() {
            if (this.files.some((f) => f.status !== 'done' || f.message)) {
                return 0;
            }

            return this.files.length;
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

/**
 * How long the box waits after the last keystroke before it refetches the
 * uploads. Enter stopped being required on 2026-08-26; this is what keeps that
 * from meaning one query per character.
 *
 * 300ms is under the pause between words for a touch typist, so a whole phrase
 * usually costs one request, while a considered term still answers before the
 * hand leaves the keyboard.
 */
const FINDER_DEBOUNCE_MS = 300;

// The term the page was fetched with is passed in, and the master list's own URL
// with it: the form rows filter against the term locally, and the uploads half
// is refetched from that URL with ?fragment=1.
Alpine.data('templateFinder', ({ term = '', url = '' } = {}) => ({
    q: term,
    hays: [],
    // What the uploads block on the page is currently answering. Starts at the
    // server-rendered term so the first keystroke is the first fetch.
    fetched: term,
    searching: false,
    timer: null,
    controller: null,

    init() {
        this.hays = [...this.$el.querySelectorAll('[data-hay]')].map((row) => row.dataset.hay);

        // The SOP table lives outside this component and steps aside while a
        // search is running, so the query has to be readable from there. Set
        // once here as well as watched: $watch does not fire for a q that
        // arrived prefilled.
        Alpine.store('finder').active = this.q.trim().length > 0;

        this.$watch('q', (value) => {
            Alpine.store('finder').active = value.trim().length > 0;
            this.schedule();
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

    /** Restart the debounce. Every keystroke lands here through $watch. */
    schedule() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.search(), FINDER_DEBOUNCE_MS);
    },

    /**
     * Enter, which no longer has to be pressed but still works. Skips the wait
     * rather than queueing a second fetch behind it.
     */
    searchNow() {
        clearTimeout(this.timer);
        this.search();
    },

    /**
     * Refetch the uploads half and swap it in.
     *
     * The markup comes from the same Blade partial the page rendered, through
     * the same authorize() and the same Record::visibleTo() — this only decides
     * where to put it. Nothing about who may see what is decided here.
     */
    async search() {
        const term = this.q.trim();

        // An in-flight answer for an abandoned term must never land: it would
        // repaint the block behind the current one, or refill it after a clear
        // while x-show has it hidden.
        this.controller?.abort();
        this.controller = null;

        if (term === this.fetched) {
            this.searching = false;

            return;
        }

        // Nothing to ask on an empty box. The block is hidden either way, and
        // '' is what the server answers for it — record it as fetched so
        // retyping the previous term still counts as a change.
        if (term === '') {
            this.fetched = '';
            this.searching = false;
            this.replaceUrl('');

            return;
        }

        const controller = new AbortController();
        this.controller = controller;
        this.searching = true;

        try {
            const response = await fetch(url + '?fragment=1&q=' + encodeURIComponent(term), {
                headers: { Accept: 'text/html' },
                signal: controller.signal,
            });

            if (!response.ok) {
                return;
            }

            this.$refs.records.innerHTML = await response.text();
            this.fetched = term;
            this.replaceUrl(term);
        } catch (error) {
            // An abort is this component superseding itself, not a failure.
            // Anything else leaves the previous answer on screen: a blank block
            // would read as "no uploads match", which is a different claim from
            // "the request did not arrive".
            if (error?.name !== 'AbortError') {
                return;
            }
        } finally {
            // Only if this is still the current request. An aborted one settles
            // after its successor has already started, and clearing the flag
            // there would drop the dimming while a fetch is still in flight.
            if (this.controller === controller) {
                this.searching = false;
            }
        }
    },

    /**
     * Keep the address bar on the term being shown, so a reload or a shared
     * link answers what is on screen. replaceState, never push: a history entry
     * per debounced keystroke would bury the page the user came from.
     */
    replaceUrl(term) {
        const next = term === '' ? url : url + '?q=' + encodeURIComponent(term);

        window.history.replaceState(window.history.state, '', next);
    },

    clear() {
        this.q = '';
        this.$el.querySelector('#finder')?.focus();
    },
}));

/**
 * Tick-and-delete on the activity log.
 *
 * The checkboxes sit in the table but post through a form that does not wrap it
 * — a <form> around a table whose cells hold their own per-row delete forms
 * would be nested forms, which browsers unpick in ways nobody wants. Each box
 * carries form="activity-bulk" instead, which is what that attribute is for.
 *
 * Ids come from Blade rather than from the DOM: the page already knows which
 * rows it drew, and reading them back out would be a second source for the same
 * fact.
 *
 * "Select all" covers the rows on this page, which is all this component can
 * see — the log paginates at 50, and a box that silently selected entries the
 * reader has not looked at is not a checkbox, it is a trapdoor. The toolbar says
 * so in as many words.
 */
Alpine.data('activityBulk', (ids = []) => ({
    ids,
    selected: [],

    get allSelected() {
        return this.ids.length > 0 && this.selected.length === this.ids.length;
    },

    /** Some but not all: the header box shows a dash rather than a tick. */
    get someSelected() {
        return this.selected.length > 0 && !this.allSelected;
    },

    toggleAll(checked) {
        this.selected = checked ? [...this.ids] : [];
    },

    /**
     * Guards the submit rather than the button, so a keyboard Enter inside the
     * form is stopped by the same question a click is.
     */
    confirmDelete(event) {
        if (!this.selected.length) {
            event.preventDefault();

            return;
        }

        const message =
            'Hapus ' +
            this.selected.length +
            ' entri aktivitas secara permanen? Catatan ini tidak dapat dipulihkan.';

        if (!window.confirm(message)) {
            event.preventDefault();
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();
