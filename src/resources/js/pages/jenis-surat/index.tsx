import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck, LoaderCircle, LockKeyhole, Pencil, Plus, Power, PowerOff, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { DeleteLetterTypeDialog } from './delete-letter-type-dialog';
import { LetterTypeFormDialog } from './letter-type-form-dialog';
import { type LetterType } from './types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Jenis surat', href: '/jenis-surat' }];

interface JenisSuratIndexProps {
    letterTypes: LetterType[];
}

export default function JenisSuratIndex({ letterTypes }: JenisSuratIndexProps) {
    const { flash } = usePage<SharedData>().props;
    const [formOpen, setFormOpen] = useState(false);
    const [editing, setEditing] = useState<LetterType | null>(null);
    const [deleteTarget, setDeleteTarget] = useState<LetterType | null>(null);

    const activeCount = letterTypes.filter((letterType) => letterType.is_active).length;

    const openCreate = () => {
        setEditing(null);
        setFormOpen(true);
    };

    const openEdit = (letterType: LetterType) => {
        setEditing(letterType);
        setFormOpen(true);
    };

    const closeForm = () => {
        setFormOpen(false);
        setEditing(null);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Jenis surat" />

            <div className="flex min-w-0 flex-1 flex-col gap-8 p-4 md:p-6 lg:p-8">
                <PageHeader
                    title="Jenis surat"
                    description="Kelola layanan surat desa beserta batas waktu penyelesaiannya."
                    actions={
                        <Button onClick={openCreate} className="w-full sm:w-auto">
                            <Plus className="size-4" aria-hidden="true" />
                            Tambah jenis surat
                        </Button>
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
                    <div className="flex flex-col gap-1.5 lg:flex-row lg:items-baseline lg:justify-between lg:gap-6">
                        <p className="text-muted-foreground text-sm">
                            <span className="text-foreground font-medium tabular-nums">{letterTypes.length}</span> jenis surat ·{' '}
                            <span className="text-foreground font-medium tabular-nums">{activeCount}</span> aktif
                        </p>
                        <p className="text-muted-foreground max-w-lg text-xs leading-relaxed">
                            Perubahan SLA hanya berlaku untuk permohonan baru. Jenis surat yang sudah dipakai tidak bisa dihapus, cukup dinonaktifkan.
                        </p>
                    </div>

                    {letterTypes.length === 0 ? (
                        <Card>
                            <EmptyState
                                title="Belum ada jenis surat"
                                description="Tambahkan layanan pertama agar warga bisa mengajukan surat."
                                action={
                                    <Button onClick={openCreate}>
                                        <Plus className="size-4" aria-hidden="true" />
                                        Tambah jenis surat
                                    </Button>
                                }
                            />
                        </Card>
                    ) : (
                        <>
                            <div className="hidden min-[1440px]:block">
                                <Table className="min-w-[960px]">
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Nama surat</TableHead>
                                            <TableHead>Batas waktu</TableHead>
                                            <TableHead>Persyaratan</TableHead>
                                            <TableHead>Pemakaian</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead className="text-right">Aksi</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {letterTypes.map((letterType) => (
                                            <TableRow key={letterType.id}>
                                                <TableCell>
                                                    <div className="flex flex-col gap-1">
                                                        <span className="font-medium">{letterType.nama}</span>
                                                        <span className="text-muted-foreground text-[11px] font-medium tracking-[0.02em]">
                                                            {letterType.kode} · {letterType.bidang_label}
                                                        </span>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="tabular-nums">{letterType.sla_jam} jam</TableCell>
                                                <TableCell>
                                                    <div className="space-y-1">
                                                        <RequirementsSummary documents={letterType.dokumen_persyaratan} />
                                                        {letterType.warna_pas_foto !== 'tidak_perlu' && (
                                                            <p className="text-accent-ink text-xs font-medium">{letterType.warna_pas_foto_label}</p>
                                                        )}
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <UsageLabel count={letterType.permohonan_count} />
                                                </TableCell>
                                                <TableCell>
                                                    <ActiveBadge active={letterType.is_active} />
                                                </TableCell>
                                                <TableCell>
                                                    <LetterTypeActions
                                                        letterType={letterType}
                                                        onEdit={() => openEdit(letterType)}
                                                        onDelete={() => setDeleteTarget(letterType)}
                                                    />
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <ul className="grid gap-3 min-[1440px]:hidden lg:grid-cols-2">
                                {letterTypes.map((letterType) => (
                                    <li key={letterType.id} className="border-border bg-card shadow-soft rounded-lg border p-5">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="leading-snug font-medium">{letterType.nama}</p>
                                                <p className="text-muted-foreground mt-1 text-[11px] font-medium tracking-[0.02em]">
                                                    {letterType.kode}
                                                </p>
                                            </div>
                                            <ActiveBadge active={letterType.is_active} />
                                        </div>

                                        <dl className="mt-4 grid grid-cols-2 gap-3 text-sm">
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Batas waktu</dt>
                                                <dd className="mt-0.5 font-medium tabular-nums">{letterType.sla_jam} jam</dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Pemakaian</dt>
                                                <dd className="mt-0.5 font-medium">
                                                    <UsageLabel count={letterType.permohonan_count} />
                                                </dd>
                                            </div>
                                            <div className="col-span-2">
                                                <dt className="text-muted-foreground text-xs">Dokumen persyaratan</dt>
                                                <dd className="mt-0.5 font-medium">
                                                    <RequirementsSummary documents={letterType.dokumen_persyaratan} />
                                                </dd>
                                            </div>
                                        </dl>

                                        <div className="border-border mt-4 flex flex-wrap items-center gap-1 border-t pt-3">
                                            <LetterTypeActions
                                                letterType={letterType}
                                                onEdit={() => openEdit(letterType)}
                                                onDelete={() => setDeleteTarget(letterType)}
                                            />
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}
                </section>
            </div>

            {formOpen && <LetterTypeFormDialog letterType={editing} onClose={closeForm} />}
            {deleteTarget && <DeleteLetterTypeDialog letterType={deleteTarget} onClose={() => setDeleteTarget(null)} />}
        </AppLayout>
    );
}

function ActiveBadge({ active }: { active: boolean }) {
    return (
        <Badge
            variant="secondary"
            className={cn(
                'h-6 gap-1.5 px-2.5 text-xs font-medium whitespace-nowrap',
                active ? 'bg-selesai-bg text-selesai-fg' : 'bg-dibatalkan-bg text-dibatalkan-fg',
            )}
        >
            <span className={cn('size-1.5 rounded-full', active ? 'bg-selesai-dot' : 'bg-dibatalkan-dot')} aria-hidden="true" />
            {active ? 'Aktif' : 'Nonaktif'}
        </Badge>
    );
}

function UsageLabel({ count }: { count: number }) {
    if (count === 0) {
        return <span className="text-muted-foreground">Belum dipakai</span>;
    }

    return <span className="tabular-nums">{count} permohonan</span>;
}

function RequirementsSummary({ documents }: { documents: string[] }) {
    if (documents.length === 0) {
        return <span className="text-muted-foreground">Tidak ada</span>;
    }

    return (
        <div className="max-w-xs space-y-0.5" title={documents.join(', ')}>
            <span className="tabular-nums">{documents.length} dokumen</span>
            <p className="text-muted-foreground truncate text-xs font-normal">{documents.join(', ')}</p>
        </div>
    );
}

interface LetterTypeActionsProps {
    letterType: LetterType;
    onEdit: () => void;
    onDelete: () => void;
}

function LetterTypeActions({ letterType, onEdit, onDelete }: LetterTypeActionsProps) {
    const isUsed = letterType.permohonan_count > 0;
    const [toggling, setToggling] = useState(false);

    const toggleStatus = () => {
        setToggling(true);
        router.patch(
            route('jenis-surat.update-status', letterType.id),
            { is_active: !letterType.is_active },
            { preserveScroll: true, onFinish: () => setToggling(false) },
        );
    };

    return (
        <div className="grid w-full grid-cols-3 items-center gap-1 min-[1440px]:flex min-[1440px]:w-auto min-[1440px]:flex-wrap min-[1440px]:justify-end min-[1440px]:gap-0.5">
            <Button
                variant="ghost"
                size="sm"
                onClick={onEdit}
                className="h-11 w-full justify-center px-2 text-xs min-[1440px]:h-9 min-[1440px]:w-auto min-[1440px]:px-3 min-[1440px]:text-sm"
            >
                <Pencil className="size-4" aria-hidden="true" />
                Ubah
            </Button>

            <Button
                variant="ghost"
                size="sm"
                onClick={toggleStatus}
                disabled={toggling}
                className="h-11 w-full justify-center px-2 text-xs min-[1440px]:h-9 min-[1440px]:w-auto min-[1440px]:px-3 min-[1440px]:text-sm"
            >
                {toggling ? (
                    <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                ) : letterType.is_active ? (
                    <PowerOff className="size-4" aria-hidden="true" />
                ) : (
                    <Power className="size-4" aria-hidden="true" />
                )}
                {toggling ? 'Memproses' : letterType.is_active ? 'Nonaktifkan' : 'Aktifkan'}
            </Button>

            {isUsed ? (
                <span
                    className="text-muted-foreground inline-flex h-11 w-full items-center justify-center gap-1.5 px-2 text-xs font-medium min-[1440px]:h-9 min-[1440px]:w-auto min-[1440px]:px-3 min-[1440px]:text-sm"
                    title="Jenis surat sudah dipakai. Nonaktifkan saja."
                >
                    <LockKeyhole className="size-4" aria-hidden="true" />
                    <span className="min-[1440px]:hidden">Terkunci</span>
                    <span className="hidden min-[1440px]:inline">Tidak bisa dihapus</span>
                </span>
            ) : (
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={onDelete}
                    className="text-destructive hover:bg-terlambat-bg hover:text-terlambat-fg h-11 w-full justify-center px-2 text-xs min-[1440px]:h-9 min-[1440px]:w-auto min-[1440px]:px-3 min-[1440px]:text-sm"
                >
                    <Trash2 className="size-4" aria-hidden="true" />
                    Hapus
                </Button>
            )}
        </div>
    );
}
