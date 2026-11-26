import PlaceholderPage from '@/components/placeholder-page';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Impor CSV', href: '/impor' }];

export default function ImporIndex() {
    return (
        <PlaceholderPage
            title="Impor CSV"
            description="Masukkan data permohonan historis dari berkas CSV dengan pratinjau validasi."
            breadcrumbs={breadcrumbs}
        />
    );
}
