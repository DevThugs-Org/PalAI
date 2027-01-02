import test from 'node:test';
import assert from 'node:assert/strict';
import { passwordState } from '../../resources/js/auth/password.js';
test('passphrase policy counts characters and UTF-8 bytes separately', () => {
    assert.equal(passwordState('A'.repeat(14)).valid, false);
    assert.equal(passwordState('A'.repeat(15)).valid, true);
    assert.equal(passwordState('é'.repeat(36)).valid, true);
    assert.equal(passwordState('é'.repeat(36)+'a').valid, false);
});
