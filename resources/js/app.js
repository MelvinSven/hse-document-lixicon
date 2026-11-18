import './bootstrap';

import Alpine from 'alpinejs';
import { photoForm, photoViewer } from './photos';
import { enhanceDropdowns, projectSuggestions } from './dropdowns';
import { tbmForm } from './tbm';

Alpine.data('photoForm', photoForm);
Alpine.data('photoViewer', photoViewer);
Alpine.data('projectSuggestions', projectSuggestions);
Alpine.data('tbmForm', tbmForm);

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
 * Fifteen minutes clears a 100 MB scan (SPEC.md §7.7) at roughly 1 Mbit up,
 * which is below anything this runs over, so a file that hits it is stuck, not
 * slow. It was five minutes while the ceiling was 20 MB; raising the ceiling
 * without raising this would have aborted large-but-healthy uploads.
 */
const UPLOAD_TIMEOUT_MS = 15 * 60 * 1000;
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
 * Drag and drop for a file that is uploaded on its own — a blank template, or
 * the SOP document behind a master-list row.
 *
 * Attaches to anything that contains the upload form from
 * partials/action-upload — the button itself in a table row, or the whole card
 * on a form's or an SOP's page. The dropped file is handed to that form's file
 * input and the form is submitted, so a drop and a click travel the same
 * server-side path: same validation, same revision stamp, same log entry.
 *
 * One factory, two accepted sets, because the refusal message has to name the
 * types the caller actually takes — and because the field name is what tells
 * the drop which input to fill when two upload forms share a page.
 *
 * One file per drop. A form has one blank and an SOP has one procedure, and
 * silently uploading the first of five dropped files would be a lie about what
 * happened.
 *
 * @param field       the file input's name, matching the controller's rule
 * @param extensions  accepted extensions, matching the input's accept list
 * @param tooMany     shown when more than one file is dropped
 * @param wrongType   shown when none of the dropped files is accepted
 */
const fileDrop = (field, extensions, tooMany, wrongType) => () => ({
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
            this.error = tooMany;

            return;
        }

        const file = files.find((candidate) =>
            extensions.some((extension) => candidate.name.toLowerCase().endsWith(extension))
        );

        if (!file) {
            this.error = wrongType;

            return;
        }

        const input = this.$el.querySelector(`input[type=file][name=${field}]`);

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
});

Alpine.data('templateDrop', fileDrop(
    'template',
    // PDF joined the set on 2026-08-28; keep this in step with the mimes rule
    // in FormTemplateController and the accept attribute on both upload
    // buttons, or a drop refuses what a click would have taken.
    ['.doc', '.docx', '.xls', '.xlsx', '.pdf'],
    'Seret satu berkas saja — satu formulir kosong per unggahan.',
    'Hanya berkas Word, Excel, atau PDF (.doc, .docx, .xls, .xlsx, .pdf).'
));

Alpine.data('documentDrop', fileDrop(
    'document',
    ['.pdf'],
    'Seret satu berkas saja — satu dokumen SOP per unggahan.',
    'Hanya berkas PDF.'
));

/**
 * Impor Formulir on sops/show: many blanks at once, each creating its form from
 * its filename (App\Services\FormImport). Posted one per request, in order, so
 * each file reports its own result. The page reloads when every file landed;
 * a failure keeps the list on screen so it can be read.
 */
