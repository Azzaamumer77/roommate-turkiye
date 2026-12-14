import { SelectField, TextField } from '@/components/rm/form';
import type { Option } from '@/components/rm/location-select';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';

export type ResidentRow = { id: string; count: string };

/** Add-and-remove rows of "group, number of residents". */
export function ResidentRows({
    field,
    label,
    addLabel,
    options,
    rows,
    onChange,
    errors,
}: {
    field: string;
    label: string;
    addLabel: string;
    options: Option[];
    rows: ResidentRow[];
    onChange: (rows: ResidentRow[]) => void;
    errors: Record<string, string | undefined>;
}) {
    const t = useT();
    const set = (index: number, change: Partial<ResidentRow>) =>
        onChange(
            rows.map((row, i) => (i === index ? { ...row, ...change } : row)),
        );

    return (
        <fieldset className="grid min-w-0 gap-2">
            <legend className={rows.length ? 'sr-only' : 'text-sm font-medium'}>
                {label}
            </legend>
            {rows.map((row, i) => (
                <div
                    key={i}
                    className="grid grid-cols-[minmax(0,1fr)_5rem_auto] items-start gap-2"
                >
                    <SelectField
                        label={label}
                        empty="—"
                        value={row.id}
                        onChange={(id) => set(i, { id })}
                        error={errors[`${field}.${i}.id`]}
                        options={[
                            ...options.map((o) => ({
                                value: o.id,
                                label: o.name,
                            })),
                            { value: 'other', label: t('household.other') },
                        ]}
                    />
                    <TextField
                        label={t('manage.residents_count')}
                        type="number"
                        inputMode="numeric"
                        min={1}
                        max={200}
                        value={row.count}
                        onChange={(count) => set(i, { count })}
                        error={errors[`${field}.${i}.count`]}
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="mt-6"
                        onClick={() => onChange(rows.filter((_, x) => x !== i))}
                    >
                        {t('common.delete')}
                    </Button>
                </div>
            ))}
            <InputError message={errors[field]} />
            <Button
                type="button"
                variant="outline"
                size="sm"
                className="justify-self-start"
                onClick={() => onChange([...rows, { id: '', count: '' }])}
            >
                {addLabel}
            </Button>
        </fieldset>
    );
}
