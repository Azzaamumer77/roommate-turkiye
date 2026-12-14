import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** The box a map is drawn in, with its credit. Geography is never mirrored. */
export function MapFrame({
    mapRef,
    failed,
    className,
}: {
    mapRef: (element: HTMLDivElement | null) => void;
    failed: boolean;
    className?: string;
}) {
    const t = useT();

    return (
        <div className="grid gap-1">
            {failed && (
                <p role="alert" className="text-sm text-destructive">
                    {t('map.failed')}
                </p>
            )}
            <div
                dir="ltr"
                className={cn(
                    'overflow-hidden rounded-xl border bg-secondary text-black',
                    className,
                )}
            >
                <div ref={mapRef} className="size-full" data-test="map" />
            </div>
            <p dir="ltr" className="text-end text-xs text-muted-foreground">
                <a
                    href="https://www.openstreetmap.org/copyright"
                    target="_blank"
                    rel="noopener noreferrer"
                    className="underline"
                >
                    © OpenStreetMap contributors
                </a>
            </p>
        </div>
    );
}
