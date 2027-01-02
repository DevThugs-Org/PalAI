import './protected-history';
import { centavos } from './admin/amount.js';

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

/* Navigation drawer */
const sidebar = $('#sidebar');
const toggle = $('#menu');
const page = $('#page');
const skip = $('.skip');
const backdrop = $('[data-backdrop]');
const mobile = matchMedia('(max-width: 1023px)');

const fold = $('.sidebar-toggle', sidebar);
const preference = 'palai.admin.sidebarCollapsed';

function setCollapsed(collapsed) {
    document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
    fold.setAttribute('aria-expanded', String(!collapsed));
    fold.setAttribute('aria-label', collapsed ? fold.dataset.expand : fold.dataset.collapse);
}

let collapsed = false;
try { collapsed = localStorage.getItem(preference) === 'true'; } catch { /* Storage disabled */ }
setCollapsed(collapsed);
fold.addEventListener('click', () => {
    collapsed = !collapsed;
    setCollapsed(collapsed);
    hideTip();
    try { localStorage.setItem(preference, String(collapsed)); } catch { /* Session only */ }
});

/* Labels for the collapsed sidebar, on hover and keyboard focus */
const tip = $('.nav-tip');
let tipTimer;
function showTip(item) {
    clearTimeout(tipTimer);
    if (!collapsed || mobile.matches) return;
    const box = item.getBoundingClientRect();
    tip.textContent = item.dataset.tip;
    tip.style.left = `${box.right + 12}px`;
    tip.style.top = `${box.top + box.height / 2}px`;
    tip.hidden = false;
}
function hideTip() {
    clearTimeout(tipTimer);
    tip.hidden = true;
}
const hideTipSoon = () => { tipTimer = setTimeout(hideTip, 80); };
$$('[data-tip]', sidebar).forEach(item => {
    item.addEventListener('pointerenter', event => { if (event.pointerType !== 'touch') showTip(item); });
    item.addEventListener('pointerleave', hideTipSoon);
    item.addEventListener('focus', () => { if (item.matches(':focus-visible')) showTip(item); });
    item.addEventListener('blur', hideTip);
});
tip.addEventListener('pointerenter', () => clearTimeout(tipTimer));
tip.addEventListener('pointerleave', hideTipSoon);
$('nav', sidebar).addEventListener('scroll', hideTip);
mobile.addEventListener('change', hideTip);

function setDrawer(open, returnFocus = false) {
    sidebar.classList.toggle('open', open);
    backdrop.hidden = !open;
    page.inert = open;
    skip.inert = open;
    document.body.classList.toggle('locked', open);
    toggle.setAttribute('aria-expanded', String(open));
    if (open) ($('[aria-current]', sidebar) ?? $('a, button', sidebar)).focus();
    else if (returnFocus) toggle.focus();
}
const drawerOpen = () => sidebar.classList.contains('open');
toggle.addEventListener('click', () => setDrawer(true));
backdrop.addEventListener('click', () => setDrawer(false, true));
$('[data-drawer-close]').addEventListener('click', () => setDrawer(false, true));
sidebar.addEventListener('click', event => {
    if (event.target.closest('a') && drawerOpen()) setDrawer(false);
});
mobile.addEventListener('change', () => {
    const focused = document.activeElement;
    const inside = sidebar.contains(focused);
    setDrawer(false);
    if (mobile.matches && inside) toggle.focus();
    if (!mobile.matches && (focused === toggle || focused.matches?.('[data-drawer-close]'))) {
        ($('[aria-current]', sidebar) ?? $('a', sidebar)).focus();
    }
});

/* The top bar repeats the page title only after the heading scrolls away */
const heading = $('main h1');
if (heading) {
    new IntersectionObserver(([entry]) => $('.topbar').classList.toggle('titled', !entry.isIntersecting), { rootMargin: '-68px 0px 0px' }).observe(heading);
}

/* Account menu */
const account = $('.account');
document.addEventListener('click', event => {
    if (account.open && !account.contains(event.target)) account.open = false;
});
document.addEventListener('keydown', event => {
    if (dialog.open) return;
    if (event.key === 'Escape') {
        hideTip();
        if (drawerOpen()) setDrawer(false, true);
        else if (account.open) {
            account.open = false;
            $('summary', account).focus();
        }
    }
    if (event.key === 'Tab' && drawerOpen()) {
        const items = $$('a, button', sidebar).filter(item => item.getClientRects().length);
        const edge = event.shiftKey ? items[0] : items.at(-1);
        if (document.activeElement === edge) {
            event.preventDefault();
            (event.shiftKey ? items.at(-1) : items[0]).focus();
        }
    }
});

