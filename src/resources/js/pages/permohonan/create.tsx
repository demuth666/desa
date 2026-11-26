import PlaceholderPage from '@/components/placeholder-page';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Permohonan', href: '/permohonan' },
    { title: 'Input Manual', href: '/permohonan/create' },
];

export default function PermohonanCreate() {
    return (
        <PlaceholderPage
            title="Input Permohonan Manual"
            description="Catat permohonan warga yang datang langsung ke kantor desa."
            breadcrumbs={breadcrumbs}
        />
    );
}
