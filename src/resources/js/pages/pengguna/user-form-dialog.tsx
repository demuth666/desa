import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PasswordInput } from '@/components/ui/password-input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { type SelectOption, type UserRole, type VillageOption } from '@/types';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';
import { type ManagedUser } from './types';

const roleOptions: Array<{ value: UserRole; label: string }> = [
    { value: 'bidang_umum', label: 'Bidang Umum' },
    { value: 'admin_bidang', label: 'Admin Bidang' },
    { value: 'perangkat_desa', label: 'Perangkat desa' },
    { value: 'kepala_desa', label: 'Kepala desa' },
    { value: 'admin', label: 'Admin' },
    { value: 'warga', label: 'Warga' },
];

const defaultDivisionOptions: Array<{ value: string; label: string }> = [
    { value: 'pemerintahan', label: 'Kasi Pemerintahan' },
    { value: 'pelayanan', label: 'Kasi Pelayanan' },
    { value: 'kesejahteraan', label: 'Kasi Kesejahteraan' },
    { value: 'umum', label: 'Bidang Umum' },
];

interface UserFormDialogProps {
    user: ManagedUser | null;
    isSelf: boolean;
    villages: VillageOption[];
    divisions?: SelectOption[];
    onClose: () => void;
}

interface UserFormData {
    name: string;
    email: string;
    role: UserRole;
    bidang: string;
    desa_id: string;
    nik: string;
    no_hp: string;
    alamat: string;
    password: string;
    password_confirmation: string;
    [key: string]: string;
}

