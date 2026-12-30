import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { createTileLoader } from './association-map-tiles.js';

// Bright lines with a dark casing stay readable on imagery and on the street map.
const COLORS = { verified: '#4ade80', submitted: '#fbbf24', returned: '#ff7a66', draft: '#dfe5e0' };
const MAX_ZOOM = 20; // Imagery only blurs beyond this.

const element = (tag, className, text) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text; // Farm and member names are user input: never use innerHTML.
    return node;
};

const style = (status) => ({ color: COLORS[status], fillColor: COLORS[status], weight: 2, opacity: 1, fillOpacity: 0.12, dashArray: status === 'draft' ? '6 5' : null });

const addTiles = createTileLoader(L.tileLayer);

const logo = () => {
    const link = element('a', 'ap-geo-logo');
    link.href = 'https://www.maptiler.com/';
    link.target = '_blank';
    link.rel = 'noopener';
    const image = element('img');
    image.src = 'https://api.maptiler.com/resources/logo.svg';
    image.alt = 'MapTiler';
    link.append(image);
    return link;
};

const popup = (farm, labels, linked) => {
    const box = element('div', 'ap-popup');
    box.append(element('strong', '', farm.name), element('p', '', farm.member), element('span', `ap-badge ap-badge-${farm.status}`, farm.statusLabel));
    const list = element('dl');
    for (const key of ['declared', 'computed', 'plots', 'season', 'estimate', 'harvest']) {
        if (farm[key] === undefined || farm[key] === null) continue;
        const row = element('div');
        row.append(element('dt', '', labels[key]), element('dd', '', farm[key]));
        list.append(row);
    }
    box.append(list);
    if (linked) {
        const link = element('a', 'ap-button', farm.status === 'submitted' ? labels.review : labels.details);
        link.href = farm.url;
        box.append(link);
    }
    return box;
};

