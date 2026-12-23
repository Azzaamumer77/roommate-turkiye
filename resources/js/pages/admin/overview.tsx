import { Head, Link, usePage } from '@inertiajs/react';
import {
    Activity,
    BarChart3,
    Building,
    Building2,
    ChartColumn,
    CircleCheck,
    ClockAlert,
    Eye,
    Flag,
    History,
    Hourglass,
    MessagesSquare,
    PieChart,
    ShieldAlert,
    ShieldCheck,
    Store,
    UserCog,
    UserPlus,
    Users,
} from 'lucide-react';
import { StatusBadge, statusTone } from '@/components/admin/ui';
import {
    CategoryBars,
    type Day,
    Hero,
    HeroButton,
    type Hue,
    Panel,
    StatusDonut,
    Thumb,
    Tile,
    Trend,
} from '@/components/dashboard/kit';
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
    market: {
        activePublishers: number;
        unverifiedPublishers: number;
        listingDays: Day[];
        recent: {
            id: number;
            title: string;
            status: string;
            type: string;
            district: string;
            rent: number;
            image: string | null;
        }[];
        properties: number;
        listings: number;
        suspended: number;
        rejected: number;
        expired: number;
        statuses: { status: string; value: number }[];
        types: { label: string; value: number }[];
        queue: { id: number; title: string; date: string | null }[];
    } | null;
    newInquiries: number | null;
    registrationDays: Day[] | null;
    engagement: { viewDays: Day[]; contactDays: Day[] } | null;
};

const sum = (rows: Day[]) => rows.reduce((total, row) => total + row.value, 0);