Alpine.data('formImport', ({ url, csrf }) => ({
    busy: false,
    results: [],

    async upload(input) {
        const files = [...input.files];
        input.value = '';
        this.busy = true;
        this.results = files.map((file) => ({ name: file.name, status: 'waiting', message: '' }));

        for (const [index, file] of files.entries()) {
            const item = this.results[index];
            const body = new FormData();
            body.append('template', file);

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                    body,
                    signal: AbortSignal.timeout(UPLOAD_TIMEOUT_MS),
                });
                const data = await response.json().catch(() => ({}));
                item.status = response.ok ? 'done' : 'error';
                item.message = response.ok
                    ? data.message
                    : Object.values(data.errors ?? {}).flat().join(' ') || data.message || `Gagal (${response.status}).`;
            } catch {
                item.status = 'error';
                item.message = 'Gagal terhubung ke server.';
            }
        }

        this.busy = false;

        if (this.results.every((result) => result.status === 'done')) {
            window.location.reload();
        }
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
/**
 * The three controls, and the one definition of what they match.
 *
 * It lives on the store rather than inside templateFinder because two tables
 * filter against one term — the master list's SOP rows and the finder's form
 * rows — and each keeps its own row list. A second copy of this rule is exactly
 * the thing that would let one table answer a word the other one ignores. The
 * component owns the inputs and writes them here; everything that filters reads
 * them from here.
 */
Alpine.store('finder', {
    active: false,
    q: '',
    sopCode: '',
    kategori: '',

    get terms() {
        return this.q.trim().toLowerCase().split(/\s+/).filter(Boolean);
    },

    /**
     * Filters first, then the term. Both filters are exact — they are picked
     * from a list, and a Kode SOP that also matched by prefix would quietly
     * include the revisions and codes filed beneath it.
     */
    matches(row) {
        if (this.sopCode !== '' && row.sop !== this.sopCode) {
            return false;
        }

        if (this.kategori !== '' && !row.kategori.includes(this.kategori)) {
            return false;
        }

        return this.terms.every((term) => row.hay.includes(term));
    },

    /** A row's own element, read straight off it by x-show. */
    matchesRow(el) {
        return this.matches(this.read(el));
    },

    /** The three attributes every filterable row carries, as a plain object. */
    read(el) {
        return {
            hay: el.dataset.hay ?? '',
            sop: el.dataset.sop ?? '',
            // Pipe-joined server side: a role name may contain spaces, so this
            // cannot be split on whitespace the way the term is.
            kategori: (el.dataset.kategori ?? '').split('|').filter(Boolean),
        };
    },
});

/**
 * The master list's own SOP table, which filters in place.
 *
 * Until 2026-08-29 it stepped aside whole while the box had a query, so a term
 * that named an SOP — its code, its name, the procedure's filename — answered
 * with the forms beneath it and never with the row itself, and an SOP holding
 * no forms could not be found at all. It now stays where it is, above the form
 * rows, and hides the rows that do not match the same way they do.
 *
 * It sits inside templateFinder's element, so it takes only the rows marked
 * data-row="sop" — the form rows are that component's to count. Read once here
 * rather than per keystroke; matching itself is the store's, so the two tables
 * cannot disagree about a term.
 */
Alpine.data('sopTable', () => ({
    rows: [],

    init() {
        this.rows = [...this.$el.querySelectorAll('[data-row="sop"]')].map((row) => Alpine.store('finder').read(row));
    },

    matchesRow(el) {
        return Alpine.store('finder').matchesRow(el);
    },

    count() {
        return this.rows.filter((row) => Alpine.store('finder').matches(row)).length;
    },
}));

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

// The three controls the page was fetched with are passed in, and the master
// list's own URL with it: the form rows filter locally, and the uploads half is
// refetched from that URL with ?fragment=1. Its element is the whole screen
// (sops/index), not just the box — the SOP table between the box and the results
// runs its own component and Alpine scope is DOM scope — so the row scan below
// takes data-row="form" rather than every haystack under it.
//
// Kode SOP and Kategori became filters on 2026-08-27. They narrow the same two
// halves the box does, which is why every row carries data-sop and (for an
// Admin) data-kategori beside its haystack: the term is a substring question,
// the filters are equality ones, and mixing them into one string made
// "SOP-HSE-01" match every form code beneath it.
Alpine.data('templateFinder', ({ term = '', sop = '', kategori = '', url = '' } = {}) => ({
    q: term,
    sopCode: sop,
    kategori,
    rows: [],
    // What the uploads block on the page is currently answering, as the query
    // string that produced it. Set in init() from the server-rendered controls,
    // so the first change is the first fetch.
    fetched: '',
    searching: false,
    timer: null,
    controller: null,

    init() {
        this.rows = [...this.$el.querySelectorAll('[data-row="form"]')].map((row) => Alpine.store('finder').read(row));

        this.fetched = this.query;

        // The master list's own table filters against these too, from its own
        // component, so the controls have to be readable from outside this one.
        // Published once here as well as watched: $watch does not fire for
        // controls that arrived prefilled.
        this.publish();

        for (const field of ['q', 'sopCode', 'kategori']) {
            this.$watch(field, () => {
                this.publish();
                this.schedule();
            });
        }
    },

    /** The inputs as the store reads them. The store owns the matching. */
    publish() {
        const store = Alpine.store('finder');

        store.q = this.q;
        store.sopCode = this.sopCode;
        store.kategori = this.kategori;
        store.active = this.active;
    },

    /** Whether any of the three controls is asking something. */
    get active() {
        return this.q.trim() !== '' || this.sopCode !== '' || this.kategori !== '';
    },

    matches(row) {
        return Alpine.store('finder').matches(row);
    },

    /** The row's own element, read straight off it by x-show. */
    matchesRow(el) {
        return Alpine.store('finder').matchesRow(el);
    },

    count() {
        return this.rows.filter((row) => this.matches(row)).length;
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
     * The three controls as the query string the server reads them from. One
     * value, so "has this changed since the last fetch" stays one comparison
     * however many controls there are.
     */
    get query() {
        const params = new URLSearchParams();
        const term = this.q.trim();

        if (term !== '') {
            params.set('q', term);
        }

        if (this.sopCode !== '') {
            params.set('sop', this.sopCode);
        }

        if (this.kategori !== '') {
            params.set('kategori', this.kategori);
        }

        return params.toString();
    },

    /**
     * Refetch the uploads half and swap it in.
     *
     * The markup comes from the same Blade partial the page rendered, through
     * the same authorize() and the same Record::visibleTo() — this only decides
     * where to put it. Nothing about who may see what is decided here.
     */
    async search() {
        const query = this.query;

        // An in-flight answer for an abandoned query must never land: it would
        // repaint the block behind the current one, or refill it after a clear
        // while x-show has it hidden.
        this.controller?.abort();
        this.controller = null;

        if (query === this.fetched) {
            this.searching = false;

            return;
        }

        // Nothing to ask with every control empty. The block is hidden either
        // way, and '' is what the server answers for it — record it as fetched
        // so retyping the previous term still counts as a change.
        if (query === '') {
            this.fetched = '';
            this.searching = false;
            this.replaceUrl('');

            return;
        }

        const controller = new AbortController();
        this.controller = controller;
        this.searching = true;

        try {
            const response = await fetch(url + '?fragment=1&' + query, {
                headers: { Accept: 'text/html' },
                signal: controller.signal,
            });

            if (!response.ok) {
                return;
            }

            this.$refs.records.innerHTML = await response.text();
            this.fetched = query;
            this.replaceUrl(query);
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
     * Keep the address bar on what is being shown, so a reload or a shared link
     * answers what is on screen — the filters included. replaceState, never
     * push: a history entry per debounced keystroke would bury the page the
     * user came from.
     */
    replaceUrl(query) {
        const next = query === '' ? url : url + '?' + query;

        window.history.replaceState(window.history.state, '', next);
    },

    /** All three controls, not just the box: one button clears the screen. */
    clear() {
        this.q = '';
        this.sopCode = '';
        this.kategori = '';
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

/**
 * The video gallery.
 *
 * Nothing is uploaded here: a video lives on YouTube and this archive holds
 * only the link. Which is what the two components below are for — reading an
 * id out of whatever link was pasted, and driving the embedded player from the
 * page's own controls.
 */

/** Where every embed, preview and player command is addressed. */
const YOUTUBE_ORIGIN = 'https://www.youtube.com';

/**
 * The eleven characters a YouTube link is really carrying, or null.
 *
 * This mirrors Video::youtubeId in PHP and the two have to be changed together
 * — but only that one decides anything. This copy exists so the upload form can
 * show a preview as the link is pasted; the store route parses the link again
 * and stores its own answer.
 */
const youtubeId = (value) => {
    const url = (value ?? '').trim();

    if (url === '') {
        return null;
    }

    // Pasted on its own. Checked first: an id is also a legal path segment, so
    // the patterns below would never see it.
    if (/^[A-Za-z0-9_-]{11}$/.test(url)) {
        return url;
    }

    const patterns = [
        /(?:youtube\.com|youtube-nocookie\.com)\/(?:watch\?(?:[^\s]*&)?v=|embed\/|shorts\/|live\/|v\/)([A-Za-z0-9_-]{11})/i,
        /youtu\.be\/([A-Za-z0-9_-]{11})/i,
    ];

    for (const pattern of patterns) {
        const match = url.match(pattern);

        if (match) {
            return match[1];
        }
    }

    return null;
};

/**
 * The upload form's live preview.
 *
 * The link field is the only input this watches. Everything else on that form
 * is a plain field posted the ordinary way, so the form still submits correctly
 * with no JavaScript at all — the preview is the only thing that goes missing.
 */
Alpine.data('videoForm', ({ url = '' } = {}) => ({
    url,

    get videoId() {
        return youtubeId(this.url);
    },

    /**
     * Built from the parsed id, never from the pasted text: the preview frame's
     * src must not be something a person typed. Empty while nothing parses,
     * which is also when the preview is hidden.
     */
    get previewUrl() {
        return this.videoId ? YOUTUBE_ORIGIN + '/embed/' + this.videoId + '?rel=0&playsinline=1' : '';
    },
}));

/**
 * One card's player controls: play/pause and fullscreen.
 *
 * Deliberately no share and no link out. The gallery is where a company video
 * is watched; handing every reader the YouTube URL would make the archive a
 * directory of links to somewhere the company does not control who watches.
 * What the embedded player still shows of YouTube's own is YouTube's to decide.
 *
 * The player is a YouTube iframe, so play and pause are postMessage commands
 * rather than method calls. The embed carries enablejsapi=1 (see
 * Video::embedUrl) which is what makes that channel exist; no YouTube script is
 * loaded, because the handful of commands used here do not need one.
 *
 * State is listened for rather than assumed. Pressing YouTube's own play button
 * inside the frame would otherwise leave this card's label saying "Putar" over
 * a playing video, which is worse than having no label at all. The handshake is
 * the same one the widget API sends: announce ourselves on load, then read the
 * playerState out of what comes back.
 *
 * Fullscreen is asked of the frame itself rather than of the card, so what
 * fills the screen is the video and not a white box with a video in it.
 */
Alpine.data('videoPlayer', () => ({
    playing: false,
    listener: null,

    init() {
        // Bound once and kept, because removeEventListener needs the same
        // reference destroy() was given. A card that is paged away from and
        // never cleaned up would keep answering messages for a frame that has
        // gone.
        this.listener = (event) => this.onMessage(event);
        window.addEventListener('message', this.listener);
    },

    destroy() {
        window.removeEventListener('message', this.listener);
    },

    /**
     * Announce this page as a listener, on the frame's load event. Until this
     * is sent the player reports nothing, and the play/pause label would only
     * ever follow this card's own buttons.
     */
    listen() {
        this.post({ event: 'listening', channel: 'widget' });
    },

    /**
     * Only messages from the YouTube player in this card's own frame. The
     * origin check is what keeps any other frame on the page from writing this
     * card's state; the source check is what keeps the other cards' players
     * from doing it.
     */
    onMessage(event) {
        if (event.origin !== YOUTUBE_ORIGIN || event.source !== this.$refs.frame?.contentWindow) {
            return;
        }

        let data;

        try {
            data = JSON.parse(event.data);
        } catch {
            // The player also sends messages that are not JSON. Not ours.
            return;
        }

        const state = data?.info?.playerState;

        // 1 playing, 3 buffering — both are "the user has asked for this to
        // run", which is what the button label is about. Anything else is not.
        if (typeof state === 'number') {
            this.playing = state === 1 || state === 3;
        }
    },

    post(message) {
        this.$refs.frame?.contentWindow?.postMessage(JSON.stringify(message), YOUTUBE_ORIGIN);
    },

    command(func) {
        this.post({ event: 'command', func, args: [] });
    },

    /**
     * Optimistic: the label flips now and is corrected by the player's own
     * report a moment later. Waiting for that report would leave the button
     * looking unpressed for as long as the frame takes to answer.
     */
    toggle() {
        this.command(this.playing ? 'pauseVideo' : 'playVideo');
        this.playing = !this.playing;
    },

    fullscreen() {
        const frame = this.$refs.frame;

        // webkitRequestFullscreen is still the only one older Safari answers to.
        (frame?.requestFullscreen ?? frame?.webkitRequestFullscreen)?.call(frame);
    },
}));

window.Alpine = Alpine;
Alpine.start();
enhanceDropdowns(Alpine);
