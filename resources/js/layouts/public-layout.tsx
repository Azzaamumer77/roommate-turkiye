import { Link, usePage } from '@inertiajs/react';
import { DirectionProvider } from '@radix-ui/react-direction';
import { Bell, Heart, Menu, Plus, Search, User } from 'lucide-react';
import type { PropsWithChildren } from 'react';
import { useState } from 'react';
import { LanguageSwitcher, Logo } from '@/components/rm/brand';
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

export default function PublicLayout({ children }: PropsWithChildren) {
    const t = useT();
    const path = usePublicPath();
    const { dir } = useLocale();
    const { auth, preview, unread } = usePage().props;
    const [open, setOpen] = useState(false);

    const links = [
        { href: path('/ilanlar'), label: t('nav.search'), icon: Search },
        { href: path('/kaydedilenler'), label: t('nav.saved'), icon: Heart },
        auth.user
            ? { href: '/dashboard', label: t('nav.account'), icon: User }
            : { href: '/login', label: t('nav.login'), icon: User },
    ];
    const publish = (
        <Button
            asChild
            className="bg-highlight text-highlight-foreground hover:bg-highlight/90"
        >
            <Link href="/publish" onClick={() => setOpen(false)}>
                <Plus aria-hidden />
                {t('nav.publish')}
            </Link>
        </Button>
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
                {preview && (
                    <p className="bg-highlight/15 px-4 py-1.5 text-center text-xs font-medium">
                        {t('preview.banner')}
                    </p>
                )}
                <header className="sticky top-0 z-30 border-b bg-background/95 backdrop-blur">
                    <Container className="flex min-h-16 items-center justify-between gap-3 py-2">
                        <Logo />
                        <nav
                            className="hidden items-center gap-1 lg:flex"
                            aria-label={t('nav.main')}
                        >
                            {links.map((link) => (
                                <Button key={link.href} variant="ghost" asChild>
                                    <Link href={link.href}>
                                        <link.icon aria-hidden />
                                        {link.label}
                                    </Link>
                                </Button>
                            ))}
                        </nav>
                        <div className="flex items-center gap-2">
                            <LanguageSwitcher />
                            {auth.user && (
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="relative"
                                    asChild
                                >
                                    <Link
                                        href="/notifications"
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
                            <div className="hidden lg:block">{publish}</div>
                            <Sheet open={open} onOpenChange={setOpen}>
                                <SheetTrigger asChild>
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        className="lg:hidden"
                                        aria-label={t('nav.menu')}
                                    >
                                        <Menu aria-hidden />
                                    </Button>
                                </SheetTrigger>
                                <SheetContent
                                    side={dir === 'rtl' ? 'left' : 'right'}
                                    className="w-72 gap-2 p-4 pt-12"
                                >
                                    <SheetTitle className="sr-only">
                                        {t('nav.menu')}
                                    </SheetTitle>
                                    <SheetDescription className="sr-only">
                                        {t('nav.main')}
                                    </SheetDescription>
                                    {links.map((link) => (
                                        <Button
                                            key={link.href}
                                            variant="ghost"
                                            className="justify-start"
                                            asChild
                                        >
                                            <Link
                                                href={link.href}
                                                onClick={() => setOpen(false)}
                                            >
                                                <link.icon aria-hidden />
                                                {link.label}
                                            </Link>
                                        </Button>
                                    ))}
                                    {publish}
                                </SheetContent>
                            </Sheet>
                        </div>
                    </Container>
                </header>
                <main id="content" className="flex-1">
                    {children}
                </main>
                <footer className="mt-16 border-t bg-muted/50 py-8 text-sm text-muted-foreground">
                    <Container className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p>
                            <strong className="text-foreground">
                                RoomMate Türkiye
                            </strong>{' '}
                            · {t('brand.tagline')}
                        </p>
                        <p>{t('footer.free')}</p>
                        <p className="text-xs">
                            <bdi>{t('footer.data')}</bdi>
                        </p>
                    </Container>
                </footer>
            </div>
        </DirectionProvider>
    );
}
