import {
    Briefcase,
    Bus,
    ChevronDown,
    ChevronUp,
    Coffee,
    Dumbbell,
    GraduationCap,
    HeartPulse,
    Hospital,
    Landmark,
    Library,
    Mail,
    MapPin,
    Pill,
    Route,
    RefreshCw,
    School,
    Ship,
    Signpost,
    ShoppingBag,
    ShoppingBasket,
    Stethoscope,
    Store,
    Train,
    TrainFront,
    TramFront,
    TreePine,
    Utensils,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/lib/format';
import { useLocale, useT } from '@/lib/i18n';

type Item = {
    id?: string;
    inside?: boolean;
    landmark?: boolean;
    category: string;
    name?: string;
    names?: Record<string, string>;
    distance: number;
    primary: boolean;
};

type Group = { group: string; items: Item[] };

type Nearby = {
    status: 'ok' | 'no_location' | 'unavailable';
    groups: Group[];
    as_of: string | null;
};

// The server decides which places are shown; only icons and colours are chosen here.
const SECTIONS: Record<string, { icon: LucideIcon; tone: string }> = {
    essentials: { icon: ShoppingBasket, tone: 'tone-green' },
    transport: { icon: TrainFront, tone: 'tone-blue' },
    education: { icon: GraduationCap, tone: 'tone-purple' },
    healthcare: { icon: HeartPulse, tone: 'tone-coral' },
    shopping: { icon: ShoppingBag, tone: 'tone-amber' },
    attractions: { icon: Landmark, tone: 'tone-teal' },
};

const ICONS: Record<string, LucideIcon> = {
    supermarket_bim: ShoppingBasket,
    supermarket_a101: ShoppingBasket,
    supermarket_sok: ShoppingBasket,
    supermarket: ShoppingBasket,
    post_office: Mail,
    metro: TrainFront,
    metrobus: Bus,
    tram: TramFront,
    train_station: Train,
    ferry: Ship,
    bus_stop: Bus,
    university: GraduationCap,
    college: School,
    school: School,
    library: Library,
    hospital: Hospital,
    clinic: Stethoscope,
    pharmacy: Pill,
    mall: Store,
    park: TreePine,
    gym: Dumbbell,
    restaurant: Utensils,
    cafe: Coffee,
    attraction: Landmark,
    // Curated landmarks, by kind.
    lm_landmark: Landmark,
    lm_street: Route,
    lm_square: Signpost,
    lm_district: MapPin,
    lm_business_district: Briefcase,
    lm_university: GraduationCap,
    lm_mall: Store,
    lm_hub: TrainFront,
    lm_bridge: Route,
};

type State =
    | { kind: 'idle' | 'loading' | 'error' }
    | { kind: 'ready'; data: Nearby };

/**
 * Mapped places near a home, loaded after the page has rendered, and only when
 * the section is about to be seen. The listing never waits for it.
 */
export function NearbyPlaces({ listingId }: { listingId: number }) {
    const t = useT();
    const format = useFormat();
    const { current } = useLocale();
    const holder = useRef<HTMLElement | null>(null);
    const [state, setState] = useState<State>({ kind: 'idle' });
    const [open, setOpen] = useState<Record<string, boolean>>({});

    const load = useCallback(() => {
        setState({ kind: 'loading' });
        const controller = new AbortController();

        fetch(`/listings/${listingId}/nearby`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            signal: controller.signal,
        })
            .then((response) => {
                if (!response.ok) {
                    throw new Error(String(response.status));
                }

                return response.json() as Promise<Nearby>;
            })
            .then((data) => setState({ kind: 'ready', data }))
            .catch((error: Error) => {
                if (error.name !== 'AbortError') {
                    setState({ kind: 'error' });
                }
            });

        return () => controller.abort();
    }, [listingId]);

    useEffect(() => {
        const element = holder.current;

        if (!element) {
            return;
        }

        let cancel: (() => void) | undefined;
        const watcher = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    watcher.disconnect();
                    cancel = load();
                }
            },
            { rootMargin: '400px' },
        );
        watcher.observe(element);

        return () => {
            watcher.disconnect();
            cancel?.();
        };
    }, [load]);

    const distance = (metres: number) =>
        t('nearby.away', {
            distance:
                metres < 1000
                    ? `${format.number(metres)} ${t('nearby.m')}`
                    : `${format.number(metres / 1000)} ${t('nearby.km')}`,
        });

    const message = (key: string) => (
        <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
            {t(key)}
        </p>
    );

    let body;

    if (
        state.kind === 'ready' &&
        state.data.status === 'ok' &&
        state.data.groups.length > 0
    ) {
        body = (
            <div className="grid gap-4 sm:grid-cols-2">
                {state.data.groups.map(({ group, items }) => {
                    const section = SECTIONS[group] ?? SECTIONS.essentials;
                    const Icon = section.icon;
                    const expanded = open[group] === true;
                    const shown = expanded
                        ? items
                        : items.filter((item) => item.primary);
                    const hidden =
                        items.length -
                        items.filter((item) => item.primary).length;

                    return (
                        <section
                            key={group}
                            className={`${section.tone} overflow-hidden rounded-xl border`}
                        >
                            <h3 className="flex items-center gap-3 bg-(--tint) px-4 py-3 font-semibold text-(--ink)">
                                <span className="grid size-9 shrink-0 place-items-center rounded-lg bg-(--solid) text-white">
                                    <Icon className="size-5" aria-hidden />
                                </span>
                                {t(`nearby.group_${group}`)}
                            </h3>
                            <ul className="grid divide-y px-4 text-sm">
                                {shown.map((item, index) => {
                                    const ItemIcon =
                                        ICONS[item.category] ?? Store;
                                    const label = t(
                                        `nearby.cat_${item.category}`,
                                    );

                                    return (
                                        <li
                                            key={
                                                item.id ??
                                                `${item.category}-${index}`
                                            }
                                            className="flex items-start gap-3 py-2.5"
                                        >
                                            <ItemIcon
                                                className="mt-0.5 size-4 shrink-0 text-(--solid)"
                                                aria-hidden
                                            />
                                            <span className="grid min-w-0 gap-0.5">
                                                <bdi className="font-medium break-words">
                                                    {item.names?.[current] ??
                                                        item.name ??
                                                        label}
                                                </bdi>
                                                <span className="text-xs text-muted-foreground">
                                                    {label} ·{' '}
                                                    {item.inside
                                                        ? t('nearby.inside')
                                                        : distance(
                                                              item.distance,
                                                          )}
                                                </span>
                                            </span>
                                        </li>
                                    );
                                })}
                            </ul>
                            {hidden > 0 && (
                                <div className="border-t px-2 py-1">
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() =>
                                            setOpen({
                                                ...open,
                                                [group]: !expanded,
                                            })
                                        }
                                        aria-expanded={expanded}
                                    >
                                        {expanded ? (
                                            <ChevronUp aria-hidden />
                                        ) : (
                                            <ChevronDown aria-hidden />
                                        )}
                                        {expanded
                                            ? t('nearby.less')
                                            : t('nearby.more', {
                                                  count: hidden,
                                              })}
                                    </Button>
                                </div>
                            )}
                        </section>
                    );
                })}
            </div>
        );
    } else if (state.kind === 'ready') {
        body = message(
            state.data.status === 'no_location'
                ? 'nearby.no_location'
                : state.data.status === 'unavailable'
                  ? 'nearby.unavailable'
                  : 'nearby.empty',
        );
    } else if (state.kind === 'error') {
        body = (
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                {t('nearby.error')}
                <Button variant="outline" size="sm" onClick={load}>
                    <RefreshCw aria-hidden />
                    {t('nearby.retry')}
                </Button>
            </div>
        );
    } else {
        body = (
            <div
                className="grid gap-4 sm:grid-cols-2"
                role="status"
                aria-label={t('nearby.loading')}
            >
                {[0, 1, 2, 3].map((n) => (
                    <div
                        key={n}
                        className="h-36 animate-pulse rounded-xl border bg-muted"
                    />
                ))}
            </div>
        );
    }

    return (
        <section
            ref={holder}
            className="grid gap-4 rounded-xl border bg-card p-4 shadow-xs sm:p-6"
            aria-labelledby="nearby-title"
        >
            <h2 id="nearby-title" className="text-lg font-semibold">
                {t('nearby.title')}
            </h2>
            {body}
            {state.kind === 'ready' && state.data.status === 'ok' && (
                <div className="grid gap-1 text-xs text-muted-foreground">
                    <p>{t('nearby.distance_note')}</p>
                    <p>
                        {t('nearby.source')}{' '}
                        <a
                            href="https://www.openstreetmap.org/copyright"
                            target="_blank"
                            rel="noopener noreferrer"
                            className="underline underline-offset-2"
                        >
                            © OpenStreetMap
                        </a>
                        {state.data.as_of &&
                            ` · ${t('nearby.as_of', { date: format.date(state.data.as_of) })}`}
                    </p>
                </div>
            )}
        </section>
    );
}
