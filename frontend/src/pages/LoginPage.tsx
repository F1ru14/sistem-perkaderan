import { zodResolver } from '@hookform/resolvers/zod';
import { Eye, EyeOff } from 'lucide-react';
import { useLayoutEffect, useRef, useState } from 'react';
import { useForm } from 'react-hook-form';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { z } from 'zod';
import { Alert, FieldError } from '../components/Alert';
import { useAuth } from '../features/auth/AuthContext';
import { errorMessage, fieldErrors } from '../lib/api';
import { animateAuthEntrance } from '../lib/motion';

const schema = z.object({
    username: z.string().trim().min(1, 'Username wajib diisi.').max(30, 'Username maksimal 30 karakter.'),
    password: z.string().min(1, 'Password wajib diisi.'),
});
type FormData = z.infer<typeof schema>;

export default function LoginPage() {
    const rootRef = useRef<HTMLDivElement>(null);
    const { login } = useAuth();
    const navigate = useNavigate();
    const location = useLocation();
    const [tampil, setTampil] = useState(false);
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
            const user = await login(values.username.trim().toLowerCase(), values.password);
            if (user.must_change_password) {
                navigate('/ganti-kata-sandi', { replace: true });
                return;
            }
            const from = (location.state as { from?: string } | null)?.from;
            if (user.role === 'kader' && !user.profil) {
                navigate('/lengkapi-biodata', { replace: true });
                return;
            }
            if (user.role === 'kader' && !user.onboarding_selesai) {
                navigate('/onboarding', { replace: true });
                return;
            }
            navigate(from && from !== '/masuk' ? from : '/dasbor', { replace: true });
        } catch (e) {
            setErrors(fieldErrors(e));
            setServerError(errorMessage(e, 'Username atau password tidak sesuai.'));
        }
    });

    return (
        <div ref={rootRef} className="min-h-screen md:grid md:grid-cols-5">
            <section className="bg-motif-dark text-white px-6 py-8 md:col-span-2 md:flex md:flex-col md:justify-between md:p-10">
                <div>
                    <img data-auth-hero src="/images/logo-imm-uinsa.png" alt="IMM Uinsa Surabaya" width={250} height={125} className="h-12 w-auto mb-4" />
                    <h1 data-auth-hero className="text-2xl md:text-3xl font-bold leading-tight">
                        Platform Digital Perkaderan
                        <br />
                        IMM Uinsa Surabaya
                    </h1>
                </div>
                <div data-auth-hero className="hidden md:block mt-8">
                    <p className="text-white/85 text-sm leading-relaxed">
                        Pengembangan kader berbasis minat dan pendampingan berkelanjutan. Pilih minat, terhubung dengan Fasilitator, dan jalani siklus pendampingan bersama Mentor.
                    </p>
                </div>
            </section>
            <section className="md:col-span-3 flex items-start md:items-center justify-center p-4 md:p-10">
                <div className="w-full max-w-md space-y-3">
                    {serverError && <Alert variant="danger">{serverError}</Alert>}
                    <div data-auth-card className="card">
                        <h2 className="text-xl font-bold mb-1">Login</h2>
                        <p className="muted mb-4">Gunakan username dan password akun Anda.</p>
                        <form onSubmit={onSubmit} className="space-y-4" noValidate>
                            <div>
                                <label htmlFor="username" className="label">
                                    Username
                                </label>
                                <input id="username" type="text" autoComplete="username" autoCapitalize="none" spellCheck={false} placeholder="kader" className="input" {...register('username')} />
                                <FieldError message={formState.errors.username?.message ?? errors.username} />
                            </div>
                            <div>
                                <label htmlFor="password" className="label">
                                    Password
                                </label>
                                <div className="relative">
                                    <input id="password" type={tampil ? 'text' : 'password'} autoComplete="current-password" placeholder="••••••••" className="input pr-11" {...register('password')} />
                                    <button
                                        type="button"
                                        className="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center text-[var(--color-text-muted)] hover:text-[var(--color-primary)]"
                                        onClick={() => setTampil((v) => !v)}
                                        aria-pressed={tampil}
                                        aria-label={tampil ? 'Sembunyikan password' : 'Tampilkan password'}
                                    >
                                        {tampil ? <EyeOff size={18} aria-hidden="true" /> : <Eye size={18} aria-hidden="true" />}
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
                            <p><Link to="/">← Kembali ke halaman informasi</Link></p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    );
}
