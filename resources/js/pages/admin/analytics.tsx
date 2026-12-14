import { Bars, EmptyState, Panel, Stat } from '@/components/rm/ui';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { Head } from '@inertiajs/react';

type Props = {
    days: number;
    totals: Record<string, number>;
    filters: { label: string; value: number }[];
};

export default function Analytics({ days, totals, filters }: Props) {
    const t = useT();
    const format = useFormat();

    return (
        <>
            <Head title={t('admin.analytics')} />
            <h1 className="text-2xl font-bold">{t('admin.analytics')}</h1>
            <p className="text-sm text-muted-foreground">
                {t('analytics.note')} ({format.number(days)})
            </p>
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {Object.entries(totals).map(([key, value]) => (
                    <Stat
                        key={key}
                        label={t(`analytics.${key}`)}
                        value={format.number(value)}
                    />
                ))}
            </div>
            <Panel className="grid gap-4">
                <h2 className="font-semibold">{t('analytics.filters')}</h2>
                {filters.length ? (
                    <Bars format={format.number} rows={filters} />
                ) : (
                    <EmptyState title={t('search.empty')} />
                )}
            </Panel>
        </>
    );
}
