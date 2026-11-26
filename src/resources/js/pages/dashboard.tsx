import PlaceholderPage from '@/components/placeholder-page';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

export default function Dashboard() {
    return <PlaceholderPage title="Dashboard" description="Ringkasan indikator pelayanan desa akan tampil di sini." breadcrumbs={breadcrumbs} />;
}
