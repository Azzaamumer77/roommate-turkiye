import { Head, Link } from '@inertiajs/react';
import { EmptyState, Panel } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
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
            <h1 className="text-2xl font-bold">{t('admin.activity')}</h1>
            <p className="text-sm text-muted-foreground">
                {t('admin.activity_note')}
            </p>
            {rows.data.length ? (
                <Panel className="overflow-x-auto p-0 sm:p-0">
                    <table className="w-full min-w-160 text-sm">
                        <tbody className="divide-y">
                            {rows.data.map((row) => (
                                <tr key={row.id}>
                                    <td
                                        className="p-3 whitespace-nowrap"
                                        dir="ltr"
                                    >
                                        {row.created_at}
                                    </td>
                                    <td className="p-3 font-medium">
                                        <bdi>{row.actor ?? '—'}</bdi>
                                    </td>
                                    <td className="p-3" dir="ltr">
                                        {row.action}
                                        {row.target && ` #${row.target}`}
                                    </td>
                                    <td
                                        className="p-3 text-muted-foreground"
                                        dir="ltr"
                                    >
                                        {row.details}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </Panel>
            ) : (
                <EmptyState title={t('search.empty')} />
            )}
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
        </>
    );
}
