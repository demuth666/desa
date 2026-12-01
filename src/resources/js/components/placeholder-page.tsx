import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';

interface PlaceholderPageProps {
    title: string;
    description: string;
    breadcrumbs: BreadcrumbItem[];
}

export default function PlaceholderPage({ title, description, breadcrumbs }: PlaceholderPageProps) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={title} />
            <div className="flex flex-1 flex-col gap-8 p-4 md:p-6 lg:p-8">
                <PageHeader title={title} description={description} status={<Badge variant="outline">Segera hadir</Badge>} />

                <div className="flex flex-1 items-center justify-center pb-6">
                    <Card className="w-full max-w-2xl">
                        <CardContent className="p-0">
                            <EmptyState
                                title="Modul ini sedang disiapkan"
                                description="Tampilan akan tersedia setelah bagian ini selesai dikerjakan. Menu lain tetap bisa dipakai."
                            />
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
