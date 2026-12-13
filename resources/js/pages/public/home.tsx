import { Head, Link, router } from '@inertiajs/react';
import {
    Building2,
    GraduationCap,
    Search,
    ShieldCheck,
    Sparkles,
} from 'lucide-react';
import { ListingGrid } from '@/components/rm/listing-card';
import {
    Container,
    EmptyState,
    Field,
    Panel,
    Select,
} from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { usePublicPath, useT } from '@/lib/i18n';
import type { Listing } from '@/types/listing';
import type { Option } from '@/components/rm/location-select';

type Props = {
    featured: Listing[];
    universities: Option[];
    provinces: Option[];
    categories: string[];
};

const benefits = [
    [Sparkles, 'match'],
    [GraduationCap, 'university'],
    [ShieldCheck, 'privacy'],
] as const;

export default function Home({
    featured,
    universities,
    provinces,
    categories,
}: Props) {
    const t = useT();
    const path = usePublicPath();

    const submit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const data = Object.fromEntries(
            [...new FormData(event.currentTarget)].filter(([, v]) => v !== ''),
        ) as Record<string, string>;
        router.get(path('/ilanlar'), data);
    };

    const any = <option value="">{t('filter.any')}</option>;

    return (
        <>
            <Head title={t('brand.tagline')} />
            <section className="bg-linear-to-b from-secondary to-background py-10 sm:py-16">
                <Container className="grid gap-8">
                    <div className="grid max-w-3xl gap-4">
                        <h1 className="text-3xl font-extrabold text-balance sm:text-5xl">
                            {t('brand.tagline')}
                        </h1>
                        <p className="text-lg text-muted-foreground">
                            {t('home.subtitle')}
                        </p>
                    </div>
                    <Panel className="shadow-lg">
                        <form
                            onSubmit={submit}
                            className="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1.3fr_auto]"
                        >
                            <Field label={t('filter.province')}>
                                <Select name="province">
                                    {any}
                                    {provinces.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                            <Field label={t('filter.category')}>
                                <Select name="category">
                                    {any}
                                    {categories.map((c) => (
                                        <option key={c} value={c}>
                                            {t(`category.${c}`)}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                            <Field label={t('filter.university')}>
                                <Select name="university">
                                    {any}
                                    {universities.map((u) => (
                                        <option key={u.id} value={u.id}>
                                            {u.name}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                            <Button type="submit" size="lg">
                                <Search aria-hidden />
                                {t('nav.search')}
                            </Button>
                        </form>
                    </Panel>
                </Container>
            </section>

            <Container className="grid gap-12 pt-4">
                <section
                    className="flex flex-wrap gap-2"
                    aria-label={t('filter.category')}
                >
                    {categories.map((c) => (
                        <Button key={c} variant="outline" asChild>
                            <Link href={`${path('/ilanlar')}?category=${c}`}>
                                <Building2 aria-hidden />
                                {t(`category.${c}`)}
                            </Link>
                        </Button>
                    ))}
                </section>

                <section className="grid gap-5">
                    <div className="flex flex-wrap items-end justify-between gap-2">
                        <h2 className="text-2xl font-bold">
                            {t('home.featured')}
                        </h2>
                        <Link
                            href={path('/ilanlar')}
                            className="text-sm font-medium text-primary underline"
                        >
                            {t('home.view_all')}
                        </Link>
                    </div>
                    {featured.length ? (
                        <ListingGrid listings={featured} />
                    ) : (
                        <EmptyState title={t('search.empty')} />
                    )}
                </section>

                <section className="grid gap-4 md:grid-cols-3">
                    {benefits.map(([Icon, key]) => (
                        <Panel key={key} className="grid content-start gap-2">
                            <Icon className="size-7 text-primary" aria-hidden />
                            <h3 className="font-semibold">
                                {t(`home.${key}_title`)}
                            </h3>
                            <p className="text-sm text-muted-foreground">
                                {t(`home.${key}_text`)}
                            </p>
                        </Panel>
                    ))}
                </section>
            </Container>
        </>
    );
}
