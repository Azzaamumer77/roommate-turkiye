import { Head, Link, router, useForm } from '@inertiajs/react';
import { Search, SearchX, UserCog, UserPlus } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog, type Pending } from '@/components/admin/confirm-dialog';
import {
    Card,
    CardTitle,
    NoData,
    PageHeader,
    Pager,
    StatusBadge,
} from '@/components/admin/ui';
import { Chip, Field, Select } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';

type Row = {
    id: number;
    name: string;
    email: string;
    verified: boolean;
    publisher_type: string | null;
    roles: string[];
    created_at: string | null;
};

type Props = {
    q: string;
    assignable: string[];
    self: number;
    users: {
        data: Row[];
        prev_page_url: string | null;
        next_page_url: string | null;
        total: number;
    };
};

const columns = ['name', 'email', 'verified', 'publisher', 'roles', 'joined'];

export default function Users({ users, q, assignable, self }: Props) {
    const t = useT();
    const format = useFormat();
    const invite = useForm({ name: '', email: '', role: '' });
    const [pending, setPending] = useState<Pending | null>(null);

    const search = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/admin/users',
            Object.fromEntries(new FormData(event.currentTarget)) as Record<
                string,
                string
            >,
        );
    };

    const changeRole = (user: Row, role: string) =>
        setPending({
            title: t('admin.role_confirm'),
            subject: `${user.name} → ${role ? t(`role.${role}`) : '—'}`,
            run: () =>
                router.post(
                    `/admin/users/${user.id}/role`,
                    { role },
                    { preserveScroll: true },
                ),
        });

    return (
        <>
            <Head title={t('admin.users')} />
            <PageHeader
                icon={UserCog}
                title={t('admin.users')}
                description={t('admin.users_intro')}
            >
                <p className="text-sm font-semibold text-muted-foreground">
                    {t('search.results', {
                        count: format.number(users.total),
                    })}
                </p>
            </PageHeader>
            {assignable.length > 0 && (
                <Card className="grid gap-3">
                    <CardTitle icon={UserPlus}>
                        {t('admin.invite_title')}
                    </CardTitle>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            invite.post('/admin/users/invite', {
                                preserveScroll: true,
                                onSuccess: () => invite.reset(),
                            });
                        }}
                        className="grid items-end gap-3 md:grid-cols-[1fr_1fr_12rem_auto]"
                    >
                        <Field label={t('admin.col_name')}>
                            <Input
                                required
                                value={invite.data.name}
                                onChange={(e) =>
                                    invite.setData('name', e.target.value)
                                }
                            />
                        </Field>
                        <Field label={t('admin.col_email')}>
                            <Input
                                type="email"
                                required
                                dir="ltr"
                                value={invite.data.email}
                                onChange={(e) =>
                                    invite.setData('email', e.target.value)
                                }
                            />
                        </Field>
                        <Field label={t('admin.col_roles')}>
                            <Select
                                required
                                value={invite.data.role}
                                onChange={(e) =>
                                    invite.setData('role', e.target.value)
                                }
                            >
                                <option value="" disabled>
                                    —
                                </option>
                                {assignable.map((role) => (
                                    <option key={role} value={role}>
                                        {t(`role.${role}`)}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Button
                            type="submit"
                            className="h-10"
                            disabled={invite.processing}
                        >
                            {t('admin.invite')}
                        </Button>
                    </form>
                    {Object.values(invite.errors).map((error) => (
                        <p key={error} className="text-sm text-destructive">
                            {error}
                        </p>
                    ))}
                    <p className="text-xs text-muted-foreground">
                        {t('admin.invite_note')}
                    </p>
                </Card>
            )}
            <Card className="admin-table-wrap overflow-hidden p-0 sm:p-0">
                <form onSubmit={search} className="flex gap-2 border-b p-3">
                    <Input
                        name="q"
                        type="search"
                        defaultValue={q}
                        key={q}
                        className="max-w-sm"
                        aria-label={t('nav.search')}
                        placeholder={t('nav.search')}
                    />
                    <Button type="submit" variant="outline">
                        <Search aria-hidden />
                        {t('nav.search')}
                    </Button>
                </form>
                {users.data.length ? (
                    <table className="admin-table">
                        <thead>
                            <tr>
                                {columns.map((key) => (
                                    <th key={key}>{t(`admin.col_${key}`)}</th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {users.data.map((user) => (
                                <tr key={user.id}>
                                    <td>
                                        <span className="flex items-center gap-3 font-semibold">
                                            <span
                                                data-tone="primary"
                                                className="admin-tone grid size-8 shrink-0 place-items-center rounded-full text-xs font-bold uppercase"
                                                aria-hidden
                                            >
                                                {user.name.trim().charAt(0)}
                                            </span>
                                            <bdi>{user.name}</bdi>
                                        </span>
                                    </td>
                                    <td data-label={t('admin.col_email')}>
                                        <bdi>{user.email}</bdi>
                                    </td>
                                    <td data-label={t('admin.col_verified')}>
                                        <StatusBadge
                                            status={
                                                user.verified
                                                    ? 'admin.active'
                                                    : 'common.no'
                                            }
                                            label={t(
                                                user.verified
                                                    ? 'common.yes'
                                                    : 'common.no',
                                            )}
                                        />
                                    </td>
                                    <td data-label={t('admin.col_publisher')}>
                                        {user.publisher_type
                                            ? t(
                                                  `publisher.${user.publisher_type}`,
                                              )
                                            : '—'}
                                    </td>
                                    <td data-label={t('admin.col_roles')}>
                                        {user.id !== self &&
                                        assignable.length > 0 &&
                                        user.roles.every((r) =>
                                            assignable.includes(r),
                                        ) ? (
                                            <Select
                                                aria-label={`${t('admin.col_roles')}: ${user.name}`}
                                                className="w-44"
                                                value={user.roles[0] ?? ''}
                                                onChange={(e) =>
                                                    changeRole(
                                                        user,
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                <option value="">—</option>
                                                {assignable.map((role) => (
                                                    <option
                                                        key={role}
                                                        value={role}
                                                    >
                                                        {t(`role.${role}`)}
                                                    </option>
                                                ))}
                                            </Select>
                                        ) : (
                                            user.roles.map((role) => (
                                                <Chip key={role}>
                                                    {t(`role.${role}`)}
                                                </Chip>
                                            ))
                                        )}
                                    </td>
                                    <td
                                        data-label={t('admin.col_joined')}
                                        className="md:whitespace-nowrap"
                                    >
                                        {user.created_at &&
                                            format.date(user.created_at)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                ) : (
                    <NoData icon={SearchX} title={t('search.empty')}>
                        {q !== '' && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href="/admin/users">
                                    {t('admin.clear_filters')}
                                </Link>
                            </Button>
                        )}
                    </NoData>
                )}
            </Card>
            <Pager previous={users.prev_page_url} next={users.next_page_url} />
            <ConfirmDialog pending={pending} onClose={() => setPending(null)} />
        </>
    );
}
