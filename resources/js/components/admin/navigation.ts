import {
    Building,
    Building2,
    ChartColumn,
    Earth,
    Flag,
    GraduationCap,
    History,
    LayoutDashboard,
    MapPinned,
    MessagesSquare,
    Settings,
    UserCog,
    Users,
} from 'lucide-react';

/** [section, permission needed to see it, icon] grouped for the sidebar. */
export const groups = [
    ['overview', [['overview', 'admin.access', LayoutDashboard]]],
    [
        'people',
        [
            ['users', 'users.view', UserCog],
            ['publishers', 'listings.manage', Users],
        ],
    ],
    [
        'marketplace',
        [
            ['properties', 'listings.manage', Building],
            ['listings', 'listings.manage', Building2],
            ['moderation', 'listings.manage', Flag],
            ['inquiries', 'inquiries.support', MessagesSquare],
        ],
    ],
    [
        'reference',
        [
            ['universities', 'reference.manage', GraduationCap],
            ['nationalities', 'reference.manage', Earth],
            ['locations', 'reference.manage', MapPinned],
        ],
    ],
    [
        'system',
        [
            ['analytics', 'analytics.view', ChartColumn],
            ['activity', 'settings.manage', History],
            ['settings', 'settings.manage', Settings],
        ],
    ],
] as const;

export const href = (section: string) =>
    section === 'overview' ? '/admin' : `/admin/${section}`;

/** The menu entry that a URL belongs to. */
export function current(url: string): string {
    const [, , first, second] = url.split('?')[0].split('/');

    if (first === 'reference') {
        return second === 'universities' || second === 'nationalities'
            ? second
            : 'locations';
    }

    return first || 'overview';
}
