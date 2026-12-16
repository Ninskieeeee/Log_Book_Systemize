import { test } from 'node:test';
import assert from 'node:assert/strict';
import halfDay from '../../resources/js/halfDay.js';

test('reason counter handles punctuation, accents, contractions and both boundaries', () => {
    const state = halfDay('leave', '');
    for (const count of [0, 14, 15, 500, 501]) {
        state.reason = "Niño's-day, ...\n".repeat(count);
        assert.equal(state.words, count);
        assert.equal(state.validReason, count === 15 || count === 500);
    }
    state.resetHalf();
    assert.equal(state.words, 0);
    assert.equal(state.away, true);
});
