import { Head, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Container, Field, Panel } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Props = { types: string[]; current: string | null; phone: string | null };

export default function Onboarding({ types, current, phone }: Props) {
    const t = useT();
    const form = useForm({
        publisher_type: current ?? '',
        phone: phone ?? '',
    });

    return (
        <>
            <Head title={t('onboarding.title')} />
            <Container className="grid max-w-3xl gap-6 py-8">
                <div className="grid gap-1">
                    <h1 className="text-2xl font-bold">
                        {t('onboarding.title')}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {t('onboarding.intro')}
                    </p>
                </div>
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/my/onboarding');
                    }}
                    className="grid gap-5"
                >
                    <fieldset className="grid gap-3 sm:grid-cols-2">
                        <legend className="sr-only">
                            {t('onboarding.title')}
                        </legend>
                        {types.map((type) => (
                            <label
                                key={type}
                                className={cn(
                                    'grid cursor-pointer gap-1 rounded-lg border p-4',
                                    form.data.publisher_type === type &&
                                        'border-primary bg-accent',
                                )}
                            >
                                <span className="flex items-center gap-2 font-semibold">
                                    <input
                                        type="radio"
                                        name="publisher_type"
                                        value={type}
                                        required
                                        checked={
                                            form.data.publisher_type === type
                                        }
                                        onChange={() =>
                                            form.setData('publisher_type', type)
                                        }
                                        className="accent-primary"
                                    />
                                    {t(`publisher.${type}`)}
                                </span>
                                <span className="text-sm text-muted-foreground">
                                    {t(`onboarding.${type}`)}
                                </span>
                            </label>
                        ))}
                    </fieldset>
                    <InputError message={form.errors.publisher_type} />
                    <Field label={t('onboarding.phone')}>
                        <Input
                            dir="ltr"
                            value={form.data.phone}
                            maxLength={20}
                            onChange={(e) =>
                                form.setData('phone', e.target.value)
                            }
                        />
                    </Field>
                    <InputError message={form.errors.phone} />
                    <Panel className="text-sm">{t('onboarding.legal')}</Panel>
                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="justify-self-start"
                    >
                        {t('publish.next')}
                    </Button>
                </form>
            </Container>
        </>
    );
}
