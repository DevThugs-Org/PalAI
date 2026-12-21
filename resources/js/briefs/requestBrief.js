export async function requestBrief(note, csrfToken, fetchImpl = fetch) {
    const response = await fetchImpl('/brief', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({note}),
    });
    if (!response.ok) throw new Error('Brief request failed');
    return (await response.json()).brief;
}
