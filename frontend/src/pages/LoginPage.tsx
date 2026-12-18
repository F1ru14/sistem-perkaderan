import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { z } from 'zod';
import { Alert, FieldError } from '../components/Alert';
import { useAuth } from '../features/auth/AuthContext';
import { errorMessage, fieldErrors } from '../lib/api';

const schema = z.object({
    email: z.string().email('Format email tidak valid.'),
    password: z.string().min(1, 'Password wajib diisi.'),
});
type FormData = z.infer<typeof schema>;

export default function LoginPage() {
    const { login } = useAuth();
    const navigate = useNavigate();
    const location = useLocation();
    const [tampil, setTampil] = useState(false);
    const [serverError, setServerError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const { register, handleSubmit, formState } = useForm<FormData>({ resolver: zodResolver(schema) });

    const onSubmit = handleSubmit(async (values) => {
        setServerError('');
        setErrors({});
        try {
            const user = await login(values.email, values.password);
            if (user.must_change_password) {
                navigate('/ganti-kata-sandi', { replace: true });
                return;
            }
            const from = (location.state as { from?: string } | null)?.from;
            navigate(from && from !== '/masuk' ? from : '/dasbor', { replace: true });
        } catch (e) {
            setErrors(fieldErrors(e));
            setServerError(errorMessage(e, 'Email atau password tidak sesuai.'));
        }
    });

    return (
        <div className="min-h-screen md:grid md:grid-cols-5">
            <section className="bg-[var(--color-primary)] text-white px-6 py-8 md:col-span-2 md:flex md:flex-col md:justify-between md:p-10">
                <div>
                    <img src="/images/logo-imm-uinsa.png" alt="IMM Uinsa Surabaya" width={250} height={125} className="h-12 w-auto mb-4" />
                    <p className="text-xs uppercase tracking-wider text-white/75 mb-2">Bidang Perkaderan</p>
                    <h1 className="text-2xl md:text-3xl font-bold leading-tight">
                        Platform Digital Perkaderan
                        <br />
                        IMM Uinsa Surabaya
                    </h1>
                </div>
                <div className="hidden md:block mt-8">
                    <p className="text-white/85 text-sm leading-relaxed">
                        Pengembangan kader berbasis minat dan pendampingan berkelanjutan. Pilih minat, terhubung dengan Fasilitator, dan jalani siklus pendampingan bersama Mentor.
                    </p>
                </div>
            </section>
            <section className="md:col-span-3 flex items-start md:items-center justify-center p-4 md:p-10">
                <div className="w-full max-w-md space-y-3">
                    {serverError && <Alert variant="danger">{serverError}</Alert>}
                    <div className="card">
                        <h2 className="text-xl font-bold mb-1">Login</h2>
                        <p className="muted mb-4">Gunakan email dan password akun Anda.</p>
                        <form onSubmit={onSubmit} className="space-y-4" noValidate>
                            <div>
                                <label htmlFor="email" className="label">
                                    Email
                                </label>
                                <input id="email" type="email" inputMode="email" autoComplete="email" className="input" {...register('email')} />
                                <FieldError message={formState.errors.email?.message ?? errors.email} />
                            </div>
                            <div>
                                <label htmlFor="password" className="label">
                                    Password
                                </label>
                                <div className="flex gap-2">
                                    <input id="password" type={tampil ? 'text' : 'password'} autoComplete="current-password" className="input" {...register('password')} />
                                    <button type="button" className="btn btn-secondary shrink-0" onClick={() => setTampil((v) => !v)} aria-pressed={tampil} aria-label="Tampilkan atau sembunyikan password">
                                        {tampil ? 'Sembunyi' : 'Tampil'}
                                    </button>
                                </div>
                                <FieldError message={formState.errors.password?.message ?? errors.password} />
                            </div>
                            <button type="submit" className="btn btn-primary w-full" disabled={formState.isSubmitting}>
                                {formState.isSubmitting ? 'Memproses…' : 'Login'}
                            </button>
                        </form>
                        <div className="mt-4 pt-4 border-t border-[var(--color-border)] text-sm space-y-2">
                            <p>
                                Belum punya akun? <Link to="/daftar">Daftar sebagai Kader</Link>
                            </p>
                            <p className="muted">Akun Fasilitator/Mentor/Admin dibuat oleh Admin; lupa password hubungi Admin.</p>
                            <p><Link to="/">← Kembali ke halaman informasi</Link></p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    );
}
