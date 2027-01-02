import { passwordState } from './auth/password';

const find = s => document.querySelector(s);
find('.language select').onchange = e => e.target.form.requestSubmit();
find('[role=alert]')?.focus();

for (const toggle of document.querySelectorAll('[data-show]')) {
    const input = document.getElementById(toggle.getAttribute('aria-controls'));
    const hint = input.closest('.field').querySelector('.caps');
    toggle.hidden = false;
    const reveal = show => {
        input.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed',String(show));
        toggle.setAttribute('aria-label',show ? toggle.dataset.hide : toggle.dataset.show);
    };
    toggle.onclick = () => reveal(input.type === 'password');
    input.onkeyup = e => hint.hidden = !e.getModifierState?.('CapsLock');
    input.onblur = () => hint.hidden = true;
    addEventListener('pageshow',() => reveal(false));
}

const password = find('#password');
const confirm = find('#password_confirmation');
if (confirm) {
    const meter = find('meter');
    const lengthHint = find('[data-valid]');
    const match = find('[data-match]');
    function update() {
        const { length,valid } = passwordState(password.value);
        const same = password.value === confirm.value;
        meter.hidden = !length;
        meter.value = valid ? length : Math.min(14,length);
        lengthHint.textContent = valid ? lengthHint.dataset[length >= 20 ? 'long':'valid'] : '';
        password.setCustomValidity(length && !valid ? meter.getAttribute('aria-label') : '');
        match.textContent = confirm.value ? match.dataset[same ? 'match':'mismatch'] : '';
        match.classList.toggle('error',!same);
        confirm.setCustomValidity(same ? '' : match.dataset.mismatch);
    }
    confirm.oninput = password.oninput = update;
    addEventListener('pageshow',update);
}
const submit = find('button.submit');
if (submit) {
    const label = submit.innerHTML;
    const until = Number(submit.dataset.until || 0);
    function restore(){
        const seconds = Math.ceil(until - Date.now()/1000);
        submit.disabled = seconds > 0;
        submit.removeAttribute('aria-busy');
        submit.innerHTML = label;
        if(seconds > 0){
            submit.append(' ('+seconds+')');
            setTimeout(restore,1000);
        }
    }
    addEventListener('pageshow', restore);
    submit.form.onsubmit = e => {
        if(submit.disabled) return e.preventDefault();
        submit.disabled = true;
        submit.setAttribute('aria-busy','true');
        submit.textContent = submit.dataset.busy;
    };
}
const desktop = matchMedia('(min-width:1024px)');
function mount() {
    if (desktop.matches && find('.toolbar')) import('./auth/carousel');
}
mount();
desktop.addEventListener('change',mount);
