import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { type PhotoBackground, type VillageDivision } from '@/types';
import { useForm } from '@inertiajs/react';
import { LoaderCircle, Plus, Trash2 } from 'lucide-react';
import { type FormEventHandler } from 'react';
import { type LetterType } from './types';

interface LetterTypeFormDialogProps {
    letterType: LetterType | null;
    onClose: () => void;
}

interface LetterTypeFormData {
    kode: string;
    nama: string;
    sla_jam: string;
    bidang: VillageDivision;
    warna_pas_foto: PhotoBackground;
    dokumen_persyaratan: string[];
    is_active: boolean;
    [key: string]: string | string[] | boolean;
}

const divisionOptions: Array<{ value: VillageDivision; label: string }> = [
    { value: 'pelayanan', label: 'Bidang Pelayanan' },
    { value: 'pemerintahan', label: 'Bidang Pemerintahan' },
    { value: 'kesejahteraan', label: 'Bidang Kesejahteraan' },
    { value: 'umum', label: 'Bidang Umum' },
];

const photoBackgroundOptions: Array<{ value: PhotoBackground; label: string }> = [
    { value: 'tidak_perlu', label: 'Tidak diperlukan' },
    { value: 'biru', label: 'Pas Foto 3x4 Latar Biru' },
    { value: 'merah', label: 'Pas Foto 3x4 Latar Merah' },
    { value: 'bebas', label: 'Pas Foto 3x4 (Biru atau Merah)' },
];

const MAX_REQUIREMENTS = 15;

export function LetterTypeFormDialog({ letterType, onClose }: LetterTypeFormDialogProps) {
    const { data, setData, post, put, processing, errors } = useForm<LetterTypeFormData>({
        kode: letterType?.kode ?? '',
        nama: letterType?.nama ?? '',
        sla_jam: letterType ? String(letterType.sla_jam) : '',
        bidang: letterType?.bidang ?? 'pelayanan',
        warna_pas_foto: letterType?.warna_pas_foto ?? 'tidak_perlu',
        dokumen_persyaratan: letterType?.dokumen_persyaratan ?? [],
        is_active: letterType?.is_active ?? true,
    });

    const errorMap = errors as Record<string, string | undefined>;

    const addRequirement = () => {
        if (data.dokumen_persyaratan.length >= MAX_REQUIREMENTS) {
            return;
        }

        setData('dokumen_persyaratan', [...data.dokumen_persyaratan, '']);
    };

    const updateRequirement = (index: number, value: string) => {
        setData(
            'dokumen_persyaratan',
            data.dokumen_persyaratan.map((item, itemIndex) => (itemIndex === index ? value : item)),
        );
    };

    const removeRequirement = (index: number) => {
        setData(
            'dokumen_persyaratan',
            data.dokumen_persyaratan.filter((_, itemIndex) => itemIndex !== index),
        );
    };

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
                            <span className="text-muted-foreground pointer-events-none absolute top-1/2 right-4 -translate-y-1/2 text-sm font-medium">
                                jam
                            </span>
                        </div>
                        <p className="text-muted-foreground text-sm">Dihitung dalam jam kalender. Isi minimal 1 jam.</p>
                        <InputError message={errors.sla_jam} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="bidang">Bidang pengelola</Label>
                            <Select
                                value={data.bidang}
                                onValueChange={(value) => setData('bidang', value as VillageDivision)}
                                disabled={processing}
                            >
                                <SelectTrigger id="bidang">
                                    <SelectValue placeholder="Pilih bidang" />
                                </SelectTrigger>
                                <SelectContent>
                                    {divisionOptions.map((option) => (
                                        <SelectItem key={option.value} value={option.value}>
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.bidang} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="warna_pas_foto">Kebutuhan pas foto 3x4</Label>
                            <Select
                                value={data.warna_pas_foto}
                                onValueChange={(value) => setData('warna_pas_foto', value as PhotoBackground)}
                                disabled={processing}
                            >
                                <SelectTrigger id="warna_pas_foto">
                                    <SelectValue placeholder="Pilih ketentuan pas foto" />
                                </SelectTrigger>
                                <SelectContent>
                                    {photoBackgroundOptions.map((option) => (
                                        <SelectItem key={option.value} value={option.value}>
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.warna_pas_foto} />
                        </div>
                    </div>

                    <div className="space-y-3">
                        <div className="flex items-center justify-between gap-3">
                            <Label>Dokumen persyaratan</Label>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={addRequirement}
                                disabled={processing || data.dokumen_persyaratan.length >= MAX_REQUIREMENTS}
                            >
                                <Plus className="size-4" aria-hidden="true" />
                                Tambah dokumen
                            </Button>
                        </div>

                        {data.dokumen_persyaratan.length === 0 ? (
                            <p className="border-border bg-muted/40 text-muted-foreground rounded-md border p-3.5 text-sm leading-relaxed">
                                Belum ada dokumen persyaratan. Tambahkan jika warga perlu mengunggah berkas saat mengajukan surat ini.
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {data.dokumen_persyaratan.map((requirement, index) => {
                                    const itemError = errorMap[`dokumen_persyaratan.${index}`];

                                    return (
                                        <div key={index} className="space-y-1.5">
                                            <div className="flex items-center gap-2">
                                                <Input
                                                    value={requirement}
                                                    onChange={(event) => updateRequirement(index, event.target.value)}
                                                    disabled={processing}
                                                    required
                                                    maxLength={120}
                                                    aria-label={`Dokumen persyaratan ${index + 1}`}
                                                    aria-invalid={itemError ? true : undefined}
                                                    placeholder="Contoh: Fotokopi KTP"
                                                />
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() => removeRequirement(index)}
                                                    disabled={processing}
                                                    aria-label={`Hapus dokumen persyaratan ${index + 1}`}
                                                    className="text-muted-foreground hover:bg-terlambat-bg hover:text-terlambat-fg shrink-0"
                                                >
                                                    <Trash2 className="size-4" aria-hidden="true" />
                                                </Button>
                                            </div>
                                            <InputError message={itemError} />
                                        </div>
                                    );
                                })}
                            </div>
                        )}

                        <p className="text-muted-foreground text-sm leading-relaxed">
                            Warga wajib mengunggah dokumen ini saat mengajukan surat secara mandiri. Untuk input manual petugas bersifat opsional.
                        </p>
                        <InputError message={errors.dokumen_persyaratan} />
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