export function UserFormDialog({ user, isSelf, villages, divisions, onClose }: UserFormDialogProps) {
    const divisionOptions = divisions && divisions.length > 0 ? divisions : defaultDivisionOptions;
    const { data, setData, post, put, processing, errors, transform } = useForm<UserFormData>({
        name: user?.name ?? '',
        email: user?.email ?? '',
        role: user?.role ?? 'perangkat_desa',
        bidang: user?.bidang ?? '',
        desa_id: user?.desa_id ? String(user.desa_id) : '',
        nik: '',
        no_hp: user?.no_hp ?? '',
        alamat: user?.alamat ?? '',
        password: '',
        password_confirmation: '',
    });

    const isAdmin = data.role === 'admin';
    const isWarga = data.role === 'warga';
    const isAdminBidang = data.role === 'admin_bidang';
    const hasExistingNik = Boolean(user && user.nik_tersamar !== '-');

    const changeRole = (role: UserRole) => {
        setData('role', role);

        if (role !== 'warga' && !user) {
            setData('nik', '');
        }

        if (role !== 'admin_bidang') {
            setData('bidang', '');
        }

        if (role === 'admin') {
            setData('desa_id', '');
        }
    };

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        if (user) {
            transform((formData) => ({
                name: formData.name,
                email: formData.email,
                role: formData.role,
                bidang: formData.role === 'admin_bidang' && formData.bidang ? formData.bidang : null,
                desa_id: formData.role === 'admin' ? null : formData.desa_id || null,
                nik: formData.nik,
                no_hp: formData.no_hp,
                alamat: formData.alamat,
            }));

            put(route('pengguna.update', user.id), {
                preserveScroll: true,
                onSuccess: () => onClose(),
            });

            return;
        }

        transform((formData) => ({
            ...formData,
            bidang: formData.role === 'admin_bidang' && formData.bidang ? formData.bidang : null,
            desa_id: formData.role === 'admin' ? null : formData.desa_id || null,
        }));

        post(route('pengguna.store'), {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !processing && onClose()}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] max-w-2xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{user ? 'Ubah data pengguna' : 'Tambah pengguna'}</DialogTitle>
                    <DialogDescription>
                        {user
                            ? 'Perbarui identitas dan peran akun. Kata sandi diubah lewat tombol Reset sandi pada daftar pengguna.'
                            : 'Buat akun untuk admin, perangkat desa, kepala desa, atau warga yang didaftarkan langsung oleh kantor desa.'}
                    </DialogDescription>
                </DialogHeader>

                <form className="space-y-5" onSubmit={submit}>
                    <div className="grid gap-5 sm:grid-cols-2">
                        <div className="grid gap-2 sm:col-span-2">
                            <Label htmlFor="name">Nama lengkap</Label>
                            <Input
                                id="name"
                                value={data.name}
                                onChange={(event) => setData('name', event.target.value)}
                                disabled={processing}
                                required
                                autoFocus
                                maxLength={255}
                                autoComplete="name"
                                aria-invalid={errors.name ? true : undefined}
                                placeholder="Nama sesuai data desa"
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-2 sm:col-span-2">
                            <Label htmlFor="email">Alamat email</Label>
                            <Input
                                id="email"
                                type="email"
                                value={data.email}
                                onChange={(event) => setData('email', event.target.value)}
                                disabled={processing}
                                required
                                maxLength={255}
                                autoComplete="email"
                                aria-invalid={errors.email ? true : undefined}
                                placeholder="nama@email.com"
                            />
                            <p className="text-muted-foreground text-sm">Dipakai untuk masuk ke aplikasi.</p>
                            <InputError message={errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="role">Peran</Label>
                            <Select value={data.role} onValueChange={(value) => changeRole(value as UserRole)} disabled={processing || isSelf}>
                                <SelectTrigger id="role" aria-invalid={errors.role ? true : undefined} aria-required="true">
                                    <SelectValue placeholder="Pilih peran" />
                                </SelectTrigger>
                                <SelectContent>
                                    {roleOptions.map((option) => (
                                        <SelectItem key={option.value} value={option.value}>
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {isSelf ? (
                                <p className="text-muted-foreground text-sm">Peran akun sendiri tidak dapat diubah.</p>
                            ) : (
                                <p className="text-muted-foreground text-sm">Menentukan menu dan hak akses pengguna.</p>
                            )}
                            <InputError message={errors.role} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="no_hp">
                                Nomor HP {!isWarga && <span className="text-muted-foreground font-normal">(opsional)</span>}
                            </Label>
                            <Input
                                id="no_hp"
                                type="tel"
                                value={data.no_hp}
                                onChange={(event) => setData('no_hp', event.target.value)}
                                disabled={processing}
                                required={isWarga}
                                maxLength={20}
                                autoComplete="tel"
                                aria-invalid={errors.no_hp ? true : undefined}
                                placeholder="08xxxxxxxxxx"
                            />
                            <InputError message={errors.no_hp} />
                        </div>

                        {!isAdmin && (
                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="desa_id">Desa</Label>
                                <Select
                                    value={data.desa_id || undefined}
                                    onValueChange={(value) => setData('desa_id', value)}
                                    disabled={processing || villages.length === 0}
                                >
                                    <SelectTrigger id="desa_id" aria-invalid={errors.desa_id ? true : undefined} aria-required="true">
                                        <SelectValue placeholder={villages.length === 0 ? 'Belum ada desa terdaftar' : 'Pilih desa'} />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {villages.map((village) => (
                                            <SelectItem key={village.id} value={String(village.id)}>
                                                {village.is_active === false ? `${village.nama} (nonaktif)` : village.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <p className="text-muted-foreground text-sm">
                                    Pengguna hanya dapat mengajukan atau menangani permohonan surat pada desa yang dipilih.
                                </p>
                                <InputError message={errors.desa_id} />
                            </div>
                        )}

                        {isAdminBidang && (
                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="bidang">
                                    Bidang tugas <span className="text-muted-foreground font-normal">(opsional)</span>
                                </Label>
                                <Select
                                    value={data.bidang || '__all__'}
                                    onValueChange={(value) => setData('bidang', value === '__all__' ? '' : value)}
                                    disabled={processing}
                                >
                                    <SelectTrigger id="bidang">
                                        <SelectValue placeholder="Pilih bidang tugas" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__all__">Semua bidang</SelectItem>
                                        {divisionOptions.map((option) => (
                                            <SelectItem key={option.value} value={option.value}>
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <p className="text-muted-foreground text-sm">
                                    Jika dipilih, admin bidang hanya melihat dan memproses permohonan pada bidang tersebut.
                                </p>
                                <InputError message={errors.bidang} />
                            </div>
                        )}

                        {isWarga && (
                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="nik">
                                    NIK {hasExistingNik && <span className="text-muted-foreground font-normal">(opsional)</span>}
                                </Label>
                                <Input
                                    id="nik"
                                    value={data.nik}
                                    onChange={(event) => setData('nik', event.target.value.replace(/\D/g, '').slice(0, 16))}
                                    disabled={processing}
                                    required={!hasExistingNik}
                                    inputMode="numeric"
                                    maxLength={16}
                                    autoComplete="off"
                                    aria-invalid={errors.nik ? true : undefined}
                                    placeholder={hasExistingNik ? 'Isi untuk mengganti NIK' : '16 digit sesuai KTP'}
                                />
                                <p className="text-muted-foreground text-sm">
                                    {hasExistingNik
                                        ? `NIK saat ini ${user?.nik_tersamar}. Biarkan kosong jika tidak ingin mengubahnya.`
                                        : 'Dipakai untuk mencocokkan akun dengan permohonan yang diajukan di kantor desa.'}
                                </p>
                                <InputError message={errors.nik} />
                            </div>
                        )}

                        <div className="grid gap-2 sm:col-span-2">
                            <Label htmlFor="alamat">
                                Alamat <span className="text-muted-foreground font-normal">(opsional)</span>
                            </Label>
                            <Input
                                id="alamat"
                                value={data.alamat}
                                onChange={(event) => setData('alamat', event.target.value)}
                                disabled={processing}
                                maxLength={255}
                                autoComplete="street-address"
                                aria-invalid={errors.alamat ? true : undefined}
                                placeholder="Alamat lengkap"
                            />
                            <InputError message={errors.alamat} />
                        </div>
                    </div>

                    {!user && (
                        <div className="border-border space-y-5 border-t pt-5">
                            <div>
                                <p className="text-sm font-medium">Kata sandi awal</p>
                                <p className="text-muted-foreground mt-1 text-sm">Sampaikan kata sandi ini kepada pengguna setelah akun dibuat.</p>
                            </div>

                            <div className="grid gap-5 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="password">Kata sandi</Label>
                                    <PasswordInput
                                        id="password"
                                        value={data.password}
                                        onChange={(event) => setData('password', event.target.value)}
                                        disabled={processing}
                                        required
                                        minLength={8}
                                        autoComplete="new-password"
                                        aria-invalid={errors.password ? true : undefined}
                                        placeholder="Minimal 8 karakter"
                                    />
                                    <InputError message={errors.password} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="password_confirmation">Ulangi kata sandi</Label>
                                    <PasswordInput
                                        id="password_confirmation"
                                        value={data.password_confirmation}
                                        onChange={(event) => setData('password_confirmation', event.target.value)}
                                        disabled={processing}
                                        required
                                        minLength={8}
                                        autoComplete="new-password"
                                        aria-invalid={errors.password_confirmation ? true : undefined}
                                        placeholder="Ketik ulang kata sandi"
                                    />
                                    <InputError message={errors.password_confirmation} />
                                </div>
                            </div>
                        </div>
                    )}

                    <DialogFooter className="gap-2">
                        <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />}
                            {user ? 'Simpan perubahan' : 'Tambah pengguna'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
