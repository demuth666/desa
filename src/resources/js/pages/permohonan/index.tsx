import PlaceholderPage from '@/components/placeholder-page';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Permohonan', href: '/permohonan' }];

export default function PermohonanIndex() {
    return <PlaceholderPage title="Daftar Permohonan" description="Telusuri dan filter seluruh permohonan layanan desa." breadcrumbs={breadcrumbs} />;
}
