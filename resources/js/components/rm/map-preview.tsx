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

    // With several provinces on screen, show one pin for each to avoid pile-ups.
    const provinces = [...new Set(listings.map((l) => l.province))];
    const pins =
        provinces.length > 1
            ? provinces.map((province) => {
                  const inside = listings.filter(
                      (l) => l.province === province,
                  );
                  const average = (values: number[]) =>
                      values.reduce((sum, v) => sum + v, 0) / values.length;

                  return {
                      key: province,
                      href: `${path('/ilanlar')}?view=map&province=${encodeURIComponent(province)}`,
                      label: `${province} · ${inside.length}`,
                      title: province,
                      lat: average(inside.map((l) => l.lat)),
                      lng: average(inside.map((l) => l.lng)),
                  };
              })
            : listings.map((l) => ({
                  key: String(l.id),
                  href: path(`/ilan/${l.slug}`),
                  label: format.money(l.rent),
                  title: `${l.neighborhood}, ${l.district}`,
                  lat: l.lat,
                  lng: l.lng,
              }));

    const scale = (values: number[], value: number) => {
        const min = Math.min(...values);
        const span = Math.max(...values) - min;

        return span === 0 ? 50 : 15 + ((value - min) / span) * 70;
    };
    const lats = pins.map((p) => p.lat);
    const lngs = pins.map((p) => p.lng);

    return (
        <div
            dir="ltr"
            className="relative h-[28rem] overflow-hidden rounded-xl border bg-secondary bg-[linear-gradient(var(--border)_1px,transparent_1px),linear-gradient(90deg,var(--border)_1px,transparent_1px)] bg-size-[48px_48px]"
        >
            {pins.map((pin) => (
                <Link
                    key={pin.key}
                    href={pin.href}
                    style={{
                        left: `${scale(lngs, pin.lng)}%`,
                        top: `${100 - scale(lats, pin.lat)}%`,
                    }}
                    className="absolute flex -translate-x-1/2 -translate-y-full items-center gap-1 rounded-full border bg-card px-2 py-1 text-xs font-semibold whitespace-nowrap shadow-md hover:z-10 hover:bg-primary hover:text-primary-foreground focus:z-10"
                    title={pin.title}
                >
                    <MapPin className="size-3.5" aria-hidden />
                    {pin.label}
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
