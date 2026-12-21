import React, {useState} from 'react';
import {requestBrief} from './requestBrief.js';

export default function Brief({note}) {
    const [busy, setBusy] = useState(false);
    const [result, setResult] = useState('');
    async function generate() {
        setBusy(true);
        try {
            const token = document.querySelector('meta[name="csrf-token"]').content;
            setResult(await requestBrief(note, token));
        } catch {
            setResult('Could not generate a brief. Refresh or try again later.');
        } finally {
            setBusy(false);
        }
    }
    return <>
        <button disabled={busy} onClick={generate}>{busy ? 'Preparing…' : 'Send note to OpenAI for a brief'}</button>
        <p role="status">{result}</p>
    </>;
}
