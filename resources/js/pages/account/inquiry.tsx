import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import {
    Chip,
    Container,
    Field,
    Panel,
    Select,
    Textarea,
} from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { track } from '@/lib/track';

type Inquiry = {
    id: number;
    listing: { id: number; title: string; url: string | null };
    role: 'publisher' | 'seeker' | 'staff';
    name: string;
    type: string;
    message: string;
    phone: string | null;
    whatsapp: boolean;
    date: string;
    status: string;
    replies: { id: number; body: string; date: string }[];
    blocked_by_me: boolean;
    closed: boolean;
};

const reasons = ['spam', 'abuse', 'fraud', 'other'];

export default function InquiryPage({ inquiry }: { inquiry: Inquiry }) {
    const t = useT();
    const format = useFormat();
    const { errors: pageErrors } = usePage().props;
    const [reporting, setReporting] = useState(false);
    const [reported, setReported] = useState(false);
    const base = `/my/inquiries/${inquiry.id}`;
    const reply = useForm({ body: '' });
    const report = useForm({ reason: 'spam', details: '' });
    const publisher = inquiry.role === 'publisher';

    const setStatus = (status: string) =>
        router.post(`${base}/status`, { status }, { preserveScroll: true });

    const block = () => {
        if (inquiry.blocked_by_me) {
            router.delete(`${base}/block`, { preserveScroll: true });
        } else if (window.confirm(t('inquiry.block_confirm'))) {
            router.post(`${base}/block`, {}, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title={t('inquiry.details')} />
            <Container className="grid max-w-3xl gap-4 py-8">
                <Link
                    href={publisher ? '/my/inbox' : '/my/inbox?box=sent'}
                    className="text-sm text-primary underline"
                >
                    {t('inquiry.back')}
                </Link>
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h1 className="text-2xl font-bold">
                        <bdi>{inquiry.listing.title}</bdi>
                    </h1>
                    <Chip>{t(`status.${inquiry.status}`)}</Chip>
                </div>
                {inquiry.listing.url && (
                    <Link
                        href={inquiry.listing.url}
                        className="text-sm text-primary underline"
                    >
                        {t('admin.view')}
                    </Link>
                )}

                <Panel className="grid gap-3">
                    <p className="text-sm text-muted-foreground">
                        <bdi className="font-medium text-foreground">
                            {inquiry.name}
                        </bdi>{' '}
                        · {t(`inquiry.type_${inquiry.type}`)} ·{' '}
                        {format.date(inquiry.date)}
                    </p>
                    <p dir="auto" className="break-words whitespace-pre-line">
                        {inquiry.message}
                    </p>
                    {inquiry.phone && (
                        <div className="flex flex-wrap items-center gap-2 text-sm">
                            <span className="font-medium">
                                {t('inquiry.phone_shared')}
                            </span>
                            <a
                                dir="ltr"
                                className="underline"
                                onClick={() =>
                                    track('phone_clicked', inquiry.listing.id)
                                }
                                href={`tel:${inquiry.phone.replace(/[^+\d]/g, '')}`}
                            >
                                {inquiry.phone}
                            </a>
                            {inquiry.whatsapp && <Chip>WhatsApp</Chip>}
                        </div>
                    )}
                </Panel>

                {inquiry.replies.map((item) => (
                    <Panel
                        key={item.id}
                        className="ms-6 grid gap-2 bg-muted/50"
                    >
                        <p className="text-sm text-muted-foreground">
                            {t('inquiry.publisher_reply')} ·{' '}
                            {format.date(item.date)}
                        </p>
                        <p
                            dir="auto"
                            className="break-words whitespace-pre-line"
                        >
                            {item.body}
                        </p>
                    </Panel>
                ))}

                <InputError message={pageErrors.contact} />

                {publisher && !inquiry.closed && (
                    <form
                        className="grid gap-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            reply.post(`${base}/reply`, {
                                preserveScroll: true,
                                onSuccess: () => reply.reset(),
                            });
                        }}
                    >
                        <Field label={t('inquiry.reply')}>
                            <Textarea
                                required
                                dir="auto"
                                maxLength={2000}
                                value={reply.data.body}
                                onChange={(e) =>
                                    reply.setData('body', e.target.value)
                                }
                            />
                            <InputError message={reply.errors.body} />
                        </Field>
                        <Button
                            type="submit"
                            className="justify-self-start"
                            disabled={reply.processing}
                        >
                            {t('inquiry.send_reply')}
                        </Button>
                    </form>
                )}

                {publisher && (
                    <div className="flex flex-wrap gap-2">
                        {inquiry.closed ? (
                            <Button
                                variant="outline"
                                onClick={() => setStatus('read')}
                            >
                                {t('inquiry.reopen')}
                            </Button>
                        ) : (
                            <>
                                <Button
                                    variant="outline"
                                    onClick={() => setStatus('new')}
                                >
                                    {t('inquiry.mark_unread')}
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={() => setStatus('replied')}
                                >
                                    {t('inquiry.mark_replied')}
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={() => setStatus('closed')}
                                >
                                    {t('inquiry.close')}
                                </Button>
                            </>
                        )}
                    </div>
                )}

                {inquiry.role !== 'staff' && (
                    <div className="grid gap-3 border-t pt-4">
                        <div className="flex flex-wrap gap-2">
                            <Button variant="ghost" onClick={block}>
                                {t(
                                    inquiry.blocked_by_me
                                        ? 'inquiry.unblock'
                                        : 'inquiry.block',
                                )}
                            </Button>
                            <Button
                                variant="ghost"
                                onClick={() => setReporting(!reporting)}
                                aria-expanded={reporting}
                            >
                                {t('inquiry.report_user')}
                            </Button>
                        </div>
                        {reported && (
                            <p role="status" className="text-sm">
                                {t('report.thanks')}
                            </p>
                        )}
                        {reporting && (
                            <form
                                className="grid gap-3"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    report.post(`${base}/report`, {
                                        preserveScroll: true,
                                        onSuccess: () => {
                                            setReporting(false);
                                            setReported(true);
                                        },
                                    });
                                }}
                            >
                                <Field label={t('report.reason')}>
                                    <Select
                                        value={report.data.reason}
                                        onChange={(e) =>
                                            report.setData(
                                                'reason',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        {reasons.map((reason) => (
                                            <option key={reason} value={reason}>
                                                {t(`report.user_${reason}`)}
                                            </option>
                                        ))}
                                    </Select>
                                </Field>
                                <Field label={t('report.details')}>
                                    <Textarea
                                        maxLength={1000}
                                        dir="auto"
                                        value={report.data.details}
                                        onChange={(e) =>
                                            report.setData(
                                                'details',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <p className="text-xs text-muted-foreground">
                                    {t('inquiry.report_note')}
                                </p>
                                <Button
                                    type="submit"
                                    className="justify-self-start"
                                    disabled={report.processing}
                                >
                                    {t('contact.send')}
                                </Button>
                            </form>
                        )}
                    </div>
                )}
            </Container>
        </>
    );
}
