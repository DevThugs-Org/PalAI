const nav = document.querySelector('[data-nav]');
const menuToggle = document.querySelector('[data-menu-toggle]');
const mobileMenu = document.querySelector('[data-mobile-menu]');
const menuLabel = document.querySelector('[data-menu-label]');
const hero = document.querySelector('[data-hero]');
const heroCopy = document.querySelector('[data-hero-copy]');
const heroPhone = document.querySelector('[data-hero-phone]');
const ctaPhoto = document.querySelector('.landing-cta-photo');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const GLIDE = { stiffness: 130, damping: 30, mass: 0.35 };

function createGlide(initial = 0) {
    return { value: initial, velocity: 0, target: initial };
}

function stepGlide(glide, dt) {
    const steps = Math.max(1, Math.ceil(dt / (1 / 120)));
    const h = dt / steps;
    for (let i = 0; i < steps; i += 1) {
        const force = -GLIDE.stiffness * (glide.value - glide.target);
        const damp = -GLIDE.damping * glide.velocity;
        glide.velocity += ((force + damp) / GLIDE.mass) * h;
        glide.value += glide.velocity * h;
    }
    if (Math.abs(glide.value - glide.target) < 0.0004 && Math.abs(glide.velocity) < 0.0004) {
        glide.value = glide.target;
        glide.velocity = 0;
        return false;
    }
    return true;
}
const copyNode = document.getElementById('landing-copy');
const copy = copyNode ? JSON.parse(copyNode.textContent) : {};

function setMenu(open) {
    if (!menuToggle || !mobileMenu) {
        return;
    }

    mobileMenu.dataset.open = open ? 'true' : 'false';
    nav?.setAttribute('data-menu', open ? 'true' : 'false');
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
    const solid = window.scrollY > 120 || mobileMenu?.dataset.open === 'true';
    nav?.setAttribute('data-solid', solid ? 'true' : 'false');
    nav?.setAttribute('data-scrolled', solid ? 'true' : 'false');
    const start = document.querySelector('[data-nav-start]');
    if (start) {
        start.classList.toggle('bg-grain', !solid);
        start.classList.toggle('text-night', !solid);
        start.classList.toggle('hover:bg-grain-bright', !solid);
        start.classList.toggle('bg-forest', solid);
        start.classList.toggle('text-cream', solid);
        start.classList.toggle('hover:bg-leaf', solid);
    }
}

function updateHeroMotion() {
    if (!hero || reduceMotion) {
        return;
    }
    const progress = Math.min(1, Math.max(0, window.scrollY / 900));
    hero.style.setProperty('--hero-scale', String(1 + progress * 0.12));
    heroCopy?.style.setProperty('--hero-shift', `${progress * -110}px`);
    heroPhone?.style.setProperty('--hero-shift', `${progress * -220}px`);
}

function updateParallax() {
    if (reduceMotion) {
        return;
    }
    document.querySelectorAll('[data-parallax]').forEach((node) => {
        const rect = node.getBoundingClientRect();
        const progress = Math.min(1, Math.max(0, 1 - (rect.top + rect.height) / (window.innerHeight + rect.height)));
        const shift = -5 + progress * 10;
        node.querySelectorAll('.landing-portrait, .landing-guides-photo').forEach((photo) => {
            photo.style.setProperty('--parallax-y', `${shift}%`);
        });
    });
}

function updateAboutWords() {
    const statement = document.querySelector('[data-about-statement]');
    if (!statement) {
        return;
    }
    const words = [...statement.querySelectorAll('[data-about-word]')];
    if (reduceMotion) {
        words.forEach((word) => word.style.setProperty('--word-opacity', '1'));
        return;
    }
    const rect = statement.getBoundingClientRect();
    const start = window.innerHeight * 0.85;
    const end = window.innerHeight * 0.45;
    const progress = Math.min(1, Math.max(0, (start - rect.top) / Math.max(1, start - end + rect.height)));
    words.forEach((word) => {
        const from = Number(word.dataset.from);
        const local = Math.min(1, Math.max(0, (progress - from) / 0.12));
        word.style.setProperty('--word-opacity', String(0.22 + local * 0.78));
    });
}

