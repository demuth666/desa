import { EmptyState } from '@/components/empty-state';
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

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Jenis Surat', href: '/jenis-surat' }];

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
            <Head title="Jenis Surat" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1.5">
                        <h1 className="text-3xl font-extrabold tracking-tight">Jenis Surat</h1>
                        <p className="text-muted-foreground max-w-2xl text-base leading-relaxed">
                            Kelola layanan surat desa beserta batas waktu penyelesaiannya.
                        </p>
                    </div>

                    <Button onClick={openCreate} className="w-full sm:w-auto">
                        <Plus className="size-4" aria-hidden="true" />
                        Tambah jenis surat
                    </Button>
                </header>

                {flash.success && (
                    <Alert className="border-selesai-dot/30 bg-selesai-bg text-selesai-fg">
                        <CircleCheck className="size-4" aria-hidden="true" />
                        <AlertTitle className="font-bold">Berhasil</AlertTitle>
                        <AlertDescription>{flash.success}</AlertDescription>
                    </Alert>
                )}

                {flash.error && (
                    <Alert className="border-terlambat-dot/30 bg-terlambat-bg text-terlambat-fg [&>svg]:text-terlambat-fg">
                        <CircleAlert className="size-4" aria-hidden="true" />
                        <AlertTitle className="font-bold">Tidak bisa dilakukan</AlertTitle>
                        <AlertDescription>{flash.error}</AlertDescription>
                    </Alert>
                )}

                <section className="space-y-4">
                    <div className="flex flex-col gap-1.5">
                        <h2 className="text-xl font-bold">Daftar jenis surat</h2>
                        <p className="text-muted-foreground text-sm">
                            {letterTypes.length} jenis surat, {activeCount} aktif
                        </p>
                        <p className="text-muted-foreground max-w-3xl text-sm leading-relaxed">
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
                            <div className="hidden md:block">
                                <Table className="min-w-[840px]">
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Nama surat</TableHead>
                                            <TableHead>Batas waktu</TableHead>
                                            <TableHead>Pemakaian</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead className="text-right">Aksi</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {letterTypes.map((letterType) => (
                                            <TableRow key={letterType.id}>
                                                <TableCell>
                                                    <div className="flex flex-col gap-0.5">
                                                        <span className="font-semibold">{letterType.nama}</span>
                                                        <span className="text-muted-foreground text-xs font-semibold">{letterType.kode}</span>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="tabular-nums">{letterType.sla_jam} jam</TableCell>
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

                            <ul className="space-y-3 md:hidden">
                                {letterTypes.map((letterType) => (
                                    <li key={letterType.id} className="border-border bg-card shadow-soft rounded-lg border p-5">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="leading-snug font-bold">{letterType.nama}</p>
                                                <p className="text-muted-foreground mt-0.5 text-xs font-semibold">{letterType.kode}</p>
                                            </div>
                                            <ActiveBadge active={letterType.is_active} />
                                        </div>

                                        <dl className="mt-4 grid grid-cols-2 gap-3 text-sm">
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Batas waktu</dt>
                                                <dd className="mt-0.5 font-semibold tabular-nums">{letterType.sla_jam} jam</dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Pemakaian</dt>
                                                <dd className="mt-0.5 font-semibold">
                                                    <UsageLabel count={letterType.permohonan_count} />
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
                'h-7 gap-1.5 px-2.5 text-xs font-semibold whitespace-nowrap',
                active ? 'bg-selesai-bg text-selesai-fg' : 'bg-dibatalkan-bg text-dibatalkan-fg',
            )}
        >
            <span className={cn('size-2 rounded-full', active ? 'bg-selesai-dot' : 'bg-dibatalkan-dot')} aria-hidden="true" />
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
        <div className="flex flex-wrap items-center justify-start gap-1 md:justify-end">
            <Button variant="ghost" size="sm" onClick={onEdit} className="h-11 md:h-9">
                <Pencil className="size-4" aria-hidden="true" />
                Ubah
            </Button>

            <Button variant="ghost" size="sm" onClick={toggleStatus} disabled={toggling} className="h-11 md:h-9">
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
                    className="text-muted-foreground inline-flex h-11 items-center gap-1.5 px-4 text-sm font-semibold md:h-9"
                    title="Jenis surat sudah dipakai. Nonaktifkan saja."
                >
                    <LockKeyhole className="size-4" aria-hidden="true" />
                    Tidak bisa dihapus
                </span>
            ) : (
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={onDelete}
                    className="text-destructive hover:bg-terlambat-bg hover:text-terlambat-fg h-11 md:h-9"
                >
                    <Trash2 className="size-4" aria-hidden="true" />
                    Hapus
                </Button>
            )}
        </div>
    );
}
