import { scenario } from './home/scenario';

const one = (selector, root = document) => root.querySelector(selector);
const all = (selector, root = document) => [...root.querySelectorAll(selector)];
const reduced = matchMedia('(prefers-reduced-motion: reduce)');
const menu = one('.menu');
const links = one('#links');
const narrow = matchMedia('(max-width: 1199px)');

function setMenu(open) {
    menu.hidden = !narrow.matches;
    links.hidden = narrow.matches && !open;
    menu.setAttribute('aria-expanded', String(open));
}
setMenu(false);
narrow.addEventListener('change', () => setMenu(false));
menu.onclick = () => {
    setMenu(links.hidden);
    if (!links.hidden) one('a', links).focus();
};
document.addEventListener('click', event => {
    if (!menu.contains(event.target) && !links.hidden) setMenu(false);
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !menu.hidden && !links.hidden) {
        setMenu(false);
        menu.focus();
    }
});
all('.language select').forEach(select => select.onchange = () => {
    try { sessionStorage.setItem('home-anchor', location.hash); } catch {}
    select.form.requestSubmit();
});
try {
    const anchor = sessionStorage.getItem('home-anchor');
    sessionStorage.removeItem('home-anchor');
    if (anchor && document.getElementById(anchor.slice(1))) location.hash = anchor;
} catch {}

const anchors = all('#links a').map(a => [a,document.getElementById(a.hash.slice(1))]);
function updateNav() {
    let active = anchors[0][0], nearest = -Infinity;
    for (const [a, section] of anchors) {
        const top = section.getBoundingClientRect().top;
        if (top <= 150 && top > nearest) { active = a; nearest = top; }
    }
    for (const [a] of anchors) {
        if (a === active) a.setAttribute('aria-current','location');
        else a.removeAttribute('aria-current');
    }
    one('header').classList.toggle('raised', scrollY > 20);
}
addEventListener('scroll', updateNav, {passive:true});
updateNav();

all('[data-screen]').forEach(item => item.ontoggle = () => {
    if (!item.open) return;
    const image = one('.frame img');
    const link = one('.frame a');
    const caption = one('summary',item).textContent.trim();
    image.src = '/images/home/screen-' + item.dataset.screen + '.webp';
    image.alt = caption;
    link.href = '#preview-' + item.dataset.screen;
    link.textContent = caption + ' ↗';
});
const roleButtons = all('#roles button');
function showRole(index) {
    roleButtons.forEach((button,i) => {
        button.setAttribute('aria-pressed', String(index === i));
        one('#role-'+i).hidden = index !== i;
    });
}
roleButtons.forEach((button,i) => button.onclick = () => showRole(i));
one('#roles .choices').hidden = false;
showRole(0);

let plot = 0, lower = 0;
function draw() {
    const results = scenario(plot,lower);
    all('[data-plot],[data-case]').forEach(button => {
        const value = button.hasAttribute('data-case') ? lower : plot;
        button.setAttribute('aria-pressed', String(Number(button.dataset.case ?? button.dataset.plot) === value));
    });
    all('[data-lot]').forEach((shape,i) => shape.classList.toggle('selected', i === plot));
    all('dd').forEach((field,i) => {
        field.textContent = i ? '₱' + (results[i]/100).toLocaleString('en-PH') : results[i].toLocaleString('en-PH')+' kg';
        if (i) field.parentNode.style.setProperty('--ratio',results[i]/8000000);
    });
}
all('#digital-twin .choices').forEach(row => row.hidden = false);
all('[data-plot],[data-lot]').forEach(el => el.onclick = () => {
    plot = Number(el.dataset.plot ?? el.dataset.lot);
    draw();
});
all('[data-case]').forEach(el => el.onclick = () => { lower = Number(el.dataset.case); draw(); });
draw();

function carousel(root) {
    const slides = all('[data-slide]',root);
    const controls = one('.controls',root);
    const play = one('[data-play]',root);
    const region = one('[aria-live]',root);
    let index = 0, timer, start;
    controls.hidden = false;
    const dots = all('[data-index]',root);
    function showAdjacent() {
        if (play || navigator.connection?.saveData) return;
        const image = one('img',slides[(index+1) % slides.length]);
        image.fetchPriority = 'low';
        image.loading = 'eager';
    }
    if (document.readyState === 'complete') showAdjacent();
    else addEventListener('load',showAdjacent,{once:true});
    function show(next) {
        index = (next + slides.length) % slides.length;
        slides.forEach((slide,i) => slide.hidden = i !== index);
        if (document.readyState === 'complete') showAdjacent();
        dots.forEach((button,i) => button.setAttribute('aria-pressed',String(i === index)));
    }
    function pause() {
        clearInterval(timer);
        timer = null;
        if (play) play.textContent = play.dataset.play;
        region.setAttribute('aria-live','polite');
    }
    controls.onclick = event => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button === play && !timer) {
            timer = setInterval(() => show(index+1),8000);
            play.textContent = play.dataset.pause;
            region.setAttribute('aria-live','off');
        } else {
            pause();
            if (button !== play) show(button.dataset.dir ? index + Number(button.dataset.dir) : Number(button.dataset.index));
        }
    };
    controls.onkeydown = event => {
        const keys = {ArrowLeft:index-1,ArrowRight:index+1,Home:0,End:slides.length-1};
        if (!Object.hasOwn(keys,event.key)) return;
        event.preventDefault();
        pause();
        show(keys[event.key]);
    };
    root.addEventListener('touchstart',e => { start = e.touches[0]; pause(); },{passive:true});
    root.addEventListener('touchend',e => {
        if (!start) return;
        const dx = e.changedTouches[0].clientX - start.clientX;
        if (Math.abs(dx) > Math.max(48,Math.abs(e.changedTouches[0].clientY-start.clientY)*1.5)) show(index-Math.sign(dx));
        start = null;
    });
    root.onmouseenter = pause;
    root.onfocusin = pause;
    document.addEventListener('visibilitychange',pause);
    addEventListener('pagehide',pause);
    reduced.addEventListener('change',pause);
    if ('IntersectionObserver' in window) new IntersectionObserver(([entry]) => {
        if (!entry.isIntersecting) pause();
    }).observe(root);
    function deepLink() {
        const target = slides.findIndex(s => s.id && '#'+s.id === location.hash);
        if (target < 0) return;
        pause();
        show(target);
        slides[target].focus({preventScroll:true});
        root.scrollIntoView();
    }
    show(0);
    if (play) {
        addEventListener('hashchange',deepLink);
        all('a[href^="#preview-"]').forEach(a => a.onclick = () => {
            if (a.hash === location.hash) deepLink();
        });
        deepLink();
    }
}
all('.carousel').forEach(carousel);
if ('IntersectionObserver' in window && !reduced.matches) {
    const reveal = new IntersectionObserver(entries => entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('reveal');
        reveal.unobserve(entry.target);
    }));
    all('section h2').forEach(el => reveal.observe(el));
}
