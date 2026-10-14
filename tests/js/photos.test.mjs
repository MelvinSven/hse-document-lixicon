import test from 'node:test';
import assert from 'node:assert/strict';
import { photoForm, photoViewer } from '../../resources/js/photos.js';

test('single image form previews one valid image and clears invalid selections', () => {
    const form = photoForm();
    form.$refs = { file: { value: 'selected' } };
    try {
        form.select([new File(['image'], 'one.jpg')]);
        assert.match(form.preview, /^blob:/);
        assert.equal(form.error, '');
        form.select([new File(['one'], 'one.jpg'), new File(['two'], 'two.png')]);
        assert.equal(form.preview, '');
        assert.equal(form.$refs.file.value, '');
        assert.match(form.error, /satu foto/);
        form.select([new File(['image'], 'animated.gif')]);
        assert.equal(form.preview, '');
        form.select([new File([new Uint8Array(10 * 1024 * 1024 + 1)], 'large.png')]);
        assert.match(form.error, /10 MB/);
        form.select([new File(['image'], 'valid.webp')]);
        assert.match(form.preview, /^blob:/);
        assert.equal(form.error, '');
        form.select([]);
        assert.equal(form.preview, '');
    } finally {
        form.destroy();
    }
});

test('enlarged viewer opens the first photo, respects navigation boundaries and restores focus', () => {
    let focused = false;
    let open = false;
    const viewer = photoViewer([{ title: 'one.jpg' }, { title: 'two.jpg' }]);
    viewer.$refs = { dialog: { showModal: () => { open = true; }, close: () => { open = false; } } };
    viewer.open(0, { currentTarget: { focus: () => { focused = true; } } });
    assert.equal(viewer.opened, true);
    assert.equal(open, true);
    assert.equal(viewer.current.title, 'one.jpg');
    viewer.previous();
    assert.equal(viewer.index, 0);
    viewer.next();
    viewer.next();
    assert.equal(viewer.current.title, 'two.jpg');
    viewer.close();
    assert.equal(open, false);
    assert.equal(viewer.opened, false);
    assert.equal(focused, true);
});
