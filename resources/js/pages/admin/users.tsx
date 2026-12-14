import { Head, Link, router, useForm } from '@inertiajs/react';
import { Chip, Field, Panel, Select } from '@/components/rm/ui';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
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

    return (
        <>
            <Head title={t('admin.users')} />
            <h1 className="text-2xl font-bold">{t('admin.users')}</h1>
            <p className="text-sm text-muted-foreground">
                {t('admin.live_data')} · {format.number(users.total)}
            </p>
            {assignable.length > 0 && (
                <Panel className="grid gap-3">
                    <h2 className="font-semibold">{t('admin.invite_title')}</h2>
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
                        <Button type="submit" disabled={invite.processing}>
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
                </Panel>
            )}
            <form onSubmit={search} className="flex max-w-md gap-2">
                <Input
                    name="q"
                    defaultValue={q}
                    aria-label={t('nav.search')}
                    placeholder={t('nav.search')}
                />
                <Button type="submit" variant="outline">
                    {t('nav.search')}
                </Button>
            </form>
            <Panel className="overflow-x-auto p-0 sm:p-0">
                <table className="w-full min-w-160 text-sm">
                    <thead className="border-b text-muted-foreground">
                        <tr>
                            {columns.map((key) => (
                                <th
                                    key={key}
                                    className="p-3 text-start font-medium"
                                >
                                    {t(`admin.col_${key}`)}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {users.data.map((user) => (
                            <tr key={user.id}>
                                <td className="p-3 font-medium">
                                    <bdi>{user.name}</bdi>
                                </td>
                                <td className="p-3">
                                    <bdi>{user.email}</bdi>
                                </td>
                                <td className="p-3">
                                    {t(
                                        user.verified
                                            ? 'common.yes'
                                            : 'common.no',
                                    )}
                                </td>
                                <td className="p-3">
                                    {user.publisher_type
                                        ? t(`publisher.${user.publisher_type}`)
                                        : '—'}
                                </td>
                                <td className="p-3">
                                    {user.id !== self &&
                                    assignable.length > 0 &&
                                    user.roles.every((r) =>
                                        assignable.includes(r),
                                    ) ? (
                                        <Select
                                            aria-label={`${t('admin.col_roles')}: ${user.name}`}
                                            className="w-44"
                                            value={user.roles[0] ?? ''}
                                            onChange={(e) => {
                                                if (
                                                    window.confirm(
                                                        t('admin.role_confirm'),
                                                    )
                                                ) {
                                                    router.post(
                                                        `/admin/users/${user.id}/role`,
                                                        {
                                                            role: e.target
                                                                .value,
                                                        },
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    );
                                                }
                                            }}
                                        >
                                            <option value="">—</option>
                                            {assignable.map((role) => (
                                                <option key={role} value={role}>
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
                                <td className="p-3 whitespace-nowrap">
                                    {user.created_at &&
                                        format.date(user.created_at)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Panel>
            <div className="flex gap-2">
                {users.prev_page_url && (
                    <Button variant="outline" asChild>
                        <Link href={users.prev_page_url}>
                            {t('publish.back')}
                        </Link>
                    </Button>
                )}
                {users.next_page_url && (
                    <Button variant="outline" asChild>
                        <Link href={users.next_page_url}>
                            {t('publish.next')}
                        </Link>
                    </Button>
                )}
            </div>
        </>
    );
}
