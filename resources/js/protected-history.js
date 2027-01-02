// A browser back/forward-cache restore must recheck the server session.
if (document.querySelector('form[action$="/logout"]')) {
    addEventListener('pageshow', event => {
        if (event.persisted) location.reload();
    });
}
