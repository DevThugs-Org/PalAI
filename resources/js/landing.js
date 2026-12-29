const nav = document.querySelector('[data-nav]');
const menuToggle = document.querySelector('[data-menu-toggle]');
const mobileMenu = document.querySelector('[data-mobile-menu]');
const menuLabel = document.querySelector('[data-menu-label]');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function setMenu(open) {
    if (!menuToggle || !mobileMenu) {
        return;
    }

    mobileMenu.dataset.open = open ? 'true' : 'false';
    menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    const label = open ? menuToggle.dataset.labelClose : menuToggle.dataset.labelOpen;
    menuToggle.setAttribute('aria-label', label);
    if (menuLabel) {
        menuLabel.textContent = label;
    }
    menuToggle.querySelector('[data-menu-icon="open"]')?.classList.toggle('hidden', open);
    menuToggle.querySelector('[data-menu-icon="close"]')?.classList.toggle('hidden', !open);
    document.documentElement.classList.toggle('menu-open', open);
}

function closeDropdowns(except = null) {
    document.querySelectorAll('[data-dropdown][open]').forEach((dropdown) => {
        if (dropdown !== except) {
            dropdown.removeAttribute('open');
        }
    });
}

function setScrolled() {
    nav?.setAttribute('data-scrolled', window.scrollY > 8 ? 'true' : 'false');
}

let scrollTick = 0;
function onScrollFrame() {
    if (scrollTick) {
        return;
    }
    scrollTick = window.requestAnimationFrame(() => {
        scrollTick = 0;
        setScrolled();
        updateActiveNav();
    });
}

setScrolled();
window.addEventListener('scroll', onScrollFrame, { passive: true });

menuToggle?.addEventListener('click', () => {
    setMenu(mobileMenu?.dataset.open !== 'true');
});

mobileMenu?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => setMenu(false));
});

document.addEventListener('click', (event) => {
    const dropdown = event.target.closest('[data-dropdown]');
    closeDropdowns(dropdown);
    if (mobileMenu?.dataset.open === 'true' && !event.target.closest('[data-nav]')) {
        setMenu(false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        setMenu(false);
        closeDropdowns();
    }
});

function hydratePicture(picture) {
    picture.querySelectorAll('source[data-srcset]').forEach((source) => {
        source.srcset = source.dataset.srcset;
        source.removeAttribute('data-srcset');
    });
    const image = picture.querySelector('img[data-src]');
    if (!image) {
        return;
    }
    if (image.dataset.srcset) {
        image.srcset = image.dataset.srcset;
        image.removeAttribute('data-srcset');
    }
    image.src = image.dataset.src;
    image.removeAttribute('data-src');
}

const deferredPictures = document.querySelectorAll('picture[data-defer-image]');
if (!('IntersectionObserver' in window)) {
    deferredPictures.forEach(hydratePicture);
} else {
    const imageObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                hydratePicture(entry.target);
                imageObserver.unobserve(entry.target);
            }
        });
    }, { rootMargin: '240px 0px' });
    deferredPictures.forEach((picture) => imageObserver.observe(picture));
}

const revealItems = document.querySelectorAll('[data-reveal]');
if (reduceMotion || !('IntersectionObserver' in window)) {
    revealItems.forEach((item) => item.classList.add('is-visible'));
} else {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -2% 0px' });

    revealItems.forEach((item) => observer.observe(item));
}

const tabList = document.querySelector('[data-showcase-tabs]');
if (tabList) {
    const tabs = [...tabList.querySelectorAll('[data-showcase-tab]')];
    const panels = [...document.querySelectorAll('[data-showcase-panel]')];
    const previews = [...document.querySelectorAll('[data-showcase-preview]')];

    function activate(id, options = {}) {
        tabs.forEach((tab) => {
            const selected = tab.dataset.showcaseTab === id;
            tab.setAttribute('aria-selected', selected ? 'true' : 'false');
            tab.tabIndex = selected ? 0 : -1;
            if (selected && options.reveal && tabList.scrollWidth > tabList.clientWidth) {
                const left = tab.offsetLeft - ((tabList.clientWidth - tab.offsetWidth) / 2);
                tabList.scrollTo({ left: Math.max(0, left), behavior: reduceMotion ? 'auto' : 'smooth' });
            }
        });
        panels.forEach((panel) => panel.classList.toggle('is-active', panel.dataset.showcasePanel === id));
        previews.forEach((preview) => {
            const selected = preview.dataset.showcasePreview === id;
            preview.classList.toggle('is-active', selected);
            if (selected && options.reveal) {
                preview.querySelectorAll('picture[data-defer-image]').forEach(hydratePicture);
            }
        });
    }

    activate(tabs.find((tab) => tab.getAttribute('aria-selected') === 'true')?.dataset.showcaseTab ?? tabs[0].dataset.showcaseTab);

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activate(tab.dataset.showcaseTab, { reveal: true }));
        tab.addEventListener('keydown', (event) => {
            const last = tabs.length - 1;
            let next = index;
            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                next = index === last ? 0 : index + 1;
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                next = index === 0 ? last : index - 1;
            } else if (event.key === 'Home') {
                next = 0;
            } else if (event.key === 'End') {
                next = last;
            } else {
                return;
            }
            event.preventDefault();
            tabs[next].focus();
            activate(tabs[next].dataset.showcaseTab, { reveal: true });
        });
    });
}

const navLinks = [...document.querySelectorAll('[data-nav-link]')];
const spySections = [
    ['home', 'home'],
    ['features', 'features'],
    ['showcase', 'features'],
    ['how-it-works', 'how-it-works'],
    ['associations', 'associations'],
];

function updateActiveNav() {
    const marker = 120;
    let current = 'home';
    spySections.forEach(([id, navId]) => {
        const section = document.getElementById(id);
        if (section && section.getBoundingClientRect().top <= marker) {
            current = navId;
        }
    });
    navLinks.forEach((link) => {
        link.setAttribute('aria-current', link.dataset.navLink === current ? 'true' : 'false');
    });
}

window.requestAnimationFrame(updateActiveNav);
window.addEventListener('resize', updateActiveNav);
