import { Head } from '@inertiajs/react';
import { EmptyState } from '@/components/rm/ui';
import { useT } from '@/lib/i18n';

export default function Planned({ section }: { section: string }) {
    const t = useT();

    return (
        <>
            <Head title={t(`admin.${section}`)} />
            <h1 className="text-2xl font-bold">{t(`admin.${section}`)}</h1>
            <EmptyState title={t('admin.planned')} />
        </>
    );
}
