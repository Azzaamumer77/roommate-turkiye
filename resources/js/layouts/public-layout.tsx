import { Link, usePage } from '@inertiajs/react';
import { DirectionProvider } from '@radix-ui/react-direction';
import { Bell, Heart, Menu } from 'lucide-react';
import type { PropsWithChildren } from 'react';
import { useState } from 'react';
import { AccountMenu } from '@/components/rm/account-menu';
import { LanguageSwitcher, Logo } from '@/components/rm/brand';
import { LogoutButton } from '@/components/rm/logout-button';
import { SiteFooter } from '@/components/rm/site-footer';
import { Container } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useLocale, usePublicPath, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export default function PublicLayout({ children }: PropsWithChildren) {
    const t = useT();
    const path = usePublicPath();
    const { dir } = useLocale();
    const { url, props } = usePage();
    const { auth, unread } = props;
    const [open, setOpen] = useState(false);
    const current = url.split('?')[0].replace(/\/$/, '') || '/';

    const links = [
        { href: path('/'), label: t('nav.home') },
        { href: path('/ilanlar'), label: t('nav.find') },
        { href: '/publish', label: t('nav.publish') },
        { href: path('/hakkimizda'), label: t('nav.about') },
        { href: path('/iletisim'), label: t('nav.contact') },
    ];
    const account = auth.user ? (
        <>
            <Button asChild onClick={() => setOpen(false)}>
                <Link href="/dashboard" prefetch>
                    {t('nav.account')}
                </Link>
            </Button>
            <Button variant="ghost" asChild>
                <LogoutButton onClick={() => setOpen(false)} />
            </Button>
        </>
    ) : (
        <>
            <Button variant="ghost" asChild onClick={() => setOpen(false)}>
                <Link href="/login" prefetch="click">
                    {t('nav.login')}
                </Link>
            </Button>
            <Button asChild onClick={() => setOpen(false)}>
                <Link href="/register" prefetch="click">
                    {t('nav.register')}
                </Link>
            </Button>
        </>
    );
    const item = (link: (typeof links)[number], className?: string) => (
        <Link
            key={link.href}
            href={link.href}
            prefetch="click"
            onClick={() => setOpen(false)}
            aria-current={current === link.href ? 'page' : undefined}
            className={cn(
                'rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap text-foreground/80 hover:bg-accent hover:text-primary',
                current === link.href && 'text-primary',
                className,
            )}
        >
            {link.label}
        </Link>
    );

    return (
        <DirectionProvider dir={dir}>
            <div className="flex min-h-svh flex-col">
                <a
                    href="#content"
                    className="sr-only focus:not-sr-only focus:p-3"
                >
                    {t('nav.skip')}
                </a>
                <header className="sticky top-0 z-30 border-b bg-background">
                    <Container className="flex min-h-16 items-center justify-between gap-3 py-2">
                        <div className="flex min-w-0 items-center gap-6">
                            <Logo />
                            <nav
                                className="hidden items-center xl:flex"
                                aria-label={t('nav.main')}
                            >
                                {links.map((link) => item(link))}
                            </nav>
                        </div>
                        <div className="flex items-center gap-1.5">
                            <div className="hidden sm:block">
                                <LanguageSwitcher />
                            </div>
                            <div className="sm:hidden">
                                <LanguageSwitcher compact />
                            </div>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="hidden sm:inline-flex"
                                asChild
                            >
                                <Link
                                    href={path('/kaydedilenler')}
                                    prefetch="click"
                                    aria-label={t('nav.saved')}
                                >
                                    <Heart aria-hidden />
                                </Link>
                            </Button>
                            {auth.user && (
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="relative"
                                    asChild
                                >
                                    <Link
                                        href="/notifications"
                                        prefetch
                                        aria-label={
                                            unread
                                                ? `${t('notify.title')} (${unread})`
                                                : t('notify.title')
                                        }
                                    >
                                        <Bell aria-hidden />
                                        {unread > 0 && (
                                            <span
                                                aria-hidden
                                                className="absolute -end-0.5 -top-0.5 grid h-4 min-w-4 place-items-center rounded-full bg-highlight px-1 text-[10px] font-bold text-highlight-foreground"
                                            >
                                                {unread > 9 ? '9+' : unread}
                                            </span>
                                        )}
                                    </Link>
                                </Button>
                            )}
                            {auth.user ? (
                                <AccountMenu />
                            ) : (
                                <div className="hidden items-center gap-1.5 md:flex">
                                    {account}
                                </div>
                            )}
                            <Sheet open={open} onOpenChange={setOpen}>
                                <SheetTrigger asChild>
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        className="xl:hidden"
                                        aria-label={t('nav.menu')}
                                    >
                                        <Menu aria-hidden />
                                    </Button>
                                </SheetTrigger>
                                <SheetContent
                                    side={dir === 'rtl' ? 'left' : 'right'}
                                    className="w-72 gap-1 overflow-y-auto p-4 pt-12"
                                >
                                    <SheetTitle className="sr-only">
                                        {t('nav.menu')}
                                    </SheetTitle>
                                    <SheetDescription className="sr-only">
                                        {t('nav.main')}
                                    </SheetDescription>
                                    {links.map((link) =>
                                        item(link, 'whitespace-normal'),
                                    )}
                                    {item(
                                        {
                                            href: path('/kaydedilenler'),
                                            label: t('nav.saved'),
                                        },
                                        'sm:hidden',
                                    )}
                                    <div className="mt-3 grid gap-2 border-t pt-3">
                                        {account}
                                        <LanguageSwitcher />
                                    </div>
                                </SheetContent>
                            </Sheet>
                        </div>
                    </Container>
                </header>
                <main id="content" className="flex-1">
                    {children}
                </main>
                <SiteFooter />
            </div>
        </DirectionProvider>
    );
}