function updateCtaMotion() {
    if (!ctaPhoto || reduceMotion) {
        return;
    }
    const section = ctaPhoto.closest('[data-cta]');
    if (!section) {
        return;
    }
    const rect = section.getBoundingClientRect();
    const progress = Math.min(1, Math.max(0, 1 - rect.top / window.innerHeight));
    ctaPhoto.style.setProperty('--cta-scale', String(1.14 - progress * 0.14));
}

const bowlGlide = createGlide(0);
const seasonGlide = createGlide(0);
let motionTick = 0;
let lastMotionTime = 0;

function bowlTarget() {
    const section = document.querySelector('[data-benefits]');
    if (!section) {
        return 0;
    }
    const rect = section.getBoundingClientRect();
    return Math.min(1, Math.max(0, 1 - (rect.top + rect.height) / (window.innerHeight + rect.height)));
}

let seasonPinned = null;

function seasonIsPinned() {
    if (!seasonSection) {
        return false;
    }
    if (seasonPinned === null) {
        seasonPinned = window.getComputedStyle(seasonSection).height !== 'auto' && !document.documentElement.classList.contains('no-js');
    }
    return seasonPinned;
}

function seasonTarget() {
    if (!seasonSection || seasonSteps.length === 0) {
        return 0;
    }
    if (!seasonIsPinned()) {
        return 0;
    }
    const top = seasonSection.getBoundingClientRect().top + window.scrollY;
    const range = Math.max(1, seasonSection.offsetHeight - window.innerHeight);
    return Math.min(1, Math.max(0, (window.scrollY - top) / range));
}

function applyBowl(progress) {
    const bowl = document.querySelector('[data-bowl]');
    if (!bowl || reduceMotion) {
        return;
    }
    const clamped = Math.min(1, Math.max(0, progress));
    bowl.style.setProperty('--bowl-rotate', `${-8 + clamped * 16}deg`);
}

function updateBowl() {
    if (reduceMotion) {
        return;
    }
    bowlGlide.target = bowlTarget();
    if (!motionTick) {
        bowlGlide.value = bowlGlide.target;
        bowlGlide.velocity = 0;
    }
    applyBowl(bowlGlide.value);
}

function startMotion() {
    if (reduceMotion || motionTick) {
        return;
    }
    lastMotionTime = performance.now();
    const tick = (now) => {
        const dt = Math.min(0.05, Math.max(0.001, (now - lastMotionTime) / 1000));
        lastMotionTime = now;
        seasonGlide.target = seasonTarget();
        bowlGlide.target = bowlTarget();
        const seasonMoving = stepGlide(seasonGlide, dt);
        const bowlMoving = stepGlide(bowlGlide, dt);
        updateSeason();
        applyBowl(bowlGlide.value);
        if (seasonMoving || bowlMoving) {
            motionTick = window.requestAnimationFrame(tick);
        } else {
            motionTick = 0;
        }
    };
    motionTick = window.requestAnimationFrame(tick);
}

function updateShowcase() {
    const stage = document.querySelector('[data-showcase]');
    const board = document.querySelector('[data-showcase-board]');
    const phone = document.querySelector('[data-showcase-phone]');
    if (!stage || reduceMotion) {
        return;
    }
    const rect = stage.getBoundingClientRect();
    const progress = Math.min(1, Math.max(0, (window.innerHeight - rect.top) / (window.innerHeight * 0.7)));
    board?.style.setProperty('--showcase-scale', String(0.92 + progress * 0.08));
    phone?.style.setProperty('--showcase-phone', `${(1 - progress) * 110}px`);
}

const featureButtons = [...document.querySelectorAll('[data-feature]')];
const featuresSection = document.querySelector('[data-features]');

function activateFeature(index) {
    featureButtons.forEach((button) => {
        const selected = Number(button.dataset.feature) === index;
        button.setAttribute('aria-expanded', selected ? 'true' : 'false');
    });
    document.querySelectorAll('[data-feature-copy]').forEach((item) => {
        item.classList.toggle('hidden', Number(item.dataset.featureCopy) !== index);
    });
    document.querySelectorAll('[data-feature-photo]').forEach((photo) => {
        photo.classList.toggle('is-active', Number(photo.dataset.featurePhoto) === index);
    });
    const phone = document.querySelector('[data-feature-phone]');
    if (phone) {
        setAppTab(phone, index);
    }
}

