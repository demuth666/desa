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
import { DeleteVillageDialog } from './delete-village-dialog';
import { type ManagedVillage } from './types';
import { VillageFormDialog } from './village-form-dialog';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Desa', href: '/desa' }];

interface DesaIndexProps {
    villages: ManagedVillage[];
}

export default function DesaIndex({ villages }: DesaIndexProps) {
    const { flash } = usePage<SharedData>().props;
    const [formOpen, setFormOpen] = useState(false);
    const [editing, setEditing] = useState<ManagedVillage | null>(null);
    const [deleteTarget, setDeleteTarget] = useState<ManagedVillage | null>(null);

    const activeCount = villages.filter((village) => village.is_active).length;

    const openCreate = () => {
        setEditing(null);
        setFormOpen(true);
    };

    const openEdit = (village: ManagedVillage) => {
        setEditing(village);
        setFormOpen(true);
    };

    const closeForm = () => {
        setFormOpen(false);
        setEditing(null);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Kelola desa" />

            <div className="flex min-w-0 flex-1 flex-col gap-8 p-4 md:p-6 lg:p-8">
                <PageHeader
                    title="Kelola desa"
                    description="Atur daftar desa yang dilayani. Setiap warga, perangkat desa, dan kepala desa terhubung ke desanya masing-masing."
                    actions={
                        <Button onClick={openCreate} className="w-full sm:w-auto">
                            <Plus className="size-4" aria-hidden="true" />
                            Tambah desa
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
                            <span className="text-foreground font-medium tabular-nums">{villages.length}</span> desa ·{' '}
                            <span className="text-foreground font-medium tabular-nums">{activeCount}</span> aktif
                        </p>
                        <p className="text-muted-foreground max-w-lg text-xs leading-relaxed">
                            Desa yang sudah memiliki pengguna atau permohonan tidak dapat dihapus. Nonaktifkan saja agar tidak dipilih saat registrasi
                            baru.
                        </p>
                    </div>

                    {villages.length === 0 ? (
                        <Card>
                            <EmptyState
                                title="Belum ada desa terdaftar"
                                description="Tambahkan desa pertama agar warga dan perangkat desa dapat dikelompokkan berdasarkan wilayahnya."
                                action={
                                    <Button onClick={openCreate}>
                                        <Plus className="size-4" aria-hidden="true" />
                                        Tambah desa
                                    </Button>
                                }
                            />
                        </Card>
                    ) : (
                        <>
                            <div className="hidden lg:block">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Desa</TableHead>
                                            <TableHead>Kode</TableHead>
                                            <TableHead className="text-right">Pengguna</TableHead>
                                            <TableHead className="text-right">Permohonan</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead className="text-right">Aksi</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {villages.map((village) => (
                                            <TableRow key={village.id}>
                                                <TableCell>
                                                    <div className="min-w-0">
                                                        <p className="font-medium">{village.nama}</p>
                                                        <p className="text-muted-foreground mt-0.5 text-xs">
                                                            {village.kecamatan ?? 'Kecamatan belum diisi'}
                                                        </p>
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <span className="bg-muted text-secondary-foreground inline-flex rounded-md px-2 py-0.5 font-mono text-xs font-medium">
                                                        {village.kode}
                                                    </span>
                                                </TableCell>
                                                <TableCell className="text-right tabular-nums">{village.users_count}</TableCell>
                                                <TableCell className="text-right tabular-nums">{village.service_requests_count}</TableCell>
                                                <TableCell>
                                                    <ActiveBadge active={village.is_active} />
                                                </TableCell>
                                                <TableCell>
                                                    <VillageActions
                                                        village={village}
                                                        onEdit={() => openEdit(village)}
                                                        onDelete={() => setDeleteTarget(village)}
                                                    />
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <ul className="grid gap-3 lg:hidden sm:grid-cols-2">
                                {villages.map((village) => (
                                    <li key={village.id} className="border-border bg-card shadow-soft rounded-lg border p-5">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="leading-snug font-medium">{village.nama}</p>
                                                <p className="text-muted-foreground mt-0.5 text-xs">{village.kecamatan ?? 'Kecamatan belum diisi'}</p>
                                            </div>
                                            <ActiveBadge active={village.is_active} />
                                        </div>

                                        <dl className="mt-4 grid grid-cols-3 gap-3 text-sm">
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Kode</dt>
                                                <dd className="mt-0.5 font-mono text-xs font-medium">{village.kode}</dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Pengguna</dt>
                                                <dd className="mt-0.5 font-medium tabular-nums">{village.users_count}</dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Permohonan</dt>
                                                <dd className="mt-0.5 font-medium tabular-nums">{village.service_requests_count}</dd>
                                            </div>
                                        </dl>

                                        <div className="border-border mt-4 border-t pt-3">
                                            <VillageActions
                                                village={village}
                                                onEdit={() => openEdit(village)}
                                                onDelete={() => setDeleteTarget(village)}
                                            />
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}
                </section>
            </div>

            {formOpen && <VillageFormDialog village={editing} onClose={closeForm} />}
            {deleteTarget && <DeleteVillageDialog village={deleteTarget} onClose={() => setDeleteTarget(null)} />}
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

interface VillageActionsProps {
    village: ManagedVillage;
    onEdit: () => void;
    onDelete: () => void;
}

const actionClassName = 'h-11 w-full justify-center px-2 text-xs lg:h-9 lg:w-auto lg:px-3 lg:text-sm';

function VillageActions({ village, onEdit, onDelete }: VillageActionsProps) {
    const [toggling, setToggling] = useState(false);

    const toggleStatus = () => {
        setToggling(true);
        router.patch(
            route('desa.update-status', village.id),
            { is_active: !village.is_active },
            { preserveScroll: true, onFinish: () => setToggling(false) },
        );
    };

    return (
        <div className="grid w-full grid-cols-3 items-center gap-1 lg:flex lg:w-auto lg:flex-wrap lg:justify-end lg:gap-0.5">
            <Button variant="ghost" size="sm" onClick={onEdit} className={actionClassName}>
                <Pencil className="size-4" aria-hidden="true" />
                Ubah
            </Button>

            <Button variant="ghost" size="sm" onClick={toggleStatus} disabled={toggling} className={actionClassName}>
                {toggling ? (
                    <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                ) : village.is_active ? (
                    <PowerOff className="size-4" aria-hidden="true" />
                ) : (
                    <Power className="size-4" aria-hidden="true" />
                )}
                {toggling ? 'Memproses' : village.is_active ? 'Nonaktifkan' : 'Aktifkan'}
            </Button>

            {!village.has_related_data ? (
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={onDelete}
                    className={cn(actionClassName, 'text-destructive hover:bg-terlambat-bg hover:text-terlambat-fg')}
                >
                    <Trash2 className="size-4" aria-hidden="true" />
                    Hapus
                </Button>
            ) : (
                <span
                    className={cn(actionClassName, 'text-muted-foreground inline-flex items-center gap-1.5 font-medium')}
                    title="Desa sudah memiliki pengguna atau permohonan. Nonaktifkan saja."
                >
                    <LockKeyhole className="size-4" aria-hidden="true" />
                    Terkunci
                </span>
            )}
        </div>
    );
}
