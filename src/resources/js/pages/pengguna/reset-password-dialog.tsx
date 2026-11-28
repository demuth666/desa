import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useForm } from '@inertiajs/react';
import { KeyRound, LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';
import { type ManagedUser } from './types';

interface ResetPasswordDialogProps {
    user: ManagedUser;
    onClose: () => void;
}

interface ResetPasswordForm {
    password: string;
    password_confirmation: string;
    [key: string]: string;
}

export function ResetPasswordDialog({ user, onClose }: ResetPasswordDialogProps) {
    const { data, setData, patch, processing, errors, reset } = useForm<ResetPasswordForm>({
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        patch(route('pengguna.reset-password', user.id), {
            preserveScroll: true,
            onSuccess: () => {
                reset('password', 'password_confirmation');
                onClose();
            },
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !processing && onClose()}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Reset kata sandi</DialogTitle>
                    <DialogDescription>
                        Buat kata sandi baru untuk <strong className="text-foreground font-medium">{user.name}</strong>. Sampaikan kata sandi ini
                        langsung kepada yang bersangkutan.
                    </DialogDescription>
                </DialogHeader>

                <form className="space-y-5" onSubmit={submit}>
                    <div className="grid gap-2">
                        <Label htmlFor="password">Kata sandi baru</Label>
                        <Input
                            id="password"
                            type="password"
                            value={data.password}
                            onChange={(event) => setData('password', event.target.value)}
                            disabled={processing}
                            required
                            autoFocus
                            minLength={8}
                            autoComplete="new-password"
                            aria-invalid={errors.password ? true : undefined}
                            placeholder="Minimal 8 karakter"
                        />
                        <InputError message={errors.password} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="password_confirmation">Ulangi kata sandi baru</Label>
                        <Input
                            id="password_confirmation"
                            type="password"
                            value={data.password_confirmation}
                            onChange={(event) => setData('password_confirmation', event.target.value)}
                            disabled={processing}
                            required
                            minLength={8}
                            autoComplete="new-password"
                            aria-invalid={errors.password_confirmation ? true : undefined}
                            placeholder="Ketik ulang kata sandi baru"
                        />
                        <InputError message={errors.password_confirmation} />
                    </div>

                    <DialogFooter className="gap-2">
                        <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? (
                                <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                            ) : (
                                <KeyRound className="size-4" aria-hidden="true" />
                            )}
                            Simpan kata sandi
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
