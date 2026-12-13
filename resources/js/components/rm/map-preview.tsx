import { Link } from '@inertiajs/react';
import { MapPin } from 'lucide-react';
import { useFormat } from '@/lib/format';
import { usePublicPath, useT } from '@/lib/i18n';
import type { Listing } from '@/types/listing';

/**
 * Stand-in for Google Maps until it is connected: pins are placed by their
 * relative coordinates. Geography is never mirrored in RTL.
 */
export function MapPreview({ listings }: { listings: Listing[] }) {
    const t = useT();
    const format = useFormat();
    const path = usePublicPath();

    const scale = (values: number[], value: number) => {
        const min = Math.min(...values);
        const span = Math.max(...values) - min;

        return span === 0 ? 50 : 12 + ((value - min) / span) * 76;
    };
    const lats = listings.map((l) => l.lat);
    const lngs = listings.map((l) => l.lng);

    return (
        <div
            dir="ltr"
            className="relative h-[28rem] overflow-hidden rounded-xl border bg-secondary bg-[linear-gradient(var(--border)_1px,transparent_1px),linear-gradient(90deg,var(--border)_1px,transparent_1px)] bg-size-[48px_48px]"
        >
            {listings.map((listing) => (
                <Link
                    key={listing.id}
                    href={path(`/ilan/${listing.slug}`)}
                    style={{
                        left: `${scale(lngs, listing.lng)}%`,
                        top: `${100 - scale(lats, listing.lat)}%`,
                    }}
                    className="absolute flex -translate-x-1/2 -translate-y-full items-center gap-1 rounded-full border bg-card px-2 py-1 text-xs font-semibold whitespace-nowrap shadow-md hover:z-10 hover:bg-primary hover:text-primary-foreground focus:z-10"
                    title={`${listing.neighborhood}, ${listing.district}`}
                >
                    <MapPin className="size-3.5" aria-hidden />
                    {format.money(listing.rent)}
                </Link>
            ))}
            <p
                dir="auto"
                className="absolute inset-x-3 bottom-3 rounded-md bg-card/95 p-2 text-center text-xs text-muted-foreground"
            >
                {t('map.preview_note')}
            </p>
        </div>
    );
}
