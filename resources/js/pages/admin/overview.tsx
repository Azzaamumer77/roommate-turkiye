import { Head, Link } from '@inertiajs/react';
import { EmptyState, Panel, Stat } from '@/components/rm/ui';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';

type Props = {
    counts: Record<
        | 'users'
        | 'publishers'
        | 'published'
        | 'pending'
        | 'reports'
        | 'registrations',
        number
    >;
    activity: { id: number; title: string; status: string; date: string }[];
    newUsers: { id: number; name: string; date: string | null }[];
};

export default function Overview({ counts, activity, newUsers }: Props) {
    const t = useT();
    const format = useFormat();
    const stats = [
        ['admin.registered', counts.users, '/admin/users'],
        ['admin.publisher_count', counts.publishers, '/admin/publishers'],
        ['admin.published_count', counts.published, '/admin/listings'],
        ['admin.pending', counts.pending, '/admin/moderation'],
        ['admin.reports', counts.reports, '/admin/moderation'],
        ['admin.new_week', counts.registrations, '/admin/users'],
    ] as const;

    return (
        <>
            <Head title={t('admin.overview')} />
            <h1 className="text-2xl font-bold">{t('admin.overview')}</h1>
            <p className="text-sm text-muted-foreground">
                {t('admin.live_data')}
            </p>
            <ul className="grid grid-cols-2 gap-3 xl:grid-cols-3">
                {stats.map(([label, value, href]) => (
                    <li key={label}>
                        <Link href={href} className="block h-full">
                            <Stat
                                label={t(label)}
                                value={format.number(value)}
                            />
                        </Link>
                    </li>
                ))}
            </ul>
            <div className="grid gap-4 xl:grid-cols-2">
                <Panel className="grid content-start gap-3">
                    <h2 className="font-semibold">
                        {t('admin.recent_activity')}
                    </h2>
                    {activity.length ? (
                        <ul className="divide-y text-sm">
                            {activity.map((row) => (
                                <li
                                    key={row.id}
                                    className="flex flex-wrap justify-between gap-2 py-2"
                                >
                                    <bdi className="min-w-0 truncate">
                                        {row.title}
                                    </bdi>
                                    <span className="text-muted-foreground">
                                        {t(`status.${row.status}`)} ·{' '}
                                        {format.date(row.date)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <EmptyState title={t('search.empty')} />
                    )}
                </Panel>
                {newUsers.length > 0 && (
                    <Panel className="grid content-start gap-3">
                        <h2 className="font-semibold">
                            {t('admin.newest_accounts')}
                        </h2>
                        <ul className="divide-y text-sm">
                            {newUsers.map((user) => (
                                <li
                                    key={user.id}
                                    className="flex justify-between gap-2 py-2"
                                >
                                    <bdi className="min-w-0 truncate">
                                        {user.name}
                                    </bdi>
                                    <span className="text-muted-foreground">
                                        {user.date && format.date(user.date)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                )}
            </div>
        </>
    );
}
