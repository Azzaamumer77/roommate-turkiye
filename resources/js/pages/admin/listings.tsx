import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { Panel } from '@/components/rm/ui';
import { Input } from '@/components/ui/input';
import { useFormat } from '@/lib/format';
import { usePublicPath, useT } from '@/lib/i18n';
import type { Listing } from '@/types/listing';

const columns = [
    'filter.category',
    'filter.neighborhood',
    'filter.district',
    'listing.rent',
    'listing.publisher',
];

export default function Listings({ listings }: { listings: Listing[] }) {
    const t = useT();
    const format = useFormat();
    const path = usePublicPath();
    const [query, setQuery] = useState('');
    const needle = query.toLocaleLowerCase('tr');
    const rows = listings.filter((l) =>
        `${l.neighborhood} ${l.district} ${l.province}`
            .toLocaleLowerCase('tr')
            .includes(needle),
    );

    return (
        <>
            <Head title={t('admin.listings')} />
            <h1 className="text-2xl font-bold">{t('admin.listings')}</h1>
            <p className="text-sm text-muted-foreground">
                {t('admin.sample_data')}
            </p>
            <Input
                type="search"
                className="max-w-sm"
                aria-label={t('nav.search')}
                placeholder={t('nav.search')}
                value={query}
                onChange={(e) => setQuery(e.target.value)}
            />
            <Panel className="overflow-x-auto p-0 sm:p-0">
                <table className="w-full min-w-160 text-sm">
                    <thead className="border-b text-muted-foreground">
                        <tr>
                            {columns.map((key) => (
                                <th
                                    key={key}
                                    className="p-3 text-start font-medium"
                                >
                                    {t(key)}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {rows.map((l) => (
                            <tr key={l.id}>
                                <td className="p-3">
                                    <Link
                                        href={path(`/ilan/${l.slug}`)}
                                        className="font-medium text-primary underline"
                                    >
                                        {t(`category.${l.category}`)}
                                    </Link>
                                </td>
                                <td className="p-3">{l.neighborhood}</td>
                                <td className="p-3">{l.district}</td>
                                <td className="p-3 whitespace-nowrap">
                                    {format.money(l.rent)}
                                </td>
                                <td className="p-3">
                                    {t(`publisher.${l.publisher_type}`)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Panel>
        </>
    );
}
