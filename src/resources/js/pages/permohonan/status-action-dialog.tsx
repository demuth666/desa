import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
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

export function StatusActionDialog({ request, transition, onClose }: StatusActionDialogProps) {
    const copy = transitionConfig[transition];
    const Icon = copy.icon;

    const { data, setData, patch, processing, errors } = useForm({
        status: transition,
        catatan: '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        patch(route('permohonan.update-status', request.id), {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !processing && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{copy.title}</DialogTitle>
                    <DialogDescription>{copy.description}</DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-5">
                    {errors.status && <InputError message={errors.status} />}

                    <div className="grid gap-2">
                        <Label htmlFor="catatan">Catatan {copy.noteRequired ? '' : '(opsional)'}</Label>
                        <Textarea
                            id="catatan"
                            value={data.catatan}
                            onChange={(event) => setData('catatan', event.target.value)}
                            disabled={processing}
                            required={copy.noteRequired}
                            maxLength={1000}
                            aria-invalid={errors.catatan ? true : undefined}
                            placeholder={
                                copy.noteRequired ? 'Contoh: Surat pengantar RT belum dilampirkan.' : 'Tambahkan keterangan bila diperlukan.'
                            }
                        />
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <p className="text-muted-foreground text-sm leading-relaxed">
                                {copy.noteRequired ? 'Alasan penolakan wajib diisi.' : 'Catatan akan tampil di linimasa permohonan.'}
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
