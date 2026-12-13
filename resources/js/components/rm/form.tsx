import { Field, Select } from '@/components/rm/ui';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';

type Bind = {
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
};

export function TextField({
    label,
    value,
    onChange,
    error,
    ...input
}: Bind & Omit<React.ComponentProps<'input'>, 'value' | 'onChange'>) {
    return (
        <div className="grid content-start gap-1">
            <Field label={label}>
                <Input
                    {...input}
                    value={value}
                    onChange={(e) => onChange(e.target.value)}
                />
            </Field>
            <InputError message={error} />
        </div>
    );
}

export function SelectField({
    label,
    value,
    onChange,
    error,
    options,
    empty,
}: Bind & {
    options: { value: string | number; label: string }[];
    /** Text of the blank first choice; omit it for a required list. */
    empty?: string;
}) {
    return (
        <div className="grid content-start gap-1">
            <Field label={label}>
                <Select
                    value={value}
                    onChange={(e) => onChange(e.target.value)}
                >
                    {empty !== undefined && <option value="">{empty}</option>}
                    {options.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </Select>
            </Field>
            <InputError message={error} />
        </div>
    );
}

export function Checks({
    legend,
    items,
    selected,
    onChange,
}: {
    legend: string;
    items: { id: number; name: string }[];
    selected: number[];
    onChange: (selected: number[]) => void;
}) {
    return (
        <fieldset className="grid gap-2">
            <legend className="text-sm font-medium">{legend}</legend>
            <div className="flex flex-wrap gap-x-4 gap-y-2">
                {items.map((item) => (
                    <label
                        key={item.id}
                        className="flex items-center gap-2 text-sm"
                    >
                        <input
                            type="checkbox"
                            className="size-4 accent-primary"
                            checked={selected.includes(item.id)}
                            onChange={(e) =>
                                onChange(
                                    e.target.checked
                                        ? [...selected, item.id]
                                        : selected.filter((x) => x !== item.id),
                                )
                            }
                        />
                        {item.name}
                    </label>
                ))}
            </div>
        </fieldset>
    );
}

export function YesNo(
    props: Omit<Bind, 'value' | 'onChange'> & {
        value: boolean;
        onChange: (value: boolean) => void;
    },
) {
    const t = useT();

    return (
        <SelectField
            label={props.label}
            error={props.error}
            value={props.value ? '1' : '0'}
            onChange={(v) => props.onChange(v === '1')}
            options={[
                { value: '1', label: t('common.yes') },
                { value: '0', label: t('common.no') },
            ]}
        />
    );
}
