import { Head, Link, usePage } from '@inertiajs/react';
import {
    Activity,
    BedDouble,
    Bell,
    Building,
    Building2,
    CircleCheck,
    CirclePause,
    Eye,
    FileWarning,
    Heart,
    History,
    Hourglass,
    Inbox,
    KeyRound,
    MessagesSquare,
    Phone,
    PieChart,
    Plus,
    Search,
    Send,
} from 'lucide-react';
import { StatusBadge } from '@/components/admin/ui';
import {
    type Day,
    Hero,
    HeroButton,
    Panel,
    StatusDonut,
    Thumb,
    Tile,
    Trend,
} from '@/components/dashboard/kit';
import { useFormat } from '@/lib/format';
import { usePublicPath, useT } from '@/lib/i18n';

type Message = {
    id: number;
    listing: string;
    name: string;
    status: string;
    date: string;
};

type Summary = {
    id: number;
    title: string;
    status: string;
    type: string;
    district: string;
    rent: number;
    image: string | null;
};

type Publisher = {
    type: string | null;
    verified: boolean;
    suspended: boolean;
    properties: number;
    listings: number;
    active: number;
    held: number;
    pending: number;
    drafts: number;
    paused: number;
    rented: number;
    free_beds: number;
    views: number;
    favorites: number;
    phone_clicks: number;
    inquiries: number;
    new_inquiries: number;
    viewDays: Day[];
    inquiryDays: Day[];
    statuses: { status: string; value: number }[];
    recent: Summary[];
    activity: { id: number; title: string; status: string; date: string }[];
    messages: Message[];
};

type Seeker = {
    replied: number;
    recent: Message[];
    newest: (Summary & { slug: string })[];
};

function Messages({ rows }: { rows: Message[] }) {
    const t = useT();
    const format = useFormat();

    if (rows.length === 0) {
        return (
            <p className="py-6 text-center text-sm text-muted-foreground">
                {t('dash.no_messages')}
            </p>
        );
    }

    return (
        <ul className="divide-y text-sm">
            {rows.map((row) => (
                <li key={row.id}>
                    <Link
                        href={`/my/inquiries/${row.id}`}
                        className="flex items-center gap-3 py-2.5 hover:underline"
                    >
                        <span
                            className="grid size-9 shrink-0 place-items-center rounded-full bg-(--solid) font-bold text-white uppercase"
                            aria-hidden
                        >
                            {row.name.trim().charAt(0)}
                        </span>
                        <span className="grid min-w-0 flex-1">
                            <bdi className="truncate font-semibold">
                                {row.name}
                            </bdi>
                            <bdi className="truncate text-muted-foreground">
                                {row.listing}
                            </bdi>
                        </span>
                        <span className="grid shrink-0 justify-items-end gap-1">
                            <StatusBadge status={`status.${row.status}`} />
                            <span className="text-xs text-muted-foreground">
                                {format.date(row.date)}
                            </span>
                        </span>
                    </Link>
                </li>
            ))}
        </ul>
    );
}

function ListingRow({ row, href }: { row: Summary; href: string }) {
    const format = useFormat();

    return (
        <Link
            href={href}
            className="flex gap-3 rounded-xl border p-2.5 hover:bg-accent"
        >
            <Thumb src={row.image} className="size-20" />
            <span className="grid min-w-0 content-start gap-1 text-sm">
                <bdi className="truncate font-semibold">{row.title}</bdi>
                <span className="truncate text-muted-foreground">
                    {row.type} · {row.district}
                </span>
                <span className="flex flex-wrap items-center gap-2">
                    <b>{format.money(row.rent)}</b>
                    <StatusBadge status={`status.${row.status}`} />
                </span>
            </span>
        </Link>
    );
}

