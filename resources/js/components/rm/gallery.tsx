import { ChevronLeft, ChevronRight, ImageOff } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Picture } from '@/types/listing';

export function NoPhotos() {
    const t = useT();

    return (
        <div className="grid size-full place-content-center justify-items-center gap-2 text-sm text-muted-foreground">
            <ImageOff className="size-8" aria-hidden />
            {t('media.none')}
        </div>
    );
}

/** Small square used in management lists. */
export function Thumb({ src }: { src: string | null | undefined }) {
    return src ? (
        <img
            src={src}
            alt=""
            loading="lazy"
            className="size-14 shrink-0 rounded-md object-cover"
        />
    ) : (
        <span className="grid size-14 shrink-0 place-items-center rounded-md bg-muted text-muted-foreground">
            <ImageOff className="size-5" aria-hidden />
        </span>
    );
}

export function Gallery({ images, alt }: { images: Picture[]; alt: string }) {
    const t = useT();
    const [index, setIndex] = useState(0);
    const [full, setFull] = useState(false);
    const current = images[Math.min(index, images.length - 1)];

    if (!current) {
        return (
            <div className="aspect-3/2 overflow-hidden rounded-xl border bg-muted">
                <NoPhotos />
            </div>
        );
    }

    const step = (by: number) =>
        setIndex((index + by + images.length) % images.length);
    const arrows = images.length > 1 && (
        <div className="flex items-center justify-center gap-4">
            <Button
                type="button"
                variant="outline"
                size="icon"
                aria-label={t('media.previous')}
                onClick={() => step(-1)}
            >
                <ChevronLeft className="rtl:rotate-180" aria-hidden />
            </Button>
            <span className="text-sm" dir="ltr">
                {index + 1} / {images.length}
            </span>
            <Button
                type="button"
                variant="outline"
                size="icon"
                aria-label={t('media.next')}
                onClick={() => step(1)}
            >
                <ChevronRight className="rtl:rotate-180" aria-hidden />
            </Button>
        </div>
    );

    return (
        <div className="grid min-w-0 gap-2">
            <button
                type="button"
                className="aspect-3/2 cursor-zoom-in overflow-hidden rounded-xl border bg-muted"
                aria-label={t('media.view_full')}
                onClick={() => setFull(true)}
            >
                <img
                    src={current.large}
                    alt={alt}
                    className="size-full object-cover"
                />
            </button>
            {images.length > 1 && (
                <div className="flex gap-2 overflow-x-auto pb-1">
                    {images.map((picture, i) => (
                        <button
                            key={picture.thumb + i}
                            type="button"
                            aria-label={`${i + 1} / ${images.length}`}
                            aria-current={i === index}
                            onClick={() => setIndex(i)}
                            className={cn(
                                'aspect-3/2 w-28 shrink-0 overflow-hidden rounded-lg border-2',
                                i === index
                                    ? 'border-primary'
                                    : 'border-transparent',
                            )}
                        >
                            <img
                                src={picture.thumb}
                                alt=""
                                loading="lazy"
                                className="size-full object-cover"
                            />
                        </button>
                    ))}
                </div>
            )}
            <Dialog open={full} onOpenChange={setFull}>
                <DialogContent className="max-h-[95dvh] gap-3 sm:max-w-5xl">
                    <DialogTitle className="pe-8 text-base">{alt}</DialogTitle>
                    <DialogDescription className="sr-only">
                        {t('media.view_full')}
                    </DialogDescription>
                    <img
                        src={current.large}
                        alt={alt}
                        className="max-h-[75dvh] w-full object-contain"
                    />
                    {arrows}
                </DialogContent>
            </Dialog>
        </div>
    );
}
