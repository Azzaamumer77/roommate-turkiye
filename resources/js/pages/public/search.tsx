import { Head, Link, router } from '@inertiajs/react';
import { LayoutGrid, Map, SlidersHorizontal } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ListingGrid } from '@/components/rm/listing-card';
import { LocationSelect } from '@/components/rm/location-select';
import type { Option } from '@/components/rm/location-select';
import { SearchMap } from '@/components/rm/search-map';
import {
    Container,
    EmptyState,
    Field,
    Panel,
    Select,
} from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { usePublicPath, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Listing, MapMarker } from '@/types/listing';

type Props = {
    listings: Listing[];
    markers: MapMarker[] | null;
    total: number;
    pages: { previous: string | null; next: string | null };
    filters: Record<string, string>;
    options: {
        categories: string[];
        provinces: Option[];
        universities: Option[];
    };
};

const sorts = ['newest', 'price_asc', 'price_desc'];

export default function Search({
    listings,
    markers,
    total,
    pages,
    filters,
    options,
}: Props) {
    const t = useT();
    const path = usePublicPath();
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const stops = [
            router.on('start', () => setLoading(true)),
            router.on('finish', () => setLoading(false)),
        ];

        return () => stops.forEach((stop) => stop());
    }, []);
    const fromFilters = () => ({
        province: String(filters.province ?? ''),
        district: String(filters.district ?? ''),
        neighborhood: String(filters.neighborhood ?? ''),
    });
    const [location, setLocation] = useState(fromFilters);
    const view = filters.view === 'map' ? 'map' : 'list';

    const visit = (next: Record<string, string>) =>
        router.get(
            path('/ilanlar'),
            Object.fromEntries(
                Object.entries(next).filter(([, v]) => v !== ''),
            ),
            { preserveScroll: true },
        );

    const submit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const data = Object.fromEntries(
            new FormData(event.currentTarget),
        ) as Record<string, string>;
        setOpen(false);
        visit({ ...data, sort: filters.sort ?? '', view: filters.view ?? '' });
    };

    const numberField = (name: string, label: string, max?: number) => (
        <Field label={t(label)}>
            <Input
                type="number"
                name={name}
                min={0}
                max={max}
                inputMode="numeric"
                defaultValue={filters[name] ?? ''}
            />
        </Field>
    );

    const choice = (name: string, label: string, items: [string, string][]) => (
        <Field label={t(label)}>
            <Select name={name} defaultValue={filters[name] ?? ''}>
                <option value="">{t('filter.any')}</option>
                {items.map(([value, text]) => (
                    <option key={value} value={value}>
                        {text}
                    </option>
                ))}
            </Select>
        </Field>
    );

    return (
        <>
            <Head title={t('search.title')} />
            <Container className="grid gap-5 py-6 lg:grid-cols-[18rem_minmax(0,1fr)] lg:items-start">
                <Button
                    variant="outline"
                    className="lg:hidden"
                    aria-expanded={open}
                    aria-controls="filters"
                    onClick={() => setOpen(!open)}
                >
                    <SlidersHorizontal aria-hidden />
                    {t('filter.title')}
                </Button>
                <Panel
                    id="filters"
                    className={cn('lg:block', !open && 'hidden')}
                >
                    <form
                        key={JSON.stringify(filters)}
                        onSubmit={submit}
                        className="grid gap-4"
                    >
                        <LocationSelect
                            provinces={options.provinces}
                            value={location}
                            onChange={setLocation}
                        />
                        {choice(
                            'category',
                            'filter.category',
                            options.categories.map((c) => [
                                c,
                                t(`category.${c}`),
                            ]),
                        )}
                        {choice(
                            'university',
                            'filter.university',
                            options.universities.map((u) => [
                                String(u.id),
                                u.name,
                            ]),
                        )}
                        {choice(
                            'gender',
                            'filter.gender',
                            ['male', 'female', 'mixed'].map((g) => [
                                g,
                                t(`gender.${g}`),
                            ]),
                        )}
                        <div className="grid grid-cols-2 items-end gap-2">
                            {numberField('rent_min', 'filter.rent_min')}
                            {numberField('rent_max', 'filter.rent_max')}
                        </div>
                        {numberField('deposit_max', 'filter.deposit_max')}
                        {numberField('commission_max', 'filter.commission_max')}
                        <Field label={t('filter.available_by')}>
                            <Input
                                type="date"
                                name="available_by"
                                defaultValue={filters.available_by ?? ''}
                            />
                        </Field>
                        {['free_beds', 'bills_included', 'furnished'].map(
                            (flag) => (
                                <label
                                    key={flag}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        name={flag}
                                        value="1"
                                        defaultChecked={!!filters[flag]}
                                        className="size-4 accent-primary"
                                    />
                                    {t(`filter.${flag}`)}
                                </label>
                            ),
                        )}
                        <Button type="submit">{t('filter.apply')}</Button>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => {
                                setLocation({
                                    province: '',
                                    district: '',
                                    neighborhood: '',
                                });
                                visit({});
                            }}
                        >
                            {t('filter.clear')}
                        </Button>
                    </form>
                </Panel>

                <div
                    className={cn(
                        'grid min-w-0 content-start gap-4 transition-opacity',
                        loading && 'opacity-50',
                    )}
                    aria-busy={loading}
                >
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h1 className="text-xl font-bold" data-test="results">
                            {t('search.results', { count: total })}
                        </h1>
                        <div className="flex flex-wrap items-center gap-2">
                            <Select
                                aria-label={t('search.sort')}
                                className="w-auto"
                                value={filters.sort ?? 'newest'}
                                onChange={(e) =>
                                    visit({ ...filters, sort: e.target.value })
                                }
                            >
                                {sorts.map((s) => (
                                    <option key={s} value={s}>
                                        {t(`sort.${s}`)}
                                    </option>
                                ))}
                            </Select>
                            {(['list', 'map'] as const).map((v) => (
                                <Button
                                    key={v}
                                    variant={view === v ? 'default' : 'outline'}
                                    aria-pressed={view === v}
                                    onClick={() =>
                                        visit({ ...filters, view: v })
                                    }
                                >
                                    {v === 'list' ? (
                                        <LayoutGrid aria-hidden />
                                    ) : (
                                        <Map aria-hidden />
                                    )}
                                    {t(`search.${v}`)}
                                </Button>
                            ))}
                        </div>
                    </div>
                    {listings.length === 0 ? (
                        <EmptyState title={t('search.empty')}>
                            <Button variant="outline" onClick={() => visit({})}>
                                {t('filter.clear')}
                            </Button>
                        </EmptyState>
                    ) : view === 'map' ? (
                        <SearchMap markers={markers ?? []} total={total} />
                    ) : (
                        <ListingGrid
                            listings={listings}
                            className="lg:grid-cols-2 xl:grid-cols-3"
                        />
                    )}
                    <div
                        className={cn('flex gap-2', view === 'map' && 'hidden')}
                    >
                        {pages.previous && (
                            <Button variant="outline" asChild>
                                <Link href={pages.previous}>
                                    {t('publish.back')}
                                </Link>
                            </Button>
                        )}
                        {pages.next && (
                            <Button variant="outline" asChild>
                                <Link href={pages.next}>
                                    {t('publish.next')}
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>
            </Container>
        </>
    );
}