function featuresPinned() {
    return Boolean(featuresSection) && !reduceMotion && window.innerWidth >= 1024 && featuresSection.offsetHeight > window.innerHeight * 3;
}

function updateFeatures() {
    if (!featuresPinned()) {
        return;
    }
    const top = featuresSection.getBoundingClientRect().top + window.scrollY;
    const range = featuresSection.offsetHeight - window.innerHeight;
    const progress = Math.min(1, Math.max(0, (window.scrollY - top) / range));
    activateFeature(Math.min(3, Math.floor(progress * 4)));
}

featureButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const index = Number(button.dataset.feature);
        if (!featuresPinned()) {
            activateFeature(index);
            return;
        }
        const top = featuresSection.getBoundingClientRect().top + window.scrollY;
        const range = featuresSection.offsetHeight - window.innerHeight;
        window.scrollTo({
            top: top + range * ((index + 0.5) / 4),
            behavior: reduceMotion ? 'auto' : 'smooth',
        });
    });
});

const seasonSection = document.querySelector('[data-season]');
const seasonSteps = [...document.querySelectorAll('[data-season-step]')];
const seasonPhotos = [...document.querySelectorAll('[data-season-photo]')];
const seasonButtons = [...document.querySelectorAll('[data-season-jump]')];

function setSeason(index, progress = index / Math.max(1, seasonSteps.length - 1)) {
    const last = Math.max(1, seasonSteps.length - 1);
    const position = progress * last;
    seasonSteps.forEach((step) => {
        const stepIndex = Number(step.dataset.seasonStep);
        const active = stepIndex === index;
        step.classList.toggle('is-active', active);
        step.classList.toggle('is-before', stepIndex < index);
        step.setAttribute('aria-hidden', active ? 'false' : 'true');
    });
    seasonPhotos.forEach((photo) => {
        const photoIndex = Number(photo.dataset.seasonPhoto);
        const distance = position - photoIndex;
        const opacity = distance < -0.6 || distance > 0.6 ? 0 : distance < -0.4 ? (distance + 0.6) / 0.2 : distance > 0.4 ? (0.6 - distance) / 0.2 : 1;
        const image = photo.querySelector('.landing-cutout') || photo;
        photo.classList.toggle('is-active', opacity > 0.05);
        image.style.setProperty('--stage-opacity', String(Math.max(0, Math.min(1, opacity))));
        if (!reduceMotion) {
            image.style.setProperty('--stage-rotate', `${distance * -18}deg`);
            image.style.setProperty('--stage-scale', String(1 + Math.max(-0.2, Math.min(0.16, distance * 0.2))));
            image.style.setProperty('--stage-y', `${distance * -12}%`);
        }
    });
    seasonSection?.style.setProperty('--season-progress', String(progress));
    seasonButtons.forEach((button) => {
        const active = Number(button.dataset.seasonJump) === index;
        button.toggleAttribute('aria-current', active);
        if (active) {
            button.setAttribute('aria-current', 'step');
        } else {
            button.removeAttribute('aria-current');
        }
        button.classList.toggle('font-bold', active);
        button.classList.toggle('text-forest', active);
        button.classList.toggle('font-medium', !active);
        button.classList.toggle('text-moss', !active);
    });
}

function updateSeason() {
    if (!seasonSection || seasonSteps.length === 0) {
        return;
    }
    if (!seasonIsPinned()) {
        return;
    }
    const top = seasonSection.getBoundingClientRect().top + window.scrollY;
    const range = Math.max(1, seasonSection.offsetHeight - window.innerHeight);
    const raw = Math.min(1, Math.max(0, (window.scrollY - top) / range));
    seasonGlide.target = raw;
    const progress = reduceMotion ? raw : seasonGlide.value;
    const index = Math.max(0, Math.min(seasonSteps.length - 1, Math.round(progress * (seasonSteps.length - 1))));
    setSeason(index, progress);
}

seasonButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const index = Number(button.dataset.seasonJump);
        if (!seasonSection) {
            return;
        }
        const top = seasonSection.getBoundingClientRect().top + window.scrollY;
        const range = seasonSection.offsetHeight - window.innerHeight;
        window.scrollTo({
            top: top + (range * index) / Math.max(1, seasonSteps.length - 1),
            behavior: reduceMotion ? 'auto' : 'smooth',
        });
    });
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

function setHeroPhase(root, phase) {
    root.querySelectorAll('[data-hero-phase]').forEach((panel) => {
        panel.hidden = Number(panel.dataset.heroPhase) !== phase;
    });
    const scan = root.querySelector('[data-hero-scan]');
    if (scan) {
        scan.hidden = phase !== 0 || reduceMotion;
    }
}

const heroLoop = document.querySelector('[data-hero-phone-loop]');
if (heroLoop) {
    let phase = reduceMotion ? 1 : 0;
    let timer = 0;
    setHeroPhase(heroLoop, phase);

    const tick = () => {
        phase = (phase + 1) % 3;
        setHeroPhase(heroLoop, phase);
        timer = window.setTimeout(tick, phase === 0 ? 2400 : 4200);
    };

    const start = () => {
        window.clearTimeout(timer);
        if (reduceMotion) {
            setHeroPhase(heroLoop, 1);
            return;
        }
        timer = window.setTimeout(tick, phase === 0 ? 2400 : 4200);
    };

    const stop = () => window.clearTimeout(timer);

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    start();
                } else {
                    stop();
                }
            });
        }, { threshold: 0.2 });
        observer.observe(heroLoop);
    } else {
        start();
    }
}

function setAppTab(phone, index) {
    phone.dataset.tab = String(index);
    phone.querySelectorAll('[data-app-screen]').forEach((screen) => {
        screen.hidden = Number(screen.dataset.appScreen) !== index;
    });
    phone.querySelectorAll('[data-app-tab]').forEach((button) => {
        const selected = Number(button.dataset.appTab) === index;
        button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        button.classList.toggle('font-bold', selected);
        button.classList.toggle('text-leaf', selected);
        button.classList.toggle('font-medium', !selected);
        button.classList.toggle('text-moss', !selected);
    });
}

function renderRecords(phone) {
    const list = phone.querySelector('[data-records]');
    if (!list || !copy.app) {
        return;
    }
    const records = phone._records || [];
    const filter = phone._filter || 'all';
    list.innerHTML = records
        .filter((record) => filter === 'all' || record.status === filter)
        .map((record) => {
            const result = copy.results[record.code];
            const when = record.day == null ? copy.app.today : `${copy.app.oct} ${record.day}`;
            const status = record.status === 'followup' ? copy.app.followup : copy.app.savedStatus;
            const tone = record.status === 'followup' ? 'text-husk' : 'text-leaf';
            return `<li class="flex gap-3 py-3" data-record-status="${record.status}">
                <img src="${copy.images[record.code]}" alt="" class="h-16 w-16 shrink-0 rounded-xl object-cover">
                <div class="min-w-0">
                    <p class="text-[14px] font-bold leading-snug text-forest">${result.title}</p>
                    <p class="mt-0.5 text-[12px] text-moss">${record.field}, ${when}</p>
                    <p class="mt-1 text-[12px] font-semibold ${tone}">${status}</p>
                </div>
            </li>`;
        })
        .join('');
}

