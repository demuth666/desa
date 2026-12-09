import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { router } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { useState } from 'react';
import { type ManagedVillage } from './types';

interface DeleteVillageDialogProps {
    village: ManagedVillage;
    onClose: () => void;
}

export function DeleteVillageDialog({ village, onClose }: DeleteVillageDialogProps) {
    const [deleting, setDeleting] = useState(false);

    const confirmDelete = () => {
        setDeleting(true);
        router.delete(route('desa.destroy', village.id), {
            preserveScroll: true,
            onSuccess: () => onClose(),
            onFinish: () => setDeleting(false),
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !deleting && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Hapus desa</DialogTitle>
                    <DialogDescription>
                        Anda akan menghapus <span className="text-foreground font-medium">{village.nama}</span> ({village.kode}). Tindakan ini tidak
                        dapat dibatalkan.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter className="gap-2">
                    <Button type="button" variant="outline" onClick={onClose} disabled={deleting}>
                        Batal
                    </Button>
                    <Button type="button" variant="destructive" onClick={confirmDelete} disabled={deleting}>
                        {deleting && <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />}
                        Hapus desa
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
