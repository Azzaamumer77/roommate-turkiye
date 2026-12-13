import { Head } from '@inertiajs/react';
import { Chip, Panel } from '@/components/rm/ui';
import { useT } from '@/lib/i18n';

type Props = {
    locales: string[];
    privacy: { min_contributors: number; min_group: number };
};

export default function Settings({ locales, privacy }: Props) {
    const t = useT();

    return (
        <>
            <Head title={t('admin.settings')} />
            <h1 className="text-2xl font-bold">{t('admin.settings')}</h1>
            <p className="text-sm text-muted-foreground">
                {t('admin.settings_note')}
            </p>
            <Panel className="grid gap-3">
                <h2 className="font-semibold">{t('nav.language')}</h2>
                <div className="flex flex-wrap gap-2">
                    {locales.map((name) => (
                        <Chip key={name}>{name}</Chip>
                    ))}
                </div>
            </Panel>
            <Panel className="grid gap-3 text-sm">
                <h2 className="text-base font-semibold">
                    {t('admin.privacy_rules')}
                </h2>
                <p>
                    {t('admin.min_contributors', {
                        count: privacy.min_contributors,
                    })}
                </p>
                <p>{t('admin.min_group', { count: privacy.min_group })}</p>
            </Panel>
        </>
    );
}
