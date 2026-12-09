import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { StatusBadge, type ServiceRequestStatus } from '@/components/status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { formatDateTimeWib } from '@/lib/date';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData, type VillageDivision, type VillageOption } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowRight, CircleAlert, CircleCheck, Plus, RotateCcw, Search } from 'lucide-react';
import { useEffect, useState, type FormEventHandler } from 'react';
import {
    type FilterOption,
    type LetterTypeFilterOption,
    type Paginated,
    type RequestSource,
    type StaffRequestFilters,
    type StaffRequestSummary,
} from './types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Permohonan', href: '/permohonan' }];

const ALL_OPTION = 'all';

const sourceStyles: Record<RequestSource, string> = {
    warga: 'bg-muted text-secondary-foreground',
    manual: 'bg-primary-soft text-primary',
    import: 'bg-accent-soft text-accent-ink',
};

interface PermohonanIndexProps {
    requests: Paginated<StaffRequestSummary>;
    filters: StaffRequestFilters;
    villages?: VillageOption[];
    canFilterVillage?: boolean;
    letterTypes: LetterTypeFilterOption[];
    statuses: FilterOption<ServiceRequestStatus>[];
    sources: FilterOption<RequestSource>[];
    divisions: FilterOption<VillageDivision>[];
    canCreateManual: boolean;
}

