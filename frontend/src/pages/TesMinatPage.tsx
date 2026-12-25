import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Link, Navigate, useNavigate } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { Loading, PageHeader } from '../components/Loading';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorCode, errorMessage, fieldErrors } from '../lib/api';
import type { Minat, TesMinatSoal } from '../lib/types';

export default function TesMinatPage() {
    const { user, refresh } = useAuth();
    const navigate = useNavigate();
    const qc = useQueryClient();
    const [indeks, setIndeks] = useState(0);
    const [jawaban, setJawaban] = useState<Record<string, string>>({});
    const [serverError, setServerError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [terkunciServer, setTerkunciServer] = useState(false);

    const { data: soalData, isLoading, error: errorSoal, refetch } = useQuery({
        queryKey: ['tes-minat', 'soal'],
        queryFn: async () => (await api.get('/tes-minat')).data.data as { soal: TesMinatSoal[] },
    });
    const { data: minat, isLoading: loadingMinat } = useQuery({
        queryKey: ['minat'],
        queryFn: async () => (await api.get('/minat')).data.data as Minat[],
    });
    const mutasi = useMutation({
        mutationFn: async (payload: { jawaban: Array<{ soal_id: string; opsi_id: string }> }) =>
            (await api.post('/tes-minat', payload)).data.data as { rekomendasi: unknown[] },
        onSuccess: async () => {
            setServerError('');
            setErrors({});
            await refresh();
            await qc.invalidateQueries({ queryKey: ['tes-minat-hasil'] });
            navigate('/onboarding/tes-minat/hasil', { replace: true });
        },
        onError: (e) => {
            if (errorCode(e) === 'TES_MINAT_TERKUNCI') {
                setTerkunciServer(true);
                setServerError(errorMessage(e, 'Tes Minat tidak dapat diubah setelah onboarding dikirim.'));
                return;
            }
            if (errorCode(e) === 'ONBOARDING_REQUIRED') {
                navigate('/lengkapi-biodata', { replace: true });
                return;
            }
            setErrors(fieldErrors(e));
            setServerError(errorMessage(e, 'Gagal mengirim jawaban Tes Minat. Jawabanmu masih tersimpan.'));
        },
    });

    if (user?.role === 'kader' && !user.profil) return <Navigate to="/lengkapi-biodata" replace />;

    const terkunci = Boolean(user?.onboarding_selesai || terkunciServer);
    if (terkunci) {
        return (
            <div className="space-y-5">
                <PageHeader judul="Tes Minat" teks="Tes Minat tidak dapat diubah setelah onboarding dikirim." />
                <div className="card space-y-4">
                    <Alert variant="info">Tes Minat tidak dapat diubah setelah onboarding dikirim.</Alert>
                    {serverError && <Alert variant="danger">{serverError}</Alert>}
                    <div className="flex flex-wrap gap-2">
                        {user?.tes_minat_selesai && <Link to="/onboarding/tes-minat/hasil" className="btn btn-primary">Lihat hasil</Link>}
                        <Link to="/dasbor" className="btn btn-secondary">Kembali ke beranda</Link>
                    </div>
                </div>
            </div>
        );
    }

    if (isLoading || loadingMinat) return <Loading teks="Memuat Tes Minat…" />;

    if (errorSoal) {
        return (
            <div className="space-y-5">
                <PageHeader judul="Tes Minat" teks="Sebelum memilih minat, kerjakan Tes Minat terlebih dahulu." />
                <div className="card space-y-3">
                    <Alert variant="danger">{errorMessage(errorSoal, 'Gagal memuat Tes Minat.')}</Alert>
                    <button type="button" className="btn btn-primary" onClick={() => refetch()}>Coba lagi</button>
                </div>
            </div>
        );
    }

    const daftarMinat = minat ?? [];
    if (daftarMinat.length === 0) {
        return (
            <div className="space-y-5">
                <PageHeader judul="Tes Minat" teks="Sebelum memilih minat, kerjakan Tes Minat terlebih dahulu." />
                <Alert variant="warning">Belum ada minat aktif. Silakan hubungi Admin Perkaderan.</Alert>
            </div>
        );
    }

    const soal = soalData?.soal ?? [];
    if (soal.length === 0) {
        return (
            <div className="space-y-5">
                <PageHeader judul="Tes Minat" teks="Sebelum memilih minat, kerjakan Tes Minat terlebih dahulu." />
                <Alert variant="warning">Tes Minat belum tersedia. Hubungi Admin Perkaderan.</Alert>
            </div>
        );
    }

    const soalAktif = soal[Math.min(indeks, soal.length - 1)];
    const total = soal.length;
    const terjawab = soal.filter((s) => Boolean(jawaban[s.id])).length;
    const lengkap = terjawab === total;
    const pilihanTeks = (soalId: string, opsiId: string | undefined) =>
        opsiId ? soal.find((s) => s.id === soalId)?.opsi.find((o) => o.id === opsiId)?.teks ?? '-' : '-';

    const kirim = (e: React.FormEvent) => {
        e.preventDefault();
        setServerError('');
        setErrors({});
        if (!lengkap) return;
        mutasi.mutate({
            jawaban: soal.map((s) => ({ soal_id: s.id, opsi_id: jawaban[s.id] })),
        });
    };

    return (
        <div className="space-y-5">
            <PageHeader
                judul="Tes Minat"
                teks="Tidak ada jawaban benar atau salah dan tidak ada batas waktu. Pilih satu opsi yang paling menggambarkan dirimu."
            />
            {serverError && <Alert variant="danger">{serverError}</Alert>}
            <ErrorList errors={errors} />

            <div className="card space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <p className="text-sm font-semibold text-[var(--color-primary)]">Soal {indeks + 1} dari {total}</p>
                    <p className="muted" role="status" aria-live="polite">{terjawab}/{total} soal terjawab</p>
                </div>
                <div className="h-2 w-full overflow-hidden rounded-full bg-[var(--color-surface-muted)]" aria-hidden="true">
                    <div className="h-full rounded-full bg-[var(--color-primary)] transition-[width] duration-200" style={{ width: `${(terjawab / total) * 100}%` }} />
                </div>
                <fieldset>
                    <legend className="text-lg font-bold leading-snug mb-3">{soalAktif.teks}</legend>
                    <div className="space-y-2">
                        {soalAktif.opsi.map((opsi) => {
                            const dipilih = jawaban[soalAktif.id] === opsi.id;
                            return (
                                <label
                                    key={opsi.id}
                                    className={`flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border p-3 transition-colors ${dipilih ? 'border-[var(--color-primary)] bg-[var(--color-primary-soft)]' : 'border-[var(--color-border)] bg-white hover:border-[var(--color-primary)]'}`}
                                >
                                    <input
                                        type="radio"
                                        name={`soal-${soalAktif.id}`}
                                        value={opsi.id}
                                        checked={dipilih}
                                        onChange={() => {
                                            setJawaban((prev) => ({ ...prev, [soalAktif.id]: opsi.id }));
                                            setErrors({});
                                        }}
                                        className="mt-0.5 h-5 w-5 shrink-0 accent-[var(--color-primary)]"
                                    />
                                    <span>{opsi.teks}</span>
                                </label>
                            );
                        })}
                    </div>
                </fieldset>
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <button type="button" className="btn btn-secondary" disabled={indeks === 0} onClick={() => setIndeks((i) => Math.max(0, i - 1))}>
                        Sebelumnya
                    </button>
                    {indeks < total - 1 ? (
                        <button type="button" className="btn btn-primary" onClick={() => setIndeks((i) => Math.min(total - 1, i + 1))}>
                            Berikutnya
                        </button>
                    ) : (
                        <span className="muted text-sm">Semua soal sudah ditampilkan.</span>
                    )}
                </div>
            </div>

            <div className="card space-y-3">
                <h3 className="section-title">Navigasi soal</h3>
                <div className="grid grid-cols-5 gap-2 sm:grid-cols-10" role="group" aria-label="Navigasi nomor soal">
                    {soal.map((s, i) => {
                        const sudah = Boolean(jawaban[s.id]);
                        const aktif = i === indeks;
                        return (
                            <button
                                key={s.id}
                                type="button"
                                onClick={() => setIndeks(i)}
                                aria-current={aktif ? 'step' : undefined}
                                aria-label={`Soal ${i + 1}${sudah ? ', sudah dijawab' : ', belum dijawab'}`}
                                className={`min-h-11 rounded-lg border text-sm font-semibold transition-colors ${aktif ? 'border-[var(--color-primary)] bg-[var(--color-primary)] text-white' : sudah ? 'border-[var(--color-primary)] bg-[var(--color-primary-soft)] text-[var(--color-primary)]' : 'border-[var(--color-border)] bg-white text-[var(--color-text)] hover:border-[var(--color-primary)]'}`}
                            >
                                {i + 1}
                            </button>
                        );
                    })}
                </div>
            </div>

            {lengkap && (
                <div className="card space-y-3">
                    <h3 className="section-title">Ringkasan jawaban</h3>
                    <ol className="space-y-2 text-sm">
                        {soal.map((s, i) => (
                            <li key={s.id} className="flex gap-2">
                                <span className="font-semibold shrink-0">{i + 1}.</span>
                                <span className="muted">{pilihanTeks(s.id, jawaban[s.id])}</span>
                            </li>
                        ))}
                    </ol>
                </div>
            )}

            <form onSubmit={kirim} className="flex flex-wrap gap-2">
                <button type="submit" className="btn btn-primary" disabled={!lengkap || mutasi.isPending}>
                    {mutasi.isPending ? 'Mengirim…' : 'Kirim jawaban'}
                </button>
                {!lengkap && <p className="field-hint self-center">Jawab semua soal Tes Minat sebelum mengirim.</p>}
            </form>
        </div>
    );
}
