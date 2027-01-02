import test from 'node:test';
import assert from 'node:assert/strict';
import { scenario } from '../../resources/js/home/scenario.js';

test('harvest in kg and gross, costs and balance in centavos', () => {
    assert.deepEqual(scenario(0, 0), [4000, 8000000, 4500000, 3500000]);
    assert.deepEqual(scenario(0, 1), [3600, 7200000, 4500000, 2700000]);
    assert.deepEqual(scenario(1, 0), [1800, 3600000, 2300000, 1300000]);
    assert.deepEqual(scenario(1, 1), [1620, 3240000, 2300000, 940000]);
});
