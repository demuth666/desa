import PlaceholderPage from '@/components/placeholder-page';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Rekap', href: '/rekap' }];

export default function RekapIndex() {
    return (
        <PlaceholderPage
            title="Rekap Laporan"
            description="Lihat ringkasan pelayanan dan ekspor data permohonan sesuai filter."
            breadcrumbs={breadcrumbs}
        />
    );
}
