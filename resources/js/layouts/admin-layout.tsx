import { Link, usePage } from '@inertiajs/react';
import { DirectionProvider } from '@radix-ui/react-direction';
import type { PropsWithChildren } from 'react';
import { LanguageSwitcher, Logo } from '@/components/rm/brand';
import { useLocale, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const sections = [
    'overview',
    'users',
    'publishers',
    'properties',
    'listings',
    'moderation',
    'inquiries',
    'universities',
    'nationalities',
    'locations',
    'analytics',
    'market',
    'settings',
];

export default function AdminLayout({ children }: PropsWithChildren) {
    const t = useT();
    const { dir } = useLocale();
    const { url, props } = usePage();
    const current = url.split('?')[0].split('/')[2] ?? 'overview';

    return (
        <DirectionProvider dir={dir}>
            <div className="min-h-svh lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
                <aside className="border-b bg-sidebar lg:border-e lg:border-b-0">
                    <div className="flex items-center justify-between gap-3 p-4">
                        <Logo />
                        <span className="lg:hidden">
                            <LanguageSwitcher />
                        </span>
                    </div>
                    <nav
                        aria-label={t('admin.title')}
                        className="flex gap-1 overflow-x-auto px-3 pb-3 lg:flex-col lg:overflow-visible"
                    >
                        {sections
                            .filter(
                                (section) =>
                                    section !== 'inquiries' ||
                                    props.auth.canSupport,
                            )
                            .map((section) => (
                                <Link
                                    key={section}
                                    href={
                                        section === 'overview'
                                            ? '/admin'
                                            : `/admin/${section}`
                                    }
                                    aria-current={
                                        current === section ? 'page' : undefined
                                    }
                                    className={cn(
                                        'shrink-0 rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap hover:bg-accent',
                                        current === section &&
                                            'bg-primary text-primary-foreground hover:bg-primary',
                                    )}
                                >
                                    {t(`admin.${section}`)}
                                </Link>
                            ))}
                    </nav>
                </aside>
                <div className="min-w-0">
                    <header className="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 sm:px-6">
                        <p className="font-semibold">{t('admin.title')}</p>
                        <div className="flex items-center gap-4 text-sm">
                            <Link href="/" className="underline">
                                {t('admin.back_to_site')}
                            </Link>
                            <span className="hidden lg:block">
                                <LanguageSwitcher />
                            </span>
                        </div>
                    </header>
                    <main className="grid gap-6 p-4 sm:p-6">{children}</main>
                </div>
            </div>
        </DirectionProvider>
    );
}