document.querySelectorAll('[data-app-phone]').forEach((phone) => {
    phone._records = [
        { id: 'r1', code: 'leaf_blast', field: 'Riverside Plot', day: 6, status: 'saved' },
        { id: 'r2', code: 'uncertain', field: 'North Plot', day: 5, status: 'followup' },
        { id: 'r3', code: 'healthy', field: 'Riverside Plot', day: 4, status: 'saved' },
    ];
    phone._filter = 'all';
    phone._scan = { step: 'pick', code: 'blast', saved: false };

    phone.querySelectorAll('[data-app-tab]').forEach((button) => {
        button.addEventListener('click', () => setAppTab(phone, Number(button.dataset.appTab)));
    });

    const pickView = phone.querySelector('[data-scan-step="pick"]');
    const reviewView = phone.querySelector('[data-scan-step="review"]');
    const scanPhoto = phone.querySelector('[data-scan-photo]');
    const scanLine = phone.querySelector('[data-scan-line]');

    function showScan(step) {
        phone._scan.step = step;
        pickView.hidden = step !== 'pick';
        reviewView.hidden = step === 'pick';
        phone.querySelector('[data-scan-actions="review"]').hidden = step !== 'review';
        phone.querySelector('[data-scan-analyzing]').hidden = step !== 'analyzing';
        phone.querySelector('[data-scan-result]').hidden = step !== 'result';
        phone.querySelector('[data-scan-actions="result"]').hidden = step !== 'result';
        scanLine.hidden = step !== 'analyzing' || reduceMotion;
        if (step === 'result') {
            const result = copy.results[copy.scanResults[phone._scan.code] || 'uncertain'];
            phone.querySelector('[data-scan-title]').textContent = result.title;
            phone.querySelector('[data-scan-signs]').innerHTML = result.signs
                .map((sign) => `<li class="border-l-2 border-grain pl-2.5">${sign}</li>`)
                .join('');
            phone.querySelector('[data-scan-save]').hidden = phone._scan.saved;
            phone.querySelector('[data-scan-saved]').hidden = !phone._scan.saved;
        }
    }

    phone.querySelectorAll('[data-scan-pick]').forEach((button) => {
        button.addEventListener('click', () => {
            phone._scan = { step: 'review', code: button.dataset.scanPick, saved: false };
            scanPhoto.src = copy.images[phone._scan.code];
            showScan('review');
        });
    });

    phone.querySelector('[data-scan-analyze]')?.addEventListener('click', () => {
        showScan('analyzing');
        window.setTimeout(() => showScan('result'), reduceMotion ? 0 : 1300);
    });

    phone.querySelectorAll('[data-scan-reset]').forEach((button) => {
        button.addEventListener('click', () => {
            phone._scan = { step: 'pick', code: phone._scan.code, saved: false };
            showScan('pick');
        });
    });

    phone.querySelector('[data-scan-save]')?.addEventListener('click', () => {
        phone._records.unshift({
            id: `new-${phone._records.length}`,
            code: copy.scanResults[phone._scan.code] || 'uncertain',
            field: 'Riverside Plot',
            day: null,
            status: 'saved',
        });
        phone._scan.saved = true;
        renderRecords(phone);
        showScan('result');
    });

    phone.querySelectorAll('[data-field-open]').forEach((button) => {
        button.addEventListener('click', () => {
            phone.querySelector('[data-fields-list]').hidden = true;
            phone.querySelectorAll('[data-field-detail]').forEach((detail) => {
                detail.hidden = detail.dataset.fieldDetail !== button.dataset.fieldOpen;
            });
        });
    });

    phone.querySelectorAll('[data-field-back]').forEach((button) => {
        button.addEventListener('click', () => {
            phone.querySelector('[data-fields-list]').hidden = false;
            phone.querySelectorAll('[data-field-detail]').forEach((detail) => {
                detail.hidden = true;
            });
        });
    });

    phone.querySelectorAll('[data-record-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            phone._filter = button.dataset.recordFilter;
            phone.querySelectorAll('[data-record-filter]').forEach((item) => {
                const selected = item.dataset.recordFilter === phone._filter;
                item.setAttribute('aria-pressed', selected ? 'true' : 'false');
                item.classList.toggle('bg-forest', selected);
                item.classList.toggle('text-cream', selected);
                item.classList.toggle('bg-cream', !selected);
                item.classList.toggle('text-forest', !selected);
            });
            renderRecords(phone);
        });
    });

    phone.querySelectorAll('[data-follow-check]').forEach((input) => {
        input.addEventListener('change', () => {
            const check = input.parentElement.querySelector('.landing-check');
            const label = input.parentElement.querySelector('[data-follow-label]');
            check?.classList.toggle('is-checked', input.checked);
            label?.classList.toggle('text-moss', input.checked);
            label?.classList.toggle('line-through', input.checked);
            label?.classList.toggle('decoration-moss/50', input.checked);
        });
    });

    phone.querySelector('[data-notes-form]')?.addEventListener('submit', (event) => {
        event.preventDefault();
        const input = event.currentTarget.querySelector('input');
        const note = input.value.trim();
        if (!note) {
            return;
        }
        const item = document.createElement('li');
        item.className = 'break-words py-2.5';
        item.innerHTML = `${note.replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]))}<span class="mt-0.5 block text-[12px] text-moss">${copy.app.today}</span>`;
        phone.querySelector('[data-notes]')?.prepend(item);
        input.value = '';
    });

    setAppTab(phone, Number(phone.dataset.tab || 0));
});

