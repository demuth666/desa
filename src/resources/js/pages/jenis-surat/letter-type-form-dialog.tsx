import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';
import { type LetterType } from './types';

interface LetterTypeFormDialogProps {
    letterType: LetterType | null;
    onClose: () => void;
}

export function LetterTypeFormDialog({ letterType, onClose }: LetterTypeFormDialogProps) {
    const { data, setData, post, put, processing, errors } = useForm({
        kode: letterType?.kode ?? '',
        nama: letterType?.nama ?? '',
        sla_jam: letterType ? String(letterType.sla_jam) : '',
        is_active: letterType?.is_active ?? true,
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => onClose(),
        };

        if (letterType) {
            put(route('jenis-surat.update', letterType.id), options);
        } else {
            post(route('jenis-surat.store'), options);
        }
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !processing && onClose()}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{letterType ? 'Ubah jenis surat' : 'Tambah jenis surat'}</DialogTitle>
                    <DialogDescription>
                        {letterType
                            ? 'Perbarui nama, kode, atau batas waktu layanan. Perubahan SLA hanya berlaku untuk permohonan baru.'
                            : 'Lengkapi data layanan surat. Jenis surat baru langsung tersedia untuk pengajuan.'}
                    </DialogDescription>
                </DialogHeader>

                <form className="space-y-5" onSubmit={submit}>
                    <div className="grid gap-2">
                        <Label htmlFor="nama">Nama jenis surat</Label>
                        <Input
                            id="nama"
                            value={data.nama}
                            onChange={(event) => setData('nama', event.target.value)}
                            disabled={processing}
                            required
                            autoFocus
                            placeholder="Contoh: Surat Keterangan Domisili"
                        />
                        <InputError message={errors.nama} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="kode">Kode</Label>
                        <Input
                            id="kode"
                            value={data.kode}
                            onChange={(event) => setData('kode', event.target.value.toUpperCase())}
                            disabled={processing}
                            required
                            autoCapitalize="characters"
                            autoComplete="off"
                            maxLength={30}
                            placeholder="Contoh: DOMISILI"
                        />
                        <p className="text-muted-foreground text-sm">
                            Dipakai untuk mencocokkan data saat impor CSV. Gunakan huruf kapital tanpa spasi.
                        </p>
                        <InputError message={errors.kode} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="sla_jam">Batas waktu layanan</Label>
                        <div className="relative">
                            <Input
                                id="sla_jam"
                                type="number"
                                inputMode="numeric"
                                min={1}
                                step={1}
                                value={data.sla_jam}
                                onChange={(event) => setData('sla_jam', event.target.value)}
                                disabled={processing}
                                required
                                className="pr-14"
                                placeholder="24"
                            />
                            <span className="text-muted-foreground pointer-events-none absolute top-1/2 right-4 -translate-y-1/2 text-sm font-semibold">
                                jam
                            </span>
                        </div>
                        <p className="text-muted-foreground text-sm">Dihitung dalam jam kalender. Isi minimal 1 jam.</p>
                        <InputError message={errors.sla_jam} />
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
                                Aktifkan jenis surat
                            </Label>
                            <p className="text-muted-foreground text-sm leading-relaxed">
                                Jenis surat nonaktif tetap tersimpan, tetapi tidak muncul di pilihan pengajuan baru.
                            </p>
                        </div>
                    </div>

                    <DialogFooter className="gap-2">
                        <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="size-4 animate-spin" />}
                            {letterType ? 'Simpan perubahan' : 'Tambah jenis surat'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
