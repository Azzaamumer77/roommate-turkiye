import { Link, useForm, usePage } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Field, Select, Textarea } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';
import { track } from '@/lib/track';

const inquiryTypes = ['availability', 'viewing', 'price', 'other'];

export function ContactDialog({
    className,
    listingId,
    ownListing,
    isPublic,
}: {
    className?: string;
    listingId: number;
    ownListing: boolean;
    isPublic: boolean;
}) {
    const t = useT();
    const { auth } = usePage().props;
    const [sent, setSent] = useState(false);
    const form = useForm({
        type: 'availability',
        message: t('contact.default_message'),
        phone: '',
        phone_on_whatsapp: false,
    });
    const errors = form.errors as Record<string, string | undefined>;

    const note = (text: string, href?: string, label?: string) => (
        <div className="grid gap-3 text-sm">
            <p>{text}</p>
            {href && (
                <Button asChild>
                    <Link href={href}>{label}</Link>
                </Button>
            )}
        </div>
    );

    const body = () => {
        if (sent) {
            return (
                <div role="status" className="grid gap-3 text-sm">
                    <p className="rounded-md bg-secondary p-4">
                        {t('inquiry.sent_confirmation')}
                    </p>
                    <Button variant="outline" asChild>
                        <Link href="/my/inbox?box=sent">
                            {t('inquiry.my_sent')}
                        </Link>
                    </Button>
                </div>
            );
        }

        if (!auth.user) {
            return note(t('contact.login_required'), '/login', t('nav.login'));
        }

        if (!auth.user.email_verified_at) {
            return note(
                t('inquiry.verify_email'),
                '/email/verify',
                t('inquiry.verify_button'),
            );
        }

        if (ownListing) {
            return note(t('inquiry.own_listing'));
        }

        if (!isPublic) {
            return note(t('inquiry.unavailable'));
        }

        return (
            <form
                className="grid gap-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(`/listings/${listingId}/inquiries`, {
                        preserveScroll: true,
                        preserveState: true,
                        onSuccess: () => {
                            setSent(true);
                            form.reset();
                        },
                    });
                }}
            >
                <Field label={t('inquiry.type')}>
                    <Select
                        value={form.data.type}
                        onChange={(e) => form.setData('type', e.target.value)}
                    >
                        {inquiryTypes.map((type) => (
                            <option key={type} value={type}>
                                {t(`inquiry.type_${type}`)}
                            </option>
                        ))}
                    </Select>
                </Field>
                <Field label={t('contact.message')}>
                    <Textarea
                        required
                        dir="auto"
                        minLength={10}
                        maxLength={2000}
                        value={form.data.message}
                        onChange={(e) =>
                            form.setData('message', e.target.value)
                        }
                    />
                    <InputError message={errors.message} />
                </Field>
                <Field label={t('inquiry.phone')}>
                    <Input
                        type="tel"
                        dir="ltr"
                        autoComplete="tel"
                        maxLength={20}
                        value={form.data.phone}
                        onChange={(e) => form.setData('phone', e.target.value)}
                    />
                    <InputError message={errors.phone} />
                </Field>
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={form.data.phone_on_whatsapp}
                        onChange={(e) =>
                            form.setData('phone_on_whatsapp', e.target.checked)
                        }
                    />
                    {t('inquiry.whatsapp')}
                </label>
                <p className="text-xs text-muted-foreground">
                    {t('inquiry.share_note')} {t('contact.safety')}
                </p>
                <InputError message={errors.contact} />
                <Button type="submit" disabled={form.processing}>
                    {t('contact.send')}
                </Button>
            </form>
        );
    };

    return (
        <Dialog onOpenChange={() => setSent(false)}>
            <DialogTrigger asChild>
                <Button
                    size="lg"
                    className={className}
                    onClick={() => track('contact_clicked', listingId)}
                >
                    <MessageCircle aria-hidden />
                    {t('contact.button')}
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90svh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{t('contact.title')}</DialogTitle>
                    <DialogDescription>
                        {t('contact.description')}
                    </DialogDescription>
                </DialogHeader>
                {body()}
            </DialogContent>
        </Dialog>
    );
}
