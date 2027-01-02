import test from 'node:test';
import assert from 'node:assert/strict';
import { centavos } from '../../resources/js/admin/amount.js';

test('peso text becomes whole centavos', () => {
    assert.equal(centavos('1'), 100n);
    assert.equal(centavos(' 1.5 '), 150n);
    assert.equal(centavos('1.05'), 105n);
    assert.equal(centavos('0'), 0n);
    assert.equal(centavos('9999999999999.99'), 999999999999999n);
});

test('invalid peso text is not compared', () => {
    for (const value of ['', '1.505', '-1', 'abc', '1,000', '.5', '10000000000000']) {
        assert.equal(centavos(value), null, value);
    }
});
