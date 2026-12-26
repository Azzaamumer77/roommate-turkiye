import { Link, usePage } from '@inertiajs/react';
import { LayoutDashboard } from 'lucide-react';
import { LogoutButton } from '@/components/rm/logout-button';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useInitials } from '@/hooks/use-initials';
import { useT } from '@/lib/i18n';

/** The signed-in person's avatar, with their account and log out under it. */
export function AccountMenu() {
    const t = useT();
    const { auth } = usePage().props;
    const initials = useInitials();

    if (!auth.user) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className="cursor-pointer rounded-full outline-none focus-visible:ring-2 focus-visible:ring-ring"
                aria-label={t('nav.account')}
                data-test="account-menu"
            >
                <Avatar className="size-9">
                    <AvatarFallback className="bg-primary text-sm font-semibold text-primary-foreground">
                        {initials(auth.user.name)}
                    </AvatarFallback>
                </Avatar>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="min-w-48">
                <DropdownMenuLabel>
                    <bdi>{auth.user.name}</bdi>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link href="/dashboard" prefetch className="cursor-pointer">
                        <LayoutDashboard aria-hidden />
                        {t('nav.account')}
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem asChild>
                    <LogoutButton className="w-full" />
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
