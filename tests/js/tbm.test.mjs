import test from 'node:test';
import assert from 'node:assert/strict';
import { tbmForm } from '../../resources/js/tbm.js';

test('manpower subtotals and total follow the rows, and lists start with one blank entry', () => {
    const form = tbmForm({ groups: [{ name: 'A', rows: [{ jabatan: 'Helper', jumlah: 5 }, { jabatan: 'Welder', jumlah: 2 }] }] });
    assert.equal(form.materi.length, 1);
    assert.equal(form.subtotal(form.groups[0]), 7);
    form.addGroup();
    form.groups[1].rows[0].jumlah = '4';
    assert.equal(form.total, 11);
    form.removeRow(form.groups[0], 0);
    assert.equal(form.total, 6);
    form.removeGroup(1);
    assert.equal(form.total, 2);

    const empty = tbmForm();
    assert.equal(empty.groups.length, 1);
    assert.equal(empty.groups[0].rows.length, 1);
});

test('only JPG and PNG up to 50 MB are queued', () => {
    const form = tbmForm();
    try {
        form.addPhotos([new File(['x'], 'depan.JPG'), new File(['x'], 'a.webp'), new File([new Uint8Array(50 * 1024 * 1024 + 1)], 'big.png')]);
        assert.deepEqual(form.photos.map((p) => p.name), ['depan.JPG']);
        assert.match(form.notice, /JPG atau PNG/);
    } finally {
        form.destroy();
    }
});

test('the report is created once; a retry after a failed photo updates it, then resends the photo', async () => {
    const calls = [];
    const methods = [];
    let photoAttempts = 0;
    globalThis.window = {};
    globalThis.FormData = class { append() {} set(name, value) { methods.push(value); } };
    globalThis.fetch = async (url) => {
        calls.push(url);
        if (url === '/tbm' || url === '/tbm/1') return { ok: true, status: 201, json: async () => ({ update_url: '/tbm/1', photos_url: '/tbm/1/photos', redirect: '/tbm/1' }) };
        photoAttempts++;
        return photoAttempts === 1
            ? { ok: false, status: 422, json: async () => ({ errors: { file: ['Foto harus berupa JPG atau PNG.'] } }) }
            : { ok: true, status: 201, json: async () => ({}) };
    };
    const element = { action: '/tbm', querySelector: () => ({ value: 'token' }), scrollIntoView() {} };
    const form = tbmForm();
    try {
        form.addPhotos([new File(['x'], 'a.jpg')]);
        await form.submit(element);
        assert.deepEqual(calls, [], 'a photo without kategori stops the save');
        assert.match(form.errors[0], /kategori/);

        form.photos[0].kategori = 'Absensi';
        await form.submit(element);
        assert.deepEqual(calls, ['/tbm', '/tbm/1/photos']);
        assert.equal(form.photos[0].status, 'error');
        assert.equal(window.location, undefined);

        await form.submit(element);
        assert.deepEqual(calls, ['/tbm', '/tbm/1/photos', '/tbm/1', '/tbm/1/photos']);
        assert.deepEqual(methods, ['PUT']);
        assert.equal(window.location, '/tbm/1');
        assert.equal(form.busy, false);
    } finally {
        form.destroy();
    }
});
