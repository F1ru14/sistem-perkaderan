import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { useNavigate } from 'react-router-dom';
import { z } from 'zod';
import { Alert, FieldError } from '../components/Alert';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorMessage, fieldErrors } from '../lib/api';

const schema = z
    .object({
        current_password: z.string().min(1, 'Password saat ini wajib diisi.'),
        password: z
            .string()
            .refine((v) => new TextEncoder().encode(v).length >= 8 && new TextEncoder().encode(v).length <= 72 && /[A-Za-z]/.test(v) && /\d/.test(v), 'Password harus 8–72 karakter dan memuat huruf serta angka.'),
        password_confirmation: z.string(),
    })
    .refine((data) => data.password === data.password_confirmation, { path: ['password_confirmation'], message: 'Konfirmasi password tidak sama.' });
type FormData = z.infer<typeof schema>;

export default function ChangePasswordPage() {
    const { refresh } = useAuth();
    const navigate = useNavigate();
    const [serverError, setServerError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [sukses, setSukses] = useState('');
    const { register, handleSubmit, formState, reset } = useForm<FormData>({ resolver: zodResolver(schema) });

    const onSubmit = handleSubmit(async (values) => {
        setServerError('');
        setErrors({});
        setSukses('');
        try {
            await api.post('/change-password', values);
            await refresh();
            reset();
            setSukses('Password berhasil diperbarui.');
            navigate('/dasbor', { replace: true });
        } catch (e) {
            setErrors(fieldErrors(e));
            setServerError(errorMessage(e));
        }
    });

    return (
        <div className="min-h-screen flex items-start md:items-center justify-center p-4">
            <div className="w-full max-w-md space-y-3">
                {serverError && <Alert variant="danger">{serverError}</Alert>}
                {sukses && <Alert variant="success">{sukses}</Alert>}
                <div className="card">
                    <h2 className="text-xl font-bold mb-1">Ganti password</h2>
                    <p className="alert alert-warning mb-4">Anda wajib mengganti password sementara sebelum melanjutkan.</p>
                    <form onSubmit={onSubmit} className="space-y-4" noValidate>
                        <div>
                            <label htmlFor="current_password" className="label">Password saat ini</label>
                            <input id="current_password" type="password" autoComplete="current-password" className="input" {...register('current_password')} />
                            <FieldError message={formState.errors.current_password?.message ?? errors.current_password} />
                        </div>
                        <div>
                            <label htmlFor="password" className="label">Password baru</label>
                            <input id="password" type="password" autoComplete="new-password" className="input" {...register('password')} />
                            <p className="field-hint">8–72 karakter, memuat huruf dan angka.</p>
                            <FieldError message={formState.errors.password?.message ?? errors.password} />
                        </div>
                        <div>
                            <label htmlFor="password_confirmation" className="label">Konfirmasi password baru</label>
                            <input id="password_confirmation" type="password" autoComplete="new-password" className="input" {...register('password_confirmation')} />
                            <FieldError message={formState.errors.password_confirmation?.message ?? errors.password_confirmation} />
                        </div>
                        <button type="submit" className="btn btn-primary w-full" disabled={formState.isSubmitting}>
                            {formState.isSubmitting ? 'Menyimpan…' : 'Simpan password'}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    );
}
