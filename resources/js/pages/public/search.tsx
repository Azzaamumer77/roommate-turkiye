import { Head, router } from '@inertiajs/react';
import { LayoutGrid, Map, SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';
import { ListingGrid } from '@/components/rm/listing-card';
import { MapPreview } from '@/components/rm/map-preview';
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
import type { Listing } from '@/types/listing';

type Location = { province: string; district: string; neighborhood: string };

type Props = {
    listings: Listing[];
    filters: Record<string, string>;
    options: {
        categories: string[];
        universities: Record<string, string>;
        locations: Location[];
    };
};

const unique = (values: string[]) =>
    [...new Set(values)].sort((a, b) => a.localeCompare(b, 'tr'));

const sorts = ['newest', 'price_asc', 'price_desc', 'match'];

export default function Search({ listings, filters, options }: Props) {
    const t = useT();
    const path = usePublicPath();
    const [open, setOpen] = useState(false);
    const [province, setProvince] = useState(filters.province ?? '');
    const [district, setDistrict] = useState(filters.district ?? '');
    const view = filters.view === 'map' ? 'map' : 'list';

    const inProvince = options.locations.filter(
        (l) => !province || l.province === province,
    );
    const inDistrict = inProvince.filter(
        (l) => !district || l.district === district,
    );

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
                        <Field label={t('filter.province')}>
                            <Select
                                name="province"
                                value={province}
                                onChange={(e) => {
                                    setProvince(e.target.value);
                                    setDistrict('');
                                }}
                            >
                                <option value="">{t('filter.any')}</option>
                                {unique(
                                    options.locations.map((l) => l.province),
                                ).map((v) => (
                                    <option key={v}>{v}</option>
                                ))}
                            </Select>
                        </Field>
                        <Field label={t('filter.district')}>
                            <Select
                                name="district"
                                value={district}
                                onChange={(e) => setDistrict(e.target.value)}
                            >
                                <option value="">{t('filter.any')}</option>
                                {unique(inProvince.map((l) => l.district)).map(
                                    (v) => (
                                        <option key={v}>{v}</option>
                                    ),
                                )}
                            </Select>
                        </Field>
                        {choice(
                            'neighborhood',
                            'filter.neighborhood',
                            unique(inDistrict.map((l) => l.neighborhood)).map(
                                (v) => [v, v],
                            ),
                        )}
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
                            Object.entries(options.universities),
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
                        {numberField('match_min', 'filter.match_min', 100)}
                        <Field label={t('filter.available_by')}>
                            <Input
                                type="date"
                                name="available_by"
                                defaultValue={filters.available_by ?? ''}
                            />
                        </Field>
                        {['bills_included', 'furnished'].map((flag) => (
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
                        ))}
                        <Button type="submit">{t('filter.apply')}</Button>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => {
                                setProvince('');
                                setDistrict('');
                                visit({});
                            }}
                        >
                            {t('filter.clear')}
                        </Button>
                    </form>
                </Panel>

                <div className="grid min-w-0 content-start gap-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h1 className="text-xl font-bold" data-test="results">
                            {t('search.results', { count: listings.length })}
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
                        <MapPreview listings={listings} />
                    ) : (
                        <ListingGrid
                            listings={listings}
                            className="lg:grid-cols-2 xl:grid-cols-3"
                        />
                    )}
                </div>
            </Container>
        </>
    );
}
