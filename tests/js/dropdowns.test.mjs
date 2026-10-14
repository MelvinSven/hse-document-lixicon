import assert from 'node:assert/strict';
import { after, beforeEach, test } from 'node:test';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><html><body></body></html>', { pretendToBeVisual: true });
for (const name of ['window', 'document', 'Node', 'Element', 'HTMLElement', 'ShadowRoot', 'MutationObserver', 'Event', 'CustomEvent', 'KeyboardEvent']) {
    globalThis[name] = name === 'window' ? dom.window : dom.window[name];
}
globalThis.requestAnimationFrame = dom.window.requestAnimationFrame.bind(dom.window);
const { enhanceDropdowns, projectSuggestions } = await import('../../resources/js/dropdowns.js');
const alpineModule = await import('alpinejs');
const Alpine = alpineModule.default.Alpine;
const tick = () => new Promise((resolve) => setTimeout(resolve, 20));
const press = (element, key) => element.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true }));

beforeEach(() => {
    window.basecoat.stop();
    for (const root of document.querySelectorAll('[data-basecoat-component]')) root._destroy?.();
    document.body.innerHTML = `<template id="dropdown-chevron"><svg aria-hidden="true"></svg></template>
        <form id="filters" x-data="{ sopCode: 'SOP-HSE-01' }">
            <label for="finder-sop">Kode SOP</label>
            <select id="finder-sop" name="sop" x-model="sopCode">
                <option value="">Semua Kode SOP</option>
                <option value="SOP-HSE-01" selected>HSE</option>
                <option value="SOP-HRD-01">HRD</option>
                <option value="SOP-OLD-01" disabled>Arsip lama</option>
            </select>
            <button id="search" type="submit">Cari</button>
        </form>`;
});

after(() => dom.window.close());

test('Basecoat selections update the original form and Alpine model once', async () => {
    const form = document.getElementById('filters');
    Alpine.initTree(form);
    enhanceDropdowns(Alpine);
    const native = document.getElementById('finder-sop');
    const trigger = document.getElementById('finder-sop-trigger');
    let changes = 0;
    native.addEventListener('change', () => changes++);
    assert.equal(trigger.textContent, 'HSE');
    assert.equal(document.querySelector('label').htmlFor, trigger.id);
    trigger.click();
    document.querySelector('[role="option"][data-value="SOP-HRD-01"]').click();
    await tick();
    assert.equal(native.value, 'SOP-HRD-01');
    assert.equal(new dom.window.FormData(form).get('sop'), 'SOP-HRD-01');
    assert.equal(Alpine.$data(form).sopCode, 'SOP-HRD-01');
    assert.equal(changes, 1);
    assert.equal(trigger.getAttribute('aria-expanded'), 'false');
    Alpine.$data(form).sopCode = '';
    await tick();
    assert.equal(native.value, '');
    assert.equal(trigger.textContent, 'Semua Kode SOP');
    Alpine.$data(form).sopCode = 'SOP-HSE-01';
    await tick();
    trigger.click();
    document.querySelector('[role="option"][data-value=""]').click();
    await tick();
    assert.equal(Alpine.$data(form).sopCode, '');
    assert.equal(trigger.textContent, 'Semua Kode SOP');
    Alpine.destroyTree(form);
});

test('keyboard selection skips disabled options; Escape, Tab and outside clicks close the picker', () => {
    enhanceDropdowns();
    const trigger = document.getElementById('finder-sop-trigger');
    press(trigger, 'ArrowDown');
    press(trigger, 'End');
    press(trigger, 'Enter');
    assert.equal(document.getElementById('finder-sop').value, 'SOP-HRD-01');
    assert.equal(document.activeElement, trigger);
    for (const key of ['Escape', 'Tab']) {
        trigger.click();
        assert.equal(trigger.getAttribute('aria-expanded'), 'true');
        press(trigger, key);
        assert.equal(trigger.getAttribute('aria-expanded'), 'false');
    }
    trigger.click();
    document.body.click();
    assert.equal(trigger.getAttribute('aria-expanded'), 'false');
});

