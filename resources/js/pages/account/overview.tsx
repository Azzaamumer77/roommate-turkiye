import { Head, Link, usePage } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { Chip, Panel, SectionHeading, Stat } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/lib/format';
import { usePublicPath, useT } from '@/lib/i18n';

type Publisher = {
    type: string | null;
    verified: boolean;
    suspended: boolean;
    properties: number;
    active: number;
    pending: number;
    drafts: number;
    free_beds: number;
    views: number;
    new_inquiries: number;
};

export default function Overview({
    publisher,
    sent,
}: {
    publisher: Publisher | null;
    sent: number;
}) {
    const t = useT();
    const format = useFormat();
    const path = usePublicPath();
    const { auth, unread } = usePage().props;

    const stats = publisher
        ? ([
              ['dash.properties', publisher.properties, '/my/listings'],
              ['dash.active', publisher.active, '/my/listings'],
              ['dash.pending', publisher.pending, '/my/listings'],
              ['dash.drafts', publisher.drafts, '/my/listings'],
              ['dash.free_beds', publisher.free_beds, '/my/listings'],
              ['dash.views', publisher.views, '/my/listings'],
              ['dash.new_inquiries', publisher.new_inquiries, '/my/inbox'],
              ['dash.unread', unread, '/notifications'],
          ] as const)
        : ([
              ['dash.sent', sent, '/my/inbox'],
              ['dash.unread', unread, '/notifications'],
          ] as const);

    return (
        <>
            <Head title={t('nav.account')} />
            <div className="grid gap-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="grid gap-1">
                        <h1 className="text-2xl font-bold">
                            {t('account.hello', { name: auth.user.name })}
                        </h1>
                        {publisher?.type && (
                            <p className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                {t(`publisher.${publisher.type}`)}
                                {publisher.verified && (
                                    <Chip>{t('admin.verified_publisher')}</Chip>
                                )}
                                {publisher.suspended && (
                                    <Chip>{t('status.suspended')}</Chip>
                                )}
                            </p>
                        )}
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={path('/ilanlar')}>
                                <Search aria-hidden />
                                {t('nav.find')}
                            </Link>
                        </Button>
                        <Button asChild>
                            <Link href="/publish">
                                <Plus aria-hidden />
                                {t(
                                    publisher
                                        ? 'manage.new_property'
                                        : 'nav.publish',
                                )}
                            </Link>
                        </Button>
                    </div>
                </div>

                <SectionHeading
                    title={t(publisher ? 'dash.summary' : 'dash.activity')}
                />
                <ul className="grid grid-cols-2 gap-3 xl:grid-cols-4">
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
                {publisher ? (
                    <p className="text-xs text-muted-foreground">
                        {t('dash.views_note')}
                    </p>
                ) : (
                    <Panel className="grid justify-items-start gap-3">
                        <p className="font-semibold">{t('home.cta_title')}</p>
                        <p className="text-sm text-muted-foreground">
                            {t('home.cta_text')}
                        </p>
                        <Button asChild variant="outline">
                            <Link href="/my/onboarding">
                                {t('nav.publish')}
                            </Link>
                        </Button>
                    </Panel>
                )}
            </div>
        </>
    );
}
