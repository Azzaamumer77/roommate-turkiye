import { Copy, Mail, QrCode, Share2 } from 'lucide-react';
import QRCode from 'qrcode';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    FacebookIcon,
    InstagramIcon,
    TelegramIcon,
    WhatsAppIcon,
    XIcon,
} from '@/components/rm/social-icons';
import { useT } from '@/lib/i18n';
import { track } from '@/lib/track';

// A button click is recorded as a click: it is not proof that anything was shared.
export function ShareDialog({
    title,
    listingId,
}: {
    title: string;
    listingId: number;
}) {
    const t = useT();
    const [url, setUrl] = useState('');
    const [qr, setQr] = useState('');

    const link = encodeURIComponent(url);
    const text = encodeURIComponent(title);
    const targets = [
        ['WhatsApp', `https://wa.me/?text=${text}%20${link}`, WhatsAppIcon],
        [
            'Telegram',
            `https://t.me/share/url?url=${link}&text=${text}`,
            TelegramIcon,
        ],
        [
            'Facebook',
            `https://www.facebook.com/sharer/sharer.php?u=${link}`,
            FacebookIcon,
        ],
        [
            'X',
            `https://twitter.com/intent/tweet?url=${link}&text=${text}`,
            XIcon,
        ],
    ] as const;

    const clicked = (channel: string) =>
        track('share_clicked', listingId, channel);

    const copy = async (message: string) => {
        try {
            await navigator.clipboard.writeText(url);
            track('link_copied', listingId);
            toast.success(message);
        } catch {
            toast.error(t('share.copy_failed'));
        }
    };

    return (
        <Dialog
            onOpenChange={(open) => {
                if (open) {
                    setUrl(window.location.href.split('?')[0]);
                    setQr('');
                }
            }}
        >
            <DialogTrigger asChild>
                <Button variant="outline">
                    <Share2 aria-hidden />
                    {t('share.button')}
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90dvh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{t('share.title')}</DialogTitle>
                    <DialogDescription>{title}</DialogDescription>
                </DialogHeader>
                <div className="grid grid-cols-2 gap-2">
                    {targets.map(([name, href, Icon]) => (
                        <Button key={name} variant="outline" asChild>
                            <a
                                href={href}
                                target="_blank"
                                rel="noopener noreferrer"
                                onClick={() => clicked(name.toLowerCase())}
                            >
                                <Icon />
                                {name}
                            </a>
                        </Button>
                    ))}
                    {/* Instagram has no web share link, so copy for pasting. */}
                    <Button
                        variant="outline"
                        onClick={() => {
                            clicked('instagram');
                            void copy(t('share.instagram_copied'));
                        }}
                    >
                        <InstagramIcon />
                        Instagram
                    </Button>
                    <Button variant="outline" asChild>
                        <a
                            href={`mailto:?subject=${text}&body=${link}`}
                            onClick={() => clicked('email')}
                        >
                            <Mail aria-hidden />
                            {t('share.email')}
                        </a>
                    </Button>
                    <Button onClick={() => void copy(t('share.copied'))}>
                        <Copy aria-hidden />
                        {t('share.copy')}
                    </Button>
                    <Button
                        variant="secondary"
                        onClick={() => {
                            clicked('qr');
                            void QRCode.toDataURL(url, {
                                width: 220,
                                margin: 1,
                            }).then(setQr);
                        }}
                    >
                        <QrCode aria-hidden />
                        {t('share.qr')}
                    </Button>
                    {typeof navigator !== 'undefined' &&
                        'share' in navigator && (
                            <Button
                                variant="secondary"
                                className="col-span-2"
                                onClick={() => {
                                    clicked('native');
                                    void navigator
                                        .share({ title, url })
                                        .catch(() => undefined);
                                }}
                            >
                                {t('share.device')}
                            </Button>
                        )}
                </div>
                {qr && (
                    <img
                        src={qr}
                        alt={t('share.qr')}
                        className="mx-auto rounded-md bg-white p-2"
                        width={220}
                        height={220}
                    />
                )}
            </DialogContent>
        </Dialog>
    );
}
