import { Link } from '@inertiajs/react';
import { BedDouble, Heart, MapPin, Sparkles, Users } from 'lucide-react';
import { NoPhotos } from '@/components/rm/gallery';
import { Chip } from '@/components/rm/ui';
import { useFavorites } from '@/hooks/use-saved';
import { useFormat } from '@/lib/format';
import { usePublicPath, useT } from '@/lib/i18n';
import { track } from '@/lib/track';
import { cn } from '@/lib/utils';
import type { Listing } from '@/types/listing';

export function FavoriteButton({
    id,
    className,
}: {
    id: number;
    className?: string;
}) {
    const t = useT();
    const favorites = useFavorites();
    const saved = favorites.has(id);

    return (
        <button
            type="button"
            onClick={() => {
                if (!saved) {
                    track('listing_favorited', id);
                }

                favorites.toggle(id);
            }}
            aria-pressed={saved}
            aria-label={t(saved ? 'saved.remove' : 'saved.add')}
            className={cn(
                'grid size-10 place-items-center rounded-full bg-card/95 shadow-sm transition hover:scale-105',
                className,
            )}
        >
            <Heart
                className={cn(
                    'size-5',
                    saved && 'fill-highlight text-highlight',
                )}
                aria-hidden
            />
        </button>
    );
}

export function MatchBadge({ value }: { value: number }) {
    const t = useT();

    return (
        <Chip className="bg-card/95 text-foreground shadow-sm">
            <Sparkles className="size-3.5 text-highlight" aria-hidden />
            {t('match.badge', { value })}
        </Chip>
    );
}

export function ListingCard({ listing }: { listing: Listing }) {
    const t = useT();
    const format = useFormat();
    const path = usePublicPath();
    const href = path(`/ilan/${listing.slug}`);

    return (
        <article className="group relative flex min-w-0 flex-col overflow-hidden rounded-lg border bg-card transition hover:border-primary/40 hover:shadow-md">
            <div className="relative aspect-3/2 overflow-hidden bg-muted">
                {listing.images.length > 0 ? (
                    <img
                        src={listing.images[0].card}
                        alt=""
                        loading="lazy"
                        width={1200}
                        height={800}
                        className="size-full object-cover transition duration-300 group-hover:scale-103"
                    />
                ) : (
                    <NoPhotos />
                )}
                {listing.is_sample && (
                    <span className="absolute start-3 bottom-3">
                        <Chip className="bg-card/95 text-foreground">
                            {t('listing.sample')}
                        </Chip>
                    </span>
                )}
                {listing.match !== null && (
                    <span className="absolute start-3 top-3">
                        <MatchBadge value={listing.match} />
                    </span>
                )}
                <FavoriteButton
                    id={listing.id}
                    className="absolute end-3 top-3 z-10"
                />
            </div>
            <div className="flex flex-1 flex-col gap-2 p-4">
                <p className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                    {t(`category.${listing.category}`)}
                </p>
                <h3 className="line-clamp-2 font-semibold">
                    <Link
                        href={href}
                        prefetch="click"
                        className="after:absolute after:inset-0"
                    >
                        <bdi>{listing.title}</bdi>
                    </Link>
                </h3>
                <p className="flex items-center gap-1 text-sm text-muted-foreground">
                    <MapPin className="size-4 shrink-0" aria-hidden />
                    <span className="truncate">
                        {listing.district}, {listing.province}
                    </span>
                </p>
                <ul className="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
                    <li>{t(`gender.${listing.gender}`)}</li>
                    {listing.free_beds > 0 && (
                        <li className="flex items-center gap-1">
                            <BedDouble className="size-4" aria-hidden />
                            {t('household.free_beds', {
                                count: listing.free_beds,
                            })}
                        </li>
                    )}
                    {listing.residents !== null && (
                        <li className="flex items-center gap-1">
                            <Users className="size-4" aria-hidden />
                            {t('card.residents', { count: listing.residents })}
                        </li>
                    )}
                </ul>
                <div className="mt-auto flex flex-wrap items-center justify-between gap-2 border-t pt-3">
                    <p>
                        <span className="text-lg font-bold text-primary">
                            {format.money(listing.rent)}
                        </span>{' '}
                        <span className="text-sm text-muted-foreground">
                            {t('price.per_month')}
                        </span>
                    </p>
                    <span
                        aria-hidden
                        className="text-sm font-semibold text-highlight"
                    >
                        {t('card.details')}
                    </span>
                </div>
            </div>
        </article>
    );
}

export function ListingGrid({
    listings,
    className,
}: {
    listings: Listing[];
    className?: string;
}) {
    return (
        <div
            className={cn(
                'grid gap-4 sm:grid-cols-2 sm:gap-5 lg:grid-cols-3',
                className,
            )}
        >
            {listings.map((listing) => (
                <ListingCard key={listing.id} listing={listing} />
            ))}
        </div>
    );
}
