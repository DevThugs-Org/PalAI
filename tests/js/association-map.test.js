import test from 'node:test';
import assert from 'node:assert/strict';
import { EventEmitter } from 'node:events';
import { setTimeout as wait } from 'node:timers/promises';
import { createTileLoader } from '../../resources/js/association-map-tiles.js';

const fixture = () => {
    const tiles = new EventEmitter();
    const map = { hasLayer: () => true };
    tiles.addTo = () => tiles;
    return { tiles, map, layer: { url: 'https://tiles.example.test/{z}/{x}/{y}', maxZoom: 19, tileSize: 256 } };
};

test('late tile events and timeout cannot activate fallback for an obsolete layer', async () => {
    const { tiles, map, layer } = fixture();
    let active = true;
    const calls = [];
    await createTileLoader(() => tiles, 15)(map, layer, {
        active: () => active, failed: () => calls.push('failed'), ready: () => calls.push('ready'),
        busy: () => calls.push('busy'), partial: () => calls.push('partial'),
    });
    active = false;
    for (const event of ['loading', 'tileerror', 'tileload', 'load']) tiles.emit(event);
    await wait(30);
    assert.deepEqual(calls, []);
    tiles.emit('remove');
});

test('current layer with no successful tiles invokes fallback', async () => {
    const { tiles, map, layer } = fixture();
    const failures = [];
    await createTileLoader(() => tiles, 15)(map, layer, { active: () => true, failed: (refused) => failures.push(refused) });
    tiles.emit('tileerror');
    tiles.emit('load');
    await wait(30);
    assert.deepEqual(failures, [false]);
    tiles.emit('remove');
});

test('removing a layer cancels its pending failure timer', async () => {
    const { tiles, map, layer } = fixture();
    const failures = [];
    await createTileLoader(() => tiles, 15)(map, layer, { active: () => true, failed: () => failures.push(true) });
    tiles.emit('remove');
    await wait(30);
    assert.deepEqual(failures, []);
});
