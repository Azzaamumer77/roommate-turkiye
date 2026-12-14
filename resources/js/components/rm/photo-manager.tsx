import { router, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Star, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Chip, Panel } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import type { Picture } from '@/types/listing';

export type Photo = Picture & { id: number; uuid: string };

type Pending = {
    key: number;
    file: File;
    preview: string;
    percent: number | null;
    error: string | null;
};

const keep = { preserveScroll: true, preserveState: true } as const;
const accepted = ['image/jpeg', 'image/png', 'image/webp'];

export function PhotoManager({
    propertyId,
    photos,
    limits,
}: {
    propertyId: number;
    photos: Photo[];
    limits: { count: number; kilobytes: number };
}) {
    const t = useT();
    const { errors } = usePage().props;
    const [queue, setQueue] = useState<Pending[]>([]);
    const [busy, setBusy] = useState(false);
    const nextKey = useRef(0);
    const previews = useRef<string[]>([]);
    const megabytes = Math.floor(limits.kilobytes / 1024);
    const waiting = queue.filter((item) => !item.error);

    // Previews hold memory until released.
    useEffect(
        () => () => previews.current.forEach((url) => URL.revokeObjectURL(url)),
        [],
    );

    const patch = (key: number, change: Partial<Pending>) =>
        setQueue((items) =>
            items.map((item) =>
                item.key === key ? { ...item, ...change } : item,
            ),
        );

    const choose = (files: FileList | null) => {
        const added = Array.from(files ?? []).map((file) => {
            const preview = URL.createObjectURL(file);
            previews.current.push(preview);
            // Early feedback only; the server checks everything again.
            const error = !accepted.includes(file.type)
                ? t('media.type')
                : file.size > limits.kilobytes * 1024
                  ? t('media.too_large')
                  : null;

            return {
                key: nextKey.current++,
                file,
                preview,
                percent: null,
                error,
            };
        });
        setQueue((items) => [...items, ...added]);
    };

    const send = (item: Pending) =>
        new Promise<void>((done) => {
            let answered = false;
            const fail = (message: string) => {
                answered = true;
                patch(item.key, { error: message, percent: null });
            };

            router.post(
                `/my/properties/${propertyId}/photos`,
                { photo: item.file },
                {
                    ...keep,
                    forceFormData: true,
                    onProgress: (event) =>
                        patch(item.key, {
                            percent: Math.round(event?.percentage ?? 0),
                        }),
                    onSuccess: () => {
                        answered = true;
                        setQueue((items) =>
                            items.filter((x) => x.key !== item.key),
                        );
                    },
                    onError: (bag) => fail(bag.photo ?? t('media.failed')),
                    // A refusal from the server itself, such as a rate limit.
                    onHttpException: () => {
                        fail(t('media.failed'));

                        return false;
                    },
                    onNetworkError: () => {
                        fail(t('media.failed'));

                        return false;
                    },
                    onFinish: () => {
                        if (!answered) {
                            fail(t('media.failed'));
                        }

                        done();
                    },
                },
            );
        });

    const upload = async () => {
        setBusy(true);

        // One at a time, so each has its own progress and error.
        for (const item of waiting) {
            await send(item);
        }

        setBusy(false);
    };

    const reorder = (from: number, to: number) => {
        const ids = photos.map((photo) => photo.id);
        ids.splice(to, 0, ...ids.splice(from, 1));
        router.patch(
            `/my/properties/${propertyId}/photos/order`,
            { ids },
            keep,
        );
    };

    return (
        <Panel className="grid gap-4">
            <div>
                <h2 className="text-lg font-semibold">{t('media.title')}</h2>
                <p className="text-sm text-muted-foreground">
                    {t('media.help', { count: limits.count, size: megabytes })}
                </p>
            </div>

            {photos.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('media.none')}
                </p>
            ) : (
                <ol className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    {photos.map((photo, i) => (
                        <li key={photo.id} className="grid content-start gap-1">
                            <a
                                href={photo.large}
                                target="_blank"
                                rel="noreferrer"
                                aria-label={t('media.view_full')}
                            >
                                <img
                                    src={photo.card}
                                    alt=""
                                    className="aspect-3/2 w-full rounded-lg border object-cover"
                                />
                            </a>
                            <div className="flex flex-wrap items-center gap-1">
                                {i === 0 ? (
                                    <Chip>{t('media.cover')}</Chip>
                                ) : (
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="ghost"
                                        aria-label={t('media.make_cover')}
                                        title={t('media.make_cover')}
                                        onClick={() => reorder(i, 0)}
                                    >
                                        <Star aria-hidden />
                                    </Button>
                                )}
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="ghost"
                                    disabled={i === 0}
                                    aria-label={t('media.earlier')}
                                    title={t('media.earlier')}
                                    onClick={() => reorder(i, i - 1)}
                                >
                                    <ArrowUp aria-hidden />
                                </Button>
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="ghost"
                                    disabled={i === photos.length - 1}
                                    aria-label={t('media.later')}
                                    title={t('media.later')}
                                    onClick={() => reorder(i, i + 1)}
                                >
                                    <ArrowDown aria-hidden />
                                </Button>
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="ghost"
                                    aria-label={t('common.delete')}
                                    title={t('common.delete')}
                                    onClick={() => {
                                        if (
                                            window.confirm(
                                                t('media.delete_confirm'),
                                            )
                                        ) {
                                            router.delete(
                                                `/my/photos/${photo.uuid}`,
                                                keep,
                                            );
                                        }
                                    }}
                                >
                                    <Trash2 aria-hidden />
                                </Button>
                            </div>
                        </li>
                    ))}
                </ol>
            )}

            {queue.length > 0 && (
                <ul className="grid gap-2">
                    {queue.map((item) => (
                        <li
                            key={item.key}
                            className="flex items-center gap-3 rounded-lg border p-2 text-sm"
                        >
                            <img
                                src={item.preview}
                                alt=""
                                className="size-14 shrink-0 rounded-md object-cover"
                            />
                            <span className="grid min-w-0 flex-1 gap-1">
                                <bdi className="truncate">{item.file.name}</bdi>
                                {item.percent !== null && (
                                    <progress
                                        className="w-full accent-primary"
                                        max={100}
                                        value={item.percent}
                                        aria-label={t('media.uploading')}
                                    />
                                )}
                                {item.error && (
                                    <span
                                        role="alert"
                                        className="text-destructive"
                                    >
                                        {item.error}
                                    </span>
                                )}
                            </span>
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                disabled={busy}
                                onClick={() =>
                                    setQueue((items) =>
                                        items.filter((x) => x.key !== item.key),
                                    )
                                }
                            >
                                {t('common.delete')}
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
            {errors.ids && (
                <p role="alert" className="text-sm text-destructive">
                    {errors.ids}
                </p>
            )}

            <div className="flex flex-wrap items-center gap-3">
                <Button asChild variant="outline">
                    <label className="cursor-pointer">
                        {t('media.add')}
                        <input
                            type="file"
                            multiple
                            accept=".jpg,.jpeg,.png,.webp"
                            className="sr-only"
                            disabled={busy}
                            onChange={(e) => {
                                choose(e.target.files);
                                e.target.value = '';
                            }}
                        />
                    </label>
                </Button>
                {waiting.length > 0 && (
                    <Button type="button" disabled={busy} onClick={upload}>
                        {busy
                            ? t('media.uploading')
                            : t('media.upload', { count: waiting.length })}
                    </Button>
                )}
            </div>
        </Panel>
    );
}
