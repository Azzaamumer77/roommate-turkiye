import { useLocale } from '@/lib/i18n';

export function useFormat() {
    const { current } = useLocale();
    // Latin digits everywhere so prices read the same across languages.
    const tag = `${current}-u-nu-latn`;

    const name = (type: 'region' | 'language', code: string) =>
        new Intl.DisplayNames([current], { type }).of(code) ?? code;

    return {
        money: (amount: number) =>
            `${new Intl.NumberFormat(tag, { maximumFractionDigits: 0 }).format(amount)} TL`,
        number: (value: number) => new Intl.NumberFormat(tag).format(value),
        date: (iso: string) =>
            new Intl.DateTimeFormat(tag, {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
                timeZone: 'UTC',
            }).format(new Date(iso)),
        country: (code: string) => name('region', code),
        language: (code: string) => name('language', code),
    };
}
