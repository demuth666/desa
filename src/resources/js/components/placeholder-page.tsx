import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';
import { Construction } from 'lucide-react';

interface PlaceholderPageProps {
    title: string;
    description: string;
    breadcrumbs: BreadcrumbItem[];
}

export default function PlaceholderPage({ title, description, breadcrumbs }: PlaceholderPageProps) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={title} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-1">
                    <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                    <p className="text-muted-foreground max-w-2xl text-sm">{description}</p>
                </header>

                <Card className="border-dashed">
                    <CardContent className="flex min-h-80 flex-col items-center justify-center gap-4 text-center">
                        <div className="bg-muted flex size-12 items-center justify-center rounded-full">
                            <Construction className="text-muted-foreground size-6" aria-hidden="true" />
                        </div>
                        <div className="max-w-sm space-y-1">
                            <p className="font-medium">Halaman sedang disiapkan</p>
                            <p className="text-muted-foreground text-sm">Fitur ini akan tersedia pada tahap pengembangan berikutnya.</p>
                        </div>
                        <Badge variant="secondary">Segera hadir</Badge>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
