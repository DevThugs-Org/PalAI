import test from 'node:test';
import assert from 'node:assert/strict';
import {loadEntries, saveEntries} from '../../resources/js/journal/storage.js';

const key = 'palai.journal.v1';
const entry = {field: 'North', stage: 'Heading', note: 'Yellow leaves', time: 1700000000000};

test('empty storage and legacy journal round trip', () => {
    const data = new Map();
    const storage = {getItem: k => data.get(k) ?? null, setItem: (k,v) => data.set(k,v)};
    assert.deepEqual(loadEntries(storage), []);
    data.set(key, JSON.stringify([entry]));
    assert.deepEqual(loadEntries(storage), [entry]);
    const updated = [{...entry, time: entry.time + 1, note: 'New growth'}, entry];
    saveEntries(storage, updated);
    assert.deepEqual(loadEntries(storage), updated);
    assert.deepEqual(JSON.parse(data.get(key)), updated);
});

test('rejects unreadable journals and invalid records', () => {
    for (const value of ['{', '{}', 'null', '[null]', '[{}]', JSON.stringify([{...entry, note: {}}])]) {
        assert.throws(() => loadEntries({getItem: () => value}));
    }
});

test('reports failed writes', () => {
    assert.throws(() => saveEntries({setItem() { throw Error('quota'); }}, [entry]), /quota/);
});
