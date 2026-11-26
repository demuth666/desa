import PlaceholderPage from '@/components/placeholder-page';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Permohonan Saya', href: '/permohonan-saya' },
    { title: 'Ajukan Permohonan', href: '/permohonan-saya/create' },
];

export default function PermohonanSayaCreate() {
    return (
        <PlaceholderPage
            title="Ajukan Permohonan"
            description="Ajukan permohonan surat baru dan pantau prosesnya dari sini."
            breadcrumbs={breadcrumbs}
        />
    );
}
