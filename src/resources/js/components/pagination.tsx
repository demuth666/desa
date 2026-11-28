import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

interface PaginationProps {
    currentPage: number;
    lastPage: number;
    from: number | null;
    to: number | null;
    total: number;
    prevPageUrl: string | null;
    nextPageUrl: string | null;
    itemLabel: string;
}

export function Pagination({ currentPage, lastPage, from, to, total, prevPageUrl, nextPageUrl, itemLabel }: PaginationProps) {
    if (total === 0) {
        return null;
    }

    return (
        <nav aria-label="Navigasi halaman" className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p className="text-muted-foreground text-sm">
                Menampilkan <span className="text-foreground font-medium tabular-nums">{from}</span>–
                <span className="text-foreground font-medium tabular-nums">{to}</span> dari{' '}
                <span className="text-foreground font-medium tabular-nums">{total}</span> {itemLabel}
            </p>

            <div className="flex items-center gap-2">
                {prevPageUrl ? (
                    <Button asChild variant="outline" size="sm" className="h-11 sm:h-9">
                        <Link href={prevPageUrl} preserveScroll>
                            <ChevronLeft className="size-4" aria-hidden="true" />
                            Sebelumnya
                        </Link>
                    </Button>
                ) : (
                    <Button variant="outline" size="sm" className="h-11 sm:h-9" disabled>
                        <ChevronLeft className="size-4" aria-hidden="true" />
                        Sebelumnya
                    </Button>
                )}

                <span className="text-muted-foreground px-1 text-sm tabular-nums">
                    Halaman {currentPage} dari {lastPage}
                </span>

                {nextPageUrl ? (
                    <Button asChild variant="outline" size="sm" className="h-11 sm:h-9">
                        <Link href={nextPageUrl} preserveScroll>
                            Berikutnya
                            <ChevronRight className="size-4" aria-hidden="true" />
                        </Link>
                    </Button>
                ) : (
                    <Button variant="outline" size="sm" className="h-11 sm:h-9" disabled>
                        Berikutnya
                        <ChevronRight className="size-4" aria-hidden="true" />
                    </Button>
                )}
            </div>
        </nav>
    );
}
