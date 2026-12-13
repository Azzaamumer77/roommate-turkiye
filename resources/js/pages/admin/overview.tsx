import { Head } from '@inertiajs/react';
import { Bars, EmptyState, Panel, Stat } from '@/components/rm/ui';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';

type Props = {
    counts: {
        users: number;
        published: number;
        pending: number;
        reports: number;
    };
    latest: { label: string; value: number }[];
};

export default function Overview({ counts, latest }: Props) {
    const t = useT();
    const format = useFormat();
    const stats = [
        ['admin.registered', counts.users],
        ['admin.published_count', counts.published],
        ['admin.pending', counts.pending],
        ['admin.reports', counts.reports],
    ] as const;

    return (
        <>
            <Head title={t('admin.overview')} />
            <h1 className="text-2xl font-bold">{t('admin.overview')}</h1>
            <p className="text-sm text-muted-foreground">
                {t('admin.live_data')}
            </p>
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {stats.map(([label, value]) => (
                    <Stat
                        key={label}
                        label={t(label)}
                        value={format.number(value)}
                    />
                ))}
            </div>
            <Panel className="grid gap-4">
                <h2 className="font-semibold">{t('admin.latest_listings')}</h2>
                {latest.length ? (
                    <Bars format={format.money} rows={latest} />
                ) : (
                    <EmptyState title={t('search.empty')} />
                )}
            </Panel>
        </>
    );
}
