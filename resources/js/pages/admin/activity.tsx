import { Head } from '@inertiajs/react';
import { History } from 'lucide-react';
import { Card, NoData, PageHeader, Pager } from '@/components/admin/ui';
import { useT } from '@/lib/i18n';

type Props = {
    rows: {
        data: {
            id: number;
            actor: string | null;
            action: string;
            target: string | null;
            details: string | null;
            created_at: string;
        }[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
};

export default function Activity({ rows }: Props) {
    const t = useT();

    return (
        <>
            <Head title={t('admin.activity')} />
            <PageHeader
                icon={History}
                title={t('admin.activity')}
                description={t('admin.activity_note')}
            />
            <Card className="admin-table-wrap overflow-hidden p-0 sm:p-0">
                {rows.data.length ? (
                    <table className="admin-table">
                        <thead>
                            <tr>
                                <th>{t('admin.col_date')}</th>
                                <th>{t('admin.col_actor')}</th>
                                <th>{t('admin.col_action')}</th>
                                <th>{t('admin.col_details')}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.data.map((row) => (
                                <tr key={row.id}>
                                    <td
                                        data-label={t('admin.col_date')}
                                        className="tabular-nums md:whitespace-nowrap"
                                    >
                                        <bdi dir="ltr">{row.created_at}</bdi>
                                    </td>
                                    <td
                                        data-label={t('admin.col_actor')}
                                        className="font-semibold"
                                    >
                                        <bdi>{row.actor ?? '—'}</bdi>
                                    </td>
                                    <td data-label={t('admin.col_action')}>
                                        <code
                                            dir="ltr"
                                            className="rounded-md bg-muted px-1.5 py-0.5 text-xs"
                                        >
                                            {row.action}
                                            {row.target && ` #${row.target}`}
                                        </code>
                                    </td>
                                    <td
                                        data-label={t('admin.col_details')}
                                        className="break-all text-muted-foreground"
                                    >
                                        <bdi dir="ltr">{row.details}</bdi>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                ) : (
                    <NoData icon={History} title={t('search.empty')} />
                )}
            </Card>
            <Pager previous={rows.prev_page_url} next={rows.next_page_url} />
        </>
    );
}
