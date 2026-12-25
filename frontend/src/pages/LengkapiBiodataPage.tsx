import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { useNavigate } from 'react-router-dom';
import { z } from 'zod';
import { Alert, FieldError } from '../components/Alert';
import { PageHeader } from '../components/Loading';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorMessage, fieldErrors } from '../lib/api';

const tahunMaks = new Date().getFullYear() + 1;
const schema = z.object({
    name: z.string().trim().min(3, 'Nama lengkap wajib diisi (3–100 karakter).').max(100, 'Nama lengkap wajib diisi (3–100 karakter).'),
    email: z.string().trim().email('Format email tidak valid.'),
    nim: z.string().regex(/^[A-Za-z0-9]{5,30}$/, 'NIM harus 5–30 karakter alfanumerik.'),
    angkatan: z.number().int(`Angkatan harus tahun 4 digit antara 2000 dan ${tahunMaks}.`).min(2000, `Angkatan harus tahun 4 digit antara 2000 dan ${tahunMaks}.`).max(tahunMaks, `Angkatan harus tahun 4 digit antara 2000 dan ${tahunMaks}.`),
    whatsapp: z.string().regex(/^(08|628|\+628)\d{7,12}$/, 'Nomor WhatsApp tidak valid. Gunakan format 08… atau 628….'),
});
type FormData = z.infer<typeof schema>;

export default function LengkapiBiodataPage() {
    const { user, refresh } = useAuth();
    const navigate = useNavigate();
    const [serverError, setServerError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const sudahLengkap = Boolean(user?.profil);
    const { register, handleSubmit, formState } = useForm<FormData>({
        resolver: zodResolver(schema),
        defaultValues: {
            name: sudahLengkap ? (user?.name ?? '') : '',
            email: user?.email ?? '',
            nim: user?.profil?.nim ?? '',
            angkatan: user?.profil?.angkatan ?? new Date().getFullYear(),
            whatsapp: user?.profil?.whatsapp ?? '',
        },
    });

    const onSubmit = handleSubmit(async (values) => {
        setServerError('');
        setErrors({});
        try {
            await api.put('/kader/biodata', { ...values, whatsapp: values.whatsapp.replace(/\s+/g, '') });
            await refresh();
            navigate(sudahLengkap ? '/profil' : '/onboarding/tes-minat', { replace: true });
        } catch (e) {
            setErrors(fieldErrors(e));
            setServerError(errorMessage(e, 'Gagal menyimpan biodata. Periksa kembali isian Anda.'));
        }
    });

    return (
        <div className="space-y-5">
            <PageHeader judul={sudahLengkap ? 'Ubah Biodata' : 'Lengkapi Biodata'} teks={sudahLengkap ? 'Perbarui biodata Kader Anda.' : 'Isi biodata Kader sebelum mengerjakan Tes Minat.'} />
            {serverError && <Alert variant="danger">{serverError}</Alert>}
            <div className="card max-w-2xl">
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
                    <div className="flex flex-wrap gap-2">
                        <button type="submit" className="btn btn-primary" disabled={formState.isSubmitting}>
                            {formState.isSubmitting ? 'Menyimpan…' : sudahLengkap ? 'Simpan perubahan' : 'Simpan biodata & mulai tes minat'}
                        </button>
                        {sudahLengkap && (
                            <button type="button" className="btn btn-secondary" onClick={() => navigate('/profil')}>
                                Batal
                            </button>
                        )}
                    </div>
                </form>
            </div>
        </div>
    );
}
