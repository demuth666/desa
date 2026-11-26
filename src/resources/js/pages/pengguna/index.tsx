import PlaceholderPage from '@/components/placeholder-page';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Pengguna', href: '/pengguna' }];

export default function PenggunaIndex() {
    return <PlaceholderPage title="Pengguna" description="Kelola akun admin, perangkat desa, kepala desa, dan warga." breadcrumbs={breadcrumbs} />;
}
