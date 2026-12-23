import { Link } from '@inertiajs/react';
import { ChartNoAxesColumn, Home, type LucideIcon } from 'lucide-react';
import { type ReactNode, useId } from 'react';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/* Building blocks shared by the admin, publisher and account dashboards.
   Colours come from the .tone-* and .dash-* rules in app.css. */

export type Hue =
    | 'blue'
    | 'teal'
    | 'purple'
    | 'amber'
    | 'coral'
    | 'green'
    | 'grey';

export type Day = { date: string; value: number };

export function Hero({
    variant,
    eyebrow,
    title,
    text,
    actions,
    metrics,
}: {
    variant: 'admin' | 'publisher' | 'seeker';
    eyebrow: ReactNode;
    title: ReactNode;
    text: ReactNode;
    actions?: ReactNode;
    metrics: { icon: LucideIcon; label: string; value: number }[];
}) {
    const format = useFormat();

    return (
        <section className={cn('dash-hero', `dash-hero-${variant}`)}>
            <div className="grid min-w-0 gap-3">
                <p className="text-sm font-semibold text-[#ffc27d]">
                    {eyebrow}
                </p>
                <h1 className="text-2xl leading-tight font-bold sm:text-3xl">
                    {title}
                </h1>
                <p className="max-w-xl text-sm text-white/85">{text}</p>
                {actions && (
                    <div className="flex flex-wrap gap-2 pt-1">{actions}</div>
                )}
            </div>
            <ul className="grid grid-cols-3 gap-2 sm:gap-3">
                {metrics.map(({ icon: Icon, label, value }) => (
                    <li key={label} className="dash-glass">
                        <Icon className="size-5 text-[#ffc27d]" aria-hidden />
                        <span className="text-2xl font-bold tabular-nums sm:text-3xl">
                            {format.number(value)}
                        </span>
                        <span className="text-xs text-white/85">{label}</span>
                    </li>
                ))}
            </ul>
        </section>
    );
}

export function HeroButton({
    href,
    icon: Icon,
    primary,
    children,
}: {
    href: string;
    icon: LucideIcon;
    primary?: boolean;
    children: ReactNode;
}) {
    return (
        <Link
            href={href}
            className={cn(
                'inline-flex min-h-10 items-center gap-2 rounded-lg px-4 text-sm font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none',
                primary
                    ? 'bg-[#f28c28] text-[#231204] hover:bg-[#ffa044]'
                    : 'border border-white/30 bg-white/10 text-white hover:bg-white/20',
            )}
        >
            <Icon className="size-4" aria-hidden />
            {children}
        </Link>
    );
}

export function Tile({
    hue,
    icon: Icon,
    label,
    value,
    href,
    note,
}: {
    hue: Hue;
    icon: LucideIcon;
    label: string;
    value: number;
    href?: string | null;
    note?: ReactNode;
}) {
    const format = useFormat();
    const body = (
        <>
            <span className="flex items-start justify-between gap-2">
                <span className="text-3xl leading-none font-bold tabular-nums">
                    {format.number(value)}
                </span>
                <span className="dash-chip">
                    <Icon className="size-5" aria-hidden />
                </span>
            </span>
            <span className="text-sm font-semibold">{label}</span>
            {note && <span className="dash-tile-note">{note}</span>}
        </>
    );
    const className = cn('dash-tile', `tone-${hue}`);

    return href ? (
        <Link href={href} className={cn(className, 'dash-tile-link')}>
            {body}
        </Link>
    ) : (
        <div className={className}>{body}</div>
    );
}

export function Panel({
    hue = 'blue',
    icon: Icon,
    title,
    action,
    className,
    tinted,
    strong,
    children,
}: {
    hue?: Hue;
    icon: LucideIcon;
    title: ReactNode;
    action?: { href: string; label: string } | null;
    className?: string;
    tinted?: boolean;
    strong?: boolean;
    children: ReactNode;
}) {
    return (
        <section
            className={cn(
                'dash-panel',
                `tone-${hue}`,
                tinted && 'dash-panel-tinted',
                strong && 'dash-panel-strong',
                className,
            )}
        >
            <header className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="flex items-center gap-2.5 text-[15px] font-bold">
                    <span className="dash-chip dash-chip-sm">
                        <Icon className="size-4" aria-hidden />
                    </span>
                    {title}
                </h2>
                {action && (
                    <Link
                        href={action.href}
                        className="dash-link text-sm font-semibold hover:underline"
                    >
                        {action.label}
                    </Link>
                )}
            </header>
            {children}
        </section>
    );
}

