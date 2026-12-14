import { Link } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { NoPhotos } from '@/components/rm/gallery';
import { MapFrame } from '@/components/rm/map-frame';
import { useFormat } from '@/lib/format';
import { usePublicPath, useT } from '@/lib/i18n';
import { useMap, useMapSettings } from '@/lib/map';
import type { MapMarker } from '@/types/listing';

type Located = MapMarker & { lat: number; lng: number };

function Results({ markers }: { markers: Located[] }) {
    const t = useT();
    const format = useFormat();
    const path = usePublicPath();
    const [selected, setSelected] = useState<Located[]>([]);
    const { ref, loaded, failed } = useMap({ lat: 39, lng: 35, zoom: 5 });

    useEffect(() => {
        if (!loaded || !markers.length) {
            return;
        }

        const { map, lib } = loaded;
        let drawn: { remove: () => void }[] = [];

        // Homes that would overlap on screen share one marker, so that every
        // home can be reached at any zoom.
        const draw = () => {
            drawn.forEach((marker) => marker.remove());
            const groups: { x: number; y: number; items: Located[] }[] = [];
            markers.forEach((m) => {
                const at = map.project([m.lng, m.lat]);
                const near = groups.find(
                    (g) => Math.hypot(g.x - at.x, g.y - at.y) < 56,
                );

                if (near) {
                    near.items.push(m);
                } else {
                    groups.push({ x: at.x, y: at.y, items: [m] });
                }
            });
            drawn = groups.map(({ items }) => {
                const [first] = items;
                const approximate = items.some((m) => m.location === 'area');
                const button = document.createElement('button');
                button.type = 'button';
                button.dataset.test = 'marker';
                button.className =
                    'cursor-pointer rounded-full border-2 px-2 py-1 text-xs font-bold whitespace-nowrap shadow-md ' +
                    (approximate
                        ? 'border-white bg-primary text-primary-foreground'
                        : 'border-dashed border-primary bg-white text-black');
                button.textContent =
                    items.length > 1
                        ? String(items.length)
                        : format.money(first.rent);
                button.setAttribute(
                    'aria-label',
                    `${first.neighborhood}, ${first.district}: ${button.textContent}`,
                );
                button.addEventListener('click', () => setSelected(items));

                return new lib.Marker({ element: button })
                    .setLngLat([first.lng, first.lat])
                    .addTo(map);
            });
        };

        const bounds = new lib.LngLatBounds();
        markers.forEach((m) => bounds.extend([m.lng, m.lat]));
        map.fitBounds(bounds, { padding: 48, maxZoom: 13, duration: 0 });
        draw();
        map.on('zoomend', draw);

        return () => {
            map.off('zoomend', draw);
            drawn.forEach((marker) => marker.remove());
            setSelected([]);
        };
        // format is rebuilt on every render; markers only change with a search.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [loaded, markers]);

    return (
        <div className="grid gap-3">
            <MapFrame
                mapRef={ref}
                failed={failed}
                className="h-[60svh] min-h-80"
            />
            {selected.length > 0 && (
                <ul
                    aria-live="polite"
                    className="grid max-h-80 gap-2 overflow-y-auto"
                >
                    {selected.map((m) => (
                        <li key={m.id}>
                            <Link
                                href={path(`/ilan/${m.slug}`)}
                                data-test="preview"
                                className="flex items-center gap-3 rounded-xl border bg-card p-2 hover:bg-accent"
                            >
                                <span className="h-16 w-20 shrink-0 overflow-hidden rounded-md">
                                    {m.image ? (
                                        <img
                                            src={m.image}
                                            alt=""
                                            className="size-full object-cover"
                                        />
                                    ) : (
                                        <NoPhotos />
                                    )}
                                </span>
                                <span className="grid min-w-0">
                                    <span className="font-semibold">
                                        {format.money(m.rent)}{' '}
                                        <span className="text-xs font-normal text-muted-foreground">
                                            {t('price.per_month')}
                                        </span>
                                    </span>
                                    <span className="truncate text-sm">
                                        {t(`category.${m.category}`)} ·{' '}
                                        <bdi>
                                            {m.neighborhood}, {m.district}
                                        </bdi>
                                    </span>
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

export function SearchMap({
    markers,
    total,
}: {
    markers: MapMarker[];
    total: number;
}) {
    const t = useT();
    const { available } = useMapSettings();
    const located = useMemo(
        () =>
            markers.filter(
                (m): m is Located => m.lat !== null && m.lng !== null,
            ),
        [markers],
    );

    if (!available) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm">
                {t('map.unavailable')}
            </p>
        );
    }

    return (
        <div className="grid gap-2">
            <p className="text-sm text-muted-foreground">
                {t('map.markers_note')}
                {total > markers.length &&
                    ` ${t('map.limited', { count: markers.length })}`}
            </p>
            <Results markers={located} />
        </div>
    );
}
