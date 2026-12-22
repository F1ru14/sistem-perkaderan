import { zodResolver } from '@hookform/resolvers/zod';
import { useLayoutEffect, useRef, useState } from 'react';
import { useForm } from 'react-hook-form';
import { Link, useNavigate } from 'react-router-dom';
import { z } from 'zod';
import { Alert, FieldError } from '../components/Alert';
import { useAuth } from '../features/auth/AuthContext';
import { errorMessage, fieldErrors } from '../lib/api';
import { animateAuthEntrance } from '../lib/motion';

const schema = z
    .object({
        username: z
            .string()
            .trim()
            .min(3, 'Username harus 3–30 karakter dan hanya memuat huruf, angka, titik, garis bawah, atau tanda hubung.')
            .max(30, 'Username harus 3–30 karakter dan hanya memuat huruf, angka, titik, garis bawah, atau tanda hubung.')
            .regex(/^[A-Za-z0-9._-]+$/, 'Username hanya boleh memuat huruf, angka, titik, garis bawah, atau tanda hubung.'),
        password: z
            .string()
            .refine((v) => new TextEncoder().encode(v).length >= 8 && new TextEncoder().encode(v).length <= 72 && /[A-Za-z]/.test(v) && /\d/.test(v), 'Password harus 8–72 karakter dan memuat huruf serta angka.'),
        password_confirmation: z.string(),
    })
    .refine((data) => data.password === data.password_confirmation, { path: ['password_confirmation'], message: 'Konfirmasi password tidak sama.' });
type FormData = z.infer<typeof schema>;

export default function RegisterPage() {
    const rootRef = useRef<HTMLDivElement>(null);
    const { register: registerUser } = useAuth();
    const navigate = useNavigate();
    const [serverError, setServerError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const { register, handleSubmit, formState } = useForm<FormData>({ resolver: zodResolver(schema) });

    useLayoutEffect(() => {
        if (!rootRef.current) return;
        return animateAuthEntrance(rootRef.current);
    }, []);

    const onSubmit = handleSubmit(async (values) => {
        setServerError('');
        setErrors({});
        try {
            await registerUser({
                username: values.username.trim().toLowerCase(),
                password: values.password,
                password_confirmation: values.password_confirmation,
            });
            navigate('/lengkapi-biodata', { replace: true });
        } catch (e) {
            setErrors(fieldErrors(e));
            setServerError(errorMessage(e, 'Pendaftaran gagal. Periksa kembali isian Anda.'));
        }
    });

    return (
        <div ref={rootRef} className="min-h-screen md:grid md:grid-cols-5">
            <section className="bg-motif-dark text-white px-6 py-8 md:col-span-2 md:p-10">
                <img data-auth-hero src="/images/logo-imm-uinsa.png" alt="IMM UINSA Surabaya" width={250} height={125} className="h-12 w-auto mb-4" />
                <h1 data-auth-hero className="text-2xl md:text-3xl font-bold leading-tight">
                    Platform Digital Perkaderan
                    <br />
                    IMM UINSA Surabaya
                </h1>
            </section>
            <section className="md:col-span-3 flex items-start md:items-center justify-center p-4 md:p-10">
                <div className="w-full max-w-md space-y-3">
                    {serverError && <Alert variant="danger">{serverError}</Alert>}
                    <div data-auth-card className="card">
                        <h2 className="text-xl font-bold mb-1">Daftar sebagai Kader</h2>
                        <p className="muted mb-4">Cukup buat username dan password. Biodata lain diisi setelah masuk.</p>
                        <form onSubmit={onSubmit} className="space-y-4" noValidate>
                            <div>
                                <label htmlFor="username" className="label">Username</label>
                                <input id="username" type="text" autoComplete="username" autoCapitalize="none" spellCheck={false} placeholder="kader" className="input" {...register('username')} />
                                <p className="field-hint">3–30 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.</p>
                                <FieldError message={formState.errors.username?.message ?? errors.username} />
                            </div>
                            <div>
                                <label htmlFor="password" className="label">Password</label>
                                <input id="password" type="password" autoComplete="new-password" placeholder="••••••••" className="input" {...register('password')} />
                                <p className="field-hint">8–72 karakter, memuat huruf dan angka.</p>
                                <FieldError message={formState.errors.password?.message ?? errors.password} />
                            </div>
                            <div>
                                <label htmlFor="password_confirmation" className="label">Konfirmasi password</label>
                                <input id="password_confirmation" type="password" autoComplete="new-password" placeholder="••••••••" className="input" {...register('password_confirmation')} />
                                <FieldError message={formState.errors.password_confirmation?.message ?? errors.password_confirmation} />
                            </div>
                            <button type="submit" className="btn btn-primary w-full" disabled={formState.isSubmitting}>
                                {formState.isSubmitting ? 'Memproses…' : 'Daftar & buat akun'}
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
