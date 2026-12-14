import { Head, Link, router } from '@inertiajs/react';
import {
    Camera,
    GraduationCap,
    Languages,
    MessageSquare,
    Search,
    SearchCheck,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { ListingGrid } from '@/components/rm/listing-card';
import type { Option } from '@/components/rm/location-select';
import {
    Container,
    EmptyState,
    Field,
    SectionHeading,
    Select,
} from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useLocale, usePublicPath, useT } from '@/lib/i18n';
import type { Listing } from '@/types/listing';

type Props = {
    featured: Listing[];
    provinces: Option[];
    categories: string[];
    locations: (Option & { districts: Option[] })[];
};

const benefits = [
    [SearchCheck, 'discover'],
    [Users, 'shared'],
    [GraduationCap, 'university'],
    [MessageSquare, 'direct'],
    [Languages, 'languages'],
    [Camera, 'photos'],
] as const;

const cardImages = [
    'apartment',
    'studio',
    'private_room',
    'shared_room',
    'bed_space',
    'dormitory',
];

export default function Home({
    featured,
    provinces,
    categories,
    locations,
}: Props) {
    const t = useT();
    const path = usePublicPath();
    const { current } = useLocale();
    const [province, setProvince] = useState('');
    const [districts, setDistricts] = useState<Option[]>([]);
    const search = path('/ilanlar');

    const chooseProvince = (id: string) => {
        setProvince(id);
        setDistricts([]);

        if (id) {
            void fetch(`/locations/districts?province=${id}&lang=${current}`, {
                headers: { Accept: 'application/json' },
            })
                .then((response) => response.json() as Promise<Option[]>)
                .then(setDistricts)
                .catch(() => setDistricts([]));
        }
    };

    const submit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const data = Object.fromEntries(
            [...new FormData(event.currentTarget)].filter(([, v]) => v !== ''),
        ) as Record<string, string>;
        router.get(search, data);
    };

    const any = <option value="">{t('filter.any')}</option>;

    return (
        <>
            <Head title={t('home.title')} />
            <section className="relative isolate">
                <img
                    src="/images/site/hero.webp"
                    alt=""
                    width={1920}
                    height={1000}
                    fetchPriority="high"
                    className="absolute inset-0 -z-20 size-full object-cover"
                />
                <div className="absolute inset-0 -z-10 bg-[#0d1b3d]/65" />
                <Container className="grid gap-8 py-14 sm:py-24">
                    <div className="grid max-w-2xl gap-4 text-white">
                        <h1 className="text-4xl font-bold text-balance sm:text-5xl">
                            {t('home.title')}
                        </h1>
                        <p className="text-lg text-white/90">
                            {t('home.subtitle')}
                        </p>
                    </div>
                    <form
                        onSubmit={submit}
                        className="grid items-end gap-3 rounded-lg bg-card p-4 text-card-foreground shadow-xl sm:grid-cols-2 sm:p-5 lg:grid-cols-[1.2fr_1.2fr_1.2fr_1fr_1fr_auto]"
                    >
                        <Field label={t('filter.province')}>
                            <Select
                                name="province"
                                value={province}
                                onChange={(e) => chooseProvince(e.target.value)}
                            >
                                {any}
                                {provinces.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.name}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field label={t('filter.district')}>
                            <Select
                                name="district"
                                disabled={districts.length === 0}
                            >
                                {any}
                                {districts.map((d) => (
                                    <option key={d.id} value={d.id}>
                                        {d.name}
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
                        <Field label={t('filter.rent_min')}>
                            <Input
                                type="number"
                                name="rent_min"
                                min={0}
                                inputMode="numeric"
                            />
                        </Field>
                        <Field label={t('filter.rent_max')}>
                            <Input
                                type="number"
                                name="rent_max"
                                min={0}
                                inputMode="numeric"
                            />
                        </Field>
                        <Button
                            type="submit"
                            size="lg"
                            className="bg-highlight text-highlight-foreground hover:bg-highlight/90 sm:col-span-2 lg:col-span-1"
                        >
                            <Search aria-hidden />
                            {t('nav.search')}
                        </Button>
                    </form>
                </Container>
            </section>

            <Container className="grid gap-20 pt-16">
                <section className="grid gap-6">
                    <SectionHeading title={t('home.categories_title')} />
                    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {cardImages
                            .filter((c) => categories.includes(c))
                            .map((c) => (
                                <li key={c}>
                                    <Link
                                        href={`${search}?category=${c}`}
                                        className="group relative block overflow-hidden rounded-lg"
                                    >
                                        <img
                                            src={`/images/site/${c}.webp`}
                                            alt=""
                                            loading="lazy"
                                            width={800}
                                            height={560}
                                            className="aspect-[10/7] w-full object-cover transition duration-300 group-hover:scale-105"
                                        />
                                        <span className="absolute inset-x-0 bottom-0 bg-linear-to-t from-black/80 to-transparent p-4 pt-10 text-lg font-semibold text-white">
                                            {t(`category.${c}`)}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                    </ul>
                </section>

                <section className="grid gap-6">
                    <SectionHeading title={t('home.featured')}>
                        <Link
                            href={search}
                            className="text-sm font-semibold text-primary hover:underline"
                        >
                            {t('home.view_all')}
                        </Link>
                    </SectionHeading>
                    {featured.length ? (
                        <ListingGrid
                            listings={featured}
                            className="lg:grid-cols-3 xl:grid-cols-4"
                        />
                    ) : (
                        <EmptyState title={t('home.no_listings')}>
                            <Button asChild>
                                <Link href="/publish">{t('nav.publish')}</Link>
                            </Button>
                        </EmptyState>
                    )}
                </section>

                <section className="grid gap-6">
                    <SectionHeading title={t('home.locations_title')} />
                    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {locations.map((place) => (
                            <li
                                key={place.id}
                                className="grid content-start gap-3 rounded-lg border p-5"
                            >
                                <Link
                                    href={`${search}?province=${place.id}`}
                                    className="text-lg font-semibold text-primary hover:underline"
                                >
                                    {place.name}
                                </Link>
                                <ul className="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                                    {place.districts.map((d) => (
                                        <li key={d.id}>
                                            <Link
                                                href={`${search}?province=${place.id}&district=${d.id}`}
                                                className="text-muted-foreground hover:text-primary hover:underline"
                                            >
                                                {d.name}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </li>
                        ))}
                    </ul>
                </section>

                <section className="grid gap-8">
                    <SectionHeading title={t('home.why_title')} />
                    <ul className="grid gap-x-8 gap-y-6 sm:grid-cols-2 lg:grid-cols-3">
                        {benefits.map(([Icon, key]) => (
                            <li key={key} className="flex gap-4">
                                <span className="grid size-11 shrink-0 place-items-center rounded-lg bg-secondary text-primary">
                                    <Icon className="size-5" aria-hidden />
                                </span>
                                <div className="grid content-start gap-1">
                                    <h3 className="font-semibold">
                                        {t(`home.why_${key}_title`)}
                                    </h3>
                                    <p className="text-sm text-muted-foreground">
                                        {t(`home.why_${key}_text`)}
                                    </p>
                                </div>
                            </li>
                        ))}
                    </ul>
                </section>

                <section className="grid gap-8 rounded-lg bg-muted p-6 sm:p-10">
                    <SectionHeading title={t('home.how_title')} />
                    <ol className="grid gap-6 sm:grid-cols-3">
                        {[1, 2, 3].map((step) => (
                            <li key={step} className="grid content-start gap-2">
                                <span className="grid size-9 place-items-center rounded-full bg-primary font-semibold text-primary-foreground">
                                    {step}
                                </span>
                                <h3 className="font-semibold">
                                    {t(`home.how_${step}_title`)}
                                </h3>
                                <p className="text-sm text-muted-foreground">
                                    {t(`home.how_${step}_text`)}
                                </p>
                            </li>
                        ))}
                    </ol>
                </section>

                <section className="flex flex-col items-start justify-between gap-5 rounded-lg bg-[#1a2f6b] p-6 text-white sm:flex-row sm:items-center sm:p-10">
                    <div className="grid max-w-2xl gap-2">
                        <h2 className="text-2xl font-bold">
                            {t('home.cta_title')}
                        </h2>
                        <p className="text-white/85">{t('home.cta_text')}</p>
                    </div>
                    <Button
                        asChild
                        size="lg"
                        className="bg-highlight text-highlight-foreground hover:bg-highlight/90"
                    >
                        <Link href="/publish">{t('nav.publish')}</Link>
                    </Button>
                </section>
            </Container>
        </>
    );
}
