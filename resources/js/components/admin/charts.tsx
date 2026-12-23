import { statusTone } from '@/components/admin/ui';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';

/** One series over days. Each column names its value on hover and focus. */
export function DayColumns({
    rows,
    label,
}: {
    rows: { date: string; value: number }[];
    label: string;
}) {
    const format = useFormat();
    const max = Math.max(...rows.map((row) => row.value), 1);

    return (
        <figure aria-label={label} className="grid gap-2">
            <p className="text-xs text-muted-foreground tabular-nums">
                {format.number(max)}
            </p>
            <div className="flex h-40 items-end gap-0.5 border-y">
                {rows.map((row) => (
                    <div
                        key={row.date}
                        role="img"
                        tabIndex={0}
                        aria-label={`${format.date(row.date)}: ${format.number(row.value)}`}
                        className="group relative flex h-full min-w-0 flex-1 items-end justify-center outline-none hover:bg-accent focus-visible:bg-accent"
                    >
                        <span
                            className="w-full max-w-6 rounded-t-[4px] bg-primary"
                            style={{ height: `${(row.value / max) * 100}%` }}
                        />
                        <span className="pointer-events-none absolute bottom-full z-10 mb-1 hidden rounded-md border bg-popover px-2 py-1 text-xs whitespace-nowrap shadow-md group-hover:block group-focus-visible:block">
                            {format.date(row.date)} ·{' '}
                            <b>{format.number(row.value)}</b>
                        </span>
                    </div>
                ))}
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

/** Horizontal bars in the colour of each status, always labelled. */
export function StatusBars({
    rows,
}: {
    rows: { status: string; value: number }[];
}) {
    const t = useT();
    const format = useFormat();
    const max = Math.max(...rows.map((row) => row.value), 1);

    return (
        <ul className="grid gap-3">
            {rows.map((row) => (
                <li key={row.status} className="grid gap-1 text-sm">
                    <div className="flex justify-between gap-3">
                        <span>{t(`status.${row.status}`)}</span>
                        <span className="font-semibold tabular-nums">
                            {format.number(row.value)}
                        </span>
                    </div>
                    <div className="h-2 rounded-full bg-muted">
                        <div
                            data-tone={statusTone(`status.${row.status}`)}
                            className="h-2 rounded-full bg-(--tone)"
                            style={{ width: `${(row.value / max) * 100}%` }}
                        />
                    </div>
                </li>
            ))}
        </ul>
    );
}
