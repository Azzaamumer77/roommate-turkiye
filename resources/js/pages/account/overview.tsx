import { Head, Link, usePage } from '@inertiajs/react';
import { Heart, Plus, Settings, ShieldCheck } from 'lucide-react';
import { Container, EmptyState } from '@/components/rm/ui';
import { Button } from '@/components/ui/button';
import { usePublicPath, useT } from '@/lib/i18n';

export default function Overview() {
    const t = useT();
    const path = usePublicPath();
    const { auth } = usePage().props;

    return (
        <>
            <Head title={t('nav.account')} />
            <Container className="grid gap-6 py-8">
                <h1 className="text-2xl font-bold">
                    {t('account.hello', { name: auth.user.name })}
                </h1>
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" asChild>
                        <Link href="/settings/profile">
                            <Settings aria-hidden />
                            {t('account.profile')}
                        </Link>
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={path('/kaydedilenler')}>
                            <Heart aria-hidden />
                            {t('nav.saved')}
                        </Link>
                    </Button>
                    {Boolean(auth.isStaff) && (
                        <Button variant="outline" asChild>
                            <Link href="/admin">
                                <ShieldCheck aria-hidden />
                                {t('admin.title')}
                            </Link>
                        </Button>
                    )}
                </div>
                <h2 className="text-lg font-semibold">
                    {t('account.my_listings')}
                </h2>
                <EmptyState title={t('account.no_listings')}>
                    <Button asChild>
                        <Link href="/publish">
                            <Plus aria-hidden />
                            {t('nav.publish')}
                        </Link>
                    </Button>
                </EmptyState>
            </Container>
        </>
    );
}
