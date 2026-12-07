import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';
import { transitionConfig } from './transitions';
import { type StaffRequestDetail, type TransitionTarget } from './types';

interface StatusActionDialogProps {
    request: StaffRequestDetail;
    transition: TransitionTarget;
    onClose: () => void;
}

interface StatusFormData {
    status: TransitionTarget;
    catatan: string;
    dokumen_revisi_ids: number[];
    [key: string]: string | number[];
}

export function StatusActionDialog({ request, transition, onClose }: StatusActionDialogProps) {
    const copy = transitionConfig[transition];
    const Icon = copy.icon;
    const isRevision = transition === 'perlu_revisi';

    const { data, setData, patch, processing, errors } = useForm<StatusFormData>({
        status: transition,
        catatan: '',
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

        patch(route('permohonan.update-status', request.id), {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !processing && onClose()}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{copy.title}</DialogTitle>
                    <DialogDescription>{copy.description}</DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-5">
                    {errors.status && <InputError message={errors.status} />}

                    {isRevision && request.documents.length > 0 && (
                        <div className="space-y-2">
                            <Label>Tandai dokumen yang perlu diperbaiki (opsional)</Label>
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

                    <div className="grid gap-2">
                        <Label htmlFor="catatan">
                            {isRevision ? 'Pesan revisi untuk pemohon' : `Catatan ${copy.noteRequired ? '' : '(opsional)'}`}
                        </Label>
                        <Textarea
                            id="catatan"
                            value={data.catatan}
                            onChange={(event) => setData('catatan', event.target.value)}
                            disabled={processing}
                            required={copy.noteRequired}
                            maxLength={1000}
                            aria-invalid={errors.catatan ? true : undefined}
                            placeholder={
                                isRevision
                                    ? 'Contoh: Nama pada KK berbeda dengan KTP, atau foto 3x4 belum berlatar merah. Silakan perbaiki profil / unggah ulang.'
                                    : copy.noteRequired
                                      ? 'Contoh: Surat pengantar RT belum dilampirkan.'
                                      : 'Tambahkan keterangan bila diperlukan.'
                            }
                        />
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <p className="text-muted-foreground text-sm leading-relaxed">
                                {copy.noteRequired ? 'Catatan wajib diisi.' : 'Catatan akan tampil di linimasa permohonan.'}
                            </p>
                            <span className="text-muted-foreground text-xs tabular-nums">{data.catatan.length}/1000</span>
                        </div>
                        <InputError message={errors.catatan} />
                    </div>

                    <DialogFooter className="gap-2">
                        <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                            Kembali
                        </Button>
                        <Button type="submit" variant={copy.destructive ? 'destructive' : 'default'} disabled={processing}>
                            {processing ? (
                                <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                            ) : (
                                <Icon className="size-4" aria-hidden="true" />
                            )}
                            {copy.submit}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
