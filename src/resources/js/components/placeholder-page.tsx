import { EmptyState } from '@/components/empty-state';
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
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <header className="flex flex-col gap-1.5">
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-3xl font-extrabold tracking-tight">{title}</h1>
                        <Badge variant="muted">Segera hadir</Badge>
                    </div>
                    <p className="text-muted-foreground max-w-2xl text-base leading-relaxed">{description}</p>
                </header>

                <Card className="w-full max-w-3xl">
                    <CardContent className="p-0">
                        <EmptyState
                            title="Halaman ini sedang disiapkan"
                            description="Kami sedang merapikan bagian ini. Sementara itu, Anda tetap bisa membuka menu lain dari sidebar."
                        />
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
