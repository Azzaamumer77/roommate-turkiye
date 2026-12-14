/**
 * The only place that knows how a map is drawn. Which provider is used comes
 * from the server (config/maps.php), so switching it changes no screen.
 * MapLibre is downloaded only when a map is actually opened.
 */
import { usePage } from '@inertiajs/react';
import type * as MapLibre from 'maplibre-gl';
import { useEffect, useState } from 'react';

export type MapSettings = {
    style: string | null;
    tiles: string | null;
    attribution: string | null;
    cellLat: number;
    cellLng: number;
    radius: number;
};

export type Point = { lat: number; lng: number };

export type LoadedMap = { map: MapLibre.Map; lib: typeof MapLibre };

export function useMapSettings(): MapSettings & { available: boolean } {
    const { map } = usePage().props;

    return { ...map, available: Boolean(map.style || map.tiles) };
}

/** Draws a map into the element once it is mounted. */
export function useMap(start: Point & { zoom: number; maxZoom?: number }) {
    const settings = useMapSettings();
    const [element, setElement] = useState<HTMLDivElement | null>(null);
    const [loaded, setLoaded] = useState<LoadedMap | null>(null);
    const [failed, setFailed] = useState(false);
    // Where it opens; later moves are made on the map itself.
    const [initial] = useState(start);
    const { style, tiles, attribution } = settings;

    useEffect(() => {
        if (!element || (!style && !tiles)) {
            return;
        }

        let cancelled = false;
        let map: MapLibre.Map | undefined;
        let timer: number | undefined;

        const open = async () => {
            const [lib, worker] = await Promise.all([
                import('maplibre-gl'),
                import('maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url'),
                import('maplibre-gl/dist/maplibre-gl.css'),
            ]);

            if (cancelled) {
                return;
            }

            lib.setWorkerUrl(worker.default);
            const created = new lib.Map({
                container: element,
                style: style ?? {
                    version: 8,
                    sources: {
                        base: {
                            type: 'raster',
                            tiles: [tiles as string],
                            tileSize: 256,
                        },
                    },
                    layers: [{ id: 'base', type: 'raster', source: 'base' }],
                },
                center: [initial.lng, initial.lat],
                zoom: initial.zoom,
                maxZoom: initial.maxZoom ?? 18,
                attributionControl: {
                    compact: true,
                    customAttribution: attribution ?? undefined,
                },
                dragRotate: false,
                pitchWithRotate: false,
            });
            map = created;
            created.addControl(
                new lib.NavigationControl({ showCompass: false }),
                'top-right',
            );
            timer = window.setTimeout(() => setFailed(true), 25000);
            created.once('load', () => {
                window.clearTimeout(timer);
                setFailed(false);
                setLoaded({ map: created, lib });
            });
        };

        open().catch(() => setFailed(true));

        return () => {
            cancelled = true;
            window.clearTimeout(timer);
            map?.remove();
            setLoaded(null);
        };
    }, [element, style, tiles, attribution, initial]);

    return { ref: setElement, loaded, failed };
}

/** The fixed grid square of a pin, as the server computes it. */
export function publicPoint(pin: Point, settings: MapSettings): Point {
    const snap = (value: number, cell: number) =>
        (Math.floor(value / cell) + 0.5) * cell;

    return {
        lat: snap(pin.lat, settings.cellLat),
        lng: snap(pin.lng, settings.cellLng),
    };
}

/** Draws, moves or (with null) clears the circle of an approximate area. */
export function drawArea(
    { map }: LoadedMap,
    center: Point | null,
    metres: number,
) {
    const ring = center
        ? Array.from({ length: 65 }, (_, i) => {
              const angle = (i / 64) * 2 * Math.PI;
              const lat = center.lat + (metres / 111320) * Math.sin(angle);
              const lng =
                  center.lng +
                  (metres / (111320 * Math.cos((center.lat * Math.PI) / 180))) *
                      Math.cos(angle);

              return [lng, lat];
          })
        : [];
    const data = {
        type: 'FeatureCollection' as const,
        features: center
            ? [
                  {
                      type: 'Feature' as const,
                      properties: {},
                      geometry: {
                          type: 'Polygon' as const,
                          coordinates: [ring],
                      },
                  },
              ]
            : [],
    };
    const source = map.getSource<MapLibre.GeoJSONSource>('area');

    if (source) {
        void source.setData(data);

        return;
    }

    map.addSource('area', { type: 'geojson', data });
    map.addLayer({
        id: 'area-fill',
        type: 'fill',
        source: 'area',
        paint: { 'fill-color': '#07616a', 'fill-opacity': 0.18 },
    });
    map.addLayer({
        id: 'area-line',
        type: 'line',
        source: 'area',
        paint: { 'line-color': '#07616a', 'line-width': 2 },
    });
}
