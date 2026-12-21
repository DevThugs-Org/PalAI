import React, {useState} from 'react';
import Brief from '../briefs/Brief.jsx';
import {loadEntries, saveEntries} from './storage.js';

export default function Journal({enabled}) {
    const [entries, setEntries] = useState(() => {
        try {
            return loadEntries(localStorage);
        } catch {
            return null;
        }
    });
    const unreadable = entries === null;
    const observations = entries ?? [];
    const [error, setError] = useState('');
    function save(event) {
        event.preventDefault();
        if (unreadable) return;
        const form = event.currentTarget;
        const {field, note, stage} = Object.fromEntries(new FormData(form));
        if (!field.trim() || !note.trim()) return setError('Enter a field and observation.');
        try {
            const entry = {field: field.trim(), note: note.trim(), stage, time: Date.now()};
            const next = [entry, ...loadEntries(localStorage)];
            saveEntries(localStorage, next);
            setEntries(next);
            form.reset();
            setError('');
        } catch {
            setError('Unable to save. Check browser storage.');
        }
    }
    return <>
        <header><strong>🌾 PalAI</strong><span>Rice farming</span></header>
        <main>
            <section className="banner">
                <small>FIELD JOURNAL</small>
                <h1>Rice field overview</h1>
                {new Set(observations.map(entry => entry.field)).size} fields · {observations.length} observations
            </section>
            <div className="columns">
                <form onSubmit={save}>
                    <h2>New observation</h2>
                    <label>Field name<input name="field" required maxLength="80" placeholder="North paddy"/></label>
                    <label>Growth stage<select name="stage">
                        {['Seedling','Tillering','Panicle initiation','Heading','Flowering','Grain filling','Maturity'].map(stage => <option key={stage}>{stage}</option>)}
                    </select></label>
                    <label>Field notes<textarea required name="note" maxLength="1000" rows="5" placeholder="What did you notice about leaves, water or pests?"/></label>
                    <button disabled={unreadable}>Save observation</button>
                    <p role="alert">{unreadable
                        ? 'Cannot read your journal. Saving is disabled to protect existing notes. Check browser storage and reload.'
                        : error}</p>
                    <aside>Saved only in this browser.</aside>
                </form>
                <section>
                    <h2>Recent observations</h2>
                    {!enabled && <aside>AI briefs are off. Configure OPENAI_API_KEY on the server to enable them.</aside>}
                    {!unreadable && !observations.length && <article>Your first field note will appear here.</article>}
                    {observations.map(({field,stage,note,time}) => <article key={time}>
                        <small>{new Date(time).toLocaleString()}</small>
                        <h3>{field} · {stage}</h3>
                        <p>{note}</p>
                        {enabled && <Brief note={note}/>}
                    </article>)}
                </section>
            </div>
        </main>
    </>;
}
