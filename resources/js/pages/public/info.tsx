import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Ban,
    Camera,
    Flag,
    HeartHandshake,
    Mail,
    MessageCircle,
    MessageSquare,
    Phone,
    Rocket,
    Search,
    ShieldCheck,
} from 'lucide-react';
import type { ComponentType, SVGProps } from 'react';
import { WhatsAppIcon } from '@/components/rm/social-icons';
import { Container, Panel } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { usePublicPath, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const legal = ['terms', 'privacy', 'cookies'];

type IconType = ComponentType<SVGProps<SVGSVGElement>>;

/** One icon for each text block of the plain pages. */
const sections: Record<string, IconType[]> = {
    help: [Search, MessageCircle, HeartHandshake, ShieldCheck],
    guidelines: [ShieldCheck, Search, Flag, HeartHandshake],
};

export default function Info({ page }: { page: string }) {
    const t = useT();
    const path = usePublicPath();
    const { site } = usePage().props;
    const icons = sections[page] ?? [];
    const text = (n: number, part: 'title' | 'text', key = page) =>
        t(`info.${key}_${n}_${part}`);

    const channel = (
        href: string,
        Icon: IconType,
        label: string,
        value: string,
        colour: string,
    ) => (
        <a
            href={href}
            target={href.startsWith('https') ? '_blank' : undefined}
            rel="noopener noreferrer"
            className={cn(
                'group grid justify-items-center gap-3 rounded-2xl p-7 text-center text-white shadow-lg transition hover:-translate-y-1 hover:shadow-2xl',
                colour,
            )}
        >
            <span className="grid size-16 place-items-center rounded-full bg-white/20 transition group-hover:scale-110">
                <Icon className="size-8" aria-hidden />
            </span>
            <span className="text-xl font-bold">{label}</span>
            <span
                className="text-sm font-medium break-all opacity-90"
                dir="ltr"
            >
                {value}
            </span>
        </a>
    );

    const hero = (
        <section className="relative isolate overflow-hidden text-white">
            <img
                src="/images/site/hero.webp"
                alt=""
                className="absolute inset-0 -z-10 size-full object-cover"
            />
            <div className="absolute inset-0 -z-10 bg-linear-to-br from-slate-950/90 via-blue-950/80 to-violet-900/70" />
            <Container className="grid max-w-5xl justify-items-center gap-4 py-20 text-center sm:py-28">
                <span className="rounded-full bg-white/15 px-4 py-1 text-sm font-semibold backdrop-blur">
                    RoomMate Türkiye
                </span>
                <h1 className="text-4xl font-extrabold sm:text-6xl">
                    {t(`info.${page}_title`)}
                </h1>
                <p className="max-w-2xl text-lg opacity-90 sm:text-xl">
                    {t('brand.tagline')}
                </p>
            </Container>
        </section>
    );

    const action = (
        <section className="grid justify-items-center gap-5 rounded-3xl bg-linear-to-r from-blue-900 to-violet-700 p-10 text-center text-white">
            <p className="text-2xl font-bold">{t('home.subtitle')}</p>
            <div className="flex flex-wrap justify-center gap-3">
                <Button size="lg" variant="secondary" asChild>
                    <Link href={path('/ilanlar')}>
                        {t('nav.find')}
                        <ArrowRight className="rtl:rotate-180" aria-hidden />
                    </Link>
                </Button>
                <Button
                    size="lg"
                    variant="outline"
                    className="border-white/60 bg-transparent text-white hover:bg-white/15 hover:text-white"
                    asChild
                >
                    <Link href="/publish">{t('nav.publish')}</Link>
                </Button>
            </div>
        </section>
    );

    const about = (
        <>
            <div className="grid gap-5 md:grid-cols-2">
                {[
                    [4, HeartHandshake, 'from-blue-800 to-indigo-600'],
                    [5, Rocket, 'from-orange-600 to-rose-600'],
                ].map(([n, Icon, colour]) => {
                    const Mark = Icon as IconType;

                    return (
                        <div
                            key={n as number}
                            className={cn(
                                'grid content-start gap-4 rounded-3xl bg-linear-to-br p-8 text-white shadow-lg',
                                colour as string,
                            )}
                        >
                            <Mark className="size-12" aria-hidden />
                            <h2 className="text-2xl font-bold">
                                {text(n as number, 'title')}
                            </h2>
                            <p className="text-lg leading-relaxed opacity-95">
                                {text(n as number, 'text')}
                            </p>
                        </div>
                    );
                })}
            </div>
            <div className="grid gap-5 md:grid-cols-3">
                {[
                    [1, Search, 'border-t-blue-600', 'bg-blue-600'],
                    [2, Ban, 'border-t-rose-600', 'bg-rose-600'],
                    [3, ShieldCheck, 'border-t-emerald-600', 'bg-emerald-600'],
                ].map(([n, Icon, border, fill]) => {
                    const Mark = Icon as IconType;

                    return (
                        <Panel
                            key={n as number}
                            className={cn(
                                'grid content-start gap-4 border-t-4 shadow-md',
                                border as string,
                            )}
                        >
                            <span
                                className={cn(
                                    'grid size-14 place-items-center rounded-2xl text-white',
                                    fill as string,
                                )}
                            >
                                <Mark className="size-7" aria-hidden />
                            </span>
                            <h2 className="text-xl font-bold">
                                {text(n as number, 'title')}
                            </h2>
                            <p className="leading-relaxed text-muted-foreground">
                                {text(n as number, 'text')}
                            </p>
                        </Panel>
                    );
                })}
            </div>
            <ol className="grid gap-6 md:grid-cols-3">
                {[1, 2, 3].map((n) => (
                    <li
                        key={n}
                        className="grid content-start justify-items-center gap-3 text-center"
                    >
                        <span className="grid size-14 place-items-center rounded-full bg-primary text-2xl font-extrabold text-primary-foreground">
                            {n}
                        </span>
                        <h2 className="text-lg font-bold">
                            {text(n, 'title', 'help')}
                        </h2>
                        <p className="text-muted-foreground">
                            {text(n, 'text', 'help')}
                        </p>
                    </li>
                ))}
            </ol>
        </>
    );

    const contact = (
        <>
            {site.phone && site.whatsapp ? (
                <div className="relative -mt-20 grid gap-5 sm:grid-cols-3">
                    {channel(
                        `https://wa.me/${site.whatsapp}?text=${encodeURIComponent(t('info.contact_message'))}`,
                        WhatsAppIcon,
                        'WhatsApp',
                        site.phone,
                        'bg-linear-to-br from-emerald-600 to-green-800',
                    )}
                    {channel(
                        `tel:+${site.whatsapp}`,
                        Phone,
                        t('contact.call'),
                        site.phone,
                        'bg-linear-to-br from-blue-600 to-indigo-800',
                    )}
                    {channel(
                        `sms:+${site.whatsapp}`,
                        MessageSquare,
                        'SMS',
                        site.phone,
                        'bg-linear-to-br from-orange-500 to-rose-600',
                    )}
                </div>
            ) : null}
            {site.email && (
                <a
                    href={`mailto:${site.email}`}
                    className="flex items-center justify-center gap-2 font-semibold text-primary underline"
                    dir="ltr"
                >
                    <Mail className="size-5" aria-hidden />
                    {site.email}
                </a>
            )}
            {!site.phone && !site.email && (
                <Panel className="text-center text-muted-foreground">
                    {t('info.contact_none')}
                </Panel>
            )}
            {site.phone && (
                <Panel className="flex flex-wrap items-center gap-5 border-2 border-dashed border-primary bg-secondary">
                    <span className="grid size-16 shrink-0 place-items-center rounded-2xl bg-primary text-primary-foreground">
                        <Camera className="size-8" aria-hidden />
                    </span>
                    <p className="min-w-0 flex-1 text-lg font-medium">
                        {t('info.contact_photo')}
                    </p>
                </Panel>
            )}
            <div className="grid gap-5 md:grid-cols-2">
                {[MessageCircle, Flag].map((Icon, i) => (
                    <Panel key={i} className="flex gap-4 shadow-md">
                        <span className="grid size-12 shrink-0 place-items-center rounded-xl bg-secondary text-primary">
                            <Icon className="size-6" aria-hidden />
                        </span>
                        <div className="grid content-start gap-1">
                            <h2 className="text-lg font-bold">
                                {text(i + 1, 'title')}
                            </h2>
                            <p className="text-muted-foreground">
                                {text(i + 1, 'text')}
                            </p>
                        </div>
                    </Panel>
                ))}
            </div>
        </>
    );

    if (page === 'about' || page === 'contact') {
        return (
            <>
                <Head title={t(`info.${page}_title`)} />
                {hero}
                <Container className="grid max-w-5xl gap-10 py-10">
                    {page === 'about' ? about : contact}
                    {action}
                </Container>
            </>
        );
    }

    return (
        <>
            <Head title={t(`info.${page}_title`)} />
            <Container className="grid max-w-4xl gap-6 py-10">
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
                    <div className="grid gap-4 sm:grid-cols-2">
                        {icons.map((Icon, i) => (
                            <Panel key={i} className="grid content-start gap-3">
                                <span className="grid size-11 place-items-center rounded-lg bg-secondary text-primary">
                                    <Icon className="size-6" aria-hidden />
                                </span>
                                <h2 className="text-lg font-semibold">
                                    {text(i + 1, 'title')}
                                </h2>
                                <p className="leading-relaxed text-muted-foreground">
                                    {text(i + 1, 'text')}
                                </p>
                            </Panel>
                        ))}
                    </div>
                )}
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
