// Lifecycle guards prevent an obsolete imagery request from replacing a newer layer.
export const createTileLoader = (tileLayer, timeout = 12000) => {
    const known = new Map();
    const describe = (layer) => {
        if (!layer.metadata) return Promise.resolve({});
        if (!known.has(layer.metadata)) {
            const request = fetch(layer.metadata, {
                referrerPolicy: 'strict-origin-when-cross-origin', signal: AbortSignal.timeout(timeout),
            }).then((response) => {
                if (response.ok) return response.json();
                throw Object.assign(new Error('Map metadata'), { refused: [401, 403].includes(response.status) });
            });
            request.catch(() => known.delete(layer.metadata));
            known.set(layer.metadata, request);
        }
        return known.get(layer.metadata);
    };

    return async (map, layer, { active, ready, partial, busy, failed }) => {
        let info;
        try {
            info = await describe(layer);
        } catch (error) {
            if (active()) failed(Boolean(error.refused));
            return null;
        }
        if (!active()) return null;
        const large = layer.tileSize === 512;
        const tiles = tileLayer(layer.url, {
            attribution: info.attribution ?? layer.attribution, tileSize: layer.tileSize,
            zoomOffset: large ? -1 : 0, maxZoom: 20,
            maxNativeZoom: Math.min(20, (info.maxzoom ?? layer.maxZoom) + (large ? 1 : 0)),
            referrerPolicy: 'strict-origin-when-cross-origin',
        });
        let loaded = false;
        let missed = false;
        let timer;
        const stop = () => {
            clearTimeout(timer);
            if (active() && !loaded && map.hasLayer(tiles)) failed(false);
        };
        tiles.on('loading', () => { if (active()) { missed = false; busy?.(true); } });
        tiles.on('tileload', () => {
            if (!active()) return;
            if (!loaded) ready?.();
            loaded = true;
            clearTimeout(timer);
        });
        tiles.on('tileerror', () => { if (active()) missed = true; });
        tiles.on('load', () => {
            if (!active()) return;
            busy?.(false);
            if (loaded) partial?.(missed);
            else setTimeout(stop);
        });
        tiles.on('remove', () => { clearTimeout(timer); if (active()) busy?.(false); });
        timer = setTimeout(stop, timeout);
        return tiles.addTo(map);
    };
};
