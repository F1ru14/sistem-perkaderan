import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Link, Navigate, useNavigate } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { Loading, PageHeader } from '../components/Loading';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal } from '../lib/format';
import type { FasilitatorTersedia, KaderMinat, Minat, PendampinganSummary } from '../lib/types';

interface Pilihan {
    motivasi: string;
    tujuan: string[];
}

export default function OnboardingPage() {
    const { user, refresh } = useAuth();
    const navigate = useNavigate();
    const qc = useQueryClient();
    const [dipilih, setDipilih] = useState<string[]>([]);
    const [data, setData] = useState<Record<string, Pilihan>>({});
    const [fasilitatorId, setFasilitatorId] = useState('');
    const [serverError, setServerError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [berhasil, setBerhasil] = useState<PendampinganSummary | null>(null);

    const { data: minat, isLoading } = useQuery({
        queryKey: ['minat'],
        queryFn: async () => (await api.get('/minat')).data.data as Minat[],
    });
    const { data: fasilitator } = useQuery({
        queryKey: ['fasilitator-tersedia'],
        queryFn: async () => (await api.get('/kader/fasilitator-tersedia')).data.data as FasilitatorTersedia[],
    });
    const { data: terkini, isLoading: loadingTerkini } = useQuery({
        queryKey: ['pendampingan', 'kader'],
        enabled: Boolean(user?.onboarding_selesai),
        queryFn: async () => (await api.get('/pendampingan', { params: { per_page: 100 } })).data.data as PendampinganSummary[],
    });

    const mutasi = useMutation({
        mutationFn: async (payload: unknown) => (await api.post('/kader/permintaan-pendampingan', payload)).data.data as PendampinganSummary,
        onSuccess: async (res) => {
            setBerhasil(res);
            setServerError('');
            setErrors({});
            setDipilih([]);
            setData({});
            setFasilitatorId('');
            await refresh();
            qc.invalidateQueries({ queryKey: ['pendampingan'] });
            qc.invalidateQueries({ queryKey: ['dasbor'] });
        },
        onError: (e) => {
            setErrors(fieldErrors(e));
            setServerError(errorMessage(e));
        },
    });

    const daftar = minat ?? [];
    const kandidatFasilitator = fasilitator ?? [];
    const terbaru = (terkini ?? []).slice().sort((a, b) => b.created_at.localeCompare(a.created_at))[0];
    const bisaAjukanUlang = Boolean(user?.onboarding_selesai && terbaru && ['ditolak', 'dibatalkan'].includes(terbaru.status));
    const sudahMengirim = Boolean(user?.onboarding_selesai && !berhasil && !bisaAjukanUlang);
    const daftarMinatTersimpan: KaderMinat[] = terbaru?.kader_minat ?? [];
    const rumpunDiminta = Array.from(new Set(
        (bisaAjukanUlang && daftarMinatTersimpan.length > 0
            ? daftarMinatTersimpan.map((km) => km.minat?.rumpun)
            : daftar.filter((m) => dipilih.includes(m.id)).map((m) => m.rumpun)
        ).filter((r): r is string => Boolean(r)),
    )).sort();
    const semuaFasilitator = kandidatFasilitator.filter((f) => rumpunDiminta.every((r) => f.rumpun.includes(r)));

    if (user?.role === 'kader' && !user.profil) return <Navigate to="/lengkapi-biodata" replace />;
    if (isLoading || (user?.onboarding_selesai && loadingTerkini && !berhasil)) return <Loading />;

    if (berhasil) {
        return (
            <div className="space-y-5">
                <PageHeader judul="Onboarding Selesai" teks="Status permintaan pendampinganmu sudah tercatat." />
                <div className="card space-y-4">
                    <Alert variant="success">
                        {berhasil.status === 'menunggu'
                            ? 'Onboarding selesai. Status permintaanmu: Menunggu respons'
                            : 'Onboarding selesai. Status permintaanmu: Belum terhubung'}
                    </Alert>
                    <div>
                        <h3 className="section-title mb-2">Minat yang dipilih</h3>
                        <ul className="space-y-2">
                            {berhasil.kader_minat.map((km) => (
                                <li key={km.id} className="flex flex-wrap items-center gap-2">
                                    <span className="font-semibold">{km.minat?.nama}</span>
                                    {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                                </li>
                            ))}
                        </ul>
                    </div>
                    <p>
                        Fasilitator:{' '}
                        <strong>{berhasil.fasilitator?.nama ?? 'Belum terhubung, Admin akan menugaskan Fasilitator.'}</strong>
                    </p>
                    <div className="flex flex-wrap items-center gap-2">
                        <StatusBadge status={berhasil.status} />
                        <span className="muted">Dikirim {formatTanggal(berhasil.created_at)}</span>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Link to="/dasbor" className="btn btn-primary">Buka beranda</Link>
                        <Link to={`/pendampingan/${berhasil.id}`} className="btn btn-secondary">Lihat detail</Link>
                    </div>
                </div>
            </div>
        );
    }

    if (sudahMengirim && terbaru) {
        return (
            <div className="space-y-5">
                <PageHeader judul="Orientasi Minat" teks="Permintaan pendampinganmu sudah dikirim." aksi={<Link to="/dasbor" className="btn btn-primary btn-sm">Buka beranda</Link>} />
                <div className="card space-y-4">
                    <div className="flex flex-wrap items-center gap-2">
                        <StatusBadge status={terbaru.status} />
                        <span className="muted">Dikirim {formatTanggal(terbaru.created_at)}</span>
                    </div>
                    <div>
                        <h3 className="section-title mb-2">Minat yang dipilih</h3>
                        <ul className="space-y-2">
                            {terbaru.kader_minat.map((km) => (
                                <li key={km.id}>
                                    <span className="font-semibold">{km.minat?.nama}</span>{' '}
                                    {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                                </li>
                            ))}
                        </ul>
                    </div>
                    <p>Fasilitator: <strong>{terbaru.fasilitator?.nama ?? 'Belum terhubung'}</strong></p>
                    {terbaru.alasan_pembatalan && <Alert variant="danger">Alasan pembatalan: {terbaru.alasan_pembatalan}</Alert>}
                    <div className="flex flex-wrap gap-2">
                        <Link to={`/pendampingan/${terbaru.id}`} className="btn btn-secondary">Lihat detail pendampingan</Link>
                    </div>
                </div>
            </div>
        );
    }

    const toggle = (id: string) => {
        const next = dipilih.includes(id)
            ? dipilih.filter((x) => x !== id)
            : dipilih.length >= 3 ? dipilih : [...dipilih, id];
        setDipilih(next);
        if (fasilitatorId) {
            const rumpunBaru = Array.from(new Set(daftar.filter((m) => next.includes(m.id)).map((m) => m.rumpun)));
            const fas = kandidatFasilitator.find((f) => f.id === fasilitatorId);
            if (!fas || !rumpunBaru.every((r) => fas.rumpun.includes(r))) {
                setFasilitatorId('');
            }
        }
    };
    const ubah = (id: string, patch: Partial<Pilihan>) => {
        setData((prev) => {
            const base: Pilihan = prev[id] ?? { motivasi: '', tujuan: [''] };
            return { ...prev, [id]: { ...base, ...patch } };
        });
    };

    const kirimUlang = (e: React.FormEvent) => {
        e.preventDefault();
        setServerError('');
        setErrors({});
        mutasi.mutate({ fasilitator_id: fasilitatorId || null });
    };

    const kirim = (e: React.FormEvent) => {
        e.preventDefault();
        setServerError('');
        setErrors({});
        mutasi.mutate({
            fasilitator_id: fasilitatorId || null,
            minat: dipilih.map((id) => ({
                minat_id: id,
                motivasi: (data[id]?.motivasi ?? '').trim(),
                tujuan_awal: (data[id]?.tujuan ?? ['']).map((t) => t.trim()).filter(Boolean),
            })),
        });
    };

    const pilihanFasilitator = (
        <div className="card space-y-3">
            <h3 className="section-title">Pilih satu Fasilitator</h3>
            <p className="muted text-sm">Satu Fasilitator mendampingi seluruh minatmu. Pilihan di bawah hanya Fasilitator yang cakupan rumpunnya mencakup semua rumpun minat yang dipilih.</p>
            <div>
                <label htmlFor="fasilitator" className="label">Fasilitator</label>
                <select id="fasilitator" className="input" value={fasilitatorId} onChange={(e) => setFasilitatorId(e.target.value)}>
                    <option value="">Tanpa preferensi (rekomendasi sistem)</option>
                    {semuaFasilitator.map((f) => (
                        <option key={f.id} value={f.id}>
                            {f.nama} · beban {f.beban_aktif}/{f.kapasitas} Kader aktif
                        </option>
                    ))}
                </select>
                {semuaFasilitator.length === 0 && (
                    <p className="field-hint">
                        {rumpunDiminta.length > 0
                            ? 'Belum ada Fasilitator tersedia untuk rumpun minat yang dipilih. Pilih "Tanpa preferensi" agar Admin menugaskan.'
                            : 'Belum ada Fasilitator tersedia. Pilih "Tanpa preferensi" agar Admin menugaskan.'}
                    </p>
                )}
                <FieldErrorText message={errors.fasilitator_id} />
            </div>
        </div>
    );

    if (bisaAjukanUlang && terbaru) {
        return (
            <div className="space-y-5">
                <PageHeader
                    judul="Pilih Ulang Fasilitator"
                    teks={`Permintaan sebelumnya ${terbaru.status === 'ditolak' ? 'ditolak' : 'dibatalkan'}. Minat yang sudah tersimpan dipakai ulang.`}
                />
                {serverError && <Alert variant="danger">{serverError}</Alert>}
                <ErrorList errors={errors} />
                <div className="card space-y-3">
                    <h3 className="section-title">Minat tersimpan</h3>
                    <div className="space-y-3">
                        {daftarMinatTersimpan.map((km) => (
                            <div key={km.id} className="card card-sm">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-semibold">{km.minat?.nama}</span>
                                    {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                                </div>
                                <p className="muted text-sm mt-1">Motivasi: {km.motivasi}</p>
                            </div>
                        ))}
                    </div>
                    {terbaru.alasan_penolakan && <Alert variant="danger">Alasan penolakan: {terbaru.alasan_penolakan}</Alert>}
                    {terbaru.alasan_pembatalan && <Alert variant="danger">Alasan pembatalan: {terbaru.alasan_pembatalan}</Alert>}
                </div>
                <form onSubmit={kirimUlang} className="space-y-5">
                    {pilihanFasilitator}
                    <div className="flex flex-wrap gap-2">
                        <button type="submit" className="btn btn-primary" disabled={mutasi.isPending}>
                            {mutasi.isPending ? 'Mengirim…' : 'Ajukan permintaan baru'}
                        </button>
                        <Link to="/dasbor" className="btn btn-secondary">Kembali ke beranda</Link>
                    </div>
                </form>
            </div>
        );
    }

    const kelompok = daftar.reduce<Record<string, Minat[]>>((acc, m) => {
        acc[m.rumpun] = [...(acc[m.rumpun] ?? []), m];
        return acc;
    }, {});

    return (
        <div className="space-y-6">
            <PageHeader judul="Orientasi Minat" teks="Pilih 1–3 minat aktif, isi motivasi dan tujuan awal, lalu pilih satu Fasilitator yang mencakup rumpun minatmu." />
            {serverError && <Alert variant="danger">{serverError}</Alert>}
            <ErrorList errors={errors} />

            {daftar.length === 0 ? (
                <Alert variant="warning">Belum ada minat aktif. Silakan hubungi Admin Perkaderan.</Alert>
            ) : (
                <form onSubmit={kirim} className="space-y-6">
                    <div className="card">
                        <div className="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <h3 className="section-title">Pilih 1–3 minat</h3>
                            <span className="chip">{dipilih.length}/3 dipilih</span>
                        </div>
                        <div className="space-y-5">
                            {Object.entries(kelompok).map(([rumpun, items]) => (
                                <fieldset key={rumpun}>
                                    <legend className="font-semibold mb-2">{items[0]?.rumpun_label ?? rumpun}</legend>
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        {items.map((m) => {
                                            const aktif = dipilih.includes(m.id);
                                            const penuh = dipilih.length >= 3 && !aktif;
                                            const p = data[m.id] ?? { motivasi: '', tujuan: [''] };
                                            return (
                                                <div key={m.id} className={`card card-sm ${aktif ? 'border-[var(--color-primary)] bg-[var(--color-primary-soft)]' : ''} ${penuh ? 'opacity-60' : ''}`}>
                                                    <label className="flex items-start gap-3 cursor-pointer min-h-11">
                                                        <input type="checkbox" checked={aktif} disabled={penuh} onChange={() => toggle(m.id)} className="mt-1 w-5 h-5 accent-[var(--color-primary)]" />
                                                        <span>
                                                            <span className="flex flex-wrap items-center gap-2">
                                                                <span className="font-semibold">{m.nama}</span>
                                                                <RumpunBadge rumpun={m.rumpun} />
                                                            </span>
                                                            <span className="block muted mt-0.5">{m.deskripsi}</span>
                                                            {penuh && <span className="block field-hint mt-1">Maksimal 3 minat</span>}
                                                        </span>
                                                    </label>
                                                    {aktif && (
                                                        <div className="mt-3 pt-3 border-t border-[var(--color-border)] space-y-3">
                                                            <div>
                                                                <label htmlFor={`motivasi-${m.id}`} className="label">Motivasi (maks. 300 karakter)</label>
                                                                <textarea
                                                                    id={`motivasi-${m.id}`}
                                                                    maxLength={300}
                                                                    required
                                                                    className="input"
                                                                    value={p.motivasi}
                                                                    onChange={(e) => ubah(m.id, { motivasi: e.target.value })}
                                                                />
                                                            </div>
                                                            <div className="space-y-2">
                                                                <span className="label">Tujuan awal (1–3, masing-masing maks. 200 karakter)</span>
                                                                {p.tujuan.map((t, idx) => (
                                                                    <div key={idx} className="flex gap-2">
                                                                        <input
                                                                            type="text"
                                                                            maxLength={200}
                                                                            required={idx === 0}
                                                                            placeholder={`Tujuan ${idx + 1}`}
                                                                            aria-label={`Tujuan ${idx + 1} untuk ${m.nama}`}
                                                                            className="input"
                                                                            value={t}
                                                                            onChange={(e) => {
                                                                                const baru = [...p.tujuan];
                                                                                baru[idx] = e.target.value;
                                                                                ubah(m.id, { tujuan: baru });
                                                                            }}
                                                                        />
                                                                        {p.tujuan.length > 1 && (
                                                                            <button
                                                                                type="button"
                                                                                className="btn btn-secondary btn-sm"
                                                                                onClick={() => ubah(m.id, { tujuan: p.tujuan.filter((_, i) => i !== idx) })}
                                                                            >
                                                                                Hapus
                                                                            </button>
                                                                        )}
                                                                    </div>
                                                                ))}
                                                                {p.tujuan.length < 3 && (
                                                                    <button
                                                                        type="button"
                                                                        className="btn btn-secondary btn-sm"
                                                                        onClick={() => ubah(m.id, { tujuan: [...p.tujuan, ''] })}
                                                                    >
                                                                        Tambah tujuan
                                                                    </button>
                                                                )}
                                                            </div>
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        })}
                                    </div>
                                </fieldset>
                            ))}
                        </div>
                        {dipilih.length >= 3 && <p className="field-hint mt-3">Batas 3 minat sudah tercapai. Hapus salah satu minat untuk memilih yang lain.</p>}
                    </div>

                    {pilihanFasilitator}

                    <div className="flex flex-wrap gap-2">
                        <button type="submit" className="btn btn-primary" disabled={dipilih.length < 1 || dipilih.length > 3 || mutasi.isPending}>
                            {mutasi.isPending ? 'Mengirim…' : 'Simpan & lanjut'}
                        </button>
                        <button type="button" className="btn btn-secondary" onClick={() => navigate('/dasbor')}>Kembali ke beranda</button>
                    </div>
                </form>
            )}
        </div>
    );
}

function FieldErrorText({ message }: { message?: string }) {
    if (!message) return null;
    return <p className="field-error" role="alert">{message}</p>;
}