test('pointer focus loss keeps options open until the selection click completes', () => {
    enhanceDropdowns();
    const trigger = document.getElementById('finder-sop-trigger');
    trigger.focus();
    trigger.click();
    const option = document.querySelector('[role="option"][data-value="SOP-HRD-01"]');
    option.dispatchEvent(new dom.window.MouseEvent('mousedown', { bubbles: true }));
    // Options are non-focusable divs: pressing one blurs the trigger before
    // mouseup/click. The list must remain visible for the browser to hit it.
    trigger.blur();
    assert.equal(trigger.getAttribute('aria-expanded'), 'true');
    option.dispatchEvent(new dom.window.MouseEvent('mouseup', { bubbles: true }));
    option.click();
    assert.equal(document.getElementById('finder-sop').value, 'SOP-HRD-01');
    assert.equal(trigger.getAttribute('aria-expanded'), 'false');
});

test('reset, native change, disabled state and repeated setup remain synchronized', async () => {
    enhanceDropdowns();
    const native = document.getElementById('finder-sop');
    const trigger = document.getElementById('finder-sop-trigger');
    native.value = 'SOP-HRD-01';
    native.dispatchEvent(new Event('change', { bubbles: true }));
    assert.equal(trigger.textContent, 'HRD');
    native.form.reset();
    await tick();
    assert.equal(trigger.textContent, 'HSE');
    native.disabled = true;
    await tick();
    assert.equal(trigger.disabled, true);
    enhanceDropdowns();
    assert.equal(document.querySelectorAll('.archive-select').length, 1);
});

test('required fields retain native validation and focus the visible control', () => {
    const native = document.getElementById('finder-sop');
    native.required = true;
    native.value = '';
    enhanceDropdowns();
    assert.equal(native.checkValidity(), false);
    const trigger = document.getElementById('finder-sop-trigger');
    assert.equal(document.activeElement, trigger);
    assert.equal(trigger.getAttribute('aria-invalid'), 'true');
    document.querySelector('[role="option"][data-value="SOP-HRD-01"]').click();
    assert.equal(native.checkValidity(), true);
    assert.equal(trigger.hasAttribute('aria-invalid'), false);
});

test('mobile navigation retains its links and POST logout form with keyboard dismissal', () => {
    document.body.insertAdjacentHTML('beforeend', `<details data-basecoat-menu>
        <summary>Menu navigasi</summary><nav><div>
            <a href="/">Master List</a><a href="/uploads">Unggahan</a>
            <form action="/logout" method="POST"><input name="_token" value="test-token"><button type="submit">Keluar</button></form>
        </div></nav></details>`);
    enhanceDropdowns();
    assert.equal(document.querySelector('details'), null);
    const trigger = document.getElementById('navigation-trigger');
    press(trigger, 'ArrowDown');
    assert.equal(trigger.getAttribute('aria-expanded'), 'true');
    assert.equal(document.querySelector('[role="menuitem"].active').textContent, 'Master List');
    press(trigger, 'End');
    assert.equal(document.querySelector('[role="menuitem"].active').textContent, 'Keluar');
    press(trigger, 'Escape');
    assert.equal(trigger.getAttribute('aria-expanded'), 'false');
    const logout = document.querySelector('.archive-menu form');
    assert.equal(logout.method, 'post');
    assert.equal(new dom.window.FormData(logout).get('_token'), 'test-token');
});

test('project suggestions accept existing projects and free-text names', () => {
    const field = projectSuggestions(['Cikarang', 'Bekasi'], 'Cika');
    field.$refs = { project: { focus() {} } };
    assert.deepEqual(field.matches, ['Cikarang']);
    field.choose(field.matches[0]);
    assert.equal(field.query, 'Cikarang');
    assert.equal(field.open, false);
    field.query = 'Proyek baru';
    assert.deepEqual(field.matches, []);
    field.choose(undefined);
    assert.equal(field.query, 'Proyek baru');
});