const start = (root, { layers, initial, labels, features, linked }) => {
    const find = (name) => root.querySelector(`[data-ap-geo-${name}]`);
    const [canvas, fallback, status, retry, bar, loading] = ['canvas', 'fallback', 'status', 'retry', 'bar', 'loading'].map(find);
    if (!features.length || !Object.keys(layers).length) return;

    const farms = features.filter((feature) => feature.properties.kind === 'farm');
    const plots = features.filter((feature) => feature.properties.kind === 'plot');
    const shown = Object.fromEntries(farms.map((farm) => [farm.properties.status, true]));
    const entries = new Map();
    const buttons = [...root.querySelectorAll('[data-ap-layer]')];
    let map, base, outlines, wanted, selected, failures;

    const say = (message) => {
        status.firstElementChild.textContent = message ?? '';
        status.hidden = !message;
    };

    const showFallback = () => {
        wanted = undefined;
        map?.remove();
        map = undefined;
        canvas.hidden = true;
        bar.hidden = true;
        loading.hidden = true;
        fallback.hidden = false;
        retry.hidden = false;
        say(labels.offline);
    };

    const use = async (name, message) => {
        wanted = name;
        if (base) map.removeLayer(base);
        base = undefined;
        say(message);
        for (const button of buttons) button.setAttribute('aria-pressed', String(button.dataset.apLayer === name));
        loading.hidden = false;
        const current = map;
        const active = () => map === current && wanted === name;
        const added = await addTiles(map, layers[name], {
            active,
            busy: (on) => { if (active()) loading.hidden = !on; },
            partial: (missed) => { if (active()) say(missed ? labels.partial : message); },
            failed: (refused) => {
                failures.add(name);
                const next = ['street', 'hybrid', 'satellite'].find((other) => layers[other] && !failures.has(other));
                if (!next) return showFallback();
                use(next, (refused ? labels.refused : labels.failed).replace(':from', labels[name]).replace(':to', labels[next]));
            },
        });
        if (!added) return;
        if (!active()) { added.remove(); return; }
        base = added;
        map.mark[layers[name].logo ? 'addTo' : 'remove'](map);
    };

    const paint = (entry, hover = false) => {
        const strong = entry === selected;
        entry.shape.setStyle({ weight: strong ? 4 : hover ? 3 : 2, fillOpacity: strong || hover ? 0.18 : 0.12 });
        entry.casing.setStyle({ weight: strong ? 8 : 4.5, opacity: strong ? 0.75 : 0.45 });
        if (strong) { entry.casing.bringToFront(); entry.shape.bringToFront(); }
    };
    const select = (entry) => {
        const previous = selected;
        selected = entry;
        if (previous) paint(previous);
        if (entry) paint(entry);
    };

    const refresh = () => {
        const small = map.getZoom() < 14;
        for (const entry of entries.values()) {
            const visible = shown[entry.farm.status] && outlines;
            for (const layer of [entry.casing, entry.shape]) map[visible ? 'addLayer' : 'removeLayer'](layer);
            // A field is only a few pixels wide when zoomed out, so a dot keeps it visible and clickable.
            map[visible && small ? 'addLayer' : 'removeLayer'](entry.dot);
        }
        map[outlines ? 'addLayer' : 'removeLayer'](map.plots);
    };

    const fit = () => {
        const visible = [...entries.values()].filter((entry) => shown[entry.farm.status]);
        if (visible.length) map.fitBounds(L.featureGroup(visible.map((entry) => entry.shape)).getBounds(), { padding: [22, 22], maxZoom: 18 });
    };

    const open = (id) => {
        const entry = entries.get(String(id));
        if (!map || !entry) return;
        const box = root.querySelector(`[data-ap-status="${entry.farm.status}"]`);
        if (box && !box.checked) { box.checked = true; shown[entry.farm.status] = true; }
        const toggle = find('outlines');
        if (toggle) toggle.checked = true;
        outlines = true;
        refresh();
        map.fitBounds(entry.shape.getBounds(), { padding: [90, 90], maxZoom: 17, animate: false });
        entry.shape.openPopup(entry.shape.getBounds().getCenter());
    };

    const draw = () => {
        fallback.hidden = true;
        canvas.hidden = false;
        bar.hidden = false;
        retry.hidden = true;
        failures = new Set();
        outlines = find('outlines')?.checked ?? true;
        base = selected = undefined;
        map = L.map(canvas, { scrollWheelZoom: false, maxZoom: MAX_ZOOM, zoomSnap: 0.5 });
        map.attributionControl.setPrefix('<a href="https://leafletjs.com" target="_blank" rel="noopener">Leaflet</a>');
        map.zoomControl.setPosition('topright');
        // Wheel zoom only after the map is clicked, so scrolling the page is never trapped.
        map.on('focus', () => map.scrollWheelZoom.enable()).on('blur', () => map.scrollWheelZoom.disable());

        entries.clear();
        for (const feature of farms) {
            const farm = feature.properties;
            const point = (options) => (_, position) => L.circleMarker(position, { ...options, radius: 9 });
            const dark = { color: '#0b1f15', weight: 4.5, opacity: 0.45, fill: false };
            const casing = L.geoJSON(feature, { interactive: false, style: dark, pointToLayer: point(dark) });
            const shape = L.geoJSON(feature, { style: style(farm.status), pointToLayer: point(style(farm.status)) });
            const dot = L.circleMarker(shape.getBounds().getCenter(), { radius: 6, weight: 2, color: '#0b1f15', fillColor: COLORS[farm.status], fillOpacity: 0.95 });
            const entry = { farm, casing, shape, dot };
            shape.bindPopup(() => popup(farm, labels, linked), { minWidth: 240, maxWidth: 280 });
            shape.bindTooltip(element('span', '', farm.name), { sticky: true });
            shape.on('mouseover', () => paint(entry, true)).on('mouseout', () => paint(entry));
            shape.on('popupopen', () => select(entry)).on('popupclose', () => { if (selected === entry) select(undefined); });
            dot.on('click', () => map.fitBounds(shape.getBounds(), { maxZoom: 17 }));
            entries.set(String(farm.id), entry);
        }
        map.plots = L.geoJSON(plots, {
            interactive: false,
            style: { color: '#fff', weight: 1.5, dashArray: '5 4', fill: false },
            onEachFeature: (feature, layer) => layer.bindTooltip(element('span', '', feature.properties.name), { permanent: true, direction: 'center', className: 'ap-plot-tip' }),
        });
        L.control.scale({ imperial: false, position: 'bottomleft' }).addTo(map);
        map.mark = L.control({ position: 'bottomleft' });
        map.mark.onAdd = logo;

        fit();
        refresh();
        map.on('zoomend', refresh);
        use(initial);
    };

    for (const button of buttons) button.addEventListener('click', () => { failures.delete(button.dataset.apLayer); use(button.dataset.apLayer); });
    for (const input of root.querySelectorAll('[data-ap-status]')) {
        input.addEventListener('change', () => { shown[input.dataset.apStatus] = input.checked; map.closePopup(); refresh(); });
    }
    find('outlines')?.addEventListener('change', (event) => { outlines = event.target.checked; map.closePopup(); refresh(); });
    find('fit').addEventListener('click', fit);
    retry.addEventListener('click', draw);
    window.addEventListener('online', () => { if (!map) draw(); });
    new ResizeObserver(() => map?.invalidateSize()).observe(canvas);

    // iPhones cannot put a page element in real full screen, so the class alone fills the window there.
    const full = find('full');
    const setFull = (on) => {
        root.classList.toggle('ap-geo-full', on);
        full.setAttribute('aria-pressed', String(on));
        full.querySelector('span').textContent = on ? labels.exitFull : labels.full;
    };
    full.addEventListener('click', () => {
        const on = !root.classList.contains('ap-geo-full');
        setFull(on);
        if (on) root.requestFullscreen?.().catch(() => {});
        else if (document.fullscreenElement) document.exitFullscreen();
    });
    document.addEventListener('fullscreenchange', () => { if (!document.fullscreenElement) setFull(false); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setFull(false); });

    const search = find('search');
    const results = find('results');
    if (search) {
        const list = () => {
            const term = search.value.trim().toLocaleLowerCase();
            const found = term ? farms.filter(({ properties: farm }) => `${farm.name} ${farm.member}`.toLocaleLowerCase().includes(term)) : [];
            results.replaceChildren(...found.slice(0, 6).map(({ properties: farm }) => {
                const button = element('button');
                button.type = 'button';
                button.append(element('i', `ap-fill-${farm.status}`), element('b', '', farm.name), element('small', '', farm.member));
                button.addEventListener('click', () => { search.value = farm.name; results.hidden = true; open(farm.id); });
                return button;
            }));
            if (term && !found.length) results.append(element('p', '', labels.noMatch));
            results.hidden = !term;
        };
        search.addEventListener('input', list);
        search.addEventListener('focus', list);
        search.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') { event.preventDefault(); results.querySelector('button')?.click(); }
            if (event.key === 'Escape') results.hidden = true;
        });
        document.addEventListener('click', (event) => { if (!event.target.closest('.ap-geo-search')) results.hidden = true; });
    }

    draw();

    for (const button of document.querySelectorAll('[data-ap-locate]')) {
        if (!entries.has(button.dataset.apLocate)) continue;
        button.hidden = false;
        button.addEventListener('click', () => {
            root.scrollIntoView({ block: 'center' });
            open(button.dataset.apLocate);
        });
    }
};

