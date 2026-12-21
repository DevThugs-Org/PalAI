import {loadEntries, saveEntries} from './journal/storage.js';

const form = document.querySelector('#journal');
if (form) {
    const messages = JSON.parse(form.dataset.messages);
    const result = document.querySelector('#result');
    const clear = document.querySelector('#clear-journal');
    const submit = form.querySelector('button');
    try {
        const entries = loadEntries(localStorage);
        const fields = new Map();
        for (const {field} of entries) {
            if (fields.has(field)) continue;
            const label = document.createElement('label');
            label.textContent = field;
            const select = document.querySelector('#choices').content.firstElementChild.cloneNode(true);
            fields.set(field, select);
            label.append(select);
            form.querySelector('div').append(label);
        }
        result.textContent = messages.found.replace(':count', entries.length);
        submit.disabled = !entries.length;
        form.onsubmit = async event => {
            event.preventDefault();
            submit.disabled = true;
            let saved = 0;
            try {
                for (let start = 0; start < entries.length; start += 500) {
                    const batch = entries.slice(start, start + 500).map(entry =>
                        ({...entry, season_id: Number(fields.get(entry.field).value)}));
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {'Content-Type':'application/json', Accept:'application/json','X-CSRF-TOKEN':form.elements._token.value},
                        body: JSON.stringify({entries:batch}),
                    });
                    if (!response.ok) throw new Error();
                    const data = await response.json();
                    if (!Number.isInteger(data.saved)) throw new Error();
                    saved += data.saved;
                }
                result.textContent = messages.saved.replace(':new', saved).replace(':old', entries.length - saved);
                clear.hidden = false;
            } catch {
                result.textContent = messages.failed;
                submit.disabled = false;
            }
        };
        clear.onclick = () => {
            if (!confirm(messages.confirm)) return;
            try {
                if (JSON.stringify(loadEntries(localStorage)) !== JSON.stringify(entries)) throw new Error();
                saveEntries(localStorage, []);
                clear.hidden = true;
                result.textContent += ' ' + messages.cleared;
            } catch {
                result.textContent = messages.changed;
            }
        };
    } catch {
        result.textContent = messages.unreadable;
    }
}

for (const map of document.querySelectorAll('[data-map]')) {
    const source = map.querySelector('textarea,input');
    const svg = map.querySelector('svg');
    const fields = map.closest('form')?.elements;
    const points = JSON.parse(source.value || 'null')?.coordinates[0].slice(0,-1) ?? [];
    function draw() {
        const lat = Number(fields?.latitude.value ?? points[0]?.[1]);
        const lng = Number(fields?.longitude.value ?? points[0]?.[0]);
        const east = 111195*Math.cos(lat*Math.PI/180);
        const metres = points.map(([x,y])=>[(x-lng)*east,(lat-y)*111195]);
        const scale = fields ? 1 : 135/Math.max(1,...metres.flat().map(Math.abs));
        svg.replaceChildren();
        if (fields) {
            const grid = document.createElementNS(svg.namespaceURI,'path');
            grid.setAttribute('stroke','#cadac8');
            grid.setAttribute('d', Array.from({length:21},(_,i)=>'M'+i*20+' 0v300 M0 '+(i*20+10)+'h400').join(' '));
            svg.append(grid);
        }
        const polygon = document.createElementNS(svg.namespaceURI,'polygon');
        polygon.setAttribute('points', metres.map(([x,y])=>[200+x*scale,150+y*scale].join(',')).join(' '));
        polygon.setAttribute('stroke','#166b39');
        polygon.setAttribute('fill','#166b3955');
        svg.append(polygon);
        if (fields) for (const [x,y] of metres) {
            const dot = document.createElementNS(svg.namespaceURI, "circle");
            dot.setAttribute("cx", 200+x);
            dot.setAttribute("cy", 150+y);
            dot.setAttribute("r", 3);
            dot.setAttribute("fill", "#166b39");
            svg.append(dot);
        }
    }
    draw();
    if (!fields) continue;
    map.querySelector('[data-reset]').onclick = () => {
        points.length = 0;
        source.value = '';
        draw();
    };
    svg.onclick = event => {
        if (!fields.latitude.value || !fields.longitude.value) return;
        const {x,y} = new DOMPoint(event.clientX,event.clientY).matrixTransform(svg.getScreenCTM().inverse());
        const lat = Number(fields.latitude.value);
        points.push([Number(fields.longitude.value)+(x-200)/(111195*Math.cos(lat*Math.PI/180)),lat+(150-y)/111195]);
        source.value = JSON.stringify({type:'Polygon',coordinates:[[...points,points[0]]]});
        draw();
    };
}
