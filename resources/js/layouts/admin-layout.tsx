import { Link, usePage } from '@inertiajs/react';
import { DirectionProvider } from '@radix-ui/react-direction';
import {
    Building,
    Building2,
    ChartColumn,
    Flag,
    Earth,
    GraduationCap,
    History,
    LayoutDashboard,
    MapPinned,
    MessagesSquare,
    Settings,
    UserCog,
    Users,
} from 'lucide-react';
import type { PropsWithChildren } from 'react';
import { LanguageSwitcher, Logo } from '@/components/rm/brand';
import { useLocale, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** [section, permission needed to see it, icon] grouped for the sidebar. */
const groups = [
    ['overview', [['overview', 'admin.access', LayoutDashboard]]],
    [
        'people',
        [
            ['users', 'users.view', UserCog],
            ['publishers', 'listings.manage', Users],
        ],
    ],
    [
        'marketplace',
        [
            ['properties', 'listings.manage', Building],
            ['listings', 'listings.manage', Building2],
            ['moderation', 'listings.manage', Flag],
            ['inquiries', 'inquiries.support', MessagesSquare],
        ],
    ],
    [
        'reference',
        [
            ['universities', 'reference.manage', GraduationCap],
            ['nationalities', 'reference.manage', Earth],
            ['locations', 'reference.manage', MapPinned],
        ],
    ],
    [
        'system',
        [
            ['analytics', 'analytics.view', ChartColumn],
            ['activity', 'settings.manage', History],
            ['settings', 'settings.manage', Settings],
        ],
    ],
] as const;

export default function AdminLayout({ children }: PropsWithChildren) {
    const t = useT();
    const { dir } = useLocale();
    const { url, props } = usePage();
    const current = url.split('?')[0].split('/')[2] ?? 'overview';
    const may = (permission: string) =>
        props.auth.permissions.includes(permission);

    return (
        <DirectionProvider dir={dir}>
            <div className="min-h-svh bg-muted lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
                <aside className="border-b bg-sidebar lg:border-e lg:border-b-0">
                    <div className="flex items-center justify-between gap-3 p-4">
                        <Logo />
                        <span className="lg:hidden">
                            <LanguageSwitcher />
                        </span>
                    </div>
                    <nav
                        aria-label={t('admin.title')}
                        className="flex gap-1 overflow-x-auto px-3 pb-3 lg:grid lg:gap-4 lg:overflow-visible"
                    >
                        {groups.map(([group, items]) => {
                            const visible = items.filter(([, p]) => may(p));

                            return (
                                visible.length > 0 && (
                                    <div
                                        key={group}
                                        className="flex gap-1 lg:grid"
                                    >
                                        <p className="hidden px-3 pb-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase lg:block">
                                            {t(`admin.group_${group}`)}
                                        </p>
                                        {visible.map(([section, , Icon]) => (
                                            <Link
                                                key={section}
                                                href={
                                                    section === 'overview'
                                                        ? '/admin'
                                                        : `/admin/${section}`
                                                }
                                                aria-current={
                                                    current === section
                                                        ? 'page'
                                                        : undefined
                                                }
                                                className={cn(
                                                    'flex shrink-0 items-center gap-2 rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap hover:bg-accent',
                                                    current === section &&
                                                        'bg-primary text-primary-foreground hover:bg-primary',
                                                )}
                                            >
                                                <Icon
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                {t(`admin.${section}`)}
                                            </Link>
                                        ))}
                                    </div>
                                )
                            );
                        })}
                    </nav>
                </aside>
                <div className="min-w-0">
                    <header className="flex flex-wrap items-center justify-between gap-3 border-b bg-background px-4 py-3 sm:px-6">
                        <p className="font-semibold">{t('admin.title')}</p>
                        <div className="flex items-center gap-4 text-sm">
                            <Link href="/dashboard" className="hover:underline">
                                {t('nav.account')}
                            </Link>
                            <Link href="/" className="hover:underline">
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
