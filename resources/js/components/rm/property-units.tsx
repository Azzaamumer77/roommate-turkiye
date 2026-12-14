import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Checks, SelectField, TextField, YesNo } from '@/components/rm/form';
import type { Option } from '@/components/rm/location-select';
import { Chip, Panel } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';

export type Bed = {
    id: number;
    label: string;
    bed_type: string;
    bunk_position: string | null;
    is_available: boolean;
    occupancy_status: string;
};

export type Room = {
    id: number;
    name: string;
    room_type: string;
    is_private: boolean;
    gender_preference: string;
    capacity: number;
    is_available: boolean;
    furnished: string;
    amenities: number[];
    beds: Bed[];
};

const keep = { preserveScroll: true } as const;

function RoomForm({
    propertyId,
    room,
    amenities,
    done,
}: {
    propertyId: number;
    room?: Room;
    amenities: Option[];
    done: () => void;
}) {
    const t = useT();
    const form = useForm({
        name: room?.name ?? '',
        room_type: room?.room_type ?? 'bedroom',
        is_private: room?.is_private ?? true,
        gender_preference: room?.gender_preference ?? 'any',
        capacity: String(room?.capacity ?? 1),
        is_available: room?.is_available ?? true,
        furnished: room?.furnished ?? 'full',
        amenities: room?.amenities ?? [],
    });
    const { data, setData, errors } = form;

    return (
        <form
            className="grid gap-3 sm:grid-cols-3"
            onSubmit={(e) => {
                e.preventDefault();
                const options = {
                    ...keep,
                    onSuccess: () => {
                        form.reset();
                        done();
                    },
                };

                if (room) {
                    form.patch(`/my/rooms/${room.id}`, options);
                } else {
                    form.post(`/my/properties/${propertyId}/rooms`, options);
                }
            }}
        >
            <TextField
                label={t('manage.room_name')}
                required
                maxLength={80}
                value={data.name}
                onChange={(v) => setData('name', v)}
                error={errors.name}
            />
            <SelectField
                label={t('manage.room_type')}
                value={data.room_type}
                onChange={(v) => setData('room_type', v)}
                options={[
                    'bedroom',
                    'living_room',
                    'studio',
                    'dormitory_room',
                ].map((v) => ({ value: v, label: t(`room.${v}`) }))}
            />
            <YesNo
                label={t('manage.private_room')}
                value={data.is_private}
                onChange={(v) => setData('is_private', v)}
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
            <TextField
                label={t('manage.total_beds')}
                type="number"
                min={1}
                max={30}
                required
                value={data.capacity}
                onChange={(v) => setData('capacity', v)}
                error={errors.capacity}
            />
            <YesNo
                label={t('manage.available')}
                value={data.is_available}
                onChange={(v) => setData('is_available', v)}
            />
            <SelectField
                label={t('filter.furnished')}
                value={data.furnished}
                onChange={(v) => setData('furnished', v)}
                options={['none', 'partial', 'full'].map((v) => ({
                    value: v,
                    label: t(`furnished.${v}`),
                }))}
            />
            <div className="sm:col-span-2">
                <Checks
                    legend={t('listing.amenities')}
                    items={amenities}
                    selected={data.amenities}
                    onChange={(v) => setData('amenities', v)}
                />
            </div>
            <Button className="sm:col-span-3" disabled={form.processing}>
                {t(room ? 'admin.save' : 'manage.add_room')}
            </Button>
        </form>
    );
}

