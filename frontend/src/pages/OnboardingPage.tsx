import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Link, Navigate, useNavigate } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { Loading, PageHeader } from '../components/Loading';
import { RingkasanRekomendasiMinat } from '../components/RekomendasiMinat';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorCode, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal } from '../lib/format';
import type { FasilitatorTersedia, Minat, PendampinganSummary, TesMinatHasil } from '../lib/types';

interface Pilihan {
    motivasi: string;
    tujuan: string[];
}

export default function OnboardingPage() {
    const { user, refresh } = useAuth();
    const navigate = useNavigate();
    const qc = useQueryClient();
    const [dipilih, setDipilih] = useState<string | null>(null);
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
    const { data: hasil, isLoading: loadingHasil } = useQuery({
        queryKey: ['tes-minat-hasil'],
        enabled: Boolean(user?.profil),
        retry: false,
        queryFn: async () => {
            try {
                return (await api.get('/tes-minat/hasil')).data.data as TesMinatHasil;
            } catch (e) {
                if (errorCode(e) === 'NOT_FOUND') return null;
                throw e;
            }
        },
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
            setDipilih(null);
            setData({});
            setFasilitatorId('');
            await refresh();
            qc.invalidateQueries({ queryKey: ['pendampingan'] });
            qc.invalidateQueries({ queryKey: ['dasbor'] });
        },
        onError: (e) => {
            if (errorCode(e) === 'BELUM_TES_MINAT') {
                navigate('/onboarding/tes-minat', { replace: true });
                return;
            }
            if (errorCode(e) === 'ONBOARDING_REQUIRED') {
                navigate('/lengkapi-biodata', { replace: true });
                return;
            }
            setErrors(fieldErrors(e));
            setServerError(errorMessage(e));
        },
    });

    if (user?.role === 'kader' && !user.profil) return <Navigate to="/lengkapi-biodata" replace />;
    if (user?.role === 'kader' && !user.onboarding_selesai && !user.tes_minat_selesai) {
        return <Navigate to="/onboarding/tes-minat" replace />;
    }
    if (isLoading || loadingHasil || (user?.onboarding_selesai && loadingTerkini && !berhasil)) return <Loading />;

    const daftar = minat ?? [];
    const kandidatFasilitator = fasilitator ?? [];
    const terbaru = (terkini ?? []).slice().sort((a, b) => b.created_at.localeCompare(a.created_at))[0];
    const bisaAjukanUlang = Boolean(user?.onboarding_selesai && terbaru && ['ditolak', 'dibatalkan'].includes(terbaru.status));
    const sudahMengirim = Boolean(user?.onboarding_selesai && !berhasil && !bisaAjukanUlang);
    const rekomendasiIds = new Set((hasil?.rekomendasi ?? []).map((r) => r.minat_id));
    const daftarMinatTersimpan = terbaru?.kader_minat ?? [];
    const minatTerpilih = daftar.find((m) => m.id === dipilih) ?? null;
    const rumpunDiminta = bisaAjukanUlang
        ? Array.from(new Set(daftarMinatTersimpan.map((km) => km.minat?.rumpun).filter((r): r is string => Boolean(r))))
        : minatTerpilih ? [minatTerpilih.rumpun] : [];
    const semuaFasilitator = kandidatFasilitator.filter((f) => rumpunDiminta.every((r) => f.rumpun.includes(r)));

    if (berhasil) {
        const km = berhasil.kader_minat[0];
        return (
            <div className="space-y-5">
                <PageHeader judul="Onboarding Selesai" teks="Status permintaan pendampinganmu sudah tercatat." />
                <div className="card space-y-4">
                    <Alert variant="success">
                        {berhasil.status === 'menunggu'
                            ? 'Onboarding selesai. Status permintaanmu: Menunggu respons'
                            : berhasil.status === 'belum_terhubung'
                                ? 'Onboarding selesai. Status permintaanmu: Belum terhubung. Admin akan menugaskan Fasilitator.'
                                : `Onboarding selesai. Status permintaanmu: ${berhasil.status}`}
                    </Alert>
                    <div>
                        <h3 className="section-title mb-2">Minat yang dipilih</h3>
                        {km && (
                            <div className="space-y-1">
                                <p className="flex flex-wrap items-center gap-2">
                                    <span className="font-semibold">{km.minat?.nama}</span>
                                    {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                                </p>
                                <p className="text-sm"><strong>Motivasi:</strong> {km.motivasi}</p>
                                <ul className="list-disc pl-5 text-sm">
                                    {km.tujuan_awal.map((t, i) => <li key={i}>{t}</li>)}
                                </ul>
                            </div>
                        )}
                    </div>
                    <RingkasanRekomendasiMinat hasil={berhasil.tes_minat_hasil ?? hasil} />
                    <p>
                        Fasilitator:{' '}
                        <strong>{berhasil.fasilitator?.nama ?? 'Belum terhubung, Admin akan menugaskan Fasilitator.'}</strong>
                    </p>
                    <div className="flex flex-wrap items-center gap-2">
                        <StatusBadge status={berhasil.status} />
                        <span className="muted">Dikirim {formatTanggal(berhasil.created_at)}</span>
                    </div>
                    <p className="muted">{berhasil.langkah_berikutnya}</p>
                    <div className="flex flex-wrap gap-2">
                        <Link to="/dasbor" className="btn btn-primary">Buka beranda</Link>
                        <Link to={`/pendampingan/${berhasil.id}`} className="btn btn-secondary">Lihat detail</Link>
                    </div>
                </div>
            </div>
        );
    }

    if (sudahMengirim && terbaru) {
        const km = terbaru.kader_minat[0];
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
                        {km && (
                            <div className="space-y-1">
                                <p className="flex flex-wrap items-center gap-2">
                                    <span className="font-semibold">{km.minat?.nama}</span>
                                    {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                                </p>
                                <p className="text-sm"><strong>Motivasi:</strong> {km.motivasi}</p>
                                <ul className="list-disc pl-5 text-sm">
                                    {km.tujuan_awal.map((t, i) => <li key={i}>{t}</li>)}
                                </ul>
                            </div>
                        )}
                    </div>
                    <RingkasanRekomendasiMinat hasil={terbaru.tes_minat_hasil ?? hasil} />
                    <p>Fasilitator: <strong>{terbaru.fasilitator?.nama ?? 'Belum terhubung'}</strong></p>
                    {terbaru.alasan_pembatalan && <Alert variant="danger">Alasan pembatalan: {terbaru.alasan_pembatalan}</Alert>}
                    {terbaru.alasan_pengakhiran && <Alert variant="warning">Alasan pengakhiran: {terbaru.alasan_pengakhiran}</Alert>}
                    <p className="muted">{terbaru.langkah_berikutnya}</p>
                    <div className="flex flex-wrap gap-2">
                        <Link to={`/pendampingan/${terbaru.id}`} className="btn btn-secondary">Lihat detail pendampingan</Link>
                    </div>
                </div>
            </div>
        );
    }

    const pilihanFasilitator = (
        <div className="card space-y-3">
            <h3 className="section-title">Pilih satu Fasilitator</h3>
            <p className="muted text-sm">Satu Fasilitator mendampingi minatmu. Pilihan di bawah hanya Fasilitator yang cakupan rumpunnya mencakup rumpun minat yang dipilih.</p>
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
        const km = terbaru.kader_minat[0];
        const kirimUlang = (e: React.FormEvent) => {
            e.preventDefault();
            setServerError('');
            setErrors({});
            mutasi.mutate({ fasilitator_id: fasilitatorId || null });
        };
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
                    {km && (
                        <div className="space-y-1">
                            <p className="flex flex-wrap items-center gap-2">
                                <span className="font-semibold">{km.minat?.nama}</span>
                                {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                            </p>
                            <p className="text-sm"><strong>Motivasi:</strong> {km.motivasi}</p>
                            <ul className="list-disc pl-5 text-sm">
                                {km.tujuan_awal.map((t, i) => <li key={i}>{t}</li>)}
                            </ul>
                        </div>
                    )}
                    <RingkasanRekomendasiMinat hasil={terbaru.tes_minat_hasil ?? hasil} />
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

    const pilihMinat = (id: string) => {
        setDipilih(id);
        if (fasilitatorId) {
            const minatBaru = daftar.find((m) => m.id === id);
            const fas = kandidatFasilitator.find((f) => f.id === fasilitatorId);
            if (!minatBaru || !fas || !fas.rumpun.includes(minatBaru.rumpun)) {
                setFasilitatorId('');
            }
        }
    };
    const pilihanUntuk = (id: string): Pilihan => data[id] ?? { motivasi: '', tujuan: [''] };
    const ubah = (id: string, patch: Partial<Pilihan>) => {
        setData((prev) => ({ ...prev, [id]: { ...pilihanUntuk(id), ...patch } }));
    };

    const kirim = (e: React.FormEvent) => {
        e.preventDefault();
        setServerError('');
        setErrors({});
        if (!minatTerpilih) {
            setServerError('Pilih tepat 1 minat aktif.');
            return;
        }
        const p = pilihanUntuk(minatTerpilih.id);
        mutasi.mutate({
            fasilitator_id: fasilitatorId || null,
            minat: {
                minat_id: minatTerpilih.id,
                motivasi: p.motivasi.trim(),
                tujuan_awal: p.tujuan.map((t) => t.trim()).filter(Boolean),
            },
        });
    };

    const kelompok = daftar.reduce<Record<string, Minat[]>>((acc, m) => {
        acc[m.rumpun] = [...(acc[m.rumpun] ?? []), m];
        return acc;
    }, {});
    const pilihan = minatTerpilih ? pilihanUntuk(minatTerpilih.id) : null;

    return (
        <div className="space-y-6">
            <PageHeader
                judul="Orientasi Minat"
                teks="Pilih tepat 1 minat aktif, isi motivasi dan 1–3 tujuan awal, lalu pilih satu Fasilitator yang cakupan rumpunnya mencakup rumpun minatmu."
            />
            {serverError && <Alert variant="danger">{serverError}</Alert>}
            <ErrorList errors={errors} />

            {daftar.length === 0 ? (
                <Alert variant="warning">Belum ada minat aktif. Silakan hubungi Admin Perkaderan.</Alert>
            ) : (
                <form onSubmit={kirim} className="space-y-6">
                    <div className="card">
                        <h3 className="section-title mb-1">Pilih 1 minat</h3>
                        {hasil && hasil.rekomendasi.length > 0 && (
                            <p className="muted text-sm mb-3">Rekomendasi Tes Minat hanya saran. Kamu tetap dapat memilih minat aktif lain.</p>
                        )}
                        <div className="space-y-5 mt-3">
                            {Object.entries(kelompok).map(([rumpun, items]) => (
                                <fieldset key={rumpun}>
                                    <legend className="font-semibold mb-2">{items[0]?.rumpun_label ?? rumpun}</legend>
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        {items.map((m) => {
                                            const aktif = dipilih === m.id;
                                            const direkomendasikan = rekomendasiIds.has(m.id);
                                            return (
                                                <label
                                                    key={m.id}
                                                    className={`card card-sm min-h-11 cursor-pointer ${aktif ? 'border-[var(--color-primary)] bg-[var(--color-primary-soft)]' : ''}`}
                                                >
                                                    <span className="flex items-start gap-3">
                                                        <input
                                                            type="radio"
                                                            name="minat"
                                                            value={m.id}
                                                            checked={aktif}
                                                            onChange={() => pilihMinat(m.id)}
                                                            className="mt-1 h-5 w-5 shrink-0 accent-[var(--color-primary)]"
                                                        />
                                                        <span>
                                                            <span className="flex flex-wrap items-center gap-2">
                                                                <span className="font-semibold">{m.nama}</span>
                                                                <RumpunBadge rumpun={m.rumpun} />
                                                                {direkomendasikan && <span className="badge badge-success">Direkomendasikan</span>}
                                                            </span>
                                                            <span className="block muted mt-0.5">{m.deskripsi}</span>
                                                        </span>
                                                    </span>
                                                </label>
                                            );
                                        })}
                                    </div>
                                </fieldset>
                            ))}
                        </div>
                    </div>

                    {minatTerpilih && pilihan && (
                        <div className="card space-y-4">
                            <div>
                                <h3 className="section-title">Konteks minat</h3>
                                <p className="mt-1 flex flex-wrap items-center gap-2">
                                    <span className="font-semibold">{minatTerpilih.nama}</span>
                                    <RumpunBadge rumpun={minatTerpilih.rumpun} />
                                </p>
                            </div>
                            <div>
                                <label htmlFor="motivasi" className="label">Motivasi (maks. 300 karakter)</label>
                                <textarea
                                    id="motivasi"
                                    rows={4}
                                    maxLength={300}
                                    required
                                    className="input"
                                    value={pilihan.motivasi}
                                    onChange={(e) => ubah(minatTerpilih.id, { motivasi: e.target.value })}
                                />
                                <p className="field-hint">{pilihan.motivasi.length}/300 karakter</p>
                            </div>
                            <div className="space-y-2">
                                <span className="label">Tujuan awal (1–3, masing-masing maks. 200 karakter)</span>
                                {pilihan.tujuan.map((t, idx) => (
                                    <div key={idx} className="flex gap-2">
                                        <input
                                            type="text"
                                            maxLength={200}
                                            required={idx === 0}
                                            placeholder={`Tujuan ${idx + 1}`}
                                            aria-label={`Tujuan ${idx + 1} untuk ${minatTerpilih.nama}`}
                                            className="input"
                                            value={t}
                                            onChange={(e) => {
                                                const baru = [...pilihan.tujuan];
                                                baru[idx] = e.target.value;
                                                ubah(minatTerpilih.id, { tujuan: baru });
                                            }}
                                        />
                                        {pilihan.tujuan.length > 1 && (
                                            <button
                                                type="button"
                                                className="btn btn-secondary btn-sm"
                                                onClick={() => ubah(minatTerpilih.id, { tujuan: pilihan.tujuan.filter((_, i) => i !== idx) })}
                                            >
                                                Hapus
                                            </button>
                                        )}
                                    </div>
                                ))}
                                {pilihan.tujuan.length < 3 && (
                                    <button
                                        type="button"
                                        className="btn btn-secondary btn-sm"
                                        onClick={() => ubah(minatTerpilih.id, { tujuan: [...pilihan.tujuan, ''] })}
                                    >
                                        Tambah tujuan
                                    </button>
                                )}
                            </div>
                        </div>
                    )}

                    {pilihanFasilitator}

                    <div className="flex flex-wrap gap-2">
                        <button type="submit" className="btn btn-primary" disabled={!minatTerpilih || mutasi.isPending}>
                            {mutasi.isPending ? 'Mengirim…' : 'Simpan & lanjut'}
                        </button>
                        {user?.onboarding_selesai ? (
                            <Link to="/dasbor" className="btn btn-secondary">Kembali ke beranda</Link>
                        ) : (
                            <Link to="/onboarding/tes-minat/hasil" className="btn btn-secondary">Lihat hasil rekomendasi</Link>
                        )}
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
