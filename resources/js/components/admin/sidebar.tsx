import { Link, usePage } from '@inertiajs/react';
import { current, groups, href } from '@/components/admin/navigation';
import { LogoutButton } from '@/components/rm/logout-button';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export function AdminSidebar({
    collapsed = false,
    onNavigate,
}: {
    collapsed?: boolean;
    onNavigate?: () => void;
}) {
    const t = useT();
    const { url, props } = usePage();
    const section = current(url);
    const { user, permissions, roles } = props.auth;
    const queue = props.moderationQueue ?? 0;

    return (
        <div className="flex h-full min-h-0 flex-col text-sidebar-foreground">
            <Link
                href="/admin"
                onClick={onNavigate}
                className={cn(
                    'flex shrink-0 items-center gap-3 border-b border-sidebar-border px-4 py-3',
                    collapsed && 'justify-center px-2',
                )}
            >
                <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-white">
                    <img src="/favicon.svg" alt="" width={30} height={30} />
                </span>
                <span
                    dir="ltr"
                    className={cn(
                        'text-lg leading-none font-bold text-white',
                        collapsed && 'sr-only',
                    )}
                >
                    RoomMate
                    <span className="block text-[11px] font-semibold tracking-[0.2em] text-[#f9a14d] uppercase">
                        Türkiye
                    </span>
                </span>
            </Link>

            <nav
                aria-label={t('admin.title')}
                className="grid min-h-0 flex-1 content-start gap-2.5 overflow-y-auto px-3 py-3"
            >
                {groups.map(([group, items]) => {
                    const visible = items.filter(([, permission]) =>
                        permissions.includes(permission),
                    );

                    return (
                        visible.length > 0 && (
                            <div key={group} className="grid gap-0.5">
                                {collapsed ? (
                                    <span className="mx-2 mb-1 border-t border-sidebar-border" />
                                ) : (
                                    <p className="px-3 text-[11px] font-semibold text-(--sidebar-muted) uppercase">
                                        {t(`admin.group_${group}`)}
                                    </p>
                                )}
                                {visible.map(([name, , Icon]) => {
                                    const active = section === name;
                                    const count =
                                        name === 'moderation' ? queue : 0;

                                    return (
                                        <Link
                                            key={name}
                                            prefetch
                                            href={href(name)}
                                            onClick={onNavigate}
                                            title={
                                                collapsed
                                                    ? t(`admin.${name}`)
                                                    : undefined
                                            }
                                            aria-current={
                                                active ? 'page' : undefined
                                            }
                                            className={cn(
                                                'relative flex min-h-9 items-center gap-3 rounded-lg px-3 py-1.5 text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-sidebar-ring',
                                                active
                                                    ? 'bg-sidebar-primary text-white before:absolute before:inset-y-2 before:start-0 before:w-1 before:rounded-full before:bg-[#f28c28]'
                                                    : 'hover:bg-sidebar-accent hover:text-white',
                                                collapsed &&
                                                    'justify-center px-0',
                                            )}
                                        >
                                            <Icon
                                                className="size-[18px] shrink-0"
                                                aria-hidden
                                            />
                                            <span
                                                className={cn(
                                                    'min-w-0 flex-1 truncate',
                                                    collapsed && 'sr-only',
                                                )}
                                            >
                                                {t(`admin.${name}`)}
                                            </span>
                                            {count > 0 && (
                                                <span
                                                    className={cn(
                                                        'rounded-full bg-[#f28c28] px-1.5 text-[11px] leading-5 font-bold text-[#231204] tabular-nums',
                                                        collapsed &&
                                                            'absolute end-1 top-0',
                                                    )}
                                                >
                                                    {count}
                                                </span>
                                            )}
                                        </Link>
                                    );
                                })}
                            </div>
                        )
                    );
                })}
            </nav>

            <div className="grid shrink-0 gap-0.5 border-t border-sidebar-border p-2">
                <Link
                    href="/dashboard"
                    onClick={onNavigate}
                    title={t('nav.account')}
                    className={cn(
                        'flex items-center gap-3 rounded-lg p-2 hover:bg-sidebar-accent focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none',
                        collapsed && 'justify-center',
                    )}
                >
                    <span className="grid size-9 shrink-0 place-items-center rounded-full bg-sidebar-primary text-sm font-bold text-white uppercase">
                        {user?.name.trim().charAt(0)}
                    </span>
                    <span
                        className={cn('grid min-w-0', collapsed && 'sr-only')}
                    >
                        <bdi className="truncate text-sm font-semibold text-white">
                            {user?.name}
                        </bdi>
                        <span className="truncate text-xs text-(--sidebar-muted)">
                            {roles[0] ? t(`role.${roles[0]}`) : ''}
                        </span>
                    </span>
                </Link>
                <LogoutButton
                    title={t('nav.logout')}
                    className={cn(
                        'flex min-h-10 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium hover:bg-sidebar-accent hover:text-white focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none',
                        collapsed && 'justify-center gap-0 px-0 text-[0px]',
                    )}
                />
            </div>
        </div>
    );
}