export default function Overview({
    counts,
    activity,
    newUsers,
    market,
    newInquiries,
    registrationDays,
    engagement,
}: Props) {
    const t = useT();
    const format = useFormat();
    const { permissions, user } = usePage().props.auth;
    // A card only links where this person may go.
    const to = (permission: string, url: string) =>
        permissions.includes(permission) ? url : null;
    const listings = (query = '') =>
        to('listings.manage', `/admin/listings${query}`);
    const users = to('users.view', '/admin/users');
    const moderation = to('listings.manage', '/admin/moderation');
    const today = new Date().toISOString().slice(0, 10);
    const suspendedNote =
        market && market.suspended > 0
            ? t('dash.suspended_note', {
                  count: format.number(market.suspended),
              })
            : undefined;

    const priorities: [string, number, typeof Flag, Hue, string | null][] = [
        ['admin.pending', counts.pending, Hourglass, 'amber', moderation],
        ['admin.reports', counts.reports, Flag, 'coral', moderation],
    ];

    if (market) {
        priorities.push([
            'dash.unverified_publishers',
            market.unverifiedPublishers,
            ShieldAlert,
            'purple',
            '/admin/publishers',
        ]);
    }

    if (newInquiries !== null) {
        priorities.push([
            'admin.new_inquiries',
            newInquiries,
            MessagesSquare,
            'blue',
            '/admin/inquiries?status=new',
        ]);
    }

    const heroMetrics = engagement
        ? [
              {
                  icon: Eye,
                  label: t('dash.views_14'),
                  value: sum(engagement.viewDays),
              },
              {
                  icon: MessagesSquare,
                  label: t('dash.contacts_14'),
                  value: sum(engagement.contactDays),
              },
              {
                  icon: CircleCheck,
                  label: t('admin.published_count'),
                  value: counts.published,
              },
          ]
        : [
              {
                  icon: Users,
                  label: t('admin.registered'),
                  value: counts.users,
              },
              {
                  icon: CircleCheck,
                  label: t('admin.published_count'),
                  value: counts.published,
              },
              { icon: Flag, label: t('admin.reports'), value: counts.reports },
          ];

    // On a phone what needs doing comes straight after the welcome panel.
    return (
        <>
            <Head title={t('admin.overview')} />
            <div className="order-1">
                <Hero
                    variant="admin"
                    eyebrow={format.date(today)}
                    title={t('account.hello', { name: user.name })}
                    text={t('admin.overview_intro')}
                    metrics={heroMetrics}
                    actions={
                        <>
                            {moderation && (
                                <HeroButton
                                    href={moderation}
                                    icon={Flag}
                                    primary
                                >
                                    {t('admin.open_queue')}
                                </HeroButton>
                            )}
                            {users && (
                                <HeroButton href={users} icon={UserCog}>
                                    {t('admin.users')}
                                </HeroButton>
                            )}
                            {permissions.includes('analytics.view') && (
                                <HeroButton
                                    href="/admin/analytics"
                                    icon={BarChart3}
                                >
                                    {t('admin.analytics')}
                                </HeroButton>
                            )}
                        </>
                    }
                />
            </div>

            <ul className="order-3 grid grid-cols-2 gap-3 xl:order-2 xl:grid-cols-4">
                <li>
                    <Tile
                        hue="blue"
                        icon={Users}
                        label={t('admin.registered')}
                        value={counts.users}
                        href={users}
                    />
                </li>
                <li>
                    <Tile
                        hue="teal"
                        icon={UserPlus}
                        label={t('admin.new_week')}
                        value={counts.registrations}
                        href={users}
                    />
                </li>
                {market && (
                    <>
                        <li>
                            <Tile
                                hue="purple"
                                icon={Building}
                                label={t('admin.total_properties')}
                                value={market.properties}
                                href="/admin/properties"
                            />
                        </li>
                        <li>
                            <Tile
                                hue="blue"
                                icon={Building2}
                                label={t('admin.total_listings')}
                                value={market.listings}
                                href={listings()}
                            />
                        </li>
                    </>
                )}
                <li>
                    <Tile
                        hue="green"
                        icon={CircleCheck}
                        label={t('admin.published_count')}
                        value={counts.published}
                        href={listings('?status=published')}
                        note={suspendedNote}
                    />
                </li>
                <li>
                    <Tile
                        hue="amber"
                        icon={Hourglass}
                        label={t('admin.pending')}
                        value={counts.pending}
                        href={moderation}
                    />
                </li>
                <li>
                    <Tile
                        hue="teal"
                        icon={market ? Store : ShieldCheck}
                        label={t(
                            market
                                ? 'dash.active_publishers'
                                : 'admin.publisher_count',
                        )}
                        value={
                            market ? market.activePublishers : counts.publishers
                        }
                        href={to('listings.manage', '/admin/publishers')}
                    />
                </li>
                {newInquiries !== null && (
                    <li>
                        <Tile
                            hue="coral"
                            icon={MessagesSquare}
                            label={t('admin.new_inquiries')}
                            value={newInquiries}
                            href="/admin/inquiries?status=new"
                        />
                    </li>
                )}
            </ul>

            <Panel
                hue="amber"
                icon={ClockAlert}
                title={t('admin.needs_attention')}
                className="order-2 xl:order-3"
                tinted
                strong
            >
                <ul className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                    {priorities.map(([label, value, icon, hue, url]) => (
                        <li key={label}>
                            <Tile
                                hue={value === 0 ? 'grey' : hue}
                                icon={icon}
                                label={t(label)}
                                value={value}
                                href={url}
                            />
                        </li>
                    ))}
                </ul>
                {market && market.queue.length > 0 && (
                    <ul className="divide-y rounded-xl bg-card px-3 text-sm">
                        {market.queue.map((row) => (
                            <li key={row.id}>
                                <Link
                                    href="/admin/moderation"
                                    className="flex flex-wrap items-center justify-between gap-2 py-2.5 hover:underline"
                                >
                                    <bdi className="min-w-0 font-medium">
                                        {row.title}
                                    </bdi>
                                    <span className="flex items-center gap-3 text-muted-foreground">
                                        {row.date && format.date(row.date)}
                                        <StatusBadge status="status.submitted" />
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </Panel>

            <div className="order-4 grid gap-4 lg:grid-cols-2">
                {market && (
                    <Panel
                        hue="blue"
                        icon={Activity}
                        title={t('dash.listing_trend')}
                    >
                        <Trend
                            rows={market.listingDays}
                            label={t('dash.listing_trend')}
                        />
                    </Panel>
                )}
                {registrationDays && (
                    <Panel
                        hue="teal"
                        icon={ChartColumn}
                        title={t('admin.registration_trend')}
                    >
                        <Trend
                            rows={registrationDays}
                            label={t('admin.registration_trend')}
                            kind="columns"
                        />
                    </Panel>
                )}
                {engagement && (
                    <>
                        <Panel
                            hue="purple"
                            icon={Eye}
                            title={t('dash.views_trend')}
                        >
                            <Trend
                                rows={engagement.viewDays}
                                label={t('dash.views_trend')}
                            />
                        </Panel>
                        <Panel
                            hue="amber"
                            icon={MessagesSquare}
                            title={t('dash.contact_trend')}
                        >
                            <Trend
                                rows={engagement.contactDays}
                                label={t('dash.contact_trend')}
                                kind="columns"
                            />
                        </Panel>
                    </>
                )}
                {market && (
                    <>
                        <Panel
                            hue="green"
                            icon={PieChart}
                            title={t('admin.status_distribution')}
                        >
                            <StatusDonut rows={market.statuses} />
                        </Panel>
                        <Panel
                            hue="blue"
                            icon={Building2}
                            title={t('admin.by_type')}
                        >
                            <CategoryBars rows={market.types} />
                        </Panel>
                    </>
                )}
            </div>

            {market && market.recent.length > 0 && (
                <Panel
                    hue="purple"
                    icon={Building2}
                    title={t('dash.recent_listings')}
                    className="order-5"
                    action={{
                        href: '/admin/listings',
                        label: t('admin.view_all'),
                    }}
                >
                    <ul className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        {market.recent.map((row) => (
                            <li
                                key={row.id}
                                className="flex gap-3 rounded-xl border p-2.5"
                            >
                                <Thumb src={row.image} className="size-20" />
                                <span className="grid min-w-0 content-start gap-1 text-sm">
                                    <bdi className="truncate font-semibold">
                                        {row.title}
                                    </bdi>
                                    <span className="truncate text-muted-foreground">
                                        {row.type} · {row.district}
                                    </span>
                                    <span className="flex flex-wrap items-center gap-2">
                                        <b>{format.money(row.rent)}</b>
                                        <StatusBadge
                                            status={`status.${row.status}`}
                                        />
                                    </span>
                                </span>
                            </li>
                        ))}
                    </ul>
                </Panel>
            )}

            <div className="order-6 grid gap-4 xl:grid-cols-2">
                <Panel
                    hue="teal"
                    icon={History}
                    title={t('admin.recent_activity')}
                >
                    <ul className="grid grid-cols-1 gap-1 text-sm">
                        {activity.map((row) => (
                            <li
                                key={row.id}
                                className="flex items-center gap-3 py-1.5"
                            >
                                <span
                                    data-tone={statusTone(
                                        `status.${row.status}`,
                                    )}
                                    className="size-2.5 shrink-0 rounded-full bg-(--tone)"
                                    aria-hidden
                                />
                                <bdi className="min-w-0 flex-1 truncate">
                                    {row.title}
                                </bdi>
                                <span className="hidden text-muted-foreground sm:inline">
                                    {format.date(row.date)}
                                </span>
                                <StatusBadge status={`status.${row.status}`} />
                            </li>
                        ))}
                    </ul>
                </Panel>
                {newUsers.length > 0 && (
                    <Panel
                        hue="coral"
                        icon={UserPlus}
                        title={t('admin.newest_accounts')}
                        action={{
                            href: '/admin/users',
                            label: t('admin.view_all'),
                        }}
                    >
                        <ul className="grid grid-cols-1 gap-1 text-sm">
                            {newUsers.map((row, i) => (
                                <li
                                    key={row.id}
                                    className="flex items-center gap-3 py-1.5"
                                >
                                    <span
                                        className="grid size-9 shrink-0 place-items-center rounded-full text-sm font-bold text-white uppercase"
                                        style={{
                                            background: `var(--series-${(i % 7) + 1})`,
                                        }}
                                        aria-hidden
                                    >
                                        {row.name.trim().charAt(0)}
                                    </span>
                                    <bdi className="min-w-0 flex-1 truncate">
                                        {row.name}
                                    </bdi>
                                    <span className="text-muted-foreground">
                                        {row.date && format.date(row.date)}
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
