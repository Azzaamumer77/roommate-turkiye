import { Head } from '@inertiajs/react';
import {
    Building2,
    ChartColumn,
    Eye,
    Heart,
    type LucideIcon,
    MessagesSquare,
    Phone,
    Search,
    Share2,
    SlidersHorizontal,
    Users,
    UserPlus,
    UserCheck,
    Files,
} from 'lucide-react';
import {
    Card,
    CardTitle,
    KpiCard,
    NoData,
    PageHeader,
} from '@/components/admin/ui';
import { Bars } from '@/components/rm/ui';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';

type Props = {
    days: number;
    totals: Record<string, number>;
    filters: { label: string; value: number }[];
};

const icons: Record<string, LucideIcon> = {
    page_views: Files,
    sessions: Users,
    registrations: UserPlus,
    views: Eye,
    searches: Search,
    favorites: Heart,
    contacts: MessagesSquare,
    phone_clicks: Phone,
    share_clicks: Share2,
    new_listings: Building2,
    active_publishers: UserCheck,
};

export default function Analytics({ days, totals, filters }: Props) {
    const t = useT();
    const format = useFormat();

    return (
        <>
            <Head title={t('admin.analytics')} />
            <PageHeader
                icon={ChartColumn}
                title={t('admin.analytics')}
                description={`${t('analytics.note')} (${format.number(days)})`}
            />
            <ul className="grid grid-cols-2 gap-3 lg:grid-cols-3 2xl:grid-cols-4">
                {Object.entries(totals).map(([key, value]) => (
                    <li key={key}>
                        <KpiCard
                            icon={icons[key] ?? ChartColumn}
                            label={t(`analytics.${key}`)}
                            value={format.number(value)}
                            tone={value === 0 ? 'neutral' : 'primary'}
                        />
                    </li>
                ))}
            </ul>
            <Card className="grid gap-4">
                <CardTitle icon={SlidersHorizontal}>
                    {t('analytics.filters')}
                </CardTitle>
                {filters.length ? (
                    <Bars format={format.number} rows={filters} />
                ) : (
                    <NoData title={t('search.empty')} />
                )}
            </Card>
        </>
    );
}
