import { Link } from '@inertiajs/react';
import { Globe, House } from 'lucide-react';
import { useLocale, usePublicPath, useT } from '@/lib/i18n';

export function Logo() {
    const path = usePublicPath();

    return (
        <Link
            href={path('/')}
            className="flex shrink-0 items-center gap-2 font-bold"
        >
            <span className="grid size-9 place-items-center rounded-xl bg-primary text-primary-foreground">
                <House className="size-5" aria-hidden />
            </span>
            <span dir="ltr" className="text-base leading-none">
                RoomMate
                <span className="block text-xs font-semibold text-highlight">
                    Türkiye
                </span>
            </span>
        </Link>
    );
}

export function LanguageSwitcher() {
    const { current, available } = useLocale();
    const t = useT();

    const change = (locale: string) => {
        // A native form post: the server answers with a full page load.
        const token = decodeURIComponent(
            document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
        );
        void fetch('/locale', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': token,
                'X-Inertia': 'true',
            },
            body: JSON.stringify({
                locale,
                path: window.location.pathname + window.location.search,
            }),
        }).then((response) => {
            const target = response.headers.get('X-Inertia-Location');

            if (target) {
                window.location.assign(target);
            }
        });
    };

    return (
        <label className="relative flex items-center">
            <Globe
                className="pointer-events-none absolute start-2 size-4 text-muted-foreground"
                aria-hidden
            />
            <span className="sr-only">{t('nav.language')}</span>
            <select
                value={current}
                onChange={(event) => change(event.target.value)}
                className="h-9 appearance-none rounded-md border border-input bg-card ps-8 pe-3 text-sm"
                data-test="language-switcher"
            >
                {available.map((locale) => (
                    <option key={locale.code} value={locale.code}>
                        {locale.name}
                    </option>
                ))}
            </select>
        </label>
    );
}
