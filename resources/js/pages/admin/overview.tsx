import { Head } from '@inertiajs/react';
import { Bars, Panel, Stat } from '@/components/rm/ui';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';
import type { Listing } from '@/types/listing';

type Props = { registeredUsers: number; listings: Listing[] };

export default function Overview({ registeredUsers, listings }: Props) {
    const t = useT();
    const format = useFormat();
    const sample = (key: string) => `${t(key)} · ${t('admin.sample_data')}`;

    return (
        <>
            <Head title={t('admin.overview')} />
            <h1 className="text-2xl font-bold">{t('admin.overview')}</h1>
            <p className="text-sm text-muted-foreground">
                {t('admin.mixed_data')}
            </p>
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Stat
                    label={`${t('admin.registered')} · ${t('admin.live_data')}`}
                    value={format.number(registeredUsers)}
                />
                <Stat label={sample('admin.listings')} value={12} />
                <Stat label={sample('admin.pending')} value={3} />
                <Stat label={sample('admin.reports')} value={1} />
            </div>
            <Panel className="grid gap-4">
                <h2 className="font-semibold">
                    {sample('admin.latest_listings')}
                </h2>
                <Bars
                    format={format.money}
                    rows={listings.map((l) => ({
                        label: `${t(`category.${l.category}`)} · ${l.neighborhood}`,
                        value: l.rent,
                    }))}
                />
            </Panel>
        </>
    );
}
