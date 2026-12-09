import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';
import { type ManagedVillage } from './types';

interface VillageFormDialogProps {
    village: ManagedVillage | null;
    onClose: () => void;
}

interface VillageFormData {
    kode: string;
    nama: string;
    kecamatan: string;
    is_active: boolean;
    [key: string]: string | boolean;
}

export function VillageFormDialog({ village, onClose }: VillageFormDialogProps) {
    const { data, setData, post, put, processing, errors } = useForm<VillageFormData>({
        kode: village?.kode ?? '',
        nama: village?.nama ?? '',
        kecamatan: village?.kecamatan ?? '',
        is_active: village?.is_active ?? true,
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => onClose(),
        };

        if (village) {
            put(route('desa.update', village.id), options);
        } else {
            post(route('desa.store'), options);
        }
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !processing && onClose()}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{village ? 'Ubah data desa' : 'Tambah desa'}</DialogTitle>
                    <DialogDescription>
                        {village
                            ? 'Perbarui identitas desa. Perubahan nama langsung tampil pada profil pengguna dan daftar permohonan.'
                            : 'Tambahkan desa agar warga dapat memilih desa domisili saat mendaftar dan perangkat desa dapat dikelompokkan.'}
                    </DialogDescription>
                </DialogHeader>

                <form className="space-y-5" onSubmit={submit}>
                    <div className="grid gap-2">
                        <Label htmlFor="nama">Nama desa</Label>
                        <Input
                            id="nama"
                            value={data.nama}
                            onChange={(event) => setData('nama', event.target.value)}
                            disabled={processing}
                            required
                            autoFocus
                            maxLength={120}
                            aria-invalid={errors.nama ? true : undefined}
                            placeholder="Contoh: Desa Sukamaju"
                        />
                        <InputError message={errors.nama} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="kode">Kode desa</Label>
                        <Input
                            id="kode"
                            value={data.kode}
                            onChange={(event) => setData('kode', event.target.value.toUpperCase().replace(/[^A-Z0-9_-]/g, ''))}
                            disabled={processing}
                            required
                            autoCapitalize="characters"
                            autoComplete="off"
                            maxLength={30}
                            aria-invalid={errors.kode ? true : undefined}
                            placeholder="Contoh: SUKAMAJU"
                        />
                        <p className="text-muted-foreground text-sm">Gunakan huruf kapital tanpa spasi agar mudah diidentifikasi.</p>
                        <InputError message={errors.kode} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="kecamatan">
                            Kecamatan <span className="text-muted-foreground font-normal">(opsional)</span>
                        </Label>
                        <Input
                            id="kecamatan"
                            value={data.kecamatan}
                            onChange={(event) => setData('kecamatan', event.target.value)}
                            disabled={processing}
                            maxLength={120}
                            aria-invalid={errors.kecamatan ? true : undefined}
                            placeholder="Contoh: Kecamatan Tanjungsari"
                        />
                        <InputError message={errors.kecamatan} />
                    </div>

                    <div className="border-border bg-muted/40 flex items-start gap-3 rounded-md border p-4">
                        <Checkbox
                            id="is_active"
                            checked={data.is_active}
                            onCheckedChange={(checked) => setData('is_active', checked === true)}
                            disabled={processing}
                            className="mt-0.5"
                        />
                        <div className="space-y-1">
                            <Label htmlFor="is_active" className="cursor-pointer">
                                Aktifkan desa
                            </Label>
                            <p className="text-muted-foreground text-sm leading-relaxed">
                                Desa nonaktif tetap menyimpan riwayat layanan, tetapi tidak muncul pada pilihan pendaftaran warga baru.
                            </p>
                        </div>
                    </div>

                    <DialogFooter className="gap-2">
                        <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />}
                            {village ? 'Simpan perubahan' : 'Tambah desa'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