function BedForm({
    roomId,
    bed,
    done,
}: {
    roomId: number;
    bed?: Bed;
    done: () => void;
}) {
    const t = useT();
    const form = useForm({
        label: bed?.label ?? '',
        bed_type: bed?.bed_type ?? 'single',
        bunk_position: bed?.bunk_position ?? '',
        is_available: bed?.is_available ?? true,
        occupancy_status: bed?.occupancy_status ?? 'vacant',
    });
    const { data, setData, errors } = form;

    return (
        <form
            className="grid gap-3 sm:grid-cols-3"
            onSubmit={(e) => {
                e.preventDefault();
                const options = {
                    ...keep,
                    onSuccess: () => {
                        form.reset();
                        done();
                    },
                };

                if (bed) {
                    form.patch(`/my/beds/${bed.id}`, options);
                } else {
                    form.post(`/my/rooms/${roomId}/beds`, options);
                }
            }}
        >
            <TextField
                label={t('manage.bed_label')}
                required
                maxLength={40}
                value={data.label}
                onChange={(v) => setData('label', v)}
                error={errors.label}
            />
            <SelectField
                label={t('manage.bed_type')}
                value={data.bed_type}
                onChange={(v) => setData('bed_type', v)}
                options={['single', 'double', 'bunk'].map((v) => ({
                    value: v,
                    label: t(`bed.${v}`),
                }))}
            />
            {data.bed_type === 'bunk' && (
                <SelectField
                    label={t('manage.bunk_position')}
                    empty="—"
                    value={data.bunk_position}
                    onChange={(v) => setData('bunk_position', v)}
                    error={errors.bunk_position}
                    options={['upper', 'lower'].map((v) => ({
                        value: v,
                        label: t(`bed.${v}`),
                    }))}
                />
            )}
            <YesNo
                label={t('manage.available')}
                value={data.is_available}
                onChange={(v) => setData('is_available', v)}
            />
            <SelectField
                label={t('manage.occupancy')}
                value={data.occupancy_status}
                onChange={(v) => setData('occupancy_status', v)}
                options={['vacant', 'reserved', 'occupied'].map((v) => ({
                    value: v,
                    label: t(`bed.${v}`),
                }))}
            />
            <Button className="self-end" disabled={form.processing}>
                {t(bed ? 'admin.save' : 'manage.add_bed')}
            </Button>
        </form>
    );
}

export function Rooms({
    propertyId,
    rooms,
    amenities,
}: {
    propertyId: number;
    rooms: Room[];
    amenities: Option[];
}) {
    const t = useT();
    const [open, setOpen] = useState<string | null>(null);
    const toggle = (key: string) => setOpen(open === key ? null : key);
    const remove = (url: string) => router.delete(url, keep);

    return (
        <Panel className="grid gap-4">
            <h2 className="text-lg font-semibold">{t('manage.rooms')}</h2>
            {rooms.map((room) => (
                <div key={room.id} className="grid gap-3 rounded-lg border p-3">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="font-medium">
                            <bdi>{room.name}</bdi> · {room.beds.length}/
                            {room.capacity}
                        </p>
                        <div className="flex gap-2">
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => toggle(`r${room.id}`)}
                            >
                                {t('manage.edit')}
                            </Button>
                            <Button
                                size="sm"
                                variant="ghost"
                                onClick={() => remove(`/my/rooms/${room.id}`)}
                            >
                                {t('common.delete')}
                            </Button>
                        </div>
                    </div>
                    {open === `r${room.id}` && (
                        <RoomForm
                            propertyId={propertyId}
                            room={room}
                            amenities={amenities}
                            done={() => setOpen(null)}
                        />
                    )}
                    {room.beds.map((bed) => (
                        <div key={bed.id} className="grid gap-2 ps-3">
                            <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
                                <span>
                                    <bdi>{bed.label}</bdi> ·{' '}
                                    {t(`bed.${bed.bed_type}`)}{' '}
                                    <Chip>
                                        {t(`bed.${bed.occupancy_status}`)}
                                    </Chip>
                                </span>
                                <span className="flex gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => toggle(`b${bed.id}`)}
                                    >
                                        {t('manage.edit')}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        onClick={() =>
                                            remove(`/my/beds/${bed.id}`)
                                        }
                                    >
                                        {t('common.delete')}
                                    </Button>
                                </span>
                            </div>
                            {open === `b${bed.id}` && (
                                <BedForm
                                    roomId={room.id}
                                    bed={bed}
                                    done={() => setOpen(null)}
                                />
                            )}
                        </div>
                    ))}
                    {room.beds.length < room.capacity && (
                        <BedForm roomId={room.id} done={() => undefined} />
                    )}
                </div>
            ))}
            <Button
                variant="outline"
                className="justify-self-start"
                onClick={() => toggle('new')}
            >
                {t('manage.add_room')}
            </Button>
            {open === 'new' && (
                <RoomForm
                    propertyId={propertyId}
                    amenities={amenities}
                    done={() => setOpen(null)}
                />
            )}
        </Panel>
    );
}