/** Shown instead of a chart when nothing has been recorded: never a flat line made to look like data. */
export function EmptyChart({ label }: { label?: string }) {
    const t = useT();

    return (
        <div
            role="img"
            aria-label={label}
            className="grid min-h-36 content-center justify-items-center gap-2 rounded-xl border border-dashed p-4 text-center"
        >
            <span className="dash-chip">
                <ChartNoAxesColumn className="size-5" aria-hidden />
            </span>
            <p className="text-sm font-semibold">{t('dash.no_data')}</p>
            <p className="text-xs text-muted-foreground">
                {t('dash.no_data_hint')}
            </p>
        </div>
    );
}

/** Days under a chart, and a value on hover or focus for every day. */
function DayLayer({ rows }: { rows: Day[] }) {
    const format = useFormat();

    return (
        <div className="absolute inset-0 flex">
            {rows.map((row) => (
                <span
                    key={row.date}
                    role="img"
                    tabIndex={0}
                    aria-label={`${format.date(row.date)}: ${format.number(row.value)}`}
                    className="group relative h-full min-w-0 flex-1 outline-none hover:bg-(--solid)/10 focus-visible:bg-(--solid)/15"
                >
                    <span className="pointer-events-none absolute start-1/2 top-0 z-10 hidden -translate-x-1/2 rounded-md border bg-popover px-2 py-1 text-xs whitespace-nowrap text-popover-foreground shadow-md group-first:start-0 group-first:translate-x-0 group-last:start-auto group-last:end-0 group-last:translate-x-0 group-hover:block group-focus-visible:block rtl:translate-x-1/2">
                        {format.date(row.date)} ·{' '}
                        <b>{format.number(row.value)}</b>
                    </span>
                </span>
            ))}
        </div>
    );
}

export function Trend({
    rows,
    label,
    kind = 'area',
}: {
    rows: Day[];
    label: string;
    kind?: 'area' | 'columns';
}) {
    const format = useFormat();
    const gradient = useId();
    const max = Math.max(...rows.map((row) => row.value), 1);
    const total = rows.reduce((sum, row) => sum + row.value, 0);
    const points = rows.map(
        (row, i) =>
            `${((i + 0.5) / rows.length) * 100},${100 - (row.value / max) * 92}`,
    );
    const first = points[0]?.split(',')[0];
    const last = points[points.length - 1]?.split(',')[0];

    if (total === 0) {
        return <EmptyChart label={label} />;
    }

    return (
        <figure aria-label={label} className="grid gap-2">
            <p className="flex items-baseline justify-between gap-2">
                <span className="text-2xl font-bold tabular-nums">
                    {format.number(total)}
                </span>
                <span className="text-xs text-muted-foreground tabular-nums">
                    ↑ {format.number(max)}
                </span>
            </p>
            <div className="relative h-36 border-b">
                <svg
                    viewBox="0 0 100 100"
                    preserveAspectRatio="none"
                    className="size-full rtl:-scale-x-100"
                    aria-hidden
                >
                    <defs>
                        <linearGradient
                            id={gradient}
                            x1="0"
                            y1="0"
                            x2="0"
                            y2="1"
                        >
                            <stop
                                offset="0%"
                                stopColor="var(--solid)"
                                stopOpacity="0.45"
                            />
                            <stop
                                offset="100%"
                                stopColor="var(--solid)"
                                stopOpacity="0.03"
                            />
                        </linearGradient>
                    </defs>
                    {kind === 'area' ? (
                        <>
                            <polygon
                                points={`${first},100 ${points.join(' ')} ${last},100`}
                                fill={`url(#${gradient})`}
                            />
                            <polyline
                                points={points.join(' ')}
                                fill="none"
                                stroke="var(--solid)"
                                strokeWidth="2.5"
                                strokeLinejoin="round"
                                vectorEffect="non-scaling-stroke"
                            />
                        </>
                    ) : (
                        rows.map((row, i) => (
                            <rect
                                key={row.date}
                                x={(i / rows.length) * 100 + 1}
                                width={100 / rows.length - 2}
                                y={100 - (row.value / max) * 92}
                                height={(row.value / max) * 92}
                                fill="var(--solid)"
                            />
                        ))
                    )}
                </svg>
                <DayLayer rows={rows} />
            </div>
            <figcaption className="flex justify-between gap-2 text-xs text-muted-foreground">
                <span>{rows.length > 0 && format.date(rows[0].date)}</span>
                <span>
                    {rows.length > 0 && format.date(rows[rows.length - 1].date)}
                </span>
            </figcaption>
        </figure>
    );
}

