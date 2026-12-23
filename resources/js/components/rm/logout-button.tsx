import { Link } from '@inertiajs/react';
import { LogOut } from 'lucide-react';
import type { ComponentProps } from 'react';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { logout } from '@/routes';

type Props = Omit<ComponentProps<typeof Link>, 'href' | 'method' | 'as'>;

/** Signs out with a POST. The server ends the session. */
export function LogoutButton({ className, ...props }: Props) {
    const t = useT();

    return (
        <Link
            {...props}
            href={logout()}
            as="button"
            className={cn('cursor-pointer', className)}
            data-test="logout-button"
        >
            <LogOut className="size-4 shrink-0 rtl:-scale-x-100" aria-hidden />
            {t('nav.logout')}
        </Link>
    );
}
