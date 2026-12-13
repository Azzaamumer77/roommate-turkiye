import { Head } from '@inertiajs/react';
import { Bars, Panel, Stat } from '@/components/rm/ui';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';

// Invented numbers to show the layout. Event collection starts in Phase 2.
const totals = [
    ['visitors', 4820],
    ['unique', 3110],
    ['returning', 940],
    ['live', 27],
    ['views', 12650],
    ['searches', 6240],
    ['share_clicks', 318],
    ['contacts', 142],
] as const;

export default function Analytics() {
    const t = useT();
    const format = useFormat();

    const chart = (title: string, rows: [string, number][]) => (
        <Panel className="grid content-start gap-4">
            <h2 className="font-semibold">{t(title)}</h2>
            <Bars
                format={format.number}
                rows={rows.map(([label, value]) => ({ label, value }))}
            />
        </Panel>
    );

    return (
        <>
            <Head title={t('admin.analytics')} />
            <h1 className="text-2xl font-bold">{t('admin.analytics')}</h1>
            <p className="rounded-md bg-highlight/15 p-3 text-sm">
                {t('admin.analytics_note')}
            </p>
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {totals.map(([key, value]) => (
                    <Stat
                        key={key}
                        label={t(`analytics.${key}`)}
                        value={format.number(value)}
                    />
                ))}
            </div>
            <div className="grid gap-4 lg:grid-cols-2">
                {chart('analytics.sources', [
                    [t('analytics.direct'), 1900],
                    [t('analytics.search_engines'), 1650],
                    [t('analytics.social'), 870],
                    [t('analytics.campaigns'), 400],
                ])}
                {chart('analytics.locations', [
                    ['Kadıköy', 1420],
                    ['Beşiktaş', 1180],
                    ['Şişli', 760],
                    ['Çankaya', 690],
                    ['Bornova', 410],
                ])}
            </div>
        </>
    );
}
