import { Link } from '@inertiajs/react';
import { Globe } from 'lucide-react';
import { useLocale, usePublicPath, useT } from '@/lib/i18n';

export function Logo() {
    const path = usePublicPath();

    return (
        <Link
            href={path('/')}
            prefetch="click"
            className="flex shrink-0 items-center gap-2.5"
        >
            <img src="/favicon.svg" alt="" width={36} height={36} />
            <span
                dir="ltr"
                className="text-lg leading-none font-bold text-primary"
            >
                RoomMate
                <span className="block text-[11px] font-semibold tracking-[0.2em] text-highlight uppercase">
                    Türkiye
                </span>
            </span>
        </Link>
    );
}

/** `compact` shows only the globe, for the narrow phone header. */
export function LanguageSwitcher({ compact = false }: { compact?: boolean }) {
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
                className={`pointer-events-none absolute start-2.5 size-4 ${compact ? 'text-foreground' : 'text-muted-foreground'}`}
                aria-hidden
            />
            <span className="sr-only">{t('nav.language')}</span>
            <select
                value={current}
                onChange={(event) => change(event.target.value)}
                className={`h-9 appearance-none rounded-md border border-input bg-card text-sm ${compact ? 'w-9 text-transparent [&>option]:text-foreground' : 'ps-8 pe-3'}`}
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
