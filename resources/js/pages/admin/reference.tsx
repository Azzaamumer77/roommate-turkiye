import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Chip, Field, Panel, Select } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';

type Row = {
    id: number;
    code: string;
    name: string;
    names: Record<string, string>;
    is_active: boolean;
};

type Props = {
    kind: string;
    rows: {
        data: Row[];
        prev_page_url: string | null;
        next_page_url: string | null;
        total: number;
    };
    parent: {
        name: string;
        province?: number;
        district?: number;
        up: number | null;
    } | null;
    filters: { q: string; status: string | null };
    creatable: boolean;
    imports: {
        id: number;
        source: string;
        licence: string;
        rows_total: number;
        rows_created: number;
        created_at: string;
    }[];
};

const kinds = [
    'provinces',
    'universities',
    'nationalities',
    'languages',
    'property_types',
    'listing_types',
    'amenities',
    'house_rules',
];

const locales = ['tr', 'en', 'ur', 'ar', 'ru', 'es'];

export default function Reference({
    kind,
    rows,
    parent,
    filters,
    creatable,
    imports,
}: Props) {
    const t = useT();
    const format = useFormat();
    const [editing, setEditing] = useState<number | null>(null);
    const add = useForm({ name: '', district: parent?.district ?? null });
    const names = useForm<{ names: Record<string, string> }>({ names: {} });

    const childUrl = (row: Row) =>
        kind === 'provinces'
            ? `/admin/locations?province=${row.id}`
            : kind === 'districts'
              ? `/admin/locations?district=${row.id}`
              : null;

    return (
        <>
            <Head title={t(`reference.${kind}`)} />
            <h1 className="text-2xl font-bold">
                {t(`reference.${kind}`)}
                {parent && <span> · {parent.name}</span>}
            </h1>

            <nav className="flex flex-wrap gap-2">
                {kinds.map((key) => (
                    <Button
                        key={key}
                        size="sm"
                        variant={key === kind ? 'default' : 'outline'}
                        asChild
                    >
                        <Link
                            href={
                                key === 'provinces'
                                    ? '/admin/locations'
                                    : `/admin/reference/${key}`
                            }
                        >
                            {t(`reference.${key}`)}
                        </Link>
                    </Button>
                ))}
            </nav>

            {parent && (
                <Link
                    className="text-sm underline"
                    href={
                        parent.up
                            ? `/admin/locations?province=${parent.up}`
                            : '/admin/locations'
                    }
                >
                    {t('publish.back')}
                </Link>
            )}

            <form
                className="flex flex-wrap items-end gap-3"
                onSubmit={(e) => {
                    e.preventDefault();
                    const data = new FormData(e.currentTarget);
                    router.get(
                        window.location.pathname,
                        {
                            ...(parent?.province && {
                                province: parent.province,
                            }),
                            ...(parent?.district && {
                                district: parent.district,
                            }),
                            q: (data.get('q') as string) ?? '',
                            status: (data.get('status') as string) ?? '',
                        },
                        { preserveState: true },
                    );
                }}
            >
                <Field label={t('nav.search')}>
                    <Input name="q" defaultValue={filters.q} />
                </Field>
                <Field label={t('admin.col_status')}>
                    <Select name="status" defaultValue={filters.status ?? ''}>
                        <option value="">{t('filter.any')}</option>
                        <option value="active">{t('admin.active')}</option>
                        <option value="inactive">{t('admin.inactive')}</option>
                    </Select>
                </Field>
                <Button type="submit">{t('nav.search')}</Button>
            </form>

            {creatable && (
                <form
                    className="flex flex-wrap items-end gap-3"
                    onSubmit={(e) => {
                        e.preventDefault();
                        add.post(`/admin/reference/${kind}`, {
                            preserveScroll: true,
                            onSuccess: () => add.reset(),
                        });
                    }}
                >
                    <Field label={t('admin.col_name')}>
                        <Input
                            required
                            value={add.data.name}
                            onChange={(e) =>
                                add.setData('name', e.target.value)
                            }
                        />
                    </Field>
                    <Button variant="outline" disabled={add.processing}>
                        {t('admin.add')}
                    </Button>
                    <p className="text-sm text-destructive">
                        {add.errors.name}
                    </p>
                </form>
            )}

            <p className="text-sm text-muted-foreground">
                {t('search.results', { count: format.number(rows.total) })}
            </p>
            <Panel className="p-0 sm:p-0">
                <ul className="divide-y">
                    {rows.data.map((row) => (
                        <li key={row.id} className="grid gap-3 p-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="font-medium">
                                    {childUrl(row) ? (
                                        <Link
                                            className="underline"
                                            href={childUrl(row)!}
                                        >
                                            <bdi>{row.name}</bdi>
                                        </Link>
                                    ) : (
                                        <bdi>{row.name}</bdi>
                                    )}
                                </span>
                                <span className="flex flex-wrap items-center gap-2">
                                    <Chip>
                                        {t(
                                            row.is_active
                                                ? 'admin.active'
                                                : 'admin.inactive',
                                        )}
                                    </Chip>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => {
                                            setEditing(
                                                editing === row.id
                                                    ? null
                                                    : row.id,
                                            );
                                            names.setData('names', row.names);
                                        }}
                                    >
                                        {t('admin.translations')}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            router.patch(
                                                `/admin/reference/${kind}/${row.id}`,
                                                { is_active: !row.is_active },
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        {t(
                                            row.is_active
                                                ? 'admin.deactivate'
                                                : 'admin.activate',
                                        )}
                                    </Button>
                                </span>
                            </div>
                            {editing === row.id && (
                                <form
                                    className="grid gap-3 sm:grid-cols-3"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        names.patch(
                                            `/admin/reference/${kind}/${row.id}`,
                                            {
                                                preserveScroll: true,
                                                onSuccess: () =>
                                                    setEditing(null),
                                            },
                                        );
                                    }}
                                >
                                    {locales.map((locale) => (
                                        <Field
                                            key={locale}
                                            label={locale.toUpperCase()}
                                        >
                                            <Input
                                                dir="auto"
                                                value={
                                                    names.data.names[locale] ??
                                                    ''
                                                }
                                                onChange={(e) =>
                                                    names.setData('names', {
                                                        ...names.data.names,
                                                        [locale]:
                                                            e.target.value,
                                                    })
                                                }
                                            />
                                        </Field>
                                    ))}
                                    <Button className="sm:col-span-3">
                                        {t('admin.save')}
                                    </Button>
                                </form>
                            )}
                        </li>
                    ))}
                </ul>
            </Panel>
            <div className="flex gap-2">
                {rows.prev_page_url && (
                    <Button variant="outline" asChild>
                        <Link href={rows.prev_page_url}>
                            {t('publish.back')}
                        </Link>
                    </Button>
                )}
                {rows.next_page_url && (
                    <Button variant="outline" asChild>
                        <Link href={rows.next_page_url}>
                            {t('publish.next')}
                        </Link>
                    </Button>
                )}
            </div>

            {imports.length > 0 && (
                <Panel className="grid gap-2 text-sm">
                    <h2 className="font-semibold">
                        {t('admin.import_history')}
                    </h2>
                    {imports.map((item) => (
                        <p key={item.id}>
                            <bdi>
                                {format.date(item.created_at.slice(0, 10))} ·{' '}
                                {item.source} ({item.licence}) ·{' '}
                                {format.number(item.rows_total)} (+
                                {format.number(item.rows_created)})
                            </bdi>
                        </p>
                    ))}
                </Panel>
            )}
        </>
    );
}
