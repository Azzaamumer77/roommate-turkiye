import { useEffect, useState } from 'react';
import { Field, Select } from '@/components/rm/ui';
import { Input } from '@/components/ui/input';
import { useLocale, useT } from '@/lib/i18n';

export type Option = { id: number; name: string };

export type LocationValue = {
    province: string;
    district: string;
    neighborhood: string;
    neighborhoodName?: string;
};

function useOptions(url: string | null): { items: Option[]; loaded: boolean } {
    const [state, setState] = useState<{ url: string; items: Option[] }>();

    useEffect(() => {
        if (url === null) {
            return;
        }

        const controller = new AbortController();
        fetch(url, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((response) => response.json())
            .then((items: Option[]) => setState({ url, items }))
            .catch(() => undefined);

        return () => controller.abort();
    }, [url]);

    const loaded = url !== null && state?.url === url;

    return { items: loaded ? state.items : [], loaded };
}

/** Province → district → neighbourhood, each level loaded from the database. */
export function LocationSelect({
    provinces,
    value,
    onChange,
    freeText = false,
    required = false,
}: {
    provinces: Option[];
    value: LocationValue;
    onChange: (value: LocationValue) => void;
    /** Let publishers type a neighbourhood where none is loaded. */
    freeText?: boolean;
    required?: boolean;
}) {
    const t = useT();
    const { current } = useLocale();
    const districts = useOptions(
        value.province
            ? `/locations/districts?province=${value.province}&lang=${current}`
            : null,
    );
    const neighborhoods = useOptions(
        value.district
            ? `/locations/neighborhoods?district=${value.district}&lang=${current}`
            : null,
    );
    const typed =
        freeText && neighborhoods.loaded && neighborhoods.items.length === 0;

    const options = (items: Option[]) => (
        <>
            <option value="">{t('filter.any')}</option>
            {items.map((item) => (
                <option key={item.id} value={item.id}>
                    {item.name}
                </option>
            ))}
        </>
    );

    return (
        <>
            <Field label={t('filter.province')}>
                <Select
                    name="province"
                    required={required}
                    value={value.province}
                    onChange={(e) =>
                        onChange({
                            province: e.target.value,
                            district: '',
                            neighborhood: '',
                        })
                    }
                >
                    {options(provinces)}
                </Select>
            </Field>
            <Field label={t('filter.district')}>
                <Select
                    name="district"
                    required={required}
                    disabled={!value.province}
                    value={districts.loaded ? value.district : ''}
                    onChange={(e) =>
                        onChange({
                            ...value,
                            district: e.target.value,
                            neighborhood: '',
                            neighborhoodName: '',
                        })
                    }
                >
                    {options(districts.items)}
                </Select>
            </Field>
            <Field label={t('filter.neighborhood')}>
                {typed ? (
                    <Input
                        name="neighborhood_name"
                        maxLength={150}
                        value={value.neighborhoodName ?? ''}
                        onChange={(e) =>
                            onChange({
                                ...value,
                                neighborhood: '',
                                neighborhoodName: e.target.value,
                            })
                        }
                    />
                ) : (
                    <Select
                        name="neighborhood"
                        disabled={!value.district}
                        value={neighborhoods.loaded ? value.neighborhood : ''}
                        onChange={(e) =>
                            onChange({
                                ...value,
                                neighborhood: e.target.value,
                            })
                        }
                    >
                        {options(neighborhoods.items)}
                    </Select>
                )}
            </Field>
        </>
    );
}
