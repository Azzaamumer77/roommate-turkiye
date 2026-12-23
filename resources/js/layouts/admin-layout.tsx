import { Link, usePage } from '@inertiajs/react';
import { DirectionProvider } from '@radix-ui/react-direction';
import {
    Bell,
    ExternalLink,
    Menu,
    PanelLeftClose,
    PanelLeftOpen,
    X,
} from 'lucide-react';
import { type PropsWithChildren, useLayoutEffect, useState } from 'react';
import { current, groups } from '@/components/admin/navigation';
import { AdminSidebar } from '@/components/admin/sidebar';
import { LanguageSwitcher } from '@/components/rm/brand';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { useLocale, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const STORED = 'admin-sidebar-collapsed';

export default function AdminLayout({ children }: PropsWithChildren) {
    const t = useT();
    const { dir } = useLocale();
    const { url, props } = usePage();
    const section = current(url);
    const group = groups.find(([, items]) =>
        items.some(([name]) => name === section),
    )?.[0];
    const [drawer, setDrawer] = useState(false);
    const [collapsed, setCollapsed] = useState(
        () =>
            typeof window !== 'undefined' &&
            window.localStorage.getItem(STORED) === '1',
    );

    // Switches the colour tokens in app.css on for the admin area only.
    useLayoutEffect(() => {
        document.documentElement.dataset.area = 'admin';

        return () => {
            delete document.documentElement.dataset.area;
        };
    }, []);

    const toggle = () => {
        window.localStorage.setItem(STORED, collapsed ? '0' : '1');
        setCollapsed(!collapsed);
    };

    const toggleLabel = t(
        collapsed ? 'admin.expand_menu' : 'admin.collapse_menu',
    );
    const ToggleIcon = collapsed ? PanelLeftOpen : PanelLeftClose;

    return (
        <DirectionProvider dir={dir}>
            <div
                className={cn(
                    'admin-shell min-h-svh bg-background lg:grid',
                    collapsed
                        ? 'lg:grid-cols-[4.5rem_minmax(0,1fr)]'
                        : 'lg:grid-cols-[16.5rem_minmax(0,1fr)]',
                )}
            >
                <aside className="sticky top-0 hidden h-svh bg-sidebar lg:block">
                    <AdminSidebar collapsed={collapsed} />
                </aside>

                <Sheet open={drawer} onOpenChange={setDrawer}>
                    <SheetContent
                        side={dir === 'rtl' ? 'right' : 'left'}
                        className="w-72 gap-0 border-0 bg-sidebar p-0 [&>button:last-child]:hidden"
                    >
                        <SheetTitle className="sr-only">
                            {t('admin.title')}
                        </SheetTitle>
                        <SheetDescription className="sr-only">
                            {t('admin.menu')}
                        </SheetDescription>
                        <SheetClose
                            aria-label={t('admin.close_menu')}
                            className="absolute end-3 top-4 z-10 grid size-9 place-items-center rounded-md text-sidebar-foreground hover:bg-sidebar-accent"
                        >
                            <X className="size-5" aria-hidden />
                        </SheetClose>
                        <AdminSidebar onNavigate={() => setDrawer(false)} />
                    </SheetContent>
                </Sheet>

                <div className="min-w-0">
                    <header className="sticky top-0 z-30 flex items-center gap-1 border-b bg-card px-3 py-2.5 sm:gap-2 sm:px-6">
                        <Button
                            variant="ghost"
                            size="icon"
                            className="lg:hidden"
                            onClick={() => setDrawer(true)}
                            aria-label={t('admin.menu')}
                            data-test="admin-menu"
                        >
                            <Menu aria-hidden />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            className="hidden lg:inline-flex"
                            onClick={toggle}
                            aria-label={toggleLabel}
                            title={toggleLabel}
                        >
                            <ToggleIcon
                                className="rtl:-scale-x-100"
                                aria-hidden
                            />
                        </Button>
                        <nav
                            aria-label={t('admin.breadcrumb')}
                            className="min-w-0 flex-1 truncate text-sm text-muted-foreground"
                        >
                            <span className="hidden sm:inline">
                                <Link href="/admin" className="hover:underline">
                                    {t('admin.title')}
                                </Link>
                                {group && group !== 'overview' && (
                                    <span> / {t(`admin.group_${group}`)}</span>
                                )}
                                <span> / </span>
                            </span>
                            <span
                                className="font-semibold text-foreground"
                                aria-current="page"
                            >
                                {t(`admin.${section}`)}
                            </span>
                        </nav>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href="/" aria-label={t('admin.back_to_site')}>
                                <ExternalLink aria-hidden />
                                <span className="hidden md:inline">
                                    {t('admin.back_to_site')}
                                </span>
                            </Link>
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            className="relative"
                            asChild
                        >
                            <Link
                                href="/notifications"
                                aria-label={
                                    props.unread
                                        ? `${t('notify.title')} (${props.unread})`
                                        : t('notify.title')
                                }
                            >
                                <Bell aria-hidden />
                                {props.unread > 0 && (
                                    <span className="absolute end-1.5 top-1.5 size-2 rounded-full bg-destructive" />
                                )}
                            </Link>
                        </Button>
                        <LanguageSwitcher />
                    </header>
                    <main className="mx-auto grid w-full max-w-[90rem] content-start gap-5 p-4 sm:p-6">
                        {children}
                    </main>
                </div>
            </div>
        </DirectionProvider>
    );
}
