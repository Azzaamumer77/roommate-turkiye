import { Head, Link, usePage } from '@inertiajs/react';
import { Container, Panel } from '@/components/rm/ui';
import { usePublicPath, useT } from '@/lib/i18n';

const legal = ['terms', 'privacy', 'cookies'];

/** Number of text blocks each page has in the language files. */
const sections: Record<string, number> = {
    about: 3,
    contact: 2,
    help: 4,
    guidelines: 4,
};

export default function Info({ page }: { page: string }) {
    const t = useT();
    const path = usePublicPath();
    const { site } = usePage().props;

    return (
        <>
            <Head title={t(`info.${page}_title`)} />
            <Container className="grid max-w-3xl gap-6 py-10">
                <h1 className="text-3xl font-bold">
                    {t(`info.${page}_title`)}
                </h1>
                {legal.includes(page) ? (
                    <Panel className="grid gap-3">
                        <p>{t('info.legal_pending')}</p>
                        <p className="text-sm text-muted-foreground">
                            {t('info.legal_pending_more')}
                        </p>
                    </Panel>
                ) : (
                    Array.from({ length: sections[page] ?? 0 }, (_, i) => (
                        <section key={i} className="grid gap-2">
                            <h2 className="text-lg font-semibold">
                                {t(`info.${page}_${i + 1}_title`)}
                            </h2>
                            <p className="text-muted-foreground">
                                {t(`info.${page}_${i + 1}_text`)}
                            </p>
                        </section>
                    ))
                )}
                {page === 'contact' &&
                    (site.email ? (
                        <p>
                            <a
                                href={`mailto:${site.email}`}
                                className="font-semibold text-primary underline"
                                dir="ltr"
                            >
                                {site.email}
                            </a>
                        </p>
                    ) : (
                        <Panel className="text-sm text-muted-foreground">
                            {t('info.contact_none')}
                        </Panel>
                    ))}
                <Link
                    href={path('/ilanlar')}
                    className="text-sm font-medium text-primary underline"
                >
                    {t('nav.find')}
                </Link>
            </Container>
        </>
    );
}
