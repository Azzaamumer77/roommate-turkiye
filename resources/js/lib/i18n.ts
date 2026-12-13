import { usePage } from '@inertiajs/react';

type Params = Record<string, string | number>;

export function useLocale() {
    return usePage().props.locale;
}

/** Translate a key from lang/{locale}/ui.php. */
export function useT() {
    const { translations } = usePage().props;

    return (key: string, params: Params = {}): string =>
        Object.entries(params).reduce(
            (text, [name, value]) => text.replaceAll(`:${name}`, String(value)),
            translations[key] ?? key,
        );
}

/** URL of a public page in the current language (Turkish has no prefix). */
export function usePublicPath() {
    const { current } = useLocale();

    return (path: string): string =>
        current === 'tr' ? path : `/${current}${path === '/' ? '' : path}`;
}
