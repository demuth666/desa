import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SelectOption, type SharedData, type UserRole, type VillageOption } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck, KeyRound, LoaderCircle, LockKeyhole, Pencil, Plus, Power, PowerOff, Trash2, UserRound } from 'lucide-react';
import { useState } from 'react';
import { DeleteUserDialog } from './delete-user-dialog';
import { ResetPasswordDialog } from './reset-password-dialog';
import { type ManagedUser } from './types';
import { UserFormDialog } from './user-form-dialog';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Pengguna', href: '/pengguna' }];

const roleStyles: Record<UserRole, string> = {
    admin: 'bg-primary-soft text-primary',
    bidang_umum: 'bg-selesai-bg text-selesai-fg',
    admin_bidang: 'bg-diproses-bg text-diproses-fg',
    perangkat_desa: 'bg-diproses-bg text-diproses-fg',
    kepala_desa: 'bg-accent-soft text-accent-ink',
    warga: 'bg-muted text-secondary-foreground',
};

interface PenggunaIndexProps {
    users: ManagedUser[];
    divisions?: SelectOption[];
    villages?: VillageOption[];
    filters?: {
        desa_id: string;
    };
}

export default function PenggunaIndex({ users, divisions = [], villages = [], filters }: PenggunaIndexProps) {
    const { auth, flash } = usePage<SharedData>().props;
    const currentUserId = auth.user.id;
    const activeVillageFilter = filters?.desa_id ?? '';

    const [formOpen, setFormOpen] = useState(false);
    const [editing, setEditing] = useState<ManagedUser | null>(null);
    const [resetTarget, setResetTarget] = useState<ManagedUser | null>(null);
    const [deleteTarget, setDeleteTarget] = useState<ManagedUser | null>(null);

    const activeCount = users.filter((user) => user.is_active).length;

    const filterByVillage = (value: string) => {
        router.get(
            route('pengguna.index'),
            value === 'all' ? {} : { desa_id: value },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const openCreate = () => {
        setEditing(null);
        setFormOpen(true);
    };

    const openEdit = (user: ManagedUser) => {
        setEditing(user);
        setFormOpen(true);
    };

    const closeForm = () => {
        setFormOpen(false);
        setEditing(null);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pengguna" />

            <div className="flex min-w-0 flex-1 flex-col gap-8 p-4 md:p-6 lg:p-8">
                <PageHeader
                    title="Pengguna"
                    description="Kelola akun admin, perangkat desa, kepala desa, dan warga. Akun nonaktif tetap tersimpan tetapi tidak bisa masuk."
                    actions={
                        <Button onClick={openCreate} className="w-full sm:w-auto">
                            <Plus className="size-4" aria-hidden="true" />
                            Tambah pengguna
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
                    <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between lg:gap-6">
                        <p className="text-muted-foreground text-sm">
                            <span className="text-foreground font-medium tabular-nums">{users.length}</span> pengguna ·{' '}
                            <span className="text-foreground font-medium tabular-nums">{activeCount}</span> aktif
                        </p>
                        {villages.length > 0 && (
                            <div className="w-full sm:w-64">
                                <Select value={activeVillageFilter || 'all'} onValueChange={filterByVillage}>
                                    <SelectTrigger aria-label="Filter desa pengguna">
                                        <SelectValue placeholder="Semua desa" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua desa</SelectItem>
                                        {villages.map((village) => (
                                            <SelectItem key={village.id} value={String(village.id)}>
                                                {village.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        )}
                    </div>

                    {users.length === 0 ? (
                        <Card>
                            <EmptyState
                                title="Belum ada pengguna"
                                description="Tambahkan akun pertama agar admin dan perangkat desa bisa memakai aplikasi."
                                action={
                                    <Button onClick={openCreate}>
                                        <Plus className="size-4" aria-hidden="true" />
                                        Tambah pengguna
                                    </Button>
                                }
                            />
                        </Card>
                    ) : (
                        <>
                            <div className="hidden min-[1440px]:block">
                                <Table className="min-w-[1080px]">
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Pengguna</TableHead>
                                            <TableHead>Peran</TableHead>
                                            <TableHead>Desa</TableHead>
                                            <TableHead>NIK dan nomor HP</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead className="text-right">Aksi</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {users.map((user) => (
                                            <TableRow key={user.id}>
                                                <TableCell>
                                                    <div className="min-w-0">
                                                        <p className="font-medium">{user.name}</p>
                                                        <p className="text-muted-foreground mt-0.5 text-xs">{user.email}</p>
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="space-y-1">
                                                        <RoleBadge role={user.role} label={user.role_label} />
                                                        {user.bidang_label && user.role === 'admin_bidang' && (
                                                            <p className="text-muted-foreground text-xs">{user.bidang_label}</p>
                                                        )}
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <span className="text-sm">
                                                        {user.role === 'admin' ? 'Semua desa' : (user.desa_nama ?? 'Belum ditetapkan')}
                                                    </span>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="space-y-0.5">
                                                        <p className="text-sm tabular-nums">{user.nik_tersamar}</p>
                                                        <p className="text-muted-foreground text-xs tabular-nums">
                                                            {user.no_hp ?? 'Nomor HP belum diisi'}
                                                        </p>
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <ActiveBadge active={user.is_active} />
                                                </TableCell>
                                                <TableCell>
                                                    <UserActions
                                                        user={user}
                                                        isSelf={user.id === currentUserId}
                                                        onEdit={() => openEdit(user)}
                                                        onResetPassword={() => setResetTarget(user)}
                                                        onDelete={() => setDeleteTarget(user)}
                                                    />
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <ul className="grid gap-3 min-[1440px]:hidden lg:grid-cols-2">
                                {users.map((user) => (
                                    <li key={user.id} className="border-border bg-card shadow-soft rounded-lg border p-5">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="leading-snug font-medium">{user.name}</p>
                                                <p className="text-muted-foreground mt-0.5 truncate text-xs">{user.email}</p>
                                            </div>
                                            <ActiveBadge active={user.is_active} />
                                        </div>

                                        <div className="mt-3 flex flex-wrap items-center gap-2">
                                            <RoleBadge role={user.role} label={user.role_label} />
                                            {user.bidang_label && user.role === 'admin_bidang' && (
                                                <span className="text-muted-foreground text-xs">{user.bidang_label}</span>
                                            )}
                                            <span className="text-muted-foreground text-xs">
                                                · {user.role === 'admin' ? 'Semua desa' : (user.desa_nama ?? 'Desa belum ditetapkan')}
                                            </span>
                                        </div>

                                        <dl className="mt-4 grid grid-cols-2 gap-3 text-sm">
                                            <div>
                                                <dt className="text-muted-foreground text-xs">NIK</dt>
                                                <dd className="mt-0.5 font-medium tabular-nums">{user.nik_tersamar}</dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Nomor HP</dt>
                                                <dd className="mt-0.5 font-medium tabular-nums">{user.no_hp ?? '-'}</dd>
                                            </div>
                                        </dl>

                                        <div className="border-border mt-4 border-t pt-3">
                                            <UserActions
                                                user={user}
                                                isSelf={user.id === currentUserId}
                                                onEdit={() => openEdit(user)}
                                                onResetPassword={() => setResetTarget(user)}
                                                onDelete={() => setDeleteTarget(user)}
                                            />
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}
                </section>
            </div>

            {formOpen && (
                <UserFormDialog
                    user={editing}
                    isSelf={editing?.id === currentUserId}
                    villages={villages}
                    divisions={divisions}
                    onClose={closeForm}
                />
            )}
            {resetTarget && <ResetPasswordDialog user={resetTarget} onClose={() => setResetTarget(null)} />}
            {deleteTarget && <DeleteUserDialog user={deleteTarget} onClose={() => setDeleteTarget(null)} />}
        </AppLayout>
    );
}

function RoleBadge({ role, label }: { role: UserRole; label: string }) {
    return <Badge className={cn('h-6 border-0 px-2.5 text-xs font-medium whitespace-nowrap', roleStyles[role])}>{label}</Badge>;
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

interface UserActionsProps {
    user: ManagedUser;
    isSelf: boolean;
    onEdit: () => void;
    onResetPassword: () => void;
    onDelete: () => void;
}

const actionClassName = 'h-11 w-full justify-center px-2 text-xs min-[1440px]:h-9 min-[1440px]:w-auto min-[1440px]:px-3 min-[1440px]:text-sm';

function UserActions({ user, isSelf, onEdit, onResetPassword, onDelete }: UserActionsProps) {
    const [toggling, setToggling] = useState(false);

    const toggleStatus = () => {
        setToggling(true);
        router.patch(
            route('pengguna.update-status', user.id),
            { is_active: !user.is_active },
            { preserveScroll: true, onFinish: () => setToggling(false) },
        );
    };

    const canDelete = !isSelf && !user.has_history;

    return (
        <div className="grid w-full grid-cols-2 items-center gap-1 min-[1440px]:flex min-[1440px]:w-auto min-[1440px]:flex-wrap min-[1440px]:justify-end min-[1440px]:gap-0.5">
            <Button variant="ghost" size="sm" onClick={onEdit} className={actionClassName}>
                <Pencil className="size-4" aria-hidden="true" />
                Ubah
            </Button>

            <Button variant="ghost" size="sm" onClick={onResetPassword} className={actionClassName}>
                <KeyRound className="size-4" aria-hidden="true" />
                Reset sandi
            </Button>

            <Button
                variant="ghost"
                size="sm"
                onClick={toggleStatus}
                disabled={isSelf || toggling}
                title={isSelf ? 'Akun sendiri tidak dapat dinonaktifkan.' : undefined}
                className={actionClassName}
            >
                {toggling ? (
                    <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                ) : user.is_active ? (
                    <PowerOff className="size-4" aria-hidden="true" />
                ) : (
                    <Power className="size-4" aria-hidden="true" />
                )}
                {toggling ? 'Memproses' : user.is_active ? 'Nonaktifkan' : 'Aktifkan'}
            </Button>

            {canDelete ? (
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={onDelete}
                    className={cn(actionClassName, 'text-destructive hover:bg-terlambat-bg hover:text-terlambat-fg')}
                >
                    <Trash2 className="size-4" aria-hidden="true" />
                    Hapus
                </Button>
            ) : isSelf ? (
                <span
                    className={cn(actionClassName, 'text-muted-foreground inline-flex items-center gap-1.5 font-medium')}
                    title="Akun yang sedang dipakai tidak dapat dihapus."
                >
                    <UserRound className="size-4" aria-hidden="true" />
                    Akun Anda
                </span>
            ) : (
                <span
                    className={cn(actionClassName, 'text-muted-foreground inline-flex items-center gap-1.5 font-medium')}
                    title="Pengguna sudah punya riwayat. Nonaktifkan saja."
                >
                    <LockKeyhole className="size-4" aria-hidden="true" />
                    Terkunci
                </span>
            )}
        </div>
    );
}
