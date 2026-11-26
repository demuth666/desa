import PlaceholderPage from '@/components/placeholder-page';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Permohonan Saya', href: '/permohonan-saya' }];

export default function PermohonanSayaIndex() {
    return (
        <PlaceholderPage
            title="Permohonan Saya"
            description="Pantau status dan riwayat permohonan surat yang Anda ajukan."
            breadcrumbs={breadcrumbs}
        />
    );
}
