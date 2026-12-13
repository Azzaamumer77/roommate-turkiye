import { Head } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Container, Field, Panel, Select, Textarea } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Props = {
    categories: string[];
    publisherTypes: string[];
    universities: Record<string, string>;
    publisherType: string | null;
};

type Media = { name: string; url: string; video: boolean };

const steps = ['type', 'location', 'price', 'household', 'media', 'review'];

/** Interface preview: nothing on this page is sent to the server. */
export default function Publish({
    categories,
    publisherTypes,
    universities,
    publisherType,
}: Props) {
    const t = useT();
    const [step, setStep] = useState(0);
    const [media, setMedia] = useState<Media[]>([]);
    const [done, setDone] = useState(false);
    const last = step === steps.length - 1;

    const next = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (last) {
            setDone(true);
        } else {
            setStep(step + 1);
        }
    };

    const addFiles = (files: FileList | null) =>
        setMedia([
            ...media,
            ...Array.from(files ?? [], (file) => ({
                name: file.name,
                url: URL.createObjectURL(file),
                video: file.type.startsWith('video/'),
            })),
        ]);

    const move = (index: number, by: number) => {
        const list = [...media];
        const [item] = list.splice(index, 1);
        list.splice(index + by, 0, item);
        setMedia(list);
    };

    const remove = (item: Media) => {
        URL.revokeObjectURL(item.url);
        setMedia(media.filter((m) => m !== item));
    };

    const input = (
        label: string,
        props: React.ComponentProps<typeof Input> = {},
    ) => (
        <Field label={t(label)}>
            <Input {...props} />
        </Field>
    );

    const amount = { type: 'number', min: 0, inputMode: 'numeric' } as const;

    const pick = (label: string, options: [string, string][], value = '') => (
        <Field label={t(label)}>
            <Select required defaultValue={value}>
                <option value="" disabled>
                    {t('publish.choose')}
                </option>
                {options.map(([key, text]) => (
                    <option key={key} value={key}>
                        {text}
                    </option>
                ))}
            </Select>
        </Field>
    );

    const yesNo: [string, string][] = [
        ['yes', t('common.yes')],
        ['no', t('common.no')],
    ];

    // Every step stays mounted so its values survive moving back and forth.
    const panel = (index: number, children: React.ReactNode) => (
        <fieldset
            disabled={step !== index}
            className={cn(
                'grid min-w-0 gap-4 sm:grid-cols-2',
                step !== index && 'hidden',
            )}
        >
            {children}
        </fieldset>
    );

    const mediaButton = (
        label: string,
        icon: React.ReactNode,
        onClick: () => void,
        disabled = false,
    ) => (
        <Button
            type="button"
            size="icon"
            variant="ghost"
            disabled={disabled}
            onClick={onClick}
            aria-label={t(label)}
        >
            {icon}
        </Button>
    );

    return (
        <>
            <Head title={t('publish.title')} />
            <Container className="grid max-w-3xl gap-5 py-8">
                <h1 className="text-2xl font-bold">{t('publish.title')}</h1>
                <p className="rounded-md bg-highlight/15 p-3 text-sm">
                    {t('publish.preview_note')}
                </p>
                <ol className="flex flex-wrap gap-2 text-sm">
                    {steps.map((name, index) => (
                        <li
                            key={name}
                            aria-current={step === index ? 'step' : undefined}
                            className={cn(
                                'rounded-full border px-3 py-1',
                                step === index &&
                                    'border-primary bg-primary text-primary-foreground',
                            )}
                        >
                            {index + 1}. {t(`publish.step_${name}`)}
                        </li>
                    ))}
                </ol>
                {done ? (
                    <Panel role="status">{t('publish.done')}</Panel>
                ) : (
                    <Panel>
                        <form onSubmit={next} className="grid gap-6">
                            {panel(
                                0,
                                <>
                                    {pick(
                                        'listing.publisher',
                                        publisherTypes.map((p) => [
                                            p,
                                            t(`publisher.${p}`),
                                        ]),
                                        publisherType ?? '',
                                    )}
                                    {pick(
                                        'filter.category',
                                        categories.map((c) => [
                                            c,
                                            t(`category.${c}`),
                                        ]),
                                    )}
                                    {input('publish.listing_title', {
                                        required: true,
                                        maxLength: 120,
                                    })}
                                    <Field
                                        label={t('listing.about')}
                                        className="sm:col-span-2"
                                    >
                                        <Textarea required maxLength={5000} />
                                    </Field>
                                </>,
                            )}
                            {panel(
                                1,
                                <>
                                    {input('filter.province', {
                                        required: true,
                                    })}
                                    {input('filter.district', {
                                        required: true,
                                    })}
                                    {input('filter.neighborhood', {
                                        required: true,
                                    })}
                                    {input('publish.street')}
                                    <p className="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground sm:col-span-2">
                                        {t('map.preview_note')}
                                    </p>
                                </>,
                            )}
                            {panel(
                                2,
                                <>
                                    {input('listing.rent', {
                                        ...amount,
                                        required: true,
                                    })}
                                    {input('listing.deposit', amount)}
                                    {input('listing.commission', amount)}
                                    {pick('listing.bills', [
                                        ['yes', t('listing.included')],
                                        ['no', t('listing.excluded')],
                                    ])}
                                    {input('listing.available', {
                                        type: 'date',
                                        required: true,
                                    })}
                                    {input('publish.min_months', amount)}
                                    {pick('filter.furnished', yesNo)}
                                </>,
                            )}
                            {panel(
                                3,
                                <>
                                    {pick(
                                        'filter.gender',
                                        ['male', 'female', 'mixed'].map((g) => [
                                            g,
                                            t(`gender.${g}`),
                                        ]),
                                    )}
                                    {input('publish.resident_count', amount)}
                                    {input('publish.free_rooms', amount)}
                                    {input('publish.free_beds', amount)}
                                    <Field label={t('household.universities')}>
                                        <Select multiple className="h-32 py-2">
                                            {Object.entries(universities).map(
                                                ([key, name]) => (
                                                    <option
                                                        key={key}
                                                        value={key}
                                                    >
                                                        {name}
                                                    </option>
                                                ),
                                            )}
                                        </Select>
                                    </Field>
                                    {input('household.languages')}
                                    <p className="text-sm text-muted-foreground sm:col-span-2">
                                        {t('publish.privacy_note')}
                                    </p>
                                </>,
                            )}
                            {panel(
                                4,
                                <>
                                    <Field
                                        label={t('publish.media')}
                                        className="sm:col-span-2"
                                    >
                                        <input
                                            type="file"
                                            multiple
                                            accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime"
                                            onChange={(event) => {
                                                addFiles(event.target.files);
                                                event.target.value = '';
                                            }}
                                            className="w-full text-sm"
                                        />
                                    </Field>
                                    <ul className="grid gap-2 sm:col-span-2">
                                        {media.map((item, index) => (
                                            <li
                                                key={item.url}
                                                className="flex min-w-0 items-center gap-2 rounded-md border p-2"
                                            >
                                                {item.video ? (
                                                    <video
                                                        src={item.url}
                                                        className="h-14 w-16 shrink-0 rounded object-cover"
                                                    />
                                                ) : (
                                                    <img
                                                        src={item.url}
                                                        alt=""
                                                        className="h-14 w-16 shrink-0 rounded object-cover"
                                                    />
                                                )}
                                                <bdi className="min-w-0 flex-1 truncate text-sm">
                                                    {item.name}
                                                </bdi>
                                                {mediaButton(
                                                    'publish.move_up',
                                                    <ArrowUp aria-hidden />,
                                                    () => move(index, -1),
                                                    index === 0,
                                                )}
                                                {mediaButton(
                                                    'publish.move_down',
                                                    <ArrowDown aria-hidden />,
                                                    () => move(index, 1),
                                                    index === media.length - 1,
                                                )}
                                                {mediaButton(
                                                    'publish.delete',
                                                    <Trash2 aria-hidden />,
                                                    () => remove(item),
                                                )}
                                            </li>
                                        ))}
                                    </ul>
                                </>,
                            )}
                            {panel(
                                5,
                                <p className="sm:col-span-2">
                                    {t('publish.review_note', {
                                        count: media.length,
                                    })}
                                </p>,
                            )}
                            <div className="flex justify-between gap-3">
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={step === 0}
                                    onClick={() => setStep(step - 1)}
                                >
                                    {t('publish.back')}
                                </Button>
                                <Button type="submit">
                                    {t(
                                        last
                                            ? 'publish.finish'
                                            : 'publish.next',
                                    )}
                                </Button>
                            </div>
                        </form>
                    </Panel>
                )}
            </Container>
        </>
    );
}
