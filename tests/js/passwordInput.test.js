import { test } from 'node:test';
import assert from 'node:assert/strict';
import passwordInput from '../../resources/js/passwordInput.js';

test('a short press stays masked, a hold reveals until release or pointer exit', () => {
    let pending;
    globalThis.window = {
        setTimeout(fn, delay) { assert.equal(delay, 300); pending = fn; return 1; },
        clearTimeout() { pending = undefined; },
    };
    const input = passwordInput();
    input.hold();
    assert.equal(input.visible, false);
    input.hide();
    assert.equal(pending, undefined);
    input.hold();
    pending();
    assert.equal(input.visible, true);
    input.move({ currentTarget: { getBoundingClientRect: () => ({ left: 0, right: 44 }) }, clientX: 45 });
    assert.equal(input.visible, false);
    input.hold();
    pending();
    input.hide();
    assert.equal(input.visible, false);
    delete globalThis.window;
});
