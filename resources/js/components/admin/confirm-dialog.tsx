import { useState } from 'react';
import { Field, Textarea } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useT } from '@/lib/i18n';

export type Pending = {
    title: string;
    subject: string;
    reason?: boolean;
    destructive?: boolean;
    run: (reason: string) => void;
};

/**
 * Asks before an action is sent. When a reason is required it cannot be
 * confirmed without one; the server checks it again.
 */
export function ConfirmDialog({
    pending,
    onClose,
}: {
    pending: Pending | null;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={pending !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            {pending && (
                // The built-in close button has an English label; Cancel does its job.
                <DialogContent className="[&>button:last-child]:hidden">
                    <Body pending={pending} onClose={onClose} />
                </DialogContent>
            )}
        </Dialog>
    );
}

/** Mounted with the dialog, so the reason starts empty each time. */
function Body({ pending, onClose }: { pending: Pending; onClose: () => void }) {
    const t = useT();
    const [reason, setReason] = useState('');
    const missing = Boolean(pending.reason) && !reason.trim();

    return (
        <form
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();

                if (!missing) {
                    pending.run(reason.trim());
                    onClose();
                }
            }}
        >
            <DialogHeader>
                <DialogTitle>{pending.title}</DialogTitle>
                <DialogDescription>
                    <bdi>{pending.subject}</bdi>
                </DialogDescription>
            </DialogHeader>
            {pending.reason && (
                <Field label={t('admin.reason')}>
                    <Textarea
                        required
                        maxLength={500}
                        value={reason}
                        onChange={(event) => setReason(event.target.value)}
                    />
                </Field>
            )}
            <DialogFooter>
                <Button type="button" variant="outline" onClick={onClose}>
                    {t('Cancel')}
                </Button>
                <Button
                    type="submit"
                    variant={pending.destructive ? 'destructive' : 'default'}
                    disabled={missing}
                    data-test="confirm-action"
                >
                    {pending.title}
                </Button>
            </DialogFooter>
        </form>
    );
}
