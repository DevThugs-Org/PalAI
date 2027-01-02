import assert from 'node:assert/strict';
import test from 'node:test';
import { groupPoints, samePlace } from '../../resources/js/admin/map.js';

const at = (lng, lat) => ({ lng, lat });
const project = scale => point => ({ x: point.lng * scale, y: point.lat * scale });

test('overlapping pins are grouped and no association is lost', () => {
    const points = [at(1, 1), at(1, 1), at(1.1, 1), at(5, 5)];
    assert.deepEqual(groupPoints(points, project(10)).map(group => group.length), [3, 1]);
    assert.deepEqual(groupPoints(points, project(1000)).map(group => group.length), [2, 1, 1]);
});

test('only identical positions count as the same place', () => {
    assert.equal(samePlace([at(1, 1), at(1, 1)]), true);
    assert.equal(samePlace([at(1, 1), at(1.1, 1)]), false);
});
