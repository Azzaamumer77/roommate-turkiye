import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function Container({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            data-slot="container"
            className={cn('mx-auto w-full max-w-7xl px-4 sm:px-6', className)}
            {...props}
        />
    );
}

/** A native select: the best picker on phones, and correct in RTL. */
export function Select({ className, ...props }: ComponentProps<'select'>) {
    return (
        <select
            className={cn(
                'h-10 w-full min-w-0 rounded-md border border-input bg-card px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring',
                className,
            )}
            {...props}
        />
    );
}

export function Textarea({ className, ...props }: ComponentProps<'textarea'>) {
    return (
        <textarea
            className={cn(
                'min-h-28 w-full rounded-md border border-input bg-card px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring',
                className,
            )}
            {...props}
        />
    );
}

export function Field({
    label,
    children,
    className,
}: {
    label: string;
    children: ReactNode;
    className?: string;
}) {
    return (
        <label className={cn('grid min-w-0 gap-1.5 text-sm', className)}>
            <span className="font-medium">{label}</span>
            {children}
        </label>
    );
}

export function Panel({ className, ...props }: ComponentProps<'section'>) {
    return (
        <section
            className={cn(
                'rounded-xl border bg-card p-4 shadow-xs sm:p-6',
                className,
            )}
            {...props}
        />
    );
}

export function Chip({ className, ...props }: ComponentProps<'span'>) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 rounded-full bg-secondary px-2.5 py-0.5 text-xs font-medium text-secondary-foreground',
                className,
            )}
            {...props}
        />
    );
}

export function EmptyState({
    title,
    children,
}: {
    title: string;
    children?: ReactNode;
}) {
    return (
        <div className="grid justify-items-center gap-3 rounded-xl border border-dashed p-10 text-center">
            <p className="font-semibold">{title}</p>
            {children}
        </div>
    );
}

export function Stat({ label, value }: { label: string; value: ReactNode }) {
    return (
        <Panel className="grid gap-1 sm:p-5">
            <span className="text-sm text-muted-foreground">{label}</span>
            <span className="text-2xl font-semibold">{value}</span>
        </Panel>
    );
}

/** Horizontal single-series bars; values are always written out. */
export function Bars({
    rows,
    format = String,
}: {
    rows: { label: string; value: number }[];
    format?: (value: number) => string;
}) {
    const max = Math.max(...rows.map((row) => row.value), 1);

    return (
        <ul className="grid gap-3">
            {rows.map((row) => (
                <li key={row.label} className="grid gap-1 text-sm">
                    <div className="flex justify-between gap-3">
                        <span className="min-w-0 truncate">{row.label}</span>
                        <span className="font-medium">{format(row.value)}</span>
                    </div>
                    <div className="h-2 rounded-full bg-muted">
                        <div
                            className="h-2 rounded-full bg-primary"
                            style={{ width: `${(row.value / max) * 100}%` }}
                        />
                    </div>
                </li>
            ))}
        </ul>
    );
}

export function SectionHeading({
    title,
    children,
}: {
    title: string;
    children?: ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-3">
            <h2 className="text-2xl font-bold">{title}</h2>
            {children}
        </div>
    );
}
