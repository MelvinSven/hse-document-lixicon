import 'basecoat-css/basecoat';
import 'basecoat-css/select';
import 'basecoat-css/dropdown-menu';

/** Enhance the real select so names, validation, Alpine models and no-JS GETs
 * keep using the same control. Basecoat owns only the visible picker. */
export function enhanceDropdowns(Alpine) {
    for (const native of document.querySelectorAll('select:not([multiple])')) {
        if (native.dataset.basecoatEnhanced) continue;

        const root = document.createElement('div');
        root.className = 'select archive-select max-w-full';
        root.classList.toggle('w-full', native.classList.contains('w-full'));
        root.classList.toggle('mt-1', native.classList.contains('mt-1'));

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.id = `${native.id}-trigger`;
        trigger.className = 'min-w-0 max-w-full';
        if (native.classList.contains('w-full')) trigger.classList.add('w-full');
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', `${native.id}-listbox`);
        trigger.setAttribute('aria-required', String(native.required));
        if (native.hasAttribute('aria-describedby')) {
            trigger.setAttribute('aria-describedby', native.getAttribute('aria-describedby'));
        }

        const label = document.createElement('span');
        label.className = 'truncate';
        trigger.append(label, document.getElementById('dropdown-chevron').content.cloneNode(true));

        const popover = document.createElement('div');
        popover.dataset.popover = '';
        popover.setAttribute('aria-hidden', 'true');
        const listbox = document.createElement('div');
        listbox.id = `${native.id}-listbox`;
        listbox.setAttribute('role', 'listbox');
        listbox.setAttribute('aria-labelledby', trigger.id);
        listbox.setAttribute('aria-orientation', 'vertical');
        listbox.dataset.empty = 'Tidak ada pilihan.';
        popover.append(listbox);

        const value = document.createElement('input');
        value.type = 'hidden';
        value.value = native.value;
        root.append(trigger, popover, value);

        const refresh = () => {
            const options = [...native.options].map((option, index) => {
                const item = document.createElement('div');
                item.id = `${native.id}-option-${index}`;
                item.setAttribute('role', 'option');
                item.dataset.value = option.value;
                item.dataset.label = option.label;
                item.textContent = option.label;
                item.setAttribute('aria-selected', String(option.selected));
                item.setAttribute('aria-disabled', String(option.disabled || option.parentElement.disabled === true));
                return item;
            });
            listbox.replaceChildren(...options);
            value.value = native.value;
            trigger.disabled = native.disabled;
            trigger.setAttribute('aria-required', String(native.required));
            label.textContent = native.selectedOptions[0]?.label ?? '';
            root.refresh?.();
        };

        refresh();
        native.after(root);
        window.basecoat.initAll();
        if (!root.dataset.selectInitialized) {
            root.remove();
            continue;
        }

        native.dataset.basecoatEnhanced = 'true';
        native.classList.add('sr-only');
        native.tabIndex = -1;
        native.setAttribute('aria-hidden', 'true');
        for (const associated of [...native.labels]) associated.htmlFor = trigger.id;

        root.addEventListener('change', (event) => {
            if (event.target !== root || !event.detail) return;
            event.stopPropagation();
            native.value = event.detail.value;
            trigger.removeAttribute('aria-invalid');
            native.dispatchEvent(new Event('input', { bubbles: true }));
            native.dispatchEvent(new Event('change', { bubbles: true }));
        });
        trigger.addEventListener('keydown', (event) => {
            if (event.key === 'Tab') root.close(false);
        });
        // Clicking a non-focusable option blurs the trigger before click fires.
        // Basecoat closes after selection/outside clicks; Tab is handled above.
        native.addEventListener('change', refresh);
        // Finder's Bersihkan changes x-model programmatically without a DOM
        // change event. Observe that same model so its trigger clears too.
        if (Alpine && native._x_model) {
            const effect = Alpine.effect(() => {
                native.value = native._x_model.get() ?? '';
                refresh();
            });
            Alpine.onElRemoved(native, () => Alpine.release(effect));
        }
        native.addEventListener('focus', () => trigger.focus());
        native.addEventListener('invalid', () => {
            trigger.setAttribute('aria-invalid', 'true');
            trigger.focus();
        });
        native.form?.addEventListener('reset', () => requestAnimationFrame(refresh));
        new MutationObserver(refresh).observe(native, {
            attributes: true, attributeFilter: ['disabled', 'required', 'selected'],
            childList: true, subtree: true, characterData: true,
        });
    }

    // Retain details/summary navigation when JavaScript is unavailable.
    for (const fallback of document.querySelectorAll('details[data-basecoat-menu]')) {
        const root = document.createElement('div');
        root.className = 'dropdown-menu archive-menu ml-auto lg:hidden';
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.id = 'navigation-trigger';
        trigger.className = 'btn';
        trigger.dataset.variant = 'outline';
        trigger.dataset.size = 'icon-lg';
        trigger.setAttribute('aria-label', 'Menu navigasi');
        trigger.setAttribute('aria-haspopup', 'menu');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', 'navigation-menu');
        trigger.innerHTML = fallback.querySelector('summary').innerHTML;
        const panel = fallback.querySelector('nav');
        const clone = panel.cloneNode(true);
        clone.className = '';
        clone.dataset.popover = '';
        clone.dataset.align = 'end';
        clone.setAttribute('aria-hidden', 'true');
        const menu = clone.firstElementChild;
        menu.id = 'navigation-menu';
        menu.className = '';
        menu.setAttribute('role', 'menu');
        menu.setAttribute('aria-labelledby', trigger.id);
        for (const item of menu.querySelectorAll('a, button')) {
            item.setAttribute('role', 'menuitem');
            item.tabIndex = -1;
        }
        root.append(trigger, clone);
        fallback.after(root);
        window.basecoat.initAll();
        if (root.dataset.dropdownMenuInitialized) {
            fallback.remove();
            root.addEventListener('keydown', (event) => {
                if (event.key === 'Tab') root.close(false);
            });
            root.addEventListener('focusout', (event) => {
                if (!root.contains(event.relatedTarget)) root.close(false);
            });
        } else root.remove();
    }
}

/** A free-text project field: choosing a suggestion never restricts new names. */
export const projectSuggestions = (projects, initial = '') => ({
    projects, query: initial, open: false, index: -1,
    get matches() {
        const term = this.query.trim().toLocaleLowerCase('id');
        return this.projects.filter((project) => project.toLocaleLowerCase('id').includes(term));
    },
    move(delta) {
        this.open = true;
        if (!this.matches.length) return;
        this.index = this.index < 0
            ? (delta > 0 ? 0 : this.matches.length - 1)
            : (this.index + delta + this.matches.length) % this.matches.length;
        this.$nextTick(() => this.$el.querySelector(`[data-project-index="${this.index}"]`)?.scrollIntoView({ block: 'nearest' }));
    },
    choose(project) {
        if (project === undefined) return;
        this.query = project;
        this.open = false;
        this.index = -1;
        this.$refs.project.focus();
        this.open = false;
    },
});
