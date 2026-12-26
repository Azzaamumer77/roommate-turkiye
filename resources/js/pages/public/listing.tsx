import { Head, Link, usePage } from '@inertiajs/react';
import {
    Check,
    ExternalLink,
    GraduationCap,
    MapPin,
    Pencil,
    ShieldAlert,
} from 'lucide-react';
import { useEffect } from 'react';
import { AreaMap } from '@/components/rm/area-map';
import { ContactDialog } from '@/components/rm/contact-dialog';
import { Gallery } from '@/components/rm/gallery';
import { NearbyPlaces } from '@/components/rm/nearby-places';
import { FavoriteButton, MatchBadge } from '@/components/rm/listing-card';
import { ShareDialog } from '@/components/rm/share-dialog';
import {
    Bars,
    Chip,
    Container,
    Panel,
    SectionHeading,
} from '@/components/rm/ui';
import { ListingGrid } from '@/components/rm/listing-card';
import { Button } from '@/components/ui/button';
import { ReportDialog } from '@/components/rm/report-dialog';
import { recordRecent } from '@/hooks/use-saved';
import { useFormat } from '@/lib/format';
import { usePublicPath, useT } from '@/lib/i18n';
import type { Listing, ListingDetail } from '@/types/listing';

type Props = {
    listing: ListingDetail;
    isPublic: boolean;
    ownListing: boolean;
    similar: Listing[];
};

export default function ListingPage({
    listing,
    isPublic,
    ownListing,
    similar,
}: Props) {
    const t = useT();
    const { site } = usePage().props;
    const format = useFormat();
    const path = usePublicPath();
    const title = `${t(`category.${listing.category}`)} · ${listing.neighborhood}`;
    const { household } = listing;

    // A sample home has no real publisher, so its messages go to the site itself.
    const whatsapp =
        listing.whatsapp ?? (listing.is_sample ? site.whatsapp : null);

    useEffect(() => recordRecent(listing.id), [listing.id]);

    const point =
        listing.lat === null || listing.lng === null
            ? null
            : `${listing.lat},${listing.lng}`;

    const reported = [
        ...(household.total !== null
            ? [t('household.total', { count: household.total })]
            : []),
        ...household.universities.map((g) => t('household.from_university', g)),
        ...household.nationalities.map((g) =>
            t('household.from_nationality', g),
        ),
        ...household.languages.map((g) => t('household.speaking', g)),
    ];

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
                            <bdi>{listing.title}</bdi>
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
                        {ownListing && (
                            <Button variant="outline" asChild>
                                <Link href={`/my/listings/${listing.id}/edit`}>
                                    <Pencil aria-hidden />
                                    {t('manage.edit')}
                                </Link>
                            </Button>
                        )}
                        <ShareDialog title={title} listingId={listing.id} />
                        <FavoriteButton id={listing.id} className="border" />
                    </div>
                </div>

                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <div className="grid min-w-0 gap-6">
                        <Gallery images={listing.images} alt={title} />

                        {listing.universities.length > 0 && (
                            <Panel className="grid gap-3 border-2 border-primary">
                                <h2 className="flex items-center gap-2 text-xl font-bold text-primary">
                                    <GraduationCap
                                        className="size-6 shrink-0"
                                        aria-hidden
                                    />
                                    {t('map.universities')}
                                </h2>
                                <ul className="grid gap-2">
                                    {listing.universities.map((u) => (
                                        <li
                                            key={u.name}
                                            className="flex flex-wrap justify-between gap-x-3 rounded-lg bg-secondary px-3 py-2"
                                        >
                                            <bdi className="font-semibold">
                                                {u.name}
                                            </bdi>
                                            <span className="text-muted-foreground">
                                                {u.km === null
                                                    ? t('map.no_distance')
                                                    : t('map.km_straight', {
                                                          km: format.number(
                                                              u.km,
                                                          ),
                                                      })}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                                <p className="text-xs text-muted-foreground">
                                    {t('map.distance_note')}
                                </p>
                            </Panel>
                        )}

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
                                    {t('household.free_rooms', {
                                        count: listing.free_rooms,
                                    })}
                                </Chip>
                                <Chip>
                                    {t('household.free_beds', {
                                        count: listing.free_beds,
                                    })}
                                </Chip>
                            </div>
                            {reported.length > 0 && (
                                <div className="grid gap-2">
                                    <p className="text-xs font-medium text-muted-foreground">
                                        {t('household.reported')}
                                    </p>
                                    <ul className="grid gap-2 sm:grid-cols-2">
                                        {reported.map((line) => (
                                            <li
                                                key={line}
                                                className="rounded-lg border p-3 text-sm"
                                            >
                                                {line}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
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

                        {listing.amenities.length + listing.rules.length >
                            0 && (
                            <Panel className="grid gap-6 sm:grid-cols-2">
                                {tags('listing.amenities', listing.amenities)}
                                {tags('listing.rules', listing.rules)}
                            </Panel>
                        )}

                        <Panel className="grid gap-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h2 className="text-lg font-semibold">
                                    {t('map.location')}
                                </h2>
                                <Chip>{t('map.approximate_badge')}</Chip>
                            </div>
                            <p className="text-sm text-muted-foreground">
                                {t(
                                    listing.location === 'area'
                                        ? 'map.approximate'
                                        : 'map.district_only',
                                )}
                            </p>
                            {listing.lat !== null && listing.lng !== null && (
                                <AreaMap
                                    key={listing.id}
                                    lat={listing.lat}
                                    lng={listing.lng}
                                    location={listing.location}
                                />
                            )}
                            {point && (
                                <div className="flex flex-wrap gap-2">
                                    <Button variant="outline" asChild>
                                        <a
                                            href={`https://www.google.com/maps/dir/?api=1&destination=${point}`}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <ExternalLink aria-hidden />
                                            {t('map.directions')}
                                        </a>
                                    </Button>
                                </div>
                            )}
                        </Panel>

                        <NearbyPlaces key={listing.id} listingId={listing.id} />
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
                                ownListing={ownListing}
                                isPublic={isPublic}
                                number={whatsapp}
                                title={listing.title}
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
                {similar.length > 0 && (
                    <section className="grid gap-5 border-t pt-8">
                        <SectionHeading title={t('listing.similar')} />
                        <ListingGrid listings={similar} />
                    </section>
                )}
            </Container>
        </>
    );
}