function activateDisease(code) {
    document.querySelectorAll('[data-disease]').forEach((button) => {
        const selected = button.dataset.disease === code;
        button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        button.classList.toggle('bg-forest', selected);
        button.classList.toggle('text-cream', selected);
        button.classList.toggle('bg-cream', !selected);
        button.classList.toggle('text-forest', !selected);
    });
    document.querySelectorAll('[data-disease-photo]').forEach((photo) => {
        photo.classList.toggle('is-active', photo.dataset.diseasePhoto === code);
        const image = photo.querySelector('img');
        if (image && copy.diseases?.[photo.dataset.diseasePhoto] && copy.guidance?.photoAlt) {
            image.alt = photo.dataset.diseasePhoto === code
                ? `${copy.guidance.photoAlt} ${copy.diseases[photo.dataset.diseasePhoto].name}`
                : '';
        }
    });
    document.querySelectorAll('[data-disease-panel]').forEach((panel) => {
        panel.classList.toggle('hidden', panel.dataset.diseasePanel !== code);
    });
    updateGuidanceCount(code);
}

function updateGuidanceCount(code) {
    const panel = document.querySelector(`[data-disease-panel="${code}"]`);
    if (!panel) {
        return;
    }
    const boxes = [...panel.querySelectorAll('[data-guidance-check]')];
    const done = boxes.filter((box) => box.checked).length;
    const count = panel.querySelector('[data-guidance-count]');
    if (count && copy.guidance) {
        count.textContent = `${done} ${copy.guidance.of} ${boxes.length} ${copy.guidance.done}`;
    }
    boxes.forEach((box) => {
        const check = box.parentElement.querySelector('.landing-check');
        const label = box.parentElement.querySelector('[data-guidance-label]');
        check?.classList.toggle('is-checked', box.checked);
        label?.classList.toggle('text-moss', box.checked);
        label?.classList.toggle('line-through', box.checked);
    });
}

document.querySelectorAll('[data-disease]').forEach((button) => {
    button.addEventListener('click', () => activateDisease(button.dataset.disease));
});

document.querySelectorAll('[data-guidance-check]').forEach((box) => {
    box.addEventListener('change', () => updateGuidanceCount(box.dataset.guidanceCheck.split('-')[0]));
});

