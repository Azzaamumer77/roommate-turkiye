import { Head, Link, router, useForm } from '@inertiajs/react';
import { Earth, GraduationCap, MapPinned, Search, Upload } from 'lucide-react';
import { useState } from 'react';
import {
    Card,
    CardTitle,
    NoData,
    PageHeader,
    Pager,
    StatusBadge,
} from '@/components/admin/ui';
import { Field, Select } from '@/components/rm/ui';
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

    const icon =
        kind === 'universities'
            ? GraduationCap
            : kind === 'nationalities'
              ? Earth
              : MapPinned;

    return (
        <>
            <Head title={t(`reference.${kind}`)} />
            <PageHeader
                icon={icon}
                title={
                    <>
                        {t(`reference.${kind}`)}
                        {parent && <span> · {parent.name}</span>}
                    </>
                }
                description={t('admin.reference_intro')}
            >
                <p className="text-sm font-semibold text-muted-foreground">
                    {t('search.results', { count: format.number(rows.total) })}
                </p>
            </PageHeader>

            <nav className="admin-card flex flex-wrap gap-1 p-1.5">
                {kinds.map((key) => (
                    <Button
                        key={key}
                        size="sm"
                        variant={key === kind ? 'default' : 'ghost'}
                        asChild
                    >
                        <Link
                            aria-current={key === kind ? 'page' : undefined}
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
                    className="w-fit text-sm font-medium text-primary hover:underline"
                    href={
                        parent.up
                            ? `/admin/locations?province=${parent.up}`
                            : '/admin/locations'
                    }
                >
                    {t('publish.back')}
                </Link>
            )}

            <Card className="flex flex-wrap items-end justify-between gap-4">
                <form
                    key={kind}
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
                        <Input
                            name="q"
                            type="search"
                            defaultValue={filters.q}
                        />
                    </Field>
                    <Field label={t('admin.col_status')}>
                        <Select
                            name="status"
                            defaultValue={filters.status ?? ''}
                        >
                            <option value="">{t('filter.any')}</option>
                            <option value="active">{t('admin.active')}</option>
                            <option value="inactive">
                                {t('admin.inactive')}
                            </option>
                        </Select>
                    </Field>
                    <Button type="submit" className="h-10">
                        <Search aria-hidden />
                        {t('nav.search')}
                    </Button>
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
                        <Button
                            variant="outline"
                            className="h-10"
                            disabled={add.processing}
                        >
                            {t('admin.add')}
                        </Button>
                        {add.errors.name && (
                            <p className="text-sm text-destructive">
                                {add.errors.name}
                            </p>
                        )}
                    </form>
                )}
            </Card>

            <Card className="overflow-hidden p-0 sm:p-0">
                {rows.data.length === 0 && <NoData title={t('search.empty')} />}
                <ul className="divide-y">
                    {rows.data.map((row) => (
                        <li
                            key={row.id}
                            className="grid gap-3 px-4 py-2.5 hover:bg-muted"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="min-w-0 text-sm font-semibold">
                                    {childUrl(row) ? (
                                        <Link
                                            className="text-primary hover:underline"
                                            href={childUrl(row)!}
                                        >
                                            <bdi>{row.name}</bdi>
                                        </Link>
                                    ) : (
                                        <bdi>{row.name}</bdi>
                                    )}
                                </span>
                                <span className="flex flex-wrap items-center gap-2">
                                    <StatusBadge
                                        status={
                                            row.is_active
                                                ? 'admin.active'
                                                : 'admin.inactive'
                                        }
                                    />
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        aria-expanded={editing === row.id}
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
                                    className="grid gap-3 rounded-lg border bg-muted p-3 sm:grid-cols-3"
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
            </Card>
            <Pager previous={rows.prev_page_url} next={rows.next_page_url} />

            {imports.length > 0 && (
                <Card className="grid gap-2 text-sm">
                    <CardTitle icon={Upload}>
                        {t('admin.import_history')}
                    </CardTitle>
                    {imports.map((item) => (
                        <p key={item.id} className="text-muted-foreground">
                            <bdi>
                                {format.date(item.created_at.slice(0, 10))} ·{' '}
                                {item.source} ({item.licence}) ·{' '}
                                {format.number(item.rows_total)} (+
                                {format.number(item.rows_created)})
                            </bdi>
                        </p>
                    ))}
                </Card>
            )}
        </>
    );
}
