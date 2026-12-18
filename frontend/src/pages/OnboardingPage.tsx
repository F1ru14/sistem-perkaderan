import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { Loading, PageHeader } from '../components/Loading';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { api, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal } from '../lib/format';
import type { Minat, PendampinganSummary } from '../lib/types';

interface Pilihan {
    motivasi: string;
    tujuan: string[];
    fasilitator_id: string;
}

export default function OnboardingPage() {
    const navigate = useNavigate();
    const qc = useQueryClient();
    const [dipilih, setDipilih] = useState<string[]>([]);
    const [data, setData] = useState<Record<string, Pilihan>>({});
    const [serverError, setServerError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [sukses, setSukses] = useState('');

    const { data: minat, isLoading } = useQuery({
        queryKey: ['minat'],
        queryFn: async () => (await api.get('/minat')).data.data as Minat[],
    });
    const { data: terkini } = useQuery({
        queryKey: ['pendampingan', 'kader'],
        queryFn: async () => (await api.get('/pendampingan', { params: { per_page: 100 } })).data.data as PendampinganSummary[],
    });
    const { data: fasilitator } = useQuery({
        queryKey: ['fasilitator-tersedia', dipilih],
        enabled: dipilih.length > 0,
        queryFn: async () => {
            const params = new URLSearchParams();
            dipilih.forEach((id) => params.append('minat_ids[]', id));
            return (await api.get(`/kader/fasilitator-tersedia?${params.toString()}`)).data.data as Record<string, Array<{ id: string; nama: string; beban_aktif: number }>>;
        },
    });

    const mutasi = useMutation({
        mutationFn: async (payload: unknown) => (await api.post('/kader/permintaan-minat', payload)).data,
        onSuccess: () => {
            setSukses('Permintaan berhasil dikirim. Lihat status dan langkah berikutnya di bawah.');
            setDipilih([]);
            setData({});
            qc.invalidateQueries({ queryKey: ['pendampingan'] });
            qc.invalidateQueries({ queryKey: ['dasbor'] });
        },
        onError: (e) => {
            setErrors(fieldErrors(e));
            setServerError(errorMessage(e));
        },
    });

    const toggle = (id: string) => {
        setDipilih((prev) => {
            if (prev.includes(id)) return prev.filter((x) => x !== id);
            if (prev.length >= 3) return prev;
            return [...prev, id];
        });
    };

    const ubah = (id: string, patch: Partial<Pilihan>) => {
        setData((prev) => {
            const base: Pilihan = prev[id] ?? { motivasi: '', tujuan: ['', '', ''], fasilitator_id: '' };
            return { ...prev, [id]: { ...base, ...patch } };
        });
    };

    const kirim = (e: React.FormEvent) => {
        e.preventDefault();
        setServerError('');
        setErrors({});
        setSukses('');
        const payload = {
            minat: dipilih.map((id) => ({
                minat_id: id,
                motivasi: (data[id]?.motivasi ?? '').trim(),
                tujuan_awal: (data[id]?.tujuan ?? []).map((t) => t.trim()).filter(Boolean),
                fasilitator_id: data[id]?.fasilitator_id || undefined,
            })),
        };
        mutasi.mutate(payload);
    };

    if (isLoading) return <Loading />;
    const daftar = minat ?? [];
    const kelompok = daftar.reduce<Record<string, Minat[]>>((acc, m) => {
        acc[m.rumpun] = [...(acc[m.rumpun] ?? []), m];
        return acc;
    }, {});

    return (
        <div className="space-y-6">
            <PageHeader judul="Orientasi Minat" teks="Pilih 1–3 minat aktif dari 20 pilihan. Setiap minat menampilkan rumpunnya secara otomatis." />
            {sukses && <Alert variant="success">{sukses}</Alert>}
            {serverError && <Alert variant="danger">{serverError}</Alert>}
            <ErrorList errors={errors} />

            {terkini && terkini.length > 0 && (
                <div className="card space-y-3">
                    <h3 className="section-title">Permintaan &amp; pendampingan Anda</h3>
                    {terkini.map((p) => (
                        <div key={p.id} className="card card-sm flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-semibold">{p.minat.nama}</span>
                                    <RumpunBadge rumpun={p.minat.rumpun} />
                                    <StatusBadge status={p.status} />
                                </div>
                                {p.status === 'ditolak' && p.alasan_penolakan && <p className="muted mt-1">Alasan: {p.alasan_penolakan}</p>}
                                {p.status === 'belum_terhubung' && <p className="muted mt-1">Admin akan menugaskan Fasilitator untuk minat ini.</p>}
                                <p className="muted mt-1">Dibuat {formatTanggal(p.created_at)}</p>
                            </div>
                            <Link to={`/pendampingan/${p.id}`} className="btn btn-secondary btn-sm">
                                Lihat detail
                            </Link>
                        </div>
                    ))}
                </div>
            )}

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
                                            const p = data[m.id] ?? { motivasi: '', tujuan: ['', '', ''], fasilitator_id: '' };
                                            return (
                                                <div key={m.id} className={`card card-sm ${aktif ? 'border-[var(--color-primary)] bg-[var(--color-primary-soft)]' : ''}`}>
                                                    <label className="flex items-start gap-3 cursor-pointer">
                                                        <input type="checkbox" checked={aktif} disabled={penuh} onChange={() => toggle(m.id)} className="mt-1 w-5 h-5 accent-[var(--color-primary)]" />
                                                        <span>
                                                            <span className="block font-semibold">{m.nama}</span>
                                                            <span className="block muted mt-0.5">{m.deskripsi}</span>
                                                        </span>
                                                    </label>
                                                    {aktif && (
                                                        <div className="mt-3 pt-3 border-t border-[var(--color-border)] space-y-3">
                                                            <div>
                                                                <label htmlFor={`motivasi-${m.id}`} className="label">Motivasi (maks. 300 karakter)</label>
                                                                <textarea id={`motivasi-${m.id}`} maxLength={300} required className="input" value={p.motivasi} onChange={(e) => ubah(m.id, { motivasi: e.target.value })} />
                                                            </div>
                                                            <div>
                                                                <span className="label">Tujuan awal (1–3, masing-masing maks. 200 karakter)</span>
                                                                {p.tujuan.map((t, idx) => (
                                                                    <input
                                                                        key={idx}
                                                                        type="text"
                                                                        maxLength={200}
                                                                        required={idx === 0}
                                                                        placeholder={`Tujuan ${idx + 1}`}
                                                                        className="input mb-2"
                                                                        value={t}
                                                                        onChange={(e) => {
                                                                            const baru = [...p.tujuan];
                                                                            baru[idx] = e.target.value;
                                                                            ubah(m.id, { tujuan: baru });
                                                                        }}
                                                                    />
                                                                ))}
                                                            </div>
                                                            <div>
                                                                <label htmlFor={`fas-${m.id}`} className="label">Fasilitator</label>
                                                                <select id={`fas-${m.id}`} className="input" value={p.fasilitator_id} onChange={(e) => ubah(m.id, { fasilitator_id: e.target.value })}>
                                                                    <option value="">Tanpa preferensi (rekomendasi sistem)</option>
                                                                    {(fasilitator?.[m.id] ?? []).map((f) => (
                                                                        <option key={f.id} value={f.id}>{f.nama}, beban {f.beban_aktif}</option>
                                                                    ))}
                                                                </select>
                                                                {(fasilitator?.[m.id] ?? []).length === 0 ? (
                                                                    <p className="field-hint">Belum ada Fasilitator memenuhi syarat; permintaan akan masuk antrean Admin.</p>
                                                                ) : (
                                                                    <p className="field-hint">Bila tanpa preferensi, sistem memilih Fasilitator dengan beban aktif terendah. Minat ketiga dengan Fasilitator yang sama dibatasi.</p>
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
                    <div className="flex gap-2">
                        <button type="submit" className="btn btn-primary" disabled={dipilih.length < 1 || dipilih.length > 3 || mutasi.isPending}>
                            {mutasi.isPending ? 'Mengirim…' : 'Kirim pilihan minat'}
                        </button>
                        <button type="button" className="btn btn-secondary" onClick={() => navigate('/dasbor')}>Kembali ke dasbor</button>
                    </div>
                </form>
            )}
        </div>
    );
}
