/** Groups points that would overlap on screen. `project` returns pixel positions. */
export function groupPoints(points, project, distance = 38) {
    const groups = [];
    for (const point of points) {
        const at = project(point);
        const near = groups.find(group => Math.hypot(group.at.x - at.x, group.at.y - at.y) < distance);
        if (near) near.points.push(point);
        else groups.push({ at, points: [point] });
    }
    return groups.map(group => group.points);
}
export const samePlace = points => points.every(point => point.lat === points[0].lat && point.lng === points[0].lng);

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const STYLE = 'mapbox://styles/mapbox/';

let data;
let library;
const load = () => library ??= Promise.all([import('mapbox-gl'), import('mapbox-gl/dist/mapbox-gl.css')]).then(([module]) => {
    module.default.accessToken = data.token;
    return module.default;
});

function message(box, text) {
    const note = document.createElement('p');
    note.className = 'map-message';
    note.setAttribute('role', 'status');
    note.textContent = text;
    box.replaceChildren(note);
}
const members = count => count === 1 ? data.text.member_one : data.text.member_many.replace(':count', count);

/** Resolves with { gl, map }, or null after showing a message. */
async function create(box, options) {
    message(box, data.text.loading);
    let map;
    try {
        const gl = await load();
        box.replaceChildren();
        map = new gl.Map({ container: box, style: `${STYLE}satellite-streets-v12`, cooperativeGestures: !box.closest('dialog'), ...options });
        map.addControl(new gl.NavigationControl({ showCompass: false }), 'top-right');
        await new Promise((resolve, reject) => {
            map.once('style.load', resolve);
            map.once('error', event => reject(event.error));
            setTimeout(() => reject(new Error('timeout')), 15000);
        });
        map.on('error', () => {});
        const buttons = $$('[data-map-style]', box.parentElement);
        buttons.forEach(button => button.addEventListener('click', () => {
            map.setStyle(STYLE + button.dataset.mapStyle);
            buttons.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        }));
        return { gl, map };
    } catch {
        try { map?.remove(); } catch { /* Never started */ }
        message(box, data.text.failed);
        $('.map-styles', box.parentElement)?.setAttribute('hidden', '');
        return null;
    }
}
function pin(gl, label, text) {
    const element = document.createElement('button');
    element.type = 'button';
    element.className = 'map-pin';
    element.setAttribute('role', 'button');
    element.setAttribute('aria-label', label);
    if (text === null) element.append($('#map-pin-icon').content.cloneNode(true));
    else element.textContent = text;
    return element;
}

/* One association in the dialog */
function dialogs() {
    const dialog = $('#map-dialog');
    if (!dialog) return () => {};
    const box = $('[data-map-canvas]', dialog);
    let view;
    let marker;
    let current;
    const show = async point => {
        current = point;
        $('#map-title').textContent = point.name;
        $('[data-map-place]', dialog).textContent = point.place;
        $('[data-map-note]', dialog).textContent = point.note ?? '';
        $('[data-map-contact]', dialog).textContent = point.contact ?? '';
        $('[data-map-contact-row]', dialog).hidden = !point.contact;
        $('[data-map-members]', dialog).textContent = members(point.members);
        $('[data-map-url]', dialog).href = point.url;
        $('[data-map-directions]', dialog).href = point.directions;
        dialog.showModal();
        view ??= create(box, { center: [point.lng, point.lat], zoom: 14 });
        const ready = await view;
        if (!ready) { view = null; return; }
        if (current !== point) return;
        ready.map.resize();
        ready.map.jumpTo({ center: [point.lng, point.lat], zoom: 14 });
        marker?.remove();
        marker = new ready.gl.Marker({ color: '#236b3b' }).setLngLat([point.lng, point.lat]).addTo(ready.map);
        marker.getElement().setAttribute('aria-label', point.name);
    };
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-map-open]');
        const point = button && data.points.find(item => String(item.id) === button.dataset.mapOpen);
        if (point) show(point);
    });
    return show;
}

