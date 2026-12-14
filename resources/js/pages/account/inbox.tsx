import { Head, Link } from '@inertiajs/react';
import { Chip, Container, EmptyState, Panel } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Row = {
    id: number;
    name: string | null;
    listing: string;
    preview: string;
    date: string;
    status: string;
    unread: boolean;
};

type Props = {
    box: 'received' | 'sent';
    inquiries: Row[];
    pages: { previous: string | null; next: string | null };
};

export default function Inbox({ box, inquiries, pages }: Props) {
    const t = useT();
    const format = useFormat();

    return (
        <>
            <Head title={t('inquiry.inbox')} />
            <Container className="grid max-w-3xl gap-4 py-8">
                <h1 className="text-2xl font-bold">{t('inquiry.inbox')}</h1>
                <nav className="flex gap-2">
                    {(['received', 'sent'] as const).map((key) => (
                        <Button
                            key={key}
                            variant={box === key ? 'default' : 'outline'}
                            asChild
                        >
                            <Link
                                href={`/my/inbox?box=${key}`}
                                aria-current={box === key ? 'page' : undefined}
                            >
                                {t(`inquiry.${key}`)}
                            </Link>
                        </Button>
                    ))}
                </nav>
                {inquiries.length ? (
                    <Panel className="p-0 sm:p-0">
                        <ul className="divide-y">
                            {inquiries.map((row) => (
                                <li key={row.id}>
                                    <Link
                                        href={`/my/inquiries/${row.id}`}
                                        className="grid gap-1 p-4 hover:bg-accent"
                                    >
                                        <span className="flex flex-wrap items-center justify-between gap-2">
                                            <span
                                                className={cn(
                                                    'flex min-w-0 items-center gap-2',
                                                    row.unread && 'font-bold',
                                                )}
                                            >
                                                {row.unread && (
                                                    <span className="size-2.5 shrink-0 rounded-full bg-highlight">
                                                        <span className="sr-only">
                                                            {t('notify.unread')}
                                                        </span>
                                                    </span>
                                                )}
                                                <bdi>
                                                    {row.name ?? row.listing}
                                                </bdi>
                                            </span>
                                            <Chip>
                                                {t(`status.${row.status}`)}
                                            </Chip>
                                        </span>
                                        {row.name !== null && (
                                            <bdi className="text-sm font-medium">
                                                {row.listing}
                                            </bdi>
                                        )}
                                        <span
                                            dir="auto"
                                            className="line-clamp-2 text-sm break-words text-muted-foreground"
                                        >
                                            {row.preview}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {format.date(row.date)}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                ) : (
                    <EmptyState title={t('inquiry.empty')} />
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
