import { Head, Link, useForm } from '@inertiajs/react';
import { SelectField, TextField, YesNo } from '@/components/rm/form';
import { Container, Field, Panel, Textarea } from '@/components/rm/ui';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { useLocale, useT } from '@/lib/i18n';

type Props = {
    property: { id: number; title: string };
    listing: {
        id: number;
        listing_type_id: number;
        room_id: number | null;
        bed_id: number | null;
        title: string;
        description: string;
        text_locale: string;
        rent: string;
        deposit: string;
        commission: string;
        bills_included: boolean;
        min_stay_months: number;
        gender_preference: string;
        whatsapp: string | null;
        available_from: string;
    } | null;
    types: { id: number; code: string; name: string }[];
    rooms: {
        id: number;
        name: string;
        beds: { id: number; label: string }[];
    }[];
};

export default function ListingForm({
    property,
    listing,
    types,
    rooms,
}: Props) {
    const t = useT();
    const { current } = useLocale();
    const form = useForm({
        property_id: property.id,
        listing_type_id: String(listing?.listing_type_id ?? types[0]?.id ?? ''),
        room_id: String(listing?.room_id ?? ''),
        bed_id: String(listing?.bed_id ?? ''),
        title: listing?.title ?? '',
        description: listing?.description ?? '',
        text_locale: listing?.text_locale ?? current,
        rent: listing?.rent ?? '',
        deposit: listing?.deposit ?? '0',
        commission: listing?.commission ?? '0',
        bills_included: listing?.bills_included ?? false,
        available_from: listing?.available_from ?? '',
        min_stay_months: String(listing?.min_stay_months ?? 6),
        gender_preference: listing?.gender_preference ?? 'any',
        whatsapp: listing?.whatsapp ?? '',
    });
    const { data, setData, errors } = form;
    const type = types.find((x) => String(x.id) === data.listing_type_id)?.code;
    const needsRoom = type !== 'apartment' && type !== 'studio';
    const needsBed =
        needsRoom && type !== 'private_room' && type !== 'shared_room';
    const beds = rooms.find((r) => String(r.id) === data.room_id)?.beds ?? [];
    const money = (name: 'rent' | 'deposit' | 'commission') => (
        <TextField
            label={`${t(`listing.${name}`)} (TL)`}
            type="number"
            min={0}
            step="0.01"
            inputMode="decimal"
            required
            value={data[name]}
            onChange={(v) => setData(name, v)}
            error={errors[name]}
        />
    );

    return (
        <>
            <Head title={t(listing ? 'manage.edit' : 'manage.new_listing')} />
            <Container className="grid max-w-3xl gap-5 py-8">
                <Link href="/my/listings" className="text-sm underline">
                    {t('publish.back')}
                </Link>
                <h1 className="text-2xl font-bold">
                    {t(listing ? 'manage.edit' : 'manage.new_listing')} ·{' '}
                    <bdi>{property.title}</bdi>
                </h1>
                {listing && (
                    <p className="text-sm text-muted-foreground">
                        {t('manage.review_note')}
                    </p>
                )}
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.transform((values) => ({
                            ...values,
                            room_id: needsRoom ? values.room_id : '',
                            bed_id: needsBed ? values.bed_id : '',
                        }));

                        if (listing) {
                            form.patch(`/my/listings/${listing.id}`);
                        } else {
                            form.post('/my/listings');
                        }
                    }}
                >
                    <Panel className="grid gap-4 sm:grid-cols-2">
                        <SelectField
                            label={t('filter.category')}
                            value={data.listing_type_id}
                            onChange={(v) => setData('listing_type_id', v)}
                            error={errors.listing_type_id}
                            options={types.map((x) => ({
                                value: x.id,
                                label: x.name,
                            }))}
                        />
                        {needsRoom && (
                            <SelectField
                                label={t('manage.room')}
                                empty="—"
                                value={data.room_id}
                                onChange={(v) =>
                                    setData((old) => ({
                                        ...old,
                                        room_id: v,
                                        bed_id: '',
                                    }))
                                }
                                error={errors.room_id}
                                options={rooms.map((r) => ({
                                    value: r.id,
                                    label: r.name,
                                }))}
                            />
                        )}
                        {needsBed && (
                            <SelectField
                                label={t('manage.bed')}
                                empty="—"
                                value={data.bed_id}
                                onChange={(v) => setData('bed_id', v)}
                                error={errors.bed_id}
                                options={beds.map((b) => ({
                                    value: b.id,
                                    label: b.label,
                                }))}
                            />
                        )}
                        <div className="sm:col-span-2">
                            <TextField
                                label={t('manage.title')}
                                required
                                maxLength={150}
                                dir="auto"
                                value={data.title}
                                onChange={(v) => setData('title', v)}
                                error={errors.title}
                            />
                        </div>
                        <div className="grid gap-1 sm:col-span-2">
                            <Field label={t('manage.description')}>
                                <Textarea
                                    required
                                    minLength={20}
                                    maxLength={5000}
                                    dir="auto"
                                    value={data.description}
                                    onChange={(e) =>
                                        setData('description', e.target.value)
                                    }
                                />
                            </Field>
                            <InputError message={errors.description} />
                        </div>
                        <SelectField
                            label={t('manage.text_language')}
                            value={data.text_locale}
                            onChange={(v) => setData('text_locale', v)}
                            error={errors.text_locale}
                            options={['tr', 'en', 'ur', 'ar', 'ru', 'es'].map(
                                (code) => ({
                                    value: code,
                                    label:
                                        new Intl.DisplayNames([code], {
                                            type: 'language',
                                        }).of(code) ?? code,
                                }),
                            )}
                        />
                        {money('rent')}
                        {money('deposit')}
                        {money('commission')}
                        <YesNo
                            label={t('filter.bills_included')}
                            value={data.bills_included}
                            onChange={(v) => setData('bills_included', v)}
                        />
                        <TextField
                            label={t('listing.available')}
                            type="date"
                            required
                            value={data.available_from}
                            onChange={(v) => setData('available_from', v)}
                            error={errors.available_from}
                        />
                        <TextField
                            label={t('listing.min_stay')}
                            type="number"
                            min={1}
                            max={60}
                            required
                            value={data.min_stay_months}
                            onChange={(v) => setData('min_stay_months', v)}
                            error={errors.min_stay_months}
                        />
                        <SelectField
                            label={t('filter.gender')}
                            value={data.gender_preference}
                            onChange={(v) => setData('gender_preference', v)}
                            options={[
                                { value: 'any', label: t('gender.mixed') },
                                { value: 'female', label: t('gender.female') },
                                { value: 'male', label: t('gender.male') },
                            ]}
                        />
                        <div className="grid gap-1">
                            <TextField
                                label={t('manage.whatsapp')}
                                type="tel"
                                dir="ltr"
                                maxLength={20}
                                placeholder="+90 5xx xxx xx xx"
                                value={data.whatsapp}
                                onChange={(v) => setData('whatsapp', v)}
                                error={errors.whatsapp}
                            />
                            <p className="text-xs text-muted-foreground">
                                {t('manage.whatsapp_help')}
                            </p>
                        </div>
                        <Button
                            className="sm:col-span-2"
                            disabled={form.processing}
                        >
                            {t('admin.save')}
                        </Button>
                    </Panel>
                </form>
            </Container>
        </>
    );
}
