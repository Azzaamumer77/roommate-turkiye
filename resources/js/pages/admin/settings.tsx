import { Head } from '@inertiajs/react';
import { Chip, Panel } from '@/components/rm/ui';
import { useT } from '@/lib/i18n';

type Props = {
    locales: string[];
    privacy: { min_group: number };
    rules: {
        listing_days: number;
        verify_all: boolean;
        publishers: Record<
            string,
            { enabled: boolean; requires_verification: boolean }
        >;
        staff_two_factor: boolean;
        retention: boolean;
        university_distances: boolean;
    };
};

export default function Settings({ locales, privacy, rules }: Props) {
    const t = useT();
    const yes = (value: boolean) => t(value ? 'common.yes' : 'common.no');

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
                <p>{t('admin.min_group', { count: privacy.min_group })}</p>
            </Panel>
            <Panel className="grid gap-2 text-sm">
                <h2 className="text-base font-semibold">
                    {t('admin.server_rules')}
                </h2>
                <p>
                    {t('admin.rule_days')}: {rules.listing_days}
                </p>
                <p>
                    {t('admin.rule_verify_all')}: {yes(rules.verify_all)}
                </p>
                <p>
                    {t('admin.rule_two_factor')}: {yes(rules.staff_two_factor)}
                </p>
                <p>
                    {t('admin.rule_retention')}: {yes(rules.retention)}
                </p>
                <p>
                    {t('admin.rule_distances')}:{' '}
                    {yes(rules.university_distances)}
                </p>
                <ul className="grid gap-1 border-t pt-2">
                    {Object.entries(rules.publishers).map(([type, rule]) => (
                        <li key={type}>
                            {t(`publisher.${type}`)} — {t('admin.rule_enabled')}
                            : {yes(rule.enabled)},{' '}
                            {t('admin.rule_verification')}:{' '}
                            {yes(rule.requires_verification)}
                        </li>
                    ))}
                </ul>
            </Panel>
        </>
    );
}
