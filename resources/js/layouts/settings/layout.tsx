import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { Container } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const items = [
    ['/dashboard', 'account.overview'],
    ['/settings/profile', 'account.profile'],
    ['/settings/security', 'account.security'],
    ['/settings/appearance', 'account.appearance'],
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const t = useT();
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <Container className="grid gap-6 py-6 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-10">
            <nav
                className="flex flex-wrap gap-1 lg:flex-col lg:flex-nowrap"
                aria-label={t('nav.account')}
            >
                {items.map(([href, label]) => (
                    <Button
                        key={href}
                        variant="ghost"
                        asChild
                        className={cn('shrink-0 justify-start', {
                            'bg-muted': isCurrentOrParentUrl(href),
                        })}
                    >
                        <Link href={href}>{t(label)}</Link>
                    </Button>
                ))}
            </nav>
            <div className="max-w-2xl min-w-0 space-y-12">{children}</div>
        </Container>
    );
}