/* Unsaved changes. data-saved holds the stored value when the typed value differs. */
const tracked = $$('form[data-track]');
const text = value => value.replace(/\r\n?/g, '\n');
function changed(field) {
    if (!field.name || ['hidden', 'submit', 'button'].includes(field.type) || field.tagName === 'BUTTON') return false;
    if (field.type === 'file') return field.files.length > 0;
    if (field.type === 'checkbox') return field.checked !== (field.dataset.saved === undefined ? field.defaultChecked : field.dataset.saved === '1');
    if (field.type === 'password') return field.value !== '';
    const initial = field.tagName === 'SELECT'
        ? ([...field.options].find(option => option.defaultSelected) ?? field.options[0])?.value ?? ''
        : field.defaultValue;
    return text(field.value) !== text(field.dataset.saved ?? initial);
}
const dirty = form => [...form.elements].some(changed);
const refreshDirty = () => {
    const any = tracked.some(dirty);
    $$('[data-unsaved]').forEach(item => { item.hidden = !any; });
};
document.addEventListener('input', refreshDirty);
document.addEventListener('change', refreshDirty);

/* Confirmation and double-submit guard */
const dialog = $('#confirm');
const accept = $('[data-accept]', dialog);
const live = $('#live');
const sending = new Set();
let pending = null;
let confirmed = null;
let leaving = false;

function release() {
    sending.clear();
    pending = confirmed = null;
    leaving = false;
    $$('[aria-busy]').forEach(button => button.removeAttribute('aria-busy'));
    live.textContent = '';
}
function question(button) {
    if (!button) return '';
    const discards = button.hasAttribute('data-discards') && tracked.some(dirty);
    return [button.dataset.confirm, discards ? button.dataset.discards : ''].filter(Boolean).join('\n');
}
document.addEventListener('submit', event => {
    const form = event.target;
    const button = event.submitter;
    if (event.defaultPrevented || form.getAttribute('method')?.toLowerCase() !== 'post') return;
    if (sending.has(form) || pending) {
        event.preventDefault();
        return;
    }
    const message = question(button);
    if (message && confirmed !== button) {
        event.preventDefault();
        pending = button;
        const label = button.textContent.trim();
        $('h2', dialog).textContent = `${label}?`;
        $('p', dialog).textContent = message;
        accept.textContent = label;
        accept.classList.toggle('glass--danger', button.classList.contains('glass--danger'));
        accept.classList.toggle('glass--primary', !button.classList.contains('glass--danger'));
        dialog.showModal();
        return;
    }
    sending.add(form);
    leaving = form.hasAttribute('data-track') || Boolean(button?.hasAttribute('data-discards'));
    button?.setAttribute('aria-busy', 'true');
    live.textContent = live.dataset.message;
});
dialog.addEventListener('close', () => {
    const button = pending;
    pending = null;
    button?.focus();
});
accept.addEventListener('click', () => {
    const button = pending;
    dialog.close();
    pending = null;
    confirmed = button;
    try {
        button.form.requestSubmit(button);
    } finally {
        confirmed = null;
    }
});
addEventListener('beforeunload', event => {
    if (leaving || !tracked.some(dirty)) return;
    event.preventDefault();
    setTimeout(release, 300);
});
addEventListener('pageshow', () => {
    release();
    refreshDirty();
});

/* Amount above the claim */
const claim = $('[data-claim-centavos]');
if (claim) {
    const box = $('[data-over-claim]');
    const check = $('input', box);
    const limit = BigInt(claim.dataset.claimCentavos);
    const update = () => {
        const amount = centavos(claim.value);
        const over = amount !== null && amount > limit;
        box.hidden = !over;
        if (!over) check.checked = false;
    };
    if (!box.hasAttribute('data-keep')) update();
    claim.addEventListener('input', update);
}

/* Filters changed but not applied */
const exportForm = $('form[data-export-filters]');
if (exportForm) {
    const values = () => new URLSearchParams(new FormData(exportForm)).toString();
    const applied = values();
    const update = () => $$('[data-stale]').forEach(item => { item.hidden = values() === applied; });
    exportForm.addEventListener('input', update);
    addEventListener('pageshow', update);
}
$$('[data-print]').forEach(button => button.addEventListener('click', () => print()));

const tab = $('.tabs [aria-current]');
if (tab) tab.parentElement.scrollLeft = tab.offsetLeft - 16;

if ($('#map-data')) import('./admin/map.js').then(({ startMaps }) => startMaps());

$('#errors')?.focus();
