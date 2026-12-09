import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PasswordInput } from '@/components/ui/password-input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AuthLayout from '@/layouts/auth-layout';
import { type VillageOption } from '@/types';

interface RegisterProps {
    villages: VillageOption[];
}

interface RegisterForm {
    name: string;
    nik: string;
    desa_id: string;
    email: string;
    no_hp: string;
    alamat: string;
    password: string;
    password_confirmation: string;
    [key: string]: string;
}

export default function Register({ villages = [] }: RegisterProps) {
    const { data, setData, post, processing, errors, reset } = useForm<RegisterForm>({
        name: '',
        nik: '',
        desa_id: villages.length === 1 ? String(villages[0].id) : '',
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
        <AuthLayout title="Buat akun warga" description="Isi data diri Anda dan pilih desa domisili untuk mulai mengajukan surat secara mandiri">
            <Head title="Daftar" />
            <form className="flex flex-col gap-6" onSubmit={submit}>
                <div className="grid gap-5">
                    <p className="text-accent-ink text-[11px] font-medium">Data diri</p>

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
                            onChange={(e) => setData('nik', e.target.value.replace(/\D/g, '').slice(0, 16))}
                            disabled={processing}
                            placeholder="16 digit sesuai KTP"
                        />
                        <p className="text-muted-foreground text-sm">NIK dipakai untuk mencocokkan permohonan yang diajukan di kantor desa.</p>
                        <InputError message={errors.nik} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="desa_id">Desa domisili</Label>
                        <Select
                            value={data.desa_id || undefined}
                            onValueChange={(value) => setData('desa_id', value)}
                            disabled={processing || villages.length === 0}
                        >
                            <SelectTrigger
                                id="desa_id"
                                tabIndex={3}
                                aria-invalid={errors.desa_id ? true : undefined}
                                aria-required="true"
                            >
                                <SelectValue placeholder={villages.length === 0 ? 'Belum ada desa aktif' : 'Pilih desa Anda'} />
                            </SelectTrigger>
                            <SelectContent>
                                {villages.map((village) => (
                                    <SelectItem key={village.id} value={String(village.id)}>
                                        {village.kecamatan ? `${village.nama} — ${village.kecamatan}` : village.nama}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <p className="text-muted-foreground text-sm">Permohonan surat yang Anda ajukan akan masuk ke kantor desa yang dipilih.</p>
                        <InputError message={errors.desa_id} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="email">Alamat email</Label>
                        <Input
                            id="email"
                            type="email"
                            required
                            tabIndex={4}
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
                            tabIndex={5}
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
                            tabIndex={6}
                            autoComplete="street-address"
                            value={data.alamat}
                            onChange={(e) => setData('alamat', e.target.value)}
                            disabled={processing}
                            placeholder="Dusun, RT/RW, atau nama jalan"
                        />
                        <InputError message={errors.alamat} />
                    </div>

                    <p className="text-accent-ink mt-1 text-[11px] font-medium">Keamanan akun</p>

                    <div className="grid gap-2">
                        <Label htmlFor="password">Kata sandi</Label>
                        <PasswordInput
                            id="password"
                            required
                            tabIndex={7}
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
                        <PasswordInput
                            id="password_confirmation"
                            required
                            tabIndex={8}
                            minLength={8}
                            autoComplete="new-password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            disabled={processing}
                            placeholder="Ketik ulang kata sandi"
                        />
                        <InputError message={errors.password_confirmation} />
                    </div>

                    <Button type="submit" className="mt-1 w-full" tabIndex={9} disabled={processing || villages.length === 0}>
                        {processing && <LoaderCircle className="size-5 animate-spin" />}
                        Buat akun
                    </Button>
                </div>

                <div className="text-muted-foreground text-center text-sm">
                    Sudah punya akun?{' '}
                    <TextLink href={route('login')} className="font-medium" tabIndex={10}>
                        Masuk
                    </TextLink>
                </div>
            </form>
        </AuthLayout>
    );
}
