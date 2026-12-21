const key = 'palai.journal.v1';

function isEntry(entry) {
    return entry && Number.isFinite(entry.time)
        && ['field', 'stage', 'note'].every(name =>
            typeof entry[name] === 'string' && entry[name].trim().length > 0);
}

export function loadEntries(storage) {
    const raw = storage.getItem(key);
    if (raw === null) return [];

    const entries = JSON.parse(raw);
    if (!Array.isArray(entries) || !entries.every(isEntry)) {
        throw new Error('Invalid journal data');
    }
    return entries;
}

export function saveEntries(storage, entries) {
    storage.setItem(key, JSON.stringify(entries));
}
