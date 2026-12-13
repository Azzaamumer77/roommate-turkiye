import { Head, Link } from '@inertiajs/react';
import { ListingGrid } from '@/components/rm/listing-card';
import { Container, EmptyState } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { useFavorites, useRecent } from '@/hooks/use-saved';
import { usePublicPath, useT } from '@/lib/i18n';
import type { Listing } from '@/types/listing';

export default function Saved({ listings }: { listings: Listing[] }) {
    const t = useT();
    const path = usePublicPath();
    const favorites = useFavorites();
    const recent = useRecent();
    const pick = (ids: number[]) =>
        ids.flatMap((id) => listings.filter((l) => l.id === id));

    return (
        <>
            <Head title={t('saved.title')} />
            <Container className="grid gap-10 py-8">
                <section className="grid gap-4">
                    <h1 className="text-2xl font-bold">{t('saved.title')}</h1>
                    <p className="text-sm text-muted-foreground">
                        {t('saved.device_note')}
                    </p>
                    {pick(favorites.ids).length ? (
                        <ListingGrid listings={pick(favorites.ids)} />
                    ) : (
                        <EmptyState title={t('saved.empty')}>
                            <Button asChild>
                                <Link href={path('/ilanlar')}>
                                    {t('home.view_all')}
                                </Link>
                            </Button>
                        </EmptyState>
                    )}
                </section>
                {pick(recent).length > 0 && (
                    <section className="grid gap-4">
                        <h2 className="text-xl font-bold">
                            {t('saved.recent')}
                        </h2>
                        <ListingGrid listings={pick(recent)} />
                    </section>
                )}
            </Container>
        </>
    );
}
