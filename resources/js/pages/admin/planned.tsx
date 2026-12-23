import { Head } from '@inertiajs/react';
import { Construction } from 'lucide-react';
import { Card, NoData, PageHeader } from '@/components/admin/ui';
import { useT } from '@/lib/i18n';

export default function Planned({ section }: { section: string }) {
    const t = useT();

    return (
        <>
            <Head title={t(`admin.${section}`)} />
            <PageHeader icon={Construction} title={t(`admin.${section}`)} />
            <Card>
                <NoData icon={Construction} title={t('admin.planned')} />
            </Card>
        </>
    );
}
