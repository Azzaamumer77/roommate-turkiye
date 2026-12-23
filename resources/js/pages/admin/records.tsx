import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Building,
    Building2,
    CircleAlert,
    Flag,
    Hourglass,
    type LucideIcon,
    MessagesSquare,
    Search,
    SearchX,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog, type Pending } from '@/components/admin/confirm-dialog';
import {
    Card,
    CardTitle,
    NoData,
    PageHeader,
    Pager,
    StatusBadge,
} from '@/components/admin/ui';
import { Thumb } from '@/components/rm/gallery';
import { Field, Select } from '@/components/rm/ui';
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

const icons: Record<string, LucideIcon> = {
    publishers: Users,
    properties: Building,
    listings: Building2,
    moderation: Flag,
    inquiries: MessagesSquare,
};

/** Actions that take something away from someone are drawn in red. */
const destructive = [
    'admin.reject',
    'admin.suspend',
    'admin.archive',
    'admin.suspend_messaging',
];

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
    const [pending, setPending] = useState<Pending | null>(null);
    const icon = icons[section] ?? Building2;
    const filtered = filters.q !== '' || filters.status !== '';

    const run = (action: Action, row: Row) => {
        const send = (reason: string) =>
            router.post(
                action.url,
                { ...action.data, ...(reason && { reason }) },
                { preserveScroll: true },
            );

        if (action.reason || action.confirm) {
            setPending({
                title: t(action.label),
                subject: row.title,
                reason: action.reason,
                destructive: destructive.includes(action.label),
                run: send,
            });
        } else {
            send('');
        }
    };

    const statusLabel = (status: string) =>
        t(
            {
                archived: 'admin.archived',
                verified: 'admin.verified_publisher',
            }[status] ?? `status.${status}`,
        );

    const table = (items: Row[], name: string) => (
        <table className="admin-table">
            <thead>
                <tr>
                    <th>{name}</th>
                    <th className="md:w-44">{t('admin.col_status')}</th>
                    <th className="!text-end">{t('admin.col_actions')}</th>
                </tr>
            </thead>
            <tbody>
                {items.map((row) => (
                    <tr key={row.id}>
                        <td>
                            <div className="flex min-w-0 items-center gap-3">
                                {row.image !== undefined && (
                                    <Thumb src={row.image} />
                                )}
                                <div className="grid min-w-0 gap-0.5">
                                    <span className="font-semibold">
                                        <bdi>{row.title}</bdi>
                                    </span>
                                    <span className="text-[13px] text-muted-foreground">
                                        <bdi>
                                            {row.details
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </bdi>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td data-label={t('admin.col_status')}>
                            <div className="flex flex-wrap gap-1.5">
                                {row.badges.length ? (
                                    row.badges.map((badge) => (
                                        <StatusBadge
                                            key={badge}
                                            status={badge}
                                        />
                                    ))
                                ) : (
                                    <span className="text-muted-foreground">
                                        —
                                    </span>
                                )}
                            </div>
                        </td>
                        <td>
                            <div className="flex flex-wrap gap-1.5 @min-[880px]:justify-end @min-[1000px]:flex-nowrap">
                                {row.links.map((link) => (
                                    <Button
                                        key={link.url}
                                        size="sm"
                                        variant="ghost"
                                        className="text-primary"
                                        asChild
                                    >
                                        <Link href={link.url}>
                                            {t(link.label)}
                                        </Link>
                                    </Button>
                                ))}
                                {row.actions.map((action) => (
                                    <Button
                                        key={action.label}
                                        size="sm"
                                        variant={
                                            action.label === 'admin.approve'
                                                ? 'default'
                                                : 'outline'
                                        }
                                        className={
                                            destructive.includes(action.label)
                                                ? 'border-destructive/40 text-destructive hover:bg-destructive/10 hover:text-destructive'
                                                : undefined
                                        }
                                        onClick={() => run(action, row)}
                                    >
                                        {t(action.label)}
                                    </Button>
                                ))}
                            </div>
                        </td>
                    </tr>
                ))}
            </tbody>
        </table>
    );

    const panel = (items: Row[], name: string) => (
        <Card className="admin-table-wrap overflow-hidden p-0 sm:p-0">
            {items.length ? (
                table(items, name)
            ) : (
                <NoData
                    icon={filtered ? SearchX : undefined}
                    title={t(
                        section === 'moderation'
                            ? 'admin.queue_empty'
                            : 'search.empty',
                    )}
                >
                    {filtered && (
                        <Button variant="outline" size="sm" asChild>
                            <Link href={`/admin/${section}`}>
                                {t('admin.clear_filters')}
                            </Link>
                        </Button>
                    )}
                </NoData>
            )}
        </Card>
    );

    return (
        <>
            <Head title={t(`admin.${section}`)} />
            <PageHeader
                icon={icon}
                title={t(`admin.${section}`)}
                description={t(`admin.${section}_intro`)}
            >
                <p className="text-sm font-semibold text-muted-foreground">
                    {t('search.results', { count: format.number(total) })}
                </p>
            </PageHeader>
            {errors.rule && (
                <p
                    role="alert"
                    data-tone="danger"
                    className="admin-tone flex items-center gap-2 rounded-lg px-4 py-3 text-sm font-medium"
                >
                    <CircleAlert className="size-4 shrink-0" aria-hidden />
                    {errors.rule}
                </p>
            )}

            {section !== 'moderation' && (
                <Card>
                    <form
                        // The fields follow the address, also after clearing.
                        key={`${section}|${filters.q}|${filters.status}`}
                        className="grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_14rem_auto]"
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
                        <Button type="submit" className="h-10">
                            <Search aria-hidden />
                            {t('nav.search')}
                        </Button>
                    </form>
                </Card>
            )}

            {section === 'moderation' && (
                <CardTitle icon={Hourglass}>{t('admin.pending')}</CardTitle>
            )}
            {panel(rows, t(`admin.${section}`))}
            <Pager {...pages} />

            {section === 'moderation' && (
                <>
                    <CardTitle icon={Flag}>{t('admin.reports')}</CardTitle>
                    {panel(reports, t('admin.reports'))}
                </>
            )}
            <ConfirmDialog pending={pending} onClose={() => setPending(null)} />
        </>
    );
}