export default function Overview({
    publisher,
    seeker,
    sent,
}: {
    publisher: Publisher | null;
    seeker: Seeker | null;
    sent: number;
}) {
    const t = useT();
    const format = useFormat();
    const path = usePublicPath();
    const { auth, unread } = usePage().props;
    const hello = t('account.hello', { name: auth.user.name });
    const find = path('/ilanlar');

    return (
        <>
            <Head title={t('nav.account')} />
            <div className="grid gap-4">
                {publisher ? (
                    <>
                        <Hero
                            variant="publisher"
                            eyebrow={
                                <>
                                    {publisher.type &&
                                        t(`publisher.${publisher.type}`)}
                                    {publisher.verified &&
                                        ` · ${t('admin.verified_publisher')}`}
                                    {publisher.suspended &&
                                        ` · ${t('status.suspended')}`}
                                </>
                            }
                            title={hello}
                            text={t('dash.publisher_intro')}
                            metrics={[
                                {
                                    icon: Eye,
                                    label: t('dash.views'),
                                    value: publisher.views,
                                },
                                {
                                    icon: MessagesSquare,
                                    label: t('dash.inquiries_30'),
                                    value: publisher.inquiries,
                                },
                                {
                                    icon: Phone,
                                    label: t('dash.phone_clicks'),
                                    value: publisher.phone_clicks,
                                },
                            ]}
                            actions={
                                <>
                                    <HeroButton
                                        href="/publish"
                                        icon={Plus}
                                        primary
                                    >
                                        {t('manage.new_property')}
                                    </HeroButton>
                                    <HeroButton
                                        href="/my/listings"
                                        icon={Building2}
                                    >
                                        {t('account.my_listings')}
                                    </HeroButton>
                                    <HeroButton href="/my/inbox" icon={Inbox}>
                                        {t('inquiry.inbox')}
                                    </HeroButton>
                                </>
                            }
                        />

                        <ul className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                            {(
                                [
                                    [
                                        'coral',
                                        MessagesSquare,
                                        'dash.new_inquiries',
                                        publisher.new_inquiries,
                                        '/my/inbox',
                                        undefined,
                                    ],
                                    [
                                        'amber',
                                        Hourglass,
                                        'dash.pending',
                                        publisher.pending,
                                        '/my/listings',
                                        undefined,
                                    ],
                                    [
                                        'green',
                                        CircleCheck,
                                        'dash.active',
                                        publisher.active,
                                        '/my/listings',
                                        publisher.held > 0
                                            ? t('dash.suspended_note', {
                                                  count: format.number(
                                                      publisher.held,
                                                  ),
                                              })
                                            : undefined,
                                    ],
                                    [
                                        'blue',
                                        Building2,
                                        'dash.all_listings',
                                        publisher.listings,
                                        '/my/listings',
                                        undefined,
                                    ],
                                    [
                                        'coral',
                                        FileWarning,
                                        'dash.drafts',
                                        publisher.drafts,
                                        '/my/listings',
                                        undefined,
                                    ],
                                    [
                                        'purple',
                                        CirclePause,
                                        'status.paused',
                                        publisher.paused,
                                        '/my/listings',
                                        undefined,
                                    ],
                                    [
                                        'teal',
                                        KeyRound,
                                        'status.rented',
                                        publisher.rented,
                                        '/my/listings',
                                        undefined,
                                    ],
                                    [
                                        'blue',
                                        Building,
                                        'dash.properties',
                                        publisher.properties,
                                        '/my/listings',
                                        undefined,
                                    ],
                                    [
                                        'teal',
                                        BedDouble,
                                        'dash.free_beds',
                                        publisher.free_beds,
                                        '/my/listings',
                                        undefined,
                                    ],
                                    [
                                        'purple',
                                        Heart,
                                        'dash.favorites',
                                        publisher.favorites,
                                        '/my/listings',
                                        undefined,
                                    ],
                                    [
                                        'amber',
                                        Bell,
                                        'dash.unread',
                                        unread,
                                        '/notifications',
                                        undefined,
                                    ],
                                ] as const
                            ).map(([hue, icon, label, value, href, note]) => (
                                <li key={label}>
                                    <Tile
                                        hue={hue}
                                        icon={icon}
                                        label={t(label)}
                                        value={value}
                                        href={href}
                                        note={note}
                                    />
                                </li>
                            ))}
                        </ul>
                        <p className="text-xs text-muted-foreground">
                            {t('dash.views_note')}
                        </p>

                        <div className="grid gap-4 xl:grid-cols-2">
                            <Panel
                                hue="teal"
                                icon={Activity}
                                title={t('dash.views_trend')}
                            >
                                <Trend
                                    rows={publisher.viewDays}
                                    label={t('dash.views_trend')}
                                />
                            </Panel>
                            <Panel
                                hue="amber"
                                icon={MessagesSquare}
                                title={t('dash.contact_trend')}
                            >
                                <Trend
                                    rows={publisher.inquiryDays}
                                    label={t('dash.contact_trend')}
                                    kind="columns"
                                />
                            </Panel>
                            <Panel
                                hue="purple"
                                icon={PieChart}
                                title={t('admin.status_distribution')}
                            >
                                <StatusDonut rows={publisher.statuses} />
                            </Panel>
                            <Panel
                                hue="coral"
                                icon={Inbox}
                                title={t('dash.recent_messages')}
                                action={{
                                    href: '/my/inbox',
                                    label: t('admin.view_all'),
                                }}
                            >
                                <Messages rows={publisher.messages} />
                            </Panel>
                            <Panel
                                hue="blue"
                                icon={Building2}
                                title={t('dash.recent_listings')}
                                action={{
                                    href: '/my/listings',
                                    label: t('admin.view_all'),
                                }}
                            >
                                <ul className="grid grid-cols-1 gap-2">
                                    {publisher.recent.map((row) => (
                                        <li key={row.id}>
                                            <ListingRow
                                                row={row}
                                                href={`/my/listings/${row.id}/edit`}
                                            />
                                        </li>
                                    ))}
                                </ul>
                            </Panel>
                            <Panel
                                hue="green"
                                icon={History}
                                title={t('admin.recent_activity')}
                            >
                                <ul className="divide-y text-sm">
                                    {publisher.activity.map((row) => (
                                        <li
                                            key={row.id}
                                            className="flex items-center gap-3 py-2.5"
                                        >
                                            <bdi className="min-w-0 flex-1 truncate">
                                                {row.title}
                                            </bdi>
                                            <StatusBadge
                                                status={`status.${row.status}`}
                                            />
                                        </li>
                                    ))}
                                </ul>
                            </Panel>
                        </div>
                    </>
                ) : (
                    <>
                        <Hero
                            variant="seeker"
                            eyebrow={t('account.overview')}
                            title={hello}
                            text={t('dash.seeker_intro')}
                            metrics={[
                                {
                                    icon: Send,
                                    label: t('dash.sent'),
                                    value: sent,
                                },
                                {
                                    icon: MessagesSquare,
                                    label: t('dash.replied'),
                                    value: seeker?.replied ?? 0,
                                },
                                {
                                    icon: Bell,
                                    label: t('dash.unread'),
                                    value: unread,
                                },
                            ]}
                            actions={
                                <>
                                    <HeroButton
                                        href={find}
                                        icon={Search}
                                        primary
                                    >
                                        {t('nav.find')}
                                    </HeroButton>
                                    <HeroButton
                                        href={path('/kaydedilenler')}
                                        icon={Heart}
                                    >
                                        {t('nav.saved')}
                                    </HeroButton>
                                    <HeroButton
                                        href="/my/onboarding"
                                        icon={Plus}
                                    >
                                        {t('nav.publish')}
                                    </HeroButton>
                                </>
                            }
                        />
                        {seeker && (
                            <div className="grid gap-4 xl:grid-cols-2">
                                <Panel
                                    hue="purple"
                                    icon={Inbox}
                                    title={t('dash.recent_messages')}
                                    action={{
                                        href: '/my/inbox',
                                        label: t('admin.view_all'),
                                    }}
                                >
                                    <Messages rows={seeker.recent} />
                                </Panel>
                                <Panel
                                    hue="teal"
                                    icon={Building2}
                                    title={t('dash.newest_homes')}
                                    action={{
                                        href: find,
                                        label: t('admin.view_all'),
                                    }}
                                >
                                    <ul className="grid grid-cols-1 gap-2">
                                        {seeker.newest.map((row) => (
                                            <li key={row.id}>
                                                <ListingRow
                                                    row={row}
                                                    href={path(
                                                        `/ilan/${row.slug}`,
                                                    )}
                                                />
                                            </li>
                                        ))}
                                    </ul>
                                </Panel>
                            </div>
                        )}
                    </>
                )}
            </div>
        </>
    );
}
