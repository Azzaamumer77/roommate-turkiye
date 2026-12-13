import { Head, Link } from '@inertiajs/react';
import { Check, ExternalLink, MapPin, ShieldAlert } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ContactDialog } from '@/components/rm/contact-dialog';
import { FavoriteButton, MatchBadge } from '@/components/rm/listing-card';
import { ShareDialog } from '@/components/rm/share-dialog';
import { Bars, Chip, Container, Panel } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { ReportDialog } from '@/components/rm/report-dialog';
import { recordRecent } from '@/hooks/use-saved';
import { useFormat } from '@/lib/format';
import { usePublicPath, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Distribution, ListingDetail } from '@/types/listing';

type Props = { listing: ListingDetail; isPublic: boolean };

const nearby = [
    ['universities', 'üniversite'],
    ['transit', 'metro otobüs durağı'],
    ['supermarkets', 'market'],
    ['hospitals', 'hastane'],
];

export default function ListingPage({ listing, isPublic }: Props) {
    const t = useT();
    const format = useFormat();
    const path = usePublicPath();
    const [image, setImage] = useState(0);
    const title = `${t(`category.${listing.category}`)} · ${listing.neighborhood}`;
    const { household } = listing;

    useEffect(() => recordRecent(listing.id), [listing.id]);

    const point = `${listing.lat},${listing.lng}`;

    const distribution = (heading: string, data: Distribution) => (
        <div className="grid content-start gap-3">
            <h3 className="font-semibold">{t(heading)}</h3>
            {data ? (
                <>
                    <Bars
                        format={(count) => t('household.residents', { count })}
                        rows={[
                            ...data.groups.map((g) => ({
                                label: g.key,
                                value: g.count,
                            })),
                            ...(data.other
                                ? [
                                      {
                                          label: t('household.other'),
                                          value: data.other,
                                      },
                                  ]
                                : []),
                        ]}
                    />
                    <p className="text-xs text-muted-foreground">
                        {t('household.based_on', {
                            count: data.contributors,
                            total: household.total,
                        })}
                    </p>
                </>
            ) : (
                <p className="text-sm text-muted-foreground">
                    {t('household.hidden')}
                </p>
            )}
        </div>
    );

    const facts = [
        ['listing.rent', format.money(listing.rent)],
        ['listing.deposit', format.money(listing.deposit)],
        [
            'listing.commission',
            listing.commission
                ? format.money(listing.commission)
                : t('listing.none'),
        ],
        [
            'listing.bills',
            t(listing.bills_included ? 'listing.included' : 'listing.excluded'),
        ],
        ['listing.available', format.date(listing.available_from)],
        [
            'listing.min_stay',
            t('listing.months', { count: listing.min_months }),
        ],
        ['filter.furnished', t(listing.furnished ? 'common.yes' : 'common.no')],
        ['filter.gender', t(`gender.${listing.gender}`)],
        [
            'listing.publisher',
            listing.publisher_type
                ? t(`publisher.${listing.publisher_type}`)
                : '—',
        ],
    ];

    const tags = (heading: string, items: string[]) =>
        items.length > 0 && (
            <div className="grid content-start gap-3">
                <h2 className="text-lg font-semibold">{t(heading)}</h2>
                <ul className="grid gap-2 text-sm">
                    {items.map((item) => (
                        <li key={item} className="flex items-center gap-2">
                            <Check
                                className="size-4 shrink-0 text-primary"
                                aria-hidden
                            />
                            {item}
                        </li>
                    ))}
                </ul>
            </div>
        );

    return (
        <>
            <Head title={title} />
            <Container className="grid gap-6 py-6">
                {!isPublic && (
                    <p
                        role="status"
                        className="rounded-md bg-secondary p-3 text-sm"
                    >
                        {t('listing.not_public')}
                    </p>
                )}
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="grid min-w-0 gap-1">
                        <Link
                            href={path('/ilanlar')}
                            className="text-sm text-primary underline"
                        >
                            {t('listing.back')}
                        </Link>
                        <h1 className="text-2xl font-bold sm:text-3xl">
                            {title}
                        </h1>
                        <p className="flex items-center gap-1 text-muted-foreground">
                            <MapPin className="size-4 shrink-0" aria-hidden />
                            <bdi>
                                {listing.neighborhood}, {listing.district},{' '}
                                {listing.province}
                            </bdi>
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <ShareDialog title={title} listingId={listing.id} />
                        <FavoriteButton id={listing.id} className="border" />
                    </div>
                </div>

                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <div className="grid min-w-0 gap-6">
                        <div className="grid gap-2">
                            <img
                                src={listing.images[image]}
                                alt={t('listing.photo', { number: image + 1 })}
                                width={1200}
                                height={800}
                                className="aspect-3/2 w-full rounded-xl object-cover"
                            />
                            <div className="grid grid-cols-3 gap-2">
                                {listing.images.map((src, index) => (
                                    <button
                                        key={src}
                                        type="button"
                                        onClick={() => setImage(index)}
                                        aria-label={t('listing.photo', {
                                            number: index + 1,
                                        })}
                                        aria-pressed={image === index}
                                        className={cn(
                                            'overflow-hidden rounded-lg border-2 border-transparent',
                                            image === index && 'border-primary',
                                        )}
                                    >
                                        <img src={src} alt="" />
                                    </button>
                                ))}
                            </div>
                        </div>

                        <Panel className="grid gap-3">
                            <h2 className="text-lg font-semibold">
                                {t('listing.about')}
                            </h2>
                            <p lang={listing.description_lang} dir="auto">
                                {listing.description}
                            </p>
                        </Panel>

                        <Panel className="grid gap-5">
                            <h2 className="text-lg font-semibold">
                                {t('household.title')}
                            </h2>
                            <div className="flex flex-wrap gap-2">
                                <Chip>
                                    {t('household.total', {
                                        count: household.total,
                                    })}
                                </Chip>
                                <Chip>
                                    {t('household.free_rooms', {
                                        count: listing.free_rooms,
                                    })}
                                </Chip>
                                <Chip>
                                    {t('household.free_beds', {
                                        count: listing.free_beds,
                                    })}
                                </Chip>
                                {household.gender_split && (
                                    <Chip>
                                        {t(
                                            'household.split',
                                            household.gender_split,
                                        )}
                                    </Chip>
                                )}
                            </div>
                            {household.total > 0 && (
                                <div className="grid gap-6 sm:grid-cols-2">
                                    {distribution(
                                        'household.universities',
                                        household.universities,
                                    )}
                                    {distribution(
                                        'household.nationalities',
                                        household.nationalities,
                                    )}
                                </div>
                            )}
                            {household.languages && (
                                <p className="text-sm text-muted-foreground">
                                    {t('household.languages')}:{' '}
                                    {household.languages.groups
                                        .map((g) => g.key)
                                        .join(' · ')}
                                </p>
                            )}
                        </Panel>

                        {listing.match !== null && (
                            <Panel className="grid gap-4">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h2 className="text-lg font-semibold">
                                        {t('match.title')}
                                    </h2>
                                    <MatchBadge value={listing.match} />
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    {t('match.sample_note')}
                                </p>
                                <Bars
                                    format={(v) => `${v}%`}
                                    rows={Object.entries(
                                        listing.match_factors,
                                    ).map(([key, value]) => ({
                                        label: t(`match.${key}`),
                                        value,
                                    }))}
                                />
                            </Panel>
                        )}

                        <Panel className="grid gap-6 sm:grid-cols-2">
                            {tags('listing.amenities', listing.amenities)}
                            {tags('listing.rules', listing.rules)}
                        </Panel>

                        <Panel className="grid gap-3">
                            <h2 className="text-lg font-semibold">
                                {t('map.location')}
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                {t('map.approximate')}
                            </p>
                            <div className="flex flex-wrap gap-2">
                                <Button asChild>
                                    <a
                                        href={`https://www.google.com/maps/dir/?api=1&destination=${point}`}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <ExternalLink aria-hidden />
                                        {t('map.directions')}
                                    </a>
                                </Button>
                                {nearby.map(([key, query]) => (
                                    <Button key={key} variant="outline" asChild>
                                        <a
                                            href={`https://www.google.com/maps/search/${encodeURIComponent(query)}/@${point},15z`}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            {t(`map.${key}`)}
                                        </a>
                                    </Button>
                                ))}
                            </div>
                        </Panel>
                    </div>

                    <aside className="grid gap-4 lg:sticky lg:top-24">
                        <Panel className="grid gap-4">
                            <p>
                                <span className="text-3xl font-bold">
                                    {format.money(listing.rent)}
                                </span>{' '}
                                <span className="text-muted-foreground">
                                    {t('price.per_month')}
                                </span>
                            </p>
                            <dl className="grid divide-y text-sm">
                                {facts.map(([label, value]) => (
                                    <div
                                        key={label}
                                        className="flex justify-between gap-4 py-2"
                                    >
                                        <dt className="text-muted-foreground">
                                            {t(label)}
                                        </dt>
                                        <dd className="text-end font-medium">
                                            {value}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                            <ContactDialog
                                className="w-full"
                                listingId={listing.id}
                            />
                            <p className="flex gap-2 text-xs text-muted-foreground">
                                <ShieldAlert
                                    className="size-4 shrink-0"
                                    aria-hidden
                                />
                                {t('contact.safety')}
                            </p>
                            {isPublic && (
                                <ReportDialog listingId={listing.id} />
                            )}
                        </Panel>
                    </aside>
                </div>
            </Container>
        </>
    );
}
