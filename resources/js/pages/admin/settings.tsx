import { Head } from '@inertiajs/react';
import { Languages, Lock, Server, Settings as Cog } from 'lucide-react';
import {
    Card,
    CardTitle,
    PageHeader,
    StatusBadge,
} from '@/components/admin/ui';
import { Chip } from '@/components/rm/ui';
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
    const yes = (value: boolean) => (
        <StatusBadge
            status={value ? 'admin.active' : 'common.no'}
            label={t(value ? 'common.yes' : 'common.no')}
        />
    );
    const server = [
        ['admin.rule_days', rules.listing_days],
        ['admin.rule_verify_all', yes(rules.verify_all)],
        ['admin.rule_two_factor', yes(rules.staff_two_factor)],
        ['admin.rule_retention', yes(rules.retention)],
        ['admin.rule_distances', yes(rules.university_distances)],
    ] as const;

    return (
        <>
            <Head title={t('admin.settings')} />
            <PageHeader
                icon={Cog}
                title={t('admin.settings')}
                description={t('admin.settings_note')}
            />
            <div className="grid content-start gap-4 lg:grid-cols-2">
                <Card className="grid content-start gap-3">
                    <CardTitle icon={Server}>
                        {t('admin.server_rules')}
                    </CardTitle>
                    <dl className="divide-y text-sm">
                        {server.map(([label, value]) => (
                            <div
                                key={label}
                                className="flex items-center justify-between gap-4 py-2.5"
                            >
                                <dt>{t(label)}</dt>
                                <dd className="font-semibold">{value}</dd>
                            </div>
                        ))}
                    </dl>
                    <ul className="grid gap-2 border-t pt-3 text-sm">
                        {Object.entries(rules.publishers).map(
                            ([type, rule]) => (
                                <li
                                    key={type}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-muted px-3 py-2"
                                >
                                    <b>{t(`publisher.${type}`)}</b>
                                    <span className="flex flex-wrap items-center gap-2 text-muted-foreground">
                                        {t('admin.rule_enabled')}{' '}
                                        {yes(rule.enabled)}
                                        {t('admin.rule_verification')}{' '}
                                        {yes(rule.requires_verification)}
                                    </span>
                                </li>
                            ),
                        )}
                    </ul>
                </Card>
                <div className="grid content-start gap-4">
                    <Card className="grid gap-3">
                        <CardTitle icon={Languages}>
                            {t('nav.language')}
                        </CardTitle>
                        <div className="flex flex-wrap gap-2">
                            {locales.map((name) => (
                                <Chip key={name}>{name}</Chip>
                            ))}
                        </div>
                    </Card>
                    <Card className="grid gap-3 text-sm">
                        <CardTitle icon={Lock}>
                            {t('admin.privacy_rules')}
                        </CardTitle>
                        <p>
                            {t('admin.min_group', { count: privacy.min_group })}
                        </p>
                    </Card>
                </div>
            </div>
        </>
    );
}