const drone = document.querySelector('[data-drone-board]');
if (drone) {
    let layer = 2;
    let area = 0;

    function setLayer(next) {
        layer = next;
        drone.querySelectorAll('[data-drone-layer]').forEach((button) => {
            const selected = Number(button.dataset.droneLayer) === layer;
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
            button.classList.toggle('bg-forest', selected);
            button.classList.toggle('text-cream', selected);
            button.classList.toggle('text-forest', !selected);
        });
        const photo = drone.querySelector('[data-drone-photo]');
        photo?.classList.toggle('landing-photo', layer !== 1);
        photo?.classList.toggle('grayscale', layer === 1);
        drone.querySelector('[data-drone-index]')?.classList.toggle('opacity-85', layer === 1);
        drone.querySelector('[data-drone-index]')?.classList.toggle('opacity-0', layer !== 1);
        drone.querySelector('[data-drone-areas]').style.display = layer === 2 ? '' : 'none';
        drone.querySelector('[data-drone-legend]').hidden = layer !== 1;
        drone.querySelector('[data-drone-toggles]').hidden = layer === 1;
    }

    function setArea(next) {
        area = next;
        drone.querySelectorAll('[data-drone-area]').forEach((node) => {
            const selected = Number(node.dataset.droneArea) === area;
            node.setAttribute('aria-pressed', selected ? 'true' : 'false');
            const polygon = node.querySelector('polygon');
            polygon?.setAttribute('fill-opacity', selected ? '0.55' : '0.3');
            polygon?.setAttribute('stroke-width', selected ? '8' : '5');
        });
        drone.querySelectorAll('[data-drone-pick]').forEach((button) => {
            const selected = Number(button.dataset.dronePick) === area;
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
            button.classList.toggle('bg-forest', selected);
            button.classList.toggle('text-cream', selected);
            button.classList.toggle('bg-cream', !selected);
            button.classList.toggle('text-forest', !selected);
        });
        const selected = copy.field.areas[area];
        drone.querySelector('[data-drone-priority]').textContent = selected.priority;
        drone.querySelector('[data-drone-reason]').textContent = selected.reason;
        drone.querySelector('[data-drone-action]').textContent = selected.action;
    }

    drone.querySelectorAll('[data-drone-layer]').forEach((button) => {
        button.addEventListener('click', () => setLayer(Number(button.dataset.droneLayer)));
    });
    drone.querySelectorAll('[data-drone-pick]').forEach((button) => {
        button.addEventListener('click', () => {
            setArea(Number(button.dataset.dronePick));
            setLayer(2);
        });
    });
    drone.querySelectorAll('[data-drone-area]').forEach((node) => {
        const choose = () => setArea(Number(node.dataset.droneArea));
        node.addEventListener('click', choose);
        node.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                choose();
            }
        });
    });
    drone.querySelectorAll('[data-drone-toggle]').forEach((input) => {
        input.addEventListener('change', () => {
            const target = input.dataset.droneToggle === 'boundaries' ? '[data-drone-boundaries]' : '[data-drone-markers]';
            drone.querySelector(target).style.display = input.checked ? '' : 'none';
        });
    });
    drone.querySelector('[data-drone-report]')?.addEventListener('click', () => {
        drone.querySelector('[data-drone-map-panel]').hidden = true;
        drone.querySelector('[data-drone-report-panel]').hidden = false;
    });
    drone.querySelector('[data-drone-back]')?.addEventListener('click', () => {
        drone.querySelector('[data-drone-map-panel]').hidden = false;
        drone.querySelector('[data-drone-report-panel]').hidden = true;
    });
    setLayer(2);
    setArea(0);
}

const navLinks = [...document.querySelectorAll('[data-nav-link]')];
const spySections = [
    ['top', 'about'],
    ['about', 'about'],
    ['features', 'features'],
    ['how', 'how'],
    ['guides', 'guides'],
    ['field-view', 'field-view'],
];

function updateActiveNav() {
    const marker = 120;
    let current = 'about';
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

let scrollTick = 0;
function onScrollFrame() {
    if (scrollTick) {
        return;
    }
    scrollTick = window.requestAnimationFrame(() => {
        scrollTick = 0;
        setScrolled();
        updateActiveNav();
        updateHeroMotion();
        updateAboutWords();
        if (window.scrollY > 80) {
            updateParallax();
            updateCtaMotion();
            updateBowl();
            updateShowcase();
            updateFeatures();
            updateSeason();
            startMotion();
        }
    });
}

setScrolled();
window.addEventListener('scroll', onScrollFrame, { passive: true });

menuToggle?.addEventListener('click', () => {
    setMenu(mobileMenu?.dataset.open !== 'true');
    setScrolled();
});

mobileMenu?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => setMenu(false));
});

document.addEventListener('click', (event) => {
    const dropdown = event.target.closest('[data-dropdown]');
    closeDropdowns(dropdown);
    if (mobileMenu?.dataset.open === 'true' && !event.target.closest('[data-nav]')) {
        setMenu(false);
        setScrolled();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        setMenu(false);
        setScrolled();
        closeDropdowns();
    }
});

window.requestAnimationFrame(() => {
    updateActiveNav();
    updateHeroMotion();
    updateAboutWords();
});
window.addEventListener('resize', () => {
    seasonPinned = null;
    updateActiveNav();
    updateFeatures();
    updateSeason();
});
