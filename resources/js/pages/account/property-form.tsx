import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Checks, SelectField, TextField } from '@/components/rm/form';
import { LocationPicker } from '@/components/rm/location-picker';
import { LocationSelect } from '@/components/rm/location-select';
import type { Option } from '@/components/rm/location-select';
import { PhotoManager } from '@/components/rm/photo-manager';
import type { Photo } from '@/components/rm/photo-manager';
import { Rooms } from '@/components/rm/property-units';
import type { Room } from '@/components/rm/property-units';
import { ResidentRows } from '@/components/rm/residents-field';
import type { ResidentRow } from '@/components/rm/residents-field';
import { Container, Field, Panel, Textarea } from '@/components/rm/ui';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/lib/format';
import { useT } from '@/lib/i18n';

type Property = {
    id: number;
    title: string;
    description: string | null;
    property_type_id: number;
    province_id: number;
    district_id: number;
    neighborhood_id: number | null;
    neighborhood_name: string | null;
    address: string | null;
    latitude: string | null;
    longitude: string | null;
    total_rooms: number;
    bedrooms: number;
    bathrooms: number;
    floor: number | null;
    furnished: string;
    heating: string;
    amenities: number[];
    house_rules: number[];
    universities: number[];
    photos: Photo[];
    rooms: Room[];
    residents_total: number | null;
    resident_universities: ResidentRow[];
    resident_nationalities: ResidentRow[];
    resident_languages: ResidentRow[];
    residents_updated: { name: string | null; date: string } | null;
};

type Props = {
    property: Property | null;
    photoLimits?: { count: number; kilobytes: number };
    options: Record<
        | 'types'
        | 'provinces'
        | 'amenities'
        | 'roomAmenities'
        | 'houseRules'
        | 'universities'
        | 'nationalities'
        | 'languages',
        Option[]
    >;
};

const text = (value: string | number | null | undefined) =>
    value === null || value === undefined ? '' : String(value);

