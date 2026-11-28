import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { useForm } from '@inertiajs/react';
import { LoaderCircle, XCircle } from 'lucide-react';
import { type OwnRequestDetail } from './types';

interface CancelRequestDialogProps {
    request: OwnRequestDetail;
    onClose: () => void;
}

export function CancelRequestDialog({ request, onClose }: CancelRequestDialogProps) {
    const { patch, processing } = useForm({});

    const cancel = () => {
        patch(route('permohonan-saya.cancel', request.id), {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !processing && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Batalkan permohonan?</DialogTitle>
                    <DialogDescription>
                        Permohonan <strong className="text-foreground font-medium tabular-nums">{request.nomor}</strong> akan ditandai dibatalkan dan
                        tidak bisa diproses lagi. Tindakan ini tidak bisa diurungkan.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter className="gap-2">
                    <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                        Kembali
                    </Button>
                    <Button type="button" variant="destructive" onClick={cancel} disabled={processing}>
                        {processing ? <LoaderCircle className="size-4 animate-spin" /> : <XCircle className="size-4" aria-hidden="true" />}
                        Ya, batalkan
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
