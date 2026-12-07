import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/react';
import { AlertCircle, CheckCircle2, LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';
import { type StaffRequestDetail } from './types';

interface VerifyDocumentsDialogProps {
    request: StaffRequestDetail;
    mode: 'approve' | 'revise';
    onClose: () => void;
}

interface VerifyFormData {
    decision: 'approve' | 'revise';
    catatan: string;
    advance: boolean;
    dokumen_revisi_ids: number[];
    [key: string]: string | boolean | number[];
}

export function VerifyDocumentsDialog({ request, mode, onClose }: VerifyDocumentsDialogProps) {
    const isRevise = mode === 'revise';

    const { data, setData, post, processing, errors } = useForm<VerifyFormData>({
        decision: mode,
        catatan: '',
        advance: true,
        dokumen_revisi_ids: [],
    });

    const toggleDoc = (docId: number, checked: boolean) => {
        setData(
            'dokumen_revisi_ids',
            checked ? [...data.dokumen_revisi_ids, docId] : data.dokumen_revisi_ids.filter((id) => id !== docId),
        );
    };

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        post(route('permohonan.verify-documents', request.id), {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !processing && onClose()}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{isRevise ? 'Minta revisi berkas ke pemohon' : 'Verifikasi dokumen sesuai'}</DialogTitle>
                    <DialogDescription>
                        {isRevise
                            ? 'Beritahu pemohon kesalahan nama, angka, atau dokumen yang harus diunggah ulang.'
                            : 'Pastikan identitas pemohon serta dokumen persyaratan sudah lengkap dan sesuai sebelum diteruskan ke admin bidang.'}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-5">
                    {isRevise && request.documents.length > 0 && (
                        <div className="space-y-2">
                            <Label>Pilih berkas yang bermasalah (opsional)</Label>
                            <div className="border-border divide-border divide-y rounded-md border">
                                {request.documents.map((doc) => (
                                    <label key={doc.id} className="flex cursor-pointer items-center gap-3 p-3 text-sm">
                                        <Checkbox
                                            checked={data.dokumen_revisi_ids.includes(doc.id)}
                                            onCheckedChange={(checked) => toggleDoc(doc.id, checked === true)}
                                            disabled={processing}
                                        />
                                        <span className="min-w-0 flex-1 truncate">{doc.nama_dokumen}</span>
                                    </label>
                                ))}
                            </div>
                        </div>
                    )}

                    {!isRevise && (request.status === 'diterima' || request.status === 'perlu_revisi') && (
                        <label className="border-border bg-muted/40 flex cursor-pointer items-start gap-3 rounded-md border p-3.5">
                            <Checkbox
                                checked={data.advance}
                                onCheckedChange={(checked) => setData('advance', checked === true)}
                                disabled={processing}
                                className="mt-0.5"
                            />
                            <div className="space-y-0.5">
                                <span className="text-sm font-medium">Langsung teruskan ke {request.bidang_label ?? 'Admin Bidang'}</span>
                                <p className="text-muted-foreground text-xs leading-relaxed">
                                    Status permohonan otomatis berubah menjadi Diproses agar bidang terkait bisa menindaklanjuti.
                                </p>
                            </div>
                        </label>
                    )}

                    <div className="grid gap-2">
                        <Label htmlFor="verify-catatan">
                            {isRevise ? 'Pesan revisi untuk pemohon' : 'Catatan verifikasi (opsional)'}
                        </Label>
                        <Textarea
                            id="verify-catatan"
                            value={data.catatan}
                            onChange={(event) => setData('catatan', event.target.value)}
                            disabled={processing}
                            required={isRevise}
                            maxLength={1000}
                            aria-invalid={errors.catatan ? true : undefined}
                            placeholder={
                                isRevise
                                    ? 'Contoh: Foto KTP buram dan nama pemohon belum sesuai dengan KTP. Mohon perbaiki profil dan unggah ulang.'
                                    : 'Contoh: Seluruh persyaratan KTP, KK, dan pengantar RT sesuai.'
                            }
                        />
                        <InputError message={errors.catatan} />
                    </div>

                    <DialogFooter className="gap-2">
                        <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? (
                                <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                            ) : isRevise ? (
                                <AlertCircle className="size-4" aria-hidden="true" />
                            ) : (
                                <CheckCircle2 className="size-4" aria-hidden="true" />
                            )}
                            {isRevise ? 'Kirim pesan revisi' : 'Konfirmasi dokumen sesuai'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