export default function PropertyForm({
    property,
    options,
    photoLimits,
}: Props) {
    const t = useT();
    const format = useFormat();
    const { errors: pageErrors } = usePage().props;
    const form = useForm({
        title: property?.title ?? '',
        description: property?.description ?? '',
        property_type_id: text(
            property?.property_type_id ?? options.types[0]?.id,
        ),
        province_id: text(property?.province_id),
        district_id: text(property?.district_id),
        neighborhood_id: text(property?.neighborhood_id),
        neighborhood_name: property?.neighborhood_name ?? '',
        address: property?.address ?? '',
        latitude: text(property?.latitude),
        longitude: text(property?.longitude),
        total_rooms: text(property?.total_rooms ?? 3),
        bedrooms: text(property?.bedrooms ?? 2),
        bathrooms: text(property?.bathrooms ?? 1),
        floor: text(property?.floor),
        furnished: property?.furnished ?? 'full',
        heating: property?.heating ?? 'combi',
        amenities: property?.amenities ?? [],
        house_rules: property?.house_rules ?? [],
        universities: property?.universities ?? [],
        residents_total: text(property?.residents_total),
        resident_universities: property?.resident_universities ?? [],
        resident_nationalities: property?.resident_nationalities ?? [],
        resident_languages: property?.resident_languages ?? [],
    });
    const { data, setData, errors } = form;

    type TextKey =
        | 'title'
        | 'address'
        | 'latitude'
        | 'longitude'
        | 'total_rooms'
        | 'bedrooms'
        | 'bathrooms'
        | 'floor';
    const input = (
        name: TextKey,
        label: string,
        props: React.ComponentProps<'input'> = {},
    ) => (
        <TextField
            {...props}
            label={label}
            value={data[name]}
            onChange={(v) => setData(name, v)}
            error={errors[name]}
        />
    );
    const number = (name: TextKey, label: string, min = 0) =>
        input(name, label, { type: 'number', min, max: 100, required: true });

    const addUniversity = (id: string) => {
        if (id && !data.universities.includes(Number(id))) {
            setData('universities', [...data.universities, Number(id)]);
        }
    };

    const heading = t(
        property ? 'manage.edit_property' : 'manage.new_property',
    );

    return (
        <>
            <Head title={heading} />
            <Container className="grid max-w-3xl gap-5 py-8">
                <Link href="/my/listings" className="text-sm underline">
                    {t('publish.back')}
                </Link>
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-bold">{heading}</h1>
                    {property && (
                        <Button asChild>
                            <Link
                                href={`/my/listings/create?property=${property.id}`}
                            >
                                {t('manage.new_listing')}
                            </Link>
                        </Button>
                    )}
                </div>
                {pageErrors.rule && (
                    <p role="alert" className="text-sm text-destructive">
                        {pageErrors.rule}
                    </p>
                )}

                {property && photoLimits ? (
                    <PhotoManager
                        propertyId={property.id}
                        photos={property.photos}
                        limits={photoLimits}
                    />
                ) : (
                    <p className="text-sm text-muted-foreground">
                        {t('media.save_first')}
                    </p>
                )}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();

                        if (property) {
                            form.patch(`/my/properties/${property.id}`, {
                                preserveScroll: true,
                            });
                        } else {
                            form.post('/my/properties');
                        }
                    }}
                >
                    <Panel className="grid gap-4 sm:grid-cols-3">
                        <div className="sm:col-span-2">
                            {input('title', t('manage.title'), {
                                required: true,
                                maxLength: 150,
                                dir: 'auto',
                            })}
                        </div>
                        <SelectField
                            label={t('manage.property_type')}
                            value={data.property_type_id}
                            onChange={(v) => setData('property_type_id', v)}
                            error={errors.property_type_id}
                            options={options.types.map((x) => ({
                                value: x.id,
                                label: x.name,
                            }))}
                        />
                        <div className="sm:col-span-3">
                            <Field label={t('manage.description')}>
                                <Textarea
                                    maxLength={5000}
                                    dir="auto"
                                    value={data.description}
                                    onChange={(e) =>
                                        setData('description', e.target.value)
                                    }
                                />
                            </Field>
                        </div>
                        <LocationSelect
                            freeText
                            required
                            provinces={options.provinces}
                            value={{
                                province: data.province_id,
                                district: data.district_id,
                                neighborhood: data.neighborhood_id,
                                neighborhoodName: data.neighborhood_name,
                            }}
                            onChange={(v) =>
                                setData((old) => ({
                                    ...old,
                                    province_id: v.province,
                                    district_id: v.district,
                                    neighborhood_id: v.neighborhood,
                                    neighborhood_name: v.neighborhoodName ?? '',
                                }))
                            }
                        />
                        <div className="sm:col-span-3">
                            {input('address', t('manage.address'), {
                                maxLength: 255,
                                dir: 'auto',
                            })}
                            <p className="mt-1 text-xs text-muted-foreground">
                                {t('manage.address_private')}
                            </p>
                            <InputError
                                message={
                                    errors.district_id ?? errors.province_id
                                }
                            />
                        </div>
                        <div className="grid gap-3 sm:col-span-2">
                            <LocationPicker
                                province={data.province_id}
                                district={data.district_id}
                                value={
                                    data.latitude && data.longitude
                                        ? {
                                              lat: Number(data.latitude),
                                              lng: Number(data.longitude),
                                          }
                                        : null
                                }
                                onChange={(pin) =>
                                    setData((current) => ({
                                        ...current,
                                        latitude: pin ? String(pin.lat) : '',
                                        longitude: pin ? String(pin.lng) : '',
                                    }))
                                }
                            />
                            <details>
                                <summary className="cursor-pointer text-sm underline">
                                    {t('map.manual')}
                                </summary>
                                <div className="mt-2 grid gap-3 sm:grid-cols-2">
                                    {input('latitude', t('manage.latitude'), {
                                        type: 'number',
                                        step: 'any',
                                    })}
                                    {input('longitude', t('manage.longitude'), {
                                        type: 'number',
                                        step: 'any',
                                    })}
                                </div>
                            </details>
                            {(errors.latitude || errors.longitude) && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {errors.latitude ?? errors.longitude}
                                </p>
                            )}
                        </div>
                        {input('floor', t('manage.floor'), {
                            type: 'number',
                            min: -3,
                            max: 100,
                        })}
                        {number('total_rooms', t('manage.total_rooms'), 1)}
                        {number('bedrooms', t('manage.bedrooms'))}
                        {number('bathrooms', t('manage.bathrooms'))}
                        <SelectField
                            label={t('filter.furnished')}
                            value={data.furnished}
                            onChange={(v) => setData('furnished', v)}
                            options={['none', 'partial', 'full'].map((v) => ({
                                value: v,
                                label: t(`furnished.${v}`),
                            }))}
                        />
                        <SelectField
                            label={t('manage.heating')}
                            value={data.heating}
                            onChange={(v) => setData('heating', v)}
                            options={[
                                'central',
                                'combi',
                                'air_conditioner',
                                'stove',
                                'other',
                                'none',
                            ].map((v) => ({
                                value: v,
                                label: t(`heating.${v}`),
                            }))}
                        />
                        <div className="sm:col-span-3">
                            <Checks
                                legend={t('listing.amenities')}
                                items={options.amenities}
                                selected={data.amenities}
                                onChange={(v) => setData('amenities', v)}
                            />
                        </div>
                        <div className="sm:col-span-3">
                            <Checks
                                legend={t('listing.rules')}
                                items={options.houseRules}
                                selected={data.house_rules}
                                onChange={(v) => setData('house_rules', v)}
                            />
                        </div>
                        <div className="grid gap-2 sm:col-span-3">
                            <SelectField
                                label={t('manage.nearby_universities')}
                                empty="—"
                                value=""
                                onChange={addUniversity}
                                options={options.universities.map((x) => ({
                                    value: x.id,
                                    label: x.name,
                                }))}
                            />
                            <Checks
                                legend=""
                                items={options.universities.filter((u) =>
                                    data.universities.includes(u.id),
                                )}
                                selected={data.universities}
                                onChange={(v) => setData('universities', v)}
                            />
                        </div>
                        <section className="grid gap-4 border-t pt-4 sm:col-span-3">
                            <div>
                                <h2 className="text-lg font-semibold">
                                    {t('household.title')}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    {t('manage.residents_help')}
                                </p>
                                {property?.residents_updated && (
                                    <p className="text-xs text-muted-foreground">
                                        {t('manage.residents_updated', {
                                            name:
                                                property.residents_updated
                                                    .name ?? '—',
                                            date: format.date(
                                                property.residents_updated.date,
                                            ),
                                        })}
                                    </p>
                                )}
                            </div>
                            <TextField
                                label={t('manage.residents_total')}
                                type="number"
                                inputMode="numeric"
                                min={0}
                                max={200}
                                value={data.residents_total}
                                onChange={(v) => setData('residents_total', v)}
                                error={errors.residents_total}
                            />
                            <ResidentRows
                                field="resident_universities"
                                label={t('filter.university')}
                                addLabel={t('manage.add_university')}
                                options={options.universities}
                                rows={data.resident_universities}
                                onChange={(v) =>
                                    setData('resident_universities', v)
                                }
                                errors={errors as Record<string, string>}
                            />
                            <ResidentRows
                                field="resident_nationalities"
                                label={t('household.nationalities')}
                                addLabel={t('manage.add_nationality')}
                                options={options.nationalities}
                                rows={data.resident_nationalities}
                                onChange={(v) =>
                                    setData('resident_nationalities', v)
                                }
                                errors={errors as Record<string, string>}
                            />
                            <ResidentRows
                                field="resident_languages"
                                label={t('household.languages')}
                                addLabel={t('manage.add_language')}
                                options={options.languages}
                                rows={data.resident_languages}
                                onChange={(v) =>
                                    setData('resident_languages', v)
                                }
                                errors={errors as Record<string, string>}
                            />
                        </section>
                        <Button
                            className="sm:col-span-3"
                            disabled={form.processing}
                        >
                            {t('admin.save')}
                        </Button>
                    </Panel>
                </form>

                {property && (
                    <>
                        <Rooms
                            propertyId={property.id}
                            rooms={property.rooms}
                            amenities={options.roomAmenities}
                        />
                    </>
                )}
            </Container>
        </>
    );
}
