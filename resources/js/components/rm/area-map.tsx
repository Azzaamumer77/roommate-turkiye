import { Map as MapIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import { MapFrame } from '@/components/rm/map-frame';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { drawArea, useMap, useMapSettings } from '@/lib/map';
import type { Point } from '@/lib/map';

type Props = Point & { location: 'area' | 'district' };

function Area({ lat, lng, location }: Props) {
    const { radius } = useMapSettings();
    const { ref, loaded, failed } = useMap({
        lat,
        lng,
        zoom: location === 'area' ? 13 : 11,
        // Closer would suggest a precision that is not there.
        maxZoom: 14,
    });

    useEffect(() => {
        if (loaded && location === 'area') {
            drawArea(loaded, { lat, lng }, radius);
        }
    }, [loaded, lat, lng, location, radius]);

    return <MapFrame mapRef={ref} failed={failed} className="h-72" />;
}

/** A listing's approximate place, loaded only when asked for. */
export function AreaMap(props: Props) {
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
        <Area {...props} />
    ) : (
        <Button
            variant="outline"
            className="justify-self-start"
            onClick={() => setOpen(true)}
        >
            <MapIcon aria-hidden />
            {t('map.show')}
        </Button>
    );
}
