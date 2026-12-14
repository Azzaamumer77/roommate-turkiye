import { Head, Link, router, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { Thumb } from '@/components/rm/gallery';
import { Chip, Container, EmptyState, Panel } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/lib/format';
import { usePublicPath, useT } from '@/lib/i18n';

type Props = {
    properties: {
        id: number;
        title: string;
        place: string;
        image: string | null;
    }[];
    listings: {
        id: number;
        title: string;
        slug: string;
        image: string | null;
        rent: number;
        status: string;
        suspended: boolean;
        reason: string | null;
        expires_at: string | null;
        actions: string[];
    }[];
};

export default function MyListings({ properties, listings }: Props) {
    const t = useT();
    const format = useFormat();
    const path = usePublicPath();
    const { errors } = usePage().props;

    return (
        <>
            <Head title={t('account.my_listings')} />
            <Container className="grid gap-6 py-8">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-bold">
                        {t('account.my_listings')}
                    </h1>
                    <Button asChild>
                        <Link href="/publish">
                            <Plus aria-hidden />
                            {t('manage.new_property')}
                        </Link>
                    </Button>
                </div>
                {errors.rule && (
                    <p role="alert" className="text-sm text-destructive">
                        {errors.rule}
                    </p>
                )}

                {listings.length === 0 && (
                    <EmptyState title={t('account.no_listings')} />
                )}
                {listings.map((listing) => (
                    <Panel key={listing.id} className="grid gap-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="flex min-w-0 items-center gap-3">
                                <Thumb src={listing.image} />
                                <Link
                                    className="font-semibold underline"
                                    href={path(`/ilan/${listing.slug}`)}
                                >
                                    <bdi>{listing.title}</bdi>
                                </Link>
                            </span>
                            <Chip>
                                {t(
                                    listing.suspended
                                        ? 'status.suspended'
                                        : `status.${listing.status}`,
                                )}
                            </Chip>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            {format.money(listing.rent)} {t('price.per_month')}
                            {listing.expires_at &&
                                listing.status === 'published' &&
                                ` · ${t('manage.expires', { date: format.date(listing.expires_at) })}`}
                        </p>
                        {listing.reason && (
                            <p className="text-sm text-destructive">
                                <bdi>{listing.reason}</bdi>
                            </p>
                        )}
                        <div className="flex flex-wrap gap-2">
                            {listing.actions.map((action) => (
                                <Button
                                    key={action}
                                    size="sm"
                                    onClick={() =>
                                        router.post(
                                            `/my/listings/${listing.id}/status`,
                                            { to: action },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    {t(`action.${action}`)}
                                </Button>
                            ))}
                            {listing.status !== 'rented' && (
                                <Button size="sm" variant="outline" asChild>
                                    <Link
                                        href={`/my/listings/${listing.id}/edit`}
                                    >
                                        {t('manage.edit')}
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </Panel>
                ))}

                <h2 className="text-lg font-semibold">
                    {t('manage.my_properties')}
                </h2>
                {properties.map((property) => (
                    <Panel
                        key={property.id}
                        className="flex flex-wrap items-center justify-between gap-3"
                    >
                        <Thumb src={property.image} />
                        <div className="me-auto grid">
                            <bdi className="font-semibold">
                                {property.title}
                            </bdi>
                            <span className="text-sm text-muted-foreground">
                                {property.place}
                            </span>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button size="sm" variant="outline" asChild>
                                <Link
                                    href={`/my/properties/${property.id}/edit`}
                                >
                                    {t('manage.rooms_and_details')}
                                </Link>
                            </Button>
                            <Button size="sm" asChild>
                                <Link
                                    href={`/my/listings/create?property=${property.id}`}
                                >
                                    {t('manage.new_listing')}
                                </Link>
                            </Button>
                            <Button
                                size="sm"
                                variant="ghost"
                                onClick={() => {
                                    if (
                                        window.confirm(
                                            t('manage.remove_confirm'),
                                        )
                                    ) {
                                        router.delete(
                                            `/my/properties/${property.id}`,
                                        );
                                    }
                                }}
                            >
                                {t('manage.remove_property')}
                            </Button>
                        </div>
                    </Panel>
                ))}
            </Container>
        </>
    );
}
