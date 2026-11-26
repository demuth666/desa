import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';

interface RegisterForm {
    name: string;
    nik: string;
    email: string;
    no_hp: string;
    alamat: string;
    password: string;
    password_confirmation: string;
    [key: string]: string;
}

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm<RegisterForm>({
        name: '',
        nik: '',
        email: '',
        no_hp: '',
        alamat: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthLayout title="Buat akun warga" description="Isi data diri Anda untuk mulai mengajukan surat secara mandiri.">
            <Head title="Daftar" />
            <form className="flex flex-col gap-6" onSubmit={submit}>
                <div className="grid gap-5">
                    <p className="text-muted-foreground text-xs font-bold">Data diri</p>

                    <div className="grid gap-2">
                        <Label htmlFor="name">Nama lengkap</Label>
                        <Input
                            id="name"
                            type="text"
                            required
                            autoFocus
                            tabIndex={1}
                            autoComplete="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            disabled={processing}
                            placeholder="Nama sesuai KTP"
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="nik">NIK</Label>
                        <Input
                            id="nik"
                            type="text"
                            required
                            tabIndex={2}
                            inputMode="numeric"
                            pattern="[0-9]{16}"
                            minLength={16}
                            maxLength={16}
                            autoComplete="off"
                            value={data.nik}
                            onChange={(e) => setData('nik', e.target.value)}
                            disabled={processing}
                            placeholder="16 digit sesuai KTP"
                        />
                        <p className="text-muted-foreground text-sm">NIK dipakai untuk mencocokkan permohonan yang diajukan di kantor desa.</p>
                        <InputError message={errors.nik} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="email">Alamat email</Label>
                        <Input
                            id="email"
                            type="email"
                            required
                            tabIndex={3}
                            autoComplete="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            disabled={processing}
                            placeholder="nama@email.com"
                        />
                        <InputError message={errors.email} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="no_hp">Nomor HP</Label>
                        <Input
                            id="no_hp"
                            type="tel"
                            required
                            tabIndex={4}
                            inputMode="tel"
                            autoComplete="tel"
                            value={data.no_hp}
                            onChange={(e) => setData('no_hp', e.target.value)}
                            disabled={processing}
                            placeholder="08xxxxxxxxxx"
                        />
                        <InputError message={errors.no_hp} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="alamat">
                            Alamat <span className="text-muted-foreground font-normal">(opsional)</span>
                        </Label>
                        <Input
                            id="alamat"
                            type="text"
                            tabIndex={5}
                            autoComplete="street-address"
                            value={data.alamat}
                            onChange={(e) => setData('alamat', e.target.value)}
                            disabled={processing}
                            placeholder="Alamat lengkap"
                        />
                        <InputError message={errors.alamat} />
                    </div>

                    <p className="text-muted-foreground mt-1 text-xs font-bold">Keamanan akun</p>

                    <div className="grid gap-2">
                        <Label htmlFor="password">Kata sandi</Label>
                        <Input
                            id="password"
                            type="password"
                            required
                            tabIndex={6}
                            minLength={8}
                            autoComplete="new-password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            disabled={processing}
                            placeholder="Minimal 8 karakter"
                        />
                        <InputError message={errors.password} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="password_confirmation">Ulangi kata sandi</Label>
                        <Input
                            id="password_confirmation"
                            type="password"
                            required
                            tabIndex={7}
                            minLength={8}
                            autoComplete="new-password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            disabled={processing}
                            placeholder="Ketik ulang kata sandi"
                        />
                        <InputError message={errors.password_confirmation} />
                    </div>

                    <Button type="submit" className="mt-1 w-full" tabIndex={8} disabled={processing}>
                        {processing && <LoaderCircle className="size-5 animate-spin" />}
                        Buat akun
                    </Button>
                </div>

                <div className="text-muted-foreground text-center text-sm">
                    Sudah punya akun?{' '}
                    <TextLink href={route('login')} className="font-semibold" tabIndex={9}>
                        Masuk
                    </TextLink>
                </div>
            </form>
        </AuthLayout>
    );
}
