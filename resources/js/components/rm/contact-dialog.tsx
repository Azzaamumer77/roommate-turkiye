import { Link, usePage } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import { useState } from 'react';
import { Field, Textarea } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { useT } from '@/lib/i18n';
import { track } from '@/lib/track';

export function ContactDialog({
    className,
    listingId,
}: {
    className?: string;
    listingId: number;
}) {
    const t = useT();
    const { auth } = usePage().props;
    const [sent, setSent] = useState(false);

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
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t('contact.title')}</DialogTitle>
                    <DialogDescription>
                        {t('contact.description')}
                    </DialogDescription>
                </DialogHeader>
                {sent ? (
                    <p
                        role="status"
                        className="rounded-md bg-secondary p-4 text-sm"
                    >
                        {t('contact.preview_notice')}
                    </p>
                ) : auth.user ? (
                    <form
                        className="grid gap-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            setSent(true);
                        }}
                    >
                        <Field label={t('contact.message')}>
                            <Textarea
                                required
                                maxLength={1000}
                                defaultValue={t('contact.default_message')}
                            />
                        </Field>
                        <p className="text-xs text-muted-foreground">
                            {t('contact.safety')}
                        </p>
                        <Button type="submit">{t('contact.send')}</Button>
                    </form>
                ) : (
                    <div className="grid gap-3 text-sm">
                        <p>{t('contact.login_required')}</p>
                        <Button asChild>
                            <Link href="/login">{t('nav.login')}</Link>
                        </Button>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
