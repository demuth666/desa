import PlaceholderPage from '@/components/placeholder-page';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Jenis Surat', href: '/jenis-surat' }];

export default function JenisSuratIndex() {
    return (
        <PlaceholderPage title="Jenis Surat" description="Kelola daftar jenis surat beserta batas waktu layanan (SLA)." breadcrumbs={breadcrumbs} />
    );
}