/* All associations on one map */
function overview(box, open) {
    const farmers = box.dataset.mapOverview === 'farmers';
    let started;
    return () => started ??= (async () => {
        const points = data.points;
        const lngs = points.map(point => point.lng);
        const lats = points.map(point => point.lat);
        const ready = await create(box, {
            bounds: [[Math.min(...lngs), Math.min(...lats)], [Math.max(...lngs), Math.max(...lats)]],
            fitBoundsOptions: { padding: { top: 72, bottom: 56, left: 56, right: 56 }, maxZoom: 13 },
        });
        if (!ready) return;
        const { gl, map } = ready;
        let markers = [];
        let popup;
        const list = group => {
            const items = document.createElement('div');
            items.className = 'map-list';
            group.forEach(point => {
                const item = document.createElement(farmers ? 'a' : 'button');
                const note = document.createElement('small');
                item.textContent = point.name;
                note.textContent = members(point.members);
                item.append(note);
                if (farmers) item.href = point.url;
                else {
                    item.type = 'button';
                    item.addEventListener('click', () => open(point));
                }
                items.append(item);
            });
            popup?.remove();
            popup = new gl.Popup({ offset: 22, maxWidth: '300px' }).setLngLat([group[0].lng, group[0].lat]).setDOMContent(items).addTo(map);
        };
        const choose = group => {
            if (group.length === 1 && !farmers) return open(group[0]);
            if (group.length === 1 || samePlace(group) || map.getZoom() >= 15) return list(group);
            const bounds = group.reduce((box, point) => box.extend([point.lng, point.lat]), new gl.LngLatBounds());
            map.fitBounds(bounds, { padding: 90, maxZoom: 15.5 });
        };
        const draw = () => {
            const focused = markers.findIndex(marker => marker.getElement() === document.activeElement);
            markers.forEach(marker => marker.remove());
            markers = groupPoints(points, point => map.project([point.lng, point.lat])).map(group => {
                const total = group.reduce((sum, point) => sum + point.members, 0);
                const name = group.length === 1 ? group[0].name : data.text.here.replace(':count', group.length);
                const element = pin(gl, farmers ? `${name}, ${members(total)}` : name, farmers ? total : group.length === 1 ? null : group.length);
                element.title = name;
                element.classList.toggle('selected', group.some(point => String(point.id) === box.dataset.selected));
                element.addEventListener('click', event => { event.stopPropagation(); choose(group); });
                return new gl.Marker({ element }).setLngLat([group[0].lng, group[0].lat]).addTo(map);
            });
            if (focused >= 0) markers[Math.min(focused, markers.length - 1)]?.getElement().focus({ preventScroll: true });
        };
        draw();
        map.on('zoomend', draw);
    })();
}

/* Pin on the association form */
async function picker(box) {
    const latitude = $('[name="latitude"]');
    const longitude = $('[name="longitude"]');
    const read = () => {
        const lat = Number(latitude.value);
        const lng = Number(longitude.value);
        return latitude.value !== '' && longitude.value !== '' && Math.abs(lat) <= 90 && Math.abs(lng) <= 180 ? [lng, lat] : null;
    };
    const start = read();
    const ready = await create(box, { center: start ?? [122.5, 12], zoom: start ? 14 : 4.5 });
    if (!ready) return;
    const { gl, map } = ready;
    const marker = new gl.Marker({ color: '#236b3b', draggable: true });
    const place = at => marker.setLngLat(at).addTo(map);
    const write = ({ lng, lat }) => {
        latitude.value = lat.toFixed(7);
        longitude.value = lng.toFixed(7);
        latitude.dispatchEvent(new Event('input', { bubbles: true }));
    };
    if (start) place(start);
    marker.on('dragend', () => write(marker.getLngLat()));
    map.on('click', event => { const at = event.lngLat.wrap(); place(at); write(at); });
    const typed = () => {
        const at = read();
        if (!at) return marker.remove();
        place(at);
        map.jumpTo({ center: at, zoom: Math.max(map.getZoom(), 12) });
    };
    [latitude, longitude].forEach(field => field.addEventListener('change', typed));
}

export function startMaps() {
    data = JSON.parse($('#map-data').textContent);
    const open = dialogs();
    const box = $('[data-map-overview]');
    const draw = box && overview(box, open);

    const panel = $('[data-layout-map]');
    $$('[data-layout]').forEach(button => button.addEventListener('click', () => {
        const map = button.dataset.layout === 'map';
        panel.hidden = !map;
        $('[data-layout-cards]').hidden = map;
        $$('[data-layout]').forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        if (map) draw();
    }));

    const toggle = $('[data-map-toggle]');
    if (toggle) {
        const key = 'palai.admin.farmerMap';
        const section = $('#farmer-map');
        const set = shown => {
            section.hidden = !shown;
            toggle.setAttribute('aria-expanded', String(shown));
            if (shown) draw();
        };
        let shown = true;
        try { shown = localStorage.getItem(key) !== 'hidden'; } catch { /* Storage disabled */ }
        set(shown);
        toggle.addEventListener('click', () => {
            shown = !shown;
            set(shown);
            try { localStorage.setItem(key, shown ? 'shown' : 'hidden'); } catch { /* Session only */ }
        });
    }
    const pick = $('[data-map-picker]');
    if (pick) picker(pick);
}
