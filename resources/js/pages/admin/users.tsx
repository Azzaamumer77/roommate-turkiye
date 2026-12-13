import { Head, Link } from '@inertiajs/react';
import { Chip, Panel } from '@/components/rm/ui';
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
    users: {
        data: Row[];
        prev_page_url: string | null;
        next_page_url: string | null;
        total: number;
    };
};

const columns = ['name', 'email', 'verified', 'publisher', 'roles', 'joined'];

export default function Users({ users }: Props) {
    const t = useT();
    const format = useFormat();

    return (
        <>
            <Head title={t('admin.users')} />
            <h1 className="text-2xl font-bold">{t('admin.users')}</h1>
            <p className="text-sm text-muted-foreground">
                {t('admin.live_data')} · {format.number(users.total)}
            </p>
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
                                    {user.roles.map((role) => (
                                        <Chip key={role}>
                                            {t(`role.${role}`)}
                                        </Chip>
                                    ))}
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
