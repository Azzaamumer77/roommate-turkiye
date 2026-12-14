import { MapPin } from 'lucide-react';
import { useEffect, useState } from 'react';
import { MapFrame } from '@/components/rm/map-frame';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { drawArea, publicPoint, useMap, useMapSettings } from '@/lib/map';
import type { Point } from '@/lib/map';

type Props = {
    province: string;
    district: string;
    /** The saved or confirmed pin. */
    value: Point | null;
    onChange: (value: Point | null) => void;
};

const country = { lat: 39, lng: 35 };

function Picker({ province, district, value, onChange }: Props) {
    const t = useT();
    const settings = useMapSettings();
    const [pending, setPending] = useState(value);
    const { ref, loaded, failed } = useMap(
        value ? { ...value, zoom: 14 } : { ...country, zoom: 5 },
    );
    const place = district
        ? `district=${district}`
        : province
          ? `province=${province}`
          : null;
    const changed =
        pending !== null &&
        (pending.lat !== value?.lat || pending.lng !== value?.lng);

    // Without a pin, show the chosen district.
    useEffect(() => {
        if (!loaded || value || !place) {
            return;
        }

        const controller = new AbortController();
        fetch(`/locations/center?${place}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((response) => response.json())
            .then((center: Point | null) => {
                if (center) {
                    loaded.map.jumpTo({
                        center: [center.lng, center.lat],
                        zoom: district ? 13 : 10,
                    });
                }
            })
            .catch(() => undefined);

        return () => controller.abort();
    }, [loaded, place, district, value]);

    useEffect(() => {
        if (!loaded) {
            return;
        }

        const choose = (event: { lngLat: { lat: number; lng: number } }) =>
            setPending({
                lat: Number(event.lngLat.lat.toFixed(6)),
                lng: Number(event.lngLat.lng.toFixed(6)),
            });
        loaded.map.on('click', choose);

        return () => {
            loaded.map.off('click', choose);
        };
    }, [loaded]);

    useEffect(() => {
        if (!loaded) {
            return;
        }

        drawArea(
            loaded,
            pending ? publicPoint(pending, settings) : null,
            settings.radius,
        );

        if (!pending) {
            return;
        }

        const marker = new loaded.lib.Marker({
            draggable: true,
            color: '#e8743b',
        })
            .setLngLat([pending.lng, pending.lat])
            .addTo(loaded.map);
        marker.on('dragend', () => {
            const at = marker.getLngLat();
            setPending({
                lat: Number(at.lat.toFixed(6)),
                lng: Number(at.lng.toFixed(6)),
            });
        });

        return () => {
            marker.remove();
        };
    }, [loaded, pending, settings]);

    return (
        <div className="grid gap-2">
            <p className="text-sm text-muted-foreground">
                {t('map.picker_help')}
            </p>
            <MapFrame mapRef={ref} failed={failed} className="h-80" />
            <div className="flex flex-wrap items-center gap-2">
                <Button
                    type="button"
                    disabled={!changed}
                    onClick={() => onChange(pending)}
                >
                    {t('map.confirm')}
                </Button>
                {(pending || value) && (
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => {
                            setPending(null);
                            onChange(null);
                        }}
                    >
                        {t('map.remove_pin')}
                    </Button>
                )}
            </div>
            {value && !changed && (
                <p role="status" className="text-sm font-medium text-primary">
                    {t('map.confirmed')}
                </p>
            )}
        </div>
    );
}

/** Lets a publisher place the pin. Only its approximate area is ever public. */
export function LocationPicker(props: Props) {
    const t = useT();
    const { available } = useMapSettings();
    const [open, setOpen] = useState(false);

    if (!available) {
        return (
            <p className="text-sm text-muted-foreground">
                {t('map.unavailable')}
            </p>
        );
    }

    return open ? (
        <Picker {...props} />
    ) : (
        <Button
            type="button"
            variant="outline"
            className="justify-self-start"
            onClick={() => setOpen(true)}
        >
            <MapPin aria-hidden />
            {t('map.set_pin')}
        </Button>
    );
}
