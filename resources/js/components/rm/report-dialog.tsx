import { useForm } from '@inertiajs/react';
import { Flag } from 'lucide-react';
import { useState } from 'react';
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
import { useT } from '@/lib/i18n';

const reasons = [
    'fraud',
    'wrong_information',
    'discrimination',
    'unavailable',
    'other',
];

export function ReportDialog({ listingId }: { listingId: number }) {
    const t = useT();
    const [sent, setSent] = useState(false);
    const form = useForm({ reason: 'fraud', details: '' });

    return (
        <Dialog onOpenChange={() => setSent(false)}>
            <DialogTrigger asChild>
                <Button variant="ghost" size="sm">
                    <Flag aria-hidden />
                    {t('report.button')}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t('report.button')}</DialogTitle>
                    <DialogDescription>
                        {t('report.description')}
                    </DialogDescription>
                </DialogHeader>
                {sent ? (
                    <p
                        role="status"
                        className="rounded-md bg-secondary p-4 text-sm"
                    >
                        {t('report.thanks')}
                    </p>
                ) : (
                    <form
                        className="grid gap-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.post(`/listings/${listingId}/report`, {
                                preserveScroll: true,
                                onSuccess: () => {
                                    form.reset();
                                    setSent(true);
                                },
                            });
                        }}
                    >
                        <Field label={t('report.reason')}>
                            <Select
                                value={form.data.reason}
                                onChange={(e) =>
                                    form.setData('reason', e.target.value)
                                }
                            >
                                {reasons.map((reason) => (
                                    <option key={reason} value={reason}>
                                        {t(`report.${reason}`)}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field label={t('report.details')}>
                            <Textarea
                                maxLength={1000}
                                value={form.data.details}
                                onChange={(e) =>
                                    form.setData('details', e.target.value)
                                }
                            />
                        </Field>
                        <Button disabled={form.processing}>
                            {t('contact.send')}
                        </Button>
                    </form>
                )}
            </DialogContent>
        </Dialog>
    );
}
