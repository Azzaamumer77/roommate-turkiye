import { Head, Link, router, usePage } from '@inertiajs/react';
import { Thumb } from '@/components/rm/gallery';
import { Chip, EmptyState, Field, Panel, Select } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';

type Action = {
    label: string;
    url: string;
    data?: Record<string, string>;
    reason?: boolean;
    confirm?: boolean;
};

type Row = {
    id: number;
    title: string;
    image?: string | null;
    details: (string | null)[];
    badges: string[];
    links: { label: string; url: string }[];
    actions: Action[];
};

type Props = {
    section: string;
    rows: Row[];
    total: number;
    pages: { previous: string | null; next: string | null };
    filters: { q: string; status: string };
    statuses: string[];
    reports: Row[];
};

export default function Records({
    section,
    rows,
    total,
    pages,
    filters,
    statuses,
    reports,
}: Props) {
    const t = useT();
    const format = useFormat();
    const { errors } = usePage().props;

    const run = (action: Action) => {
        const data: Record<string, string> = { ...action.data };

        if (action.reason) {
            const reason = window.prompt(t('admin.reason'));

            if (!reason) {
                return;
            }

            data.reason = reason;
        } else if (action.confirm && !window.confirm(t(action.label))) {
            return;
        }

        router.post(action.url, data, { preserveScroll: true });
    };

    const statusLabel = (status: string) =>
        t(
            {
                archived: 'admin.archived',
                verified: 'admin.verified_publisher',
            }[status] ?? `status.${status}`,
        );

    const list = (items: Row[]) => (
        <Panel className="p-0 sm:p-0">
            <ul className="divide-y">
                {items.map((row) => (
                    <li key={row.id} className="grid gap-2 p-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="flex min-w-0 items-center gap-3">
                                {row.image !== undefined && (
                                    <Thumb src={row.image} />
                                )}
                                <bdi className="font-medium">{row.title}</bdi>
                            </span>
                            <span className="flex flex-wrap gap-1">
                                {row.badges.map((badge) => (
                                    <Chip key={badge}>{t(badge)}</Chip>
                                ))}
                            </span>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            <bdi>{row.details.filter(Boolean).join(' · ')}</bdi>
                        </p>
                        <div className="flex flex-wrap gap-2">
                            {row.links.map((link) => (
                                <Button
                                    key={link.url}
                                    size="sm"
                                    variant="ghost"
                                    asChild
                                >
                                    <Link href={link.url}>{t(link.label)}</Link>
                                </Button>
                            ))}
                            {row.actions.map((action) => (
                                <Button
                                    key={action.label}
                                    size="sm"
                                    variant="outline"
                                    onClick={() => run(action)}
                                >
                                    {t(action.label)}
                                </Button>
                            ))}
                        </div>
                    </li>
                ))}
            </ul>
        </Panel>
    );

    return (
        <>
            <Head title={t(`admin.${section}`)} />
            <h1 className="text-2xl font-bold">{t(`admin.${section}`)}</h1>
            {errors.rule && (
                <p role="alert" className="text-sm text-destructive">
                    {errors.rule}
                </p>
            )}

            {section !== 'moderation' && (
                <form
                    className="flex flex-wrap items-end gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        const data = new FormData(event.currentTarget);
                        router.get(`/admin/${section}`, {
                            q: (data.get('q') as string) ?? '',
                            status: (data.get('status') as string) ?? '',
                        });
                    }}
                >
                    <Field label={t('nav.search')}>
                        <Input
                            name="q"
                            type="search"
                            defaultValue={filters.q}
                        />
                    </Field>
                    <Field label={t('admin.col_status')}>
                        <Select name="status" defaultValue={filters.status}>
                            <option value="">{t('filter.any')}</option>
                            {statuses.map((status) => (
                                <option key={status} value={status}>
                                    {statusLabel(status)}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <Button type="submit">{t('nav.search')}</Button>
                </form>
            )}

            {section === 'moderation' && (
                <h2 className="text-lg font-semibold">{t('admin.pending')}</h2>
            )}
            <p className="text-sm text-muted-foreground">
                {t('search.results', { count: format.number(total) })}
            </p>
            {rows.length ? (
                list(rows)
            ) : (
                <EmptyState title={t('search.empty')} />
            )}
            <div className="flex gap-2">
                {pages.previous && (
                    <Button variant="outline" asChild>
                        <Link href={pages.previous}>{t('publish.back')}</Link>
                    </Button>
                )}
                {pages.next && (
                    <Button variant="outline" asChild>
                        <Link href={pages.next}>{t('publish.next')}</Link>
                    </Button>
                )}
            </div>

            {section === 'moderation' && (
                <>
                    <h2 className="text-lg font-semibold">
                        {t('admin.reports')}
                    </h2>
                    {reports.length ? (
                        list(reports)
                    ) : (
                        <EmptyState title={t('search.empty')} />
                    )}
                </>
            )}
        </>
    );
}