/**
 * Card previews reuse the page's own map data, so a withheld farm has nothing to show.
 * The drawn boundary stays underneath until an image arrives.
 */
const preview = (holder, feature, layer) => {
    const canvas = element('div', 'ap-shot');
    holder.append(canvas);
    const map = L.map(canvas, {
        zoomControl: false, dragging: false, touchZoom: false, doubleClickZoom: false, scrollWheelZoom: false, boxZoom: false,
        keyboard: false, zoomAnimation: false, fadeAnimation: false, zoomSnap: 0.25, maxZoom: MAX_ZOOM,
    });
    map.attributionControl.setPrefix(false);
    const line = style(feature.properties.status);
    const shape = L.geoJSON(feature, { interactive: false, style: { ...line, weight: 2.5, fillOpacity: 0.08 }, pointToLayer: (_, position) => L.circleMarker(position, { ...line, radius: 9 }) });
    map.fitBounds(shape.getBounds(), { padding: [30, 30], maxZoom: 17.5 });
    L.geoJSON(feature, { interactive: false, style: { color: '#0b1f15', weight: 5, opacity: 0.45, fill: false }, pointToLayer: () => L.layerGroup() }).addTo(map);
    shape.addTo(map);
    const drop = () => { map.remove(); canvas.remove(); };
    addTiles(map, layer, { active: () => canvas.isConnected, ready: () => holder.classList.add('ap-has-shot'), failed: drop });
    if (layer.logo) canvas.append(logo());
};

const maps = [...document.querySelectorAll('[data-ap-geo]')].map((root) => [root, JSON.parse(root.querySelector('[data-ap-geo-data]').textContent)]);
for (const [root, data] of maps) start(root, data);

const [, page] = maps[0] ?? [];
if (page?.layers[page.initial]) {
    const farms = new Map(page.features.filter((feature) => feature.properties.kind === 'farm').map((feature) => [String(feature.properties.id), feature]));
    const near = new IntersectionObserver((seen) => {
        for (const { isIntersecting, target } of seen) {
            if (!isIntersecting) continue;
            near.unobserve(target);
            preview(target, farms.get(target.dataset.apShot), page.layers[page.initial]);
        }
    }, { rootMargin: '250px' });
    for (const holder of document.querySelectorAll('[data-ap-shot]')) if (farms.has(holder.dataset.apShot)) near.observe(holder);
}
