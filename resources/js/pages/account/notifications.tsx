import { Head, Link, router } from '@inertiajs/react';
import { Container, EmptyState, Panel } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Row = {
    id: string;
    kind: string;
    params: Record<string, string>;
    date: string;
    unread: boolean;
};

type Props = {
    notifications: Row[];
    pages: { previous: string | null; next: string | null };
};

export default function Notifications({ notifications, pages }: Props) {
    const t = useT();
    const format = useFormat();

    return (
        <>
            <Head title={t('notify.title')} />
            <Container className="grid max-w-3xl gap-4 py-8">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h1 className="text-2xl font-bold">{t('notify.title')}</h1>
                    {notifications.some((n) => n.unread) && (
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.post('/notifications/read-all')
                            }
                        >
                            {t('notify.read_all')}
                        </Button>
                    )}
                </div>
                {notifications.length ? (
                    <Panel className="p-0 sm:p-0">
                        <ul className="divide-y">
                            {notifications.map((row) => (
                                <li key={row.id}>
                                    <button
                                        type="button"
                                        className="grid w-full gap-1 p-4 text-start hover:bg-accent"
                                        onClick={() =>
                                            router.post(
                                                `/notifications/${row.id}/open`,
                                            )
                                        }
                                    >
                                        <span
                                            className={cn(
                                                'flex items-start gap-2 text-sm',
                                                row.unread && 'font-bold',
                                            )}
                                        >
                                            {row.unread && (
                                                <span className="mt-1.5 size-2.5 shrink-0 rounded-full bg-highlight">
                                                    <span className="sr-only">
                                                        {t('notify.unread')}
                                                    </span>
                                                </span>
                                            )}
                                            <span className="break-words">
                                                {t(
                                                    `notify.${row.kind}`,
                                                    row.params,
                                                )}
                                            </span>
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {format.date(row.date)}
                                        </span>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                ) : (
                    <EmptyState title={t('notify.empty')} />
                )}
                <div className="flex gap-2">
                    {pages.previous && (
                        <Button variant="outline" asChild>
                            <Link href={pages.previous}>
                                {t('publish.back')}
                            </Link>
                        </Button>
                    )}
                    {pages.next && (
                        <Button variant="outline" asChild>
                            <Link href={pages.next}>{t('publish.next')}</Link>
                        </Button>
                    )}
                </div>
            </Container>
        </>
    );
}
