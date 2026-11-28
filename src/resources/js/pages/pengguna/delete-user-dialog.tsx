import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { useForm } from '@inertiajs/react';
import { LoaderCircle, Trash2 } from 'lucide-react';
import { type ManagedUser } from './types';

interface DeleteUserDialogProps {
    user: ManagedUser;
    onClose: () => void;
}

export function DeleteUserDialog({ user, onClose }: DeleteUserDialogProps) {
    const { delete: destroy, processing } = useForm();

    const remove = () => {
        destroy(route('pengguna.destroy', user.id), {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !processing && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Hapus pengguna?</DialogTitle>
                    <DialogDescription>
                        Akun <strong className="text-foreground font-medium">{user.name}</strong> ({user.email}) akan dihapus permanen. Tindakan ini
                        tidak bisa dibatalkan. Akun yang sudah punya riwayat layanan tidak dapat dihapus.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter className="gap-2">
                    <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                        Batal
                    </Button>
                    <Button type="button" variant="destructive" onClick={remove} disabled={processing}>
                        {processing ? (
                            <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                        ) : (
                            <Trash2 className="size-4" aria-hidden="true" />
                        )}
                        Hapus pengguna
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
