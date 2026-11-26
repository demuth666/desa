import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { useForm } from '@inertiajs/react';
import { LoaderCircle, Trash2 } from 'lucide-react';
import { type LetterType } from './types';

interface DeleteLetterTypeDialogProps {
    letterType: LetterType;
    onClose: () => void;
}

export function DeleteLetterTypeDialog({ letterType, onClose }: DeleteLetterTypeDialogProps) {
    const { delete: destroy, processing } = useForm();

    const remove = () => {
        destroy(route('jenis-surat.destroy', letterType.id), {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !processing && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Hapus jenis surat?</DialogTitle>
                    <DialogDescription>
                        <strong className="text-foreground font-semibold">{letterType.nama}</strong> akan dihapus permanen. Tindakan ini tidak bisa
                        dibatalkan.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter className="gap-2">
                    <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                        Batal
                    </Button>
                    <Button type="button" variant="destructive" onClick={remove} disabled={processing}>
                        {processing ? <LoaderCircle className="size-4 animate-spin" /> : <Trash2 className="size-4" aria-hidden="true" />}
                        Hapus jenis surat
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
