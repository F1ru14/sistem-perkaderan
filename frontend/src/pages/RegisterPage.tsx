import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Link, useNavigate } from 'react-router-dom';
import { z } from 'zod';
import { Alert, FieldError } from '../components/Alert';
import { useAuth } from '../features/auth/AuthContext';
import { errorMessage, fieldErrors } from '../lib/api';

const tahunMaks = new Date().getFullYear() + 1;
const schema = z
    .object({
        name: z.string().trim().min(3, 'Nama lengkap wajib diisi (3–100 karakter).').max(100, 'Nama lengkap wajib diisi (3–100 karakter).'),
        email: z.string().email('Format email tidak valid.'),
        nim: z.string().regex(/^[A-Za-z0-9]{5,30}$/, 'NIM harus 5–30 karakter alfanumerik.'),
        angkatan: z.number().int(`Angkatan harus tahun 4 digit antara 2000 dan ${tahunMaks}.`).min(2000, `Angkatan harus tahun 4 digit antara 2000 dan ${tahunMaks}.`).max(tahunMaks, `Angkatan harus tahun 4 digit antara 2000 dan ${tahunMaks}.`),
        whatsapp: z.string().regex(/^(08|628|\+628)\d{7,12}$/, 'Nomor WhatsApp tidak valid. Gunakan format 08… atau 628….'),
        password: z
            .string()
            .refine((v) => new TextEncoder().encode(v).length >= 8 && new TextEncoder().encode(v).length <= 72 && /[A-Za-z]/.test(v) && /\d/.test(v), 'Password harus 8–72 karakter dan memuat huruf serta angka.'),
        password_confirmation: z.string(),
    })
    .refine((data) => data.password === data.password_confirmation, { path: ['password_confirmation'], message: 'Konfirmasi password tidak sama.' });
type FormData = z.infer<typeof schema>;

export default function RegisterPage() {
    const { register: registerUser } = useAuth();
    const navigate = useNavigate();
    const [serverError, setServerError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const { register, handleSubmit, formState } = useForm<FormData>({ resolver: zodResolver(schema), defaultValues: { angkatan: new Date().getFullYear() } });

    const onSubmit = handleSubmit(async (values) => {
        setServerError('');
        setErrors({});
        try {
            await registerUser({ ...values, whatsapp: values.whatsapp.replace(/\s+/g, '') });
            navigate('/onboarding/minat', { replace: true });
        } catch (e) {
            setErrors(fieldErrors(e));
            setServerError(errorMessage(e, 'Pendaftaran gagal. Periksa kembali isian Anda.'));
        }
    });

    return (
        <div className="min-h-screen md:grid md:grid-cols-5">
            <section className="bg-[var(--color-primary)] text-white px-6 py-8 md:col-span-2 md:p-10">
                <img src="/images/logo-imm-uinsa.png" alt="IMM Uinsa Surabaya" width={250} height={125} className="h-12 w-auto mb-4" />
                <p className="text-xs uppercase tracking-wider text-white/75 mb-2">Bidang Perkaderan</p>
                <h1 className="text-2xl md:text-3xl font-bold leading-tight">
                    Platform Digital Perkaderan
                    <br />
                    IMM Uinsa Surabaya
                </h1>
            </section>
            <section className="md:col-span-3 flex items-start md:items-center justify-center p-4 md:p-10">
                <div className="w-full max-w-lg space-y-3">
                    {serverError && <Alert variant="danger">{serverError}</Alert>}
                    <div className="card">
                        <h2 className="text-xl font-bold mb-1">Daftar sebagai Kader</h2>
                        <p className="muted mb-4">Akun langsung aktif setelah biodata valid.</p>
                        <form onSubmit={onSubmit} className="space-y-4" noValidate>
                            <div>
                                <label htmlFor="name" className="label">Nama lengkap</label>
                                <input id="name" autoComplete="name" className="input" {...register('name')} />
                                <FieldError message={formState.errors.name?.message ?? errors.name} />
                            </div>
                            <div>
                                <label htmlFor="email" className="label">Email</label>
                                <input id="email" type="email" inputMode="email" autoComplete="email" className="input" {...register('email')} />
                                <FieldError message={formState.errors.email?.message ?? errors.email} />
                            </div>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label htmlFor="nim" className="label">NIM</label>
                                    <input id="nim" className="input" {...register('nim')} />
                                    <FieldError message={formState.errors.nim?.message ?? errors.nim} />
                                </div>
                                <div>
                                    <label htmlFor="angkatan" className="label">Angkatan</label>
                                    <input id="angkatan" type="number" min="2000" max={tahunMaks} className="input" {...register('angkatan', { valueAsNumber: true })} />
                                    <FieldError message={formState.errors.angkatan?.message ?? errors.angkatan} />
                                </div>
                            </div>
                            <div>
                                <label htmlFor="whatsapp" className="label">Nomor WhatsApp</label>
                                <input id="whatsapp" type="tel" inputMode="tel" autoComplete="tel" placeholder="08xxxxxxxxxx" className="input" {...register('whatsapp')} />
                                <p className="field-hint">Gunakan format 08… atau 628….</p>
                                <FieldError message={formState.errors.whatsapp?.message ?? errors.whatsapp} />
                            </div>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label htmlFor="password" className="label">Password</label>
                                    <input id="password" type="password" autoComplete="new-password" className="input" {...register('password')} />
                                    <p className="field-hint">8–72 karakter, memuat huruf dan angka.</p>
                                    <FieldError message={formState.errors.password?.message ?? errors.password} />
                                </div>
                                <div>
                                    <label htmlFor="password_confirmation" className="label">Konfirmasi password</label>
                                    <input id="password_confirmation" type="password" autoComplete="new-password" className="input" {...register('password_confirmation')} />
                                    <FieldError message={formState.errors.password_confirmation?.message ?? errors.password_confirmation} />
                                </div>
                            </div>
                            <button type="submit" className="btn btn-primary w-full" disabled={formState.isSubmitting}>
                                {formState.isSubmitting ? 'Memproses…' : 'Daftar & pilih minat'}
                            </button>
                        </form>
                        <p className="mt-4 text-sm">
                            Sudah punya akun? <Link to="/masuk">Login</Link> · <Link to="/">Kembali ke halaman informasi</Link>
                        </p>
                    </div>
                </div>
            </section>
        </div>
    );
}
