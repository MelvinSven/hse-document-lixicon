import test from 'node:test';
import assert from 'node:assert/strict';
import { photoUploader, photoViewer } from '../../resources/js/photos.js';

test('photo batch retries only failures and reuses the upload key after a lost response', async () => {
    const originals = { fetch: globalThis.fetch, window: globalThis.window, document: globalThis.document };
    const requests = [];
    const redirects = [];
    globalThis.document = { querySelector: () => ({ content: 'test-token' }) };
    globalThis.window = { location: { assign: (url) => redirects.push(url) } };
    globalThis.fetch = async (url, options) => {
        requests.push({ url, key: options.body.get('upload_key'), name: options.body.get('file').name });
        if (requests.length === 2) throw new Error('Network interrupted');
        return { ok: true, json: async () => ({ id: requests.length }) };
    };
    const uploader = photoUploader({ url: '/photo-albums/1/photos', returnUrl: '/photo-albums/1' });
    try {
        uploader.add([new File(['one'], 'one.jpg'), new File(['two'], 'two.png')]);
        await uploader.upload();
        assert.deepEqual(uploader.items.map((item) => item.status), ['success', 'error']);
        assert.equal(uploader.busy, false);
        assert.match(uploader.items[1].error, /Koneksi terputus/);
        assert.equal(redirects.length, 0);
        await uploader.upload();
        assert.deepEqual(requests.map((request) => request.name), ['one.jpg', 'two.png', 'two.png']);
        assert.equal(requests[1].key, requests[2].key);
        assert.deepEqual(redirects, ['/photo-albums/1']);
        assert.equal(uploader.pending, false);
    } finally {
        uploader.destroy();
        Object.assign(globalThis, originals);
    }
});

test('batch selection caps at 50 and refuses unsupported or oversized files', () => {
    const uploader = photoUploader({});
    try {
        uploader.add(Array.from({ length: 51 }, () => new File(['x'], 'photo.jpg')));
        assert.equal(uploader.items.length, 0);
        assert.match(uploader.message, /50/);
        uploader.add([new File(['x'], 'photo.gif'), new File([new Uint8Array(10 * 1024 * 1024 + 1)], 'large.png')]);
        assert.deepEqual(uploader.items.map((item) => item.status), ['invalid', 'invalid']);
        assert.equal(uploader.pending, false);
        uploader.remove(uploader.items[0].key);
        assert.equal(uploader.items.length, 1);
    } finally {
        uploader.destroy();
    }
});

test('an expired session returning HTML is a failure and can be retried', async () => {
    const originals = { fetch: globalThis.fetch, document: globalThis.document };
    globalThis.document = { querySelector: () => ({ content: 'test-token' }) };
    globalThis.fetch = async () => ({ ok: true, redirected: true, json: async () => { throw new Error('HTML'); } });
    const uploader = photoUploader({ url: '/photos' });
    try {
        uploader.add([new File(['x'], 'one.jpg')]);
        await uploader.upload();
        assert.equal(uploader.items[0].status, 'error');
        assert.match(uploader.items[0].error, /Sesi berakhir/);
        assert.equal(uploader.busy, false);
    } finally {
        uploader.destroy();
        Object.assign(globalThis, originals);
    }
});

test('enlarged viewer opens the first photo, respects navigation boundaries and restores focus', () => {
    let focused = false;
    let open = false;
    const viewer = photoViewer([{ name: 'one.jpg' }, { name: 'two.jpg' }]);
    viewer.$refs = { dialog: { showModal: () => { open = true; }, close: () => { open = false; } } };
    viewer.open(0, { currentTarget: { focus: () => { focused = true; } } });
    assert.equal(viewer.opened, true);
    assert.equal(open, true);
    assert.equal(viewer.current.name, 'one.jpg');
    viewer.previous();
    assert.equal(viewer.index, 0);
    viewer.next();
    viewer.next();
    assert.equal(viewer.current.name, 'two.jpg');
    viewer.close();
    assert.equal(open, false);
    assert.equal(viewer.opened, false);
    assert.equal(focused, true);
});