const statusColour: Record<string, string> = {
    published: '#12805c',
    approved: '#1c8fbf',
    submitted: '#e07b12',
    rejected: '#c0362c',
    expired: '#9a7b00',
    paused: '#3156c8',
    rented: '#8250c4',
    draft: '#7c879b',
    suspended: '#8c2f6a',
    hidden: '#9aa3b2',
};

/** Share of each status, with every value written beside it. */
export function StatusDonut({
    rows,
}: {
    rows: { status: string; value: number }[];
}) {
    const t = useT();
    const format = useFormat();
    const total = rows.reduce((sum, row) => sum + row.value, 0);

    if (total === 0) {
        return <EmptyChart />;
    }

    const arcs = rows.map((row, i) => ({
        ...row,
        share: (row.value / Math.max(total, 1)) * 100,
        before:
            (rows.slice(0, i).reduce((sum, r) => sum + r.value, 0) /
                Math.max(total, 1)) *
            100,
    }));

    return (
        <div className="flex flex-wrap items-center justify-center gap-5">
            <div className="relative size-40 shrink-0">
                <svg
                    viewBox="0 0 42 42"
                    className="size-full -rotate-90"
                    aria-hidden
                >
                    {arcs.map((arc) => (
                        <circle
                            key={arc.status}
                            cx="21"
                            cy="21"
                            r="15.9155"
                            fill="none"
                            stroke={statusColour[arc.status] ?? '#7c879b'}
                            strokeWidth="6"
                            strokeDasharray={`${Math.max(arc.share - 0.6, 0.4)} ${100 - Math.max(arc.share - 0.6, 0.4)}`}
                            strokeDashoffset={-arc.before}
                        />
                    ))}
                </svg>
                <p className="absolute inset-0 grid place-content-center text-center">
                    <span className="text-3xl font-bold tabular-nums">
                        {format.number(total)}
                    </span>
                </p>
            </div>
            <ul className="grid min-w-40 flex-1 gap-1.5 text-sm">
                {rows.map((row) => (
                    <li key={row.status} className="flex items-center gap-2">
                        <span
                            className="size-3 shrink-0 rounded-sm"
                            style={{
                                background:
                                    statusColour[row.status] ?? '#7c879b',
                            }}
                            aria-hidden
                        />
                        <span className="flex-1">
                            {t(`status.${row.status}`)}
                        </span>
                        <b className="tabular-nums">
                            {format.number(row.value)}
                        </b>
                    </li>
                ))}
            </ul>
        </div>
    );
}

export function CategoryBars({
    rows,
}: {
    rows: { label: string; value: number }[];
}) {
    const format = useFormat();
    const max = Math.max(...rows.map((row) => row.value), 1);

    return (
        <ul className="grid gap-3">
            {rows.map((row, i) => (
                <li key={row.label} className="grid gap-1 text-sm">
                    <span className="flex justify-between gap-3">
                        <span>{row.label}</span>
                        <b className="tabular-nums">
                            {format.number(row.value)}
                        </b>
                    </span>
                    <span className="h-2.5 rounded-full bg-muted">
                        <span
                            className="block h-full rounded-full"
                            style={{
                                width: `${(row.value / max) * 100}%`,
                                background: `var(--series-${(i % 7) + 1})`,
                            }}
                        />
                    </span>
                </li>
            ))}
        </ul>
    );
}

export function Thumb({
    src,
    className,
}: {
    src: string | null;
    className?: string;
}) {
    const box = cn('shrink-0 rounded-lg object-cover', className);

    return src ? (
        <img src={src} alt="" loading="lazy" decoding="async" className={box} />
    ) : (
        <span className={cn(box, 'grid place-items-center bg-muted')}>
            <Home className="size-5 text-muted-foreground" aria-hidden />
        </span>
    );
}
