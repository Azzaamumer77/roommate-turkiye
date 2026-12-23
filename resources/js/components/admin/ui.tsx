import { Link } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    Inbox,
    type LucideIcon,
} from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export type Tone =
    | 'primary'
    | 'success'
    | 'teal'
    | 'warning'
    | 'danger'
    | 'neutral';

export function PageHeader({
    icon: Icon,
    title,
    description,
    children,
}: {
    icon: LucideIcon;
    title: ReactNode;
    description?: ReactNode;
    children?: ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-4">
            <div className="flex min-w-0 items-center gap-3">
                <span
                    data-tone="primary"
                    className="admin-tone grid size-11 shrink-0 place-items-center rounded-xl"
                >
                    <Icon className="size-5" aria-hidden />
                </span>
                <div className="min-w-0">
                    <h1 className="text-2xl font-bold">{title}</h1>
                    {description && (
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
            </div>
            {children}
        </div>
    );
}

export function Card({ className, ...props }: ComponentProps<'section'>) {
    return (
        <section
            className={cn('admin-card min-w-0 p-4 sm:p-5', className)}
            {...props}
        />
    );
}

export function CardTitle({
    icon: Icon,
    children,
    action,
}: {
    icon?: LucideIcon;
    children: ReactNode;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-2">
            <h2 className="flex items-center gap-2 text-[15px] font-semibold">
                {Icon && (
                    <Icon
                        className="size-4 shrink-0 text-muted-foreground"
                        aria-hidden
                    />
                )}
                {children}
            </h2>
            {action}
        </div>
    );
}

export function KpiCard({
    icon: Icon,
    label,
    value,
    tone = 'primary',
    href,
}: {
    icon: LucideIcon;
    label: string;
    value: string;
    tone?: Tone;
    href?: string;
}) {
    const body = (
        <>
            <span
                data-tone={tone}
                className="admin-tone grid size-10 shrink-0 place-items-center rounded-lg"
            >
                <Icon className="size-5" aria-hidden />
            </span>
            <span className="grid min-w-0 gap-0.5">
                <span className="text-2xl leading-tight font-bold tabular-nums">
                    {value}
                </span>
                <span className="text-sm text-muted-foreground">{label}</span>
            </span>
        </>
    );
    const className =
        'admin-card flex h-full flex-col items-start gap-3 p-4 sm:flex-row sm:items-center';

    return href ? (
        <Link
            href={href}
            className={cn(
                className,
                'transition hover:-translate-y-0.5 hover:border-ring focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
            )}
        >
            {body}
        </Link>
    ) : (
        <div className={className}>{body}</div>
    );
}

const tones: Record<string, Tone> = {
    'status.published': 'success',
    'status.approved': 'teal',
    'status.submitted': 'warning',
    'status.rejected': 'danger',
    'status.suspended': 'danger',
    'status.expired': 'warning',
    'status.paused': 'primary',
    'status.rented': 'primary',
    'status.new': 'primary',
    'status.replied': 'success',
    'admin.active': 'success',
    'admin.verified_publisher': 'teal',
    'admin.messaging_suspended': 'danger',
};

export const statusTone = (key: string): Tone => tones[key] ?? 'neutral';

/** A translation key shown as a coloured label. The text carries the meaning. */
export function StatusBadge({
    status,
    label,
}: {
    status: string;
    label?: string;
}) {
    const t = useT();

    return (
        <span
            data-tone={statusTone(status)}
            className="admin-tone inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap"
        >
            <span className="size-1.5 rounded-full bg-current" aria-hidden />
            {label ?? t(status)}
        </span>
    );
}

export function NoData({
    icon: Icon = Inbox,
    title,
    children,
}: {
    icon?: LucideIcon;
    title: string;
    children?: ReactNode;
}) {
    return (
        <div className="grid justify-items-center gap-3 px-6 py-10 text-center">
            <span
                data-tone="neutral"
                className="admin-tone grid size-12 place-items-center rounded-full"
            >
                <Icon className="size-5" aria-hidden />
            </span>
            <p className="font-medium text-muted-foreground">{title}</p>
            {children}
        </div>
    );
}

export function Pager({
    previous,
    next,
}: {
    previous: string | null;
    next: string | null;
}) {
    const t = useT();

    if (!previous && !next) {
        return null;
    }

    return (
        <div className="flex justify-end gap-2">
            {previous && (
                <Button variant="outline" asChild>
                    <Link href={previous}>
                        <ChevronLeft className="rtl:rotate-180" aria-hidden />
                        {t('publish.back')}
                    </Link>
                </Button>
            )}
            {next && (
                <Button variant="outline" asChild>
                    <Link href={next}>
                        {t('publish.next')}
                        <ChevronRight className="rtl:rotate-180" aria-hidden />
                    </Link>
                </Button>
            )}
        </div>
    );
}
