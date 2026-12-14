import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    Building2,
    Heart,
    Inbox,
    LayoutDashboard,
    Lock,
    Palette,
    Plus,
    ShieldCheck,
    UserRound,
} from 'lucide-react';
import type { PropsWithChildren } from 'react';
import { Container } from '@/components/rm/ui';
import { usePublicPath, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** The signed-in area: one navigation for seekers and publishers. */
export default function PortalLayout({ children }: PropsWithChildren) {
    const t = useT();
    const path = usePublicPath();
    const { url, props } = usePage();
    const current = url.split('?')[0];

    const groups = [
        {
            label: 'portal.overview',
            items: [
                ['/dashboard', 'account.overview', LayoutDashboard],
                ['/my/inbox', 'inquiry.inbox', Inbox],
                ['/notifications', 'notify.title', Bell],
                [path('/kaydedilenler'), 'nav.saved', Heart],
            ],
        },
        {
            label: 'portal.publishing',
            items: [
                ['/my/listings', 'account.my_listings', Building2],
                ['/publish', 'manage.new_property', Plus],
            ],
        },
        {
            label: 'portal.account',
            items: [
                ['/settings/profile', 'account.profile', UserRound],
                ['/settings/security', 'account.security', Lock],
                ['/settings/appearance', 'account.appearance', Palette],
                ...(props.auth.isStaff
                    ? [['/admin', 'admin.title', ShieldCheck] as const]
                    : []),
            ],
        },
    ] as const;

    return (
        <Container className="grid gap-6 py-6 lg:grid-cols-[15rem_minmax(0,1fr)] lg:items-start lg:gap-8">
            <nav
                aria-label={t('nav.account')}
                className="-mx-4 flex gap-1 overflow-x-auto border-b px-4 pb-2 lg:sticky lg:top-24 lg:mx-0 lg:grid lg:gap-5 lg:overflow-visible lg:rounded-lg lg:border lg:p-3"
            >
                {groups.map((group) => (
                    <div key={group.label} className="flex gap-1 lg:grid">
                        <p className="hidden px-3 pb-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase lg:block">
                            {t(group.label)}
                        </p>
                        {group.items.map(([href, label, Icon]) => (
                            <Link
                                key={href}
                                href={href}
                                aria-current={
                                    current === href ? 'page' : undefined
                                }
                                className={cn(
                                    'flex shrink-0 items-center gap-2 rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap hover:bg-accent',
                                    current === href &&
                                        'bg-accent font-semibold text-primary',
                                )}
                            >
                                <Icon className="size-4" aria-hidden />
                                {t(label)}
                            </Link>
                        ))}
                    </div>
                ))}
            </nav>
            <div className="portal min-w-0">{children}</div>
        </Container>
    );
}
