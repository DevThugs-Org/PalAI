import test from 'node:test';
import assert from 'node:assert/strict';
import {requestBrief} from '../../resources/js/briefs/requestBrief.js';

test('posts only the selected note with CSRF protection', async () => {
    const result = await requestBrief('Dry soil', 'token', async (url, options) => {
        assert.equal(url, '/brief');
        assert.equal(options.method, 'POST');
        assert.equal(options.headers['X-CSRF-TOKEN'], 'token');
        assert.deepEqual(JSON.parse(options.body), {note: 'Dry soil'});
        return Response.json({brief: 'Check moisture'});
    });
    assert.equal(result, 'Check moisture');
});

test('rejects an unavailable provider', async () => {
    await assert.rejects(requestBrief('Dry soil', 'token', async () => new Response(null, {status: 503})));
});