export default function PermohonanIndex({
    requests,
    filters,
    villages = [],
    canFilterVillage = false,
    letterTypes,
    statuses,
    sources,
    divisions,
    canCreateManual,
}: PermohonanIndexProps) {
    const { flash } = usePage<SharedData>().props;
    const [draftFilters, setDraftFilters] = useState<StaffRequestFilters>({
        ...filters,
        desa_id: filters.desa_id ?? '',
    });

    const { q, status, jenis_surat_id, sumber, bidang, desa_id } = filters;

    useEffect(() => {
        setDraftFilters({ q, status, jenis_surat_id, sumber, bidang, desa_id: desa_id ?? '' });
    }, [q, status, jenis_surat_id, sumber, bidang, desa_id]);

    const hasFilters =
        filters.q !== '' ||
        filters.status !== '' ||
        filters.jenis_surat_id !== '' ||
        filters.sumber !== '' ||
        filters.bidang !== '' ||
        (filters.desa_id ?? '') !== '';

    const letterTypeOptions: FilterOption[] = letterTypes.map((letterType) => ({
        value: String(letterType.id),
        label: letterType.is_active ? letterType.nama : `${letterType.nama} (nonaktif)`,
    }));

    const villageOptions: FilterOption[] = villages.map((village) => ({
        value: String(village.id),
        label: village.is_active === false ? `${village.nama} (nonaktif)` : village.nama,
    }));

    const applyFilters: FormEventHandler = (event) => {
        event.preventDefault();

        const params: Record<string, string> = {};
        for (const [key, value] of Object.entries(draftFilters)) {
            if (value !== '') {
                params[key] = value;
            }
        }

        router.get(route('permohonan.index'), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const resetFilters = () => {
        setDraftFilters({ q: '', status: '', jenis_surat_id: '', sumber: '', bidang: '', desa_id: '' });

        router.get(
            route('permohonan.index'),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Daftar permohonan" />

            <div className="flex min-w-0 flex-1 flex-col gap-8 p-4 md:p-6 lg:p-8">
                <PageHeader
                    title="Daftar permohonan"
                    description="Telusuri seluruh permohonan layanan desa, termasuk verifikasi Bidang Umum dan tindak lanjut Admin Bidang."
                    actions={
                        canCreateManual ? (
                            <Button asChild className="w-full sm:w-auto">
                                <Link href={route('permohonan.create')}>
                                    <Plus className="size-4" aria-hidden="true" />
                                    Input manual
                                </Link>
                            </Button>
                        ) : undefined
                    }
                />

                {flash.success && (
                    <Alert className="border-selesai-dot/30 bg-selesai-bg text-selesai-fg">
                        <CircleCheck className="size-4" aria-hidden="true" />
                        <AlertTitle className="font-semibold">Berhasil</AlertTitle>
                        <AlertDescription>{flash.success}</AlertDescription>
                    </Alert>
                )}

                {flash.error && (
                    <Alert className="border-terlambat-dot/30 bg-terlambat-bg text-terlambat-fg [&>svg]:text-terlambat-fg">
                        <CircleAlert className="size-4" aria-hidden="true" />
                        <AlertTitle className="font-semibold">Tidak bisa dilakukan</AlertTitle>
                        <AlertDescription>{flash.error}</AlertDescription>
                    </Alert>
                )}

                <section className="space-y-4">
                    <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <h2 className="font-display text-xl font-medium tracking-[-0.01em]">Semua permohonan</h2>
                        <p className="text-muted-foreground text-sm">
                            <span className="text-foreground font-medium tabular-nums">{requests.total}</span> permohonan
                            {hasFilters ? ' sesuai filter' : ''}
                        </p>
                    </div>

                    <Card className="p-4 sm:p-5">
                        <form
                            onSubmit={applyFilters}
                            className={cn(
                                'grid gap-3 sm:grid-cols-2 xl:items-end',
                                canFilterVillage && villageOptions.length > 0
                                    ? 'xl:grid-cols-[minmax(11rem,1fr)_9rem_9rem_9rem_10rem_8.5rem_auto]'
                                    : 'xl:grid-cols-[minmax(12rem,1fr)_9rem_10rem_10rem_9rem_auto]',
                            )}
                        >
                            <div className="grid gap-1.5 sm:col-span-2 xl:col-span-1">
                                <Label htmlFor="q">Cari permohonan</Label>
                                <div className="relative">
                                    <Search
                                        className="text-muted-foreground pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2"
                                        aria-hidden="true"
                                    />
                                    <Input
                                        id="q"
                                        value={draftFilters.q}
                                        onChange={(event) => setDraftFilters((current) => ({ ...current, q: event.target.value }))}
                                        placeholder="Nomor, nama, atau NIK"
                                        className="pl-10"
                                    />
                                </div>
                            </div>

                            {canFilterVillage && villageOptions.length > 0 && (
                                <FilterSelect
                                    id="desa_id"
                                    label="Desa"
                                    value={draftFilters.desa_id}
                                    placeholder="Semua desa"
                                    options={villageOptions}
                                    onChange={(value) => setDraftFilters((current) => ({ ...current, desa_id: value }))}
                                />
                            )}

                            <FilterSelect
                                id="status"
                                label="Status"
                                value={draftFilters.status}
                                placeholder="Semua status"
                                options={statuses}
                                onChange={(value) => setDraftFilters((current) => ({ ...current, status: value }))}
                            />

                            <FilterSelect
                                id="bidang"
                                label="Bidang"
                                value={draftFilters.bidang}
                                placeholder="Semua bidang"
                                options={divisions}
                                onChange={(value) => setDraftFilters((current) => ({ ...current, bidang: value }))}
                            />

                            <FilterSelect
                                id="jenis_surat_id"
                                label="Jenis surat"
                                value={draftFilters.jenis_surat_id}
                                placeholder="Semua jenis surat"
                                options={letterTypeOptions}
                                onChange={(value) => setDraftFilters((current) => ({ ...current, jenis_surat_id: value }))}
                            />

                            <FilterSelect
                                id="sumber"
                                label="Sumber"
                                value={draftFilters.sumber}
                                placeholder="Semua sumber"
                                options={sources}
                                onChange={(value) => setDraftFilters((current) => ({ ...current, sumber: value }))}
                            />

                            <div className="flex flex-wrap gap-2 sm:col-span-2 xl:col-span-1 xl:justify-end">
                                <Button type="submit" className="w-full sm:w-auto">
                                    <Search className="size-4" aria-hidden="true" />
                                    Terapkan
                                </Button>
                                {hasFilters && (
                                    <Button type="button" variant="ghost" onClick={resetFilters} className="w-full sm:w-auto">
                                        <RotateCcw className="size-4" aria-hidden="true" />
                                        Atur ulang
                                    </Button>
                                )}
                            </div>
                        </form>
                    </Card>

                    {requests.data.length === 0 ? (
                        <Card>
                            <EmptyState
                                title={hasFilters ? 'Tidak ada permohonan yang cocok' : 'Belum ada permohonan'}
                                description={
                                    hasFilters
                                        ? 'Coba ubah kata kunci atau filter yang dipakai untuk menemukan permohonan lain.'
                                        : 'Permohonan dari warga serta input manual petugas akan muncul di sini.'
                                }
                                action={
                                    hasFilters ? (
                                        <Button variant="outline" onClick={resetFilters}>
                                            <RotateCcw className="size-4" aria-hidden="true" />
                                            Atur ulang filter
                                        </Button>
                                    ) : canCreateManual ? (
                                        <Button asChild>
                                            <Link href={route('permohonan.create')}>
                                                <Plus className="size-4" aria-hidden="true" />
                                                Input manual
                                            </Link>
                                        </Button>
                                    ) : undefined
                                }
                            />
                        </Card>
                    ) : (
                        <>
                            <div className="hidden min-[1440px]:block">
                                <Table className="min-w-[1140px]">
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Nomor</TableHead>
                                            <TableHead>Pemohon</TableHead>
                                            <TableHead>Jenis surat & bidang</TableHead>
                                            <TableHead>Diterima</TableHead>
                                            <TableHead>Batas waktu</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead>Sumber</TableHead>
                                            <TableHead className="text-right">Aksi</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {requests.data.map((request) => (
                                            <TableRow key={request.id}>
                                                <TableCell className="font-medium whitespace-nowrap tabular-nums">
                                                    <div className="min-w-0">
                                                        <p>{request.nomor}</p>
                                                        {canFilterVillage && request.desa_nama && (
                                                            <p className="text-muted-foreground mt-0.5 text-xs font-normal">{request.desa_nama}</p>
                                                        )}
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="min-w-0">
                                                        <p className="font-medium">{request.nama_pemohon}</p>
                                                        <p className="text-muted-foreground mt-0.5 text-xs tabular-nums">{request.nik}</p>
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="min-w-0">
                                                        <p className="font-medium">{request.jenis_surat}</p>
                                                        {request.bidang_label && (
                                                            <p className="text-muted-foreground mt-0.5 text-xs">{request.bidang_label}</p>
                                                        )}
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-muted-foreground whitespace-nowrap tabular-nums">
                                                    {formatDateTimeWib(request.diterima_at)}
                                                </TableCell>
                                                <TableCell className="text-muted-foreground whitespace-nowrap tabular-nums">
                                                    {formatDateTimeWib(request.due_at)}
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge status={request.status} />
                                                </TableCell>
                                                <TableCell>
                                                    <SourceBadge source={request.sumber} label={request.sumber_label} />
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <Button asChild variant="ghost" size="sm">
                                                        <Link href={route('permohonan.show', request.id)}>
                                                            Lihat detail
                                                            <ArrowRight className="size-4" aria-hidden="true" />
                                                        </Link>
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <ul className="grid gap-3 min-[1440px]:hidden xl:grid-cols-2">
                                {requests.data.map((request) => (
                                    <li key={request.id}>
                                        <Card className="p-5">
                                            <div className="flex flex-wrap items-start justify-between gap-3">
                                                <div className="min-w-0">
                                                    <p className="text-muted-foreground text-xs font-medium tracking-[0.02em] tabular-nums">
                                                        {request.nomor}
                                                        {request.desa_nama ? ` · ${request.desa_nama}` : ''}
                                                    </p>
                                                    <h3 className="mt-1 leading-snug font-semibold">{request.nama_pemohon}</h3>
                                                    <p className="text-muted-foreground mt-0.5 text-xs tabular-nums">{request.nik}</p>
                                                </div>
                                                <StatusBadge status={request.status} />
                                            </div>

                                            <dl className="border-border mt-4 grid grid-cols-2 gap-3 border-t pt-4 text-sm">
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">Jenis surat</dt>
                                                    <dd className="mt-0.5 font-medium">{request.jenis_surat}</dd>
                                                </div>
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">Bidang</dt>
                                                    <dd className="mt-0.5 font-medium">{request.bidang_label ?? '-'}</dd>
                                                </div>
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">Diterima</dt>
                                                    <dd className="mt-0.5 font-medium tabular-nums">{formatDateTimeWib(request.diterima_at)}</dd>
                                                </div>
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">Sumber</dt>
                                                    <dd className="mt-1">
                                                        <SourceBadge source={request.sumber} label={request.sumber_label} />
                                                    </dd>
                                                </div>
                                            </dl>

                                            <div className="border-border mt-4 flex justify-end border-t pt-3">
                                                <Button asChild variant="ghost" size="sm" className="h-11 w-full justify-center sm:h-9 sm:w-auto">
                                                    <Link href={route('permohonan.show', request.id)}>
                                                        Lihat detail
                                                        <ArrowRight className="size-4" aria-hidden="true" />
                                                    </Link>
                                                </Button>
                                            </div>
                                        </Card>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}

                    <Pagination
                        currentPage={requests.current_page}
                        lastPage={requests.last_page}
                        from={requests.from}
                        to={requests.to}
                        total={requests.total}
                        prevPageUrl={requests.prev_page_url}
                        nextPageUrl={requests.next_page_url}
                        itemLabel="permohonan"
                    />
                </section>
            </div>
        </AppLayout>
    );
}

function SourceBadge({ source, label }: { source: RequestSource; label: string }) {
    return (
        <Badge variant="secondary" className={cn('h-6 px-2.5 text-xs font-medium', sourceStyles[source])}>
            {label}
        </Badge>
    );
}

interface FilterSelectProps {
    id: string;
    label: string;
    value: string;
    placeholder: string;
    options: FilterOption[];
    onChange: (value: string) => void;
}

function FilterSelect({ id, label, value, placeholder, options, onChange }: FilterSelectProps) {
    return (
        <div className="grid gap-1.5">
            <Label htmlFor={id}>{label}</Label>
            <Select value={value || ALL_OPTION} onValueChange={(selected) => onChange(selected === ALL_OPTION ? '' : selected)}>
                <SelectTrigger id={id}>
                    <SelectValue placeholder={placeholder} />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value={ALL_OPTION}>{placeholder}</SelectItem>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}
