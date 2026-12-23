import { Link, usePage } from '@inertiajs/react';
import { LanguageSwitcher } from '@/components/rm/brand';
import { Container } from '@/components/rm/ui';
import { usePublicPath, useT } from '@/lib/i18n';

export function SiteFooter() {
    const t = useT();
    const path = usePublicPath();
    const { site } = usePage().props;
    const social = Object.entries(site.social);

    const columns: [string, [string, string][]][] = [
        [
            'footer.explore',
            [
                [path('/ilanlar'), 'nav.find'],
                ['/publish', 'nav.publish'],
                [path('/kaydedilenler'), 'nav.saved'],
            ],
        ],
        [
            'footer.company',
            [
                [path('/hakkimizda'), 'nav.about'],
                [path('/iletisim'), 'nav.contact'],
                [path('/yardim'), 'info.help_title'],
                [path('/ilan-rehberi'), 'info.guidelines_title'],
            ],
        ],
        [
            'footer.legal',
            [
                [path('/kosullar'), 'info.terms_title'],
                [path('/gizlilik'), 'info.privacy_title'],
                [path('/cerezler'), 'info.cookies_title'],
            ],
        ],
    ];

    return (
        <footer className="mt-20 border-t bg-muted text-sm">
            <Container className="grid gap-8 py-12 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
                <div className="grid content-start gap-3">
                    <p className="text-base font-bold text-primary">
                        RoomMate Türkiye
                    </p>
                    <p className="max-w-xs text-muted-foreground">
                        {t('brand.tagline')} {t('footer.free')}
                    </p>
                    <div className="justify-self-start">
                        <LanguageSwitcher />
                    </div>
                    {social.length > 0 && (
                        <ul className="flex flex-wrap gap-4">
                            {social.map(([name, href]) => (
                                <li key={name}>
                                    <a
                                        href={href}
                                        className="text-muted-foreground hover:text-primary"
                                        rel="noopener noreferrer"
                                        target="_blank"
                                    >
                                        {name}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
                {columns.map(([heading, links]) => (
                    <nav key={heading} aria-label={t(heading)}>
                        <h2 className="mb-3 font-semibold">{t(heading)}</h2>
                        <ul className="grid gap-2">
                            {links.map(([href, label]) => (
                                <li key={href}>
                                    <Link
                                        href={href}
                                        prefetch="click"
                                        className="text-muted-foreground hover:text-primary"
                                    >
                                        {t(label)}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </nav>
                ))}
            </Container>
            <Container className="border-t py-4 text-xs text-muted-foreground">
                <bdi>{t('footer.data')}</bdi>
            </Container>
        </footer>
    );
}
