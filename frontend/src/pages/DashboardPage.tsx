import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Link, Navigate } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { EmptyState, Loading, PageHeader } from '../components/Loading';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal } from '../lib/format';
import type { PendampinganSummary, Rujukan } from '../lib/types';

type KaderItem = PendampinganSummary & { langkah_berikutnya: string };
type BinaanItem = PendampinganSummary & { tanda: string[] };

export default function DashboardPage() {
    const { user } = useAuth();
    if (user?.role === 'admin') return <Navigate to="/admin/dasbor" replace />;
    if (user?.role === 'kader') return <KaderDashboard />;
    if (user?.role === 'fasilitator') return <FasilitatorDashboard />;
    return <MentorDashboard />;
}

function KaderDashboard() {
    const qc = useQueryClient();
    const [error, setError] = useState('');
    const { data, isLoading } = useQuery({
        queryKey: ['dasbor', 'kader'],
        queryFn: async () => (await api.get('/dasbor')).data.data as { pendampingan: KaderItem[]; ada_minat_aktif: boolean },
    });
    const batal = useMutation({
        mutationFn: async (id: string) => api.post(`/pendampingan/${id}/batalkan`),
        onSuccess: () => qc.invalidateQueries({ queryKey: ['dasbor'] }),
        onError: (e) => setError(errorMessage(e)),
    });
    if (isLoading) return <Loading />;
    const items = data?.pendampingan ?? [];

    return (
        <div className="space-y-5">
            <PageHeader judul="Beranda Kader" teks="Pantau langkah berikutnya untuk setiap minat yang Anda pilih." aksi={<Link to="/onboarding/minat" className="btn btn-secondary">Pilih minat</Link>} />
            {error && <Alert variant="danger">{error}</Alert>}
            {items.length === 0 ? (
                <EmptyState
                    judul="Kamu belum memilih minat"
                    teks={data?.ada_minat_aktif ? 'Pilih 1–3 minat untuk mulai didampingi Fasilitator.' : 'Belum ada minat aktif. Hubungi Admin Perkaderan.'}
                    aksi={data?.ada_minat_aktif ? <Link to="/onboarding/minat" className="btn btn-primary">Pilih minat</Link> : undefined}
                />
            ) : (
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    {items.map((p) => (
                        <div key={p.id} className="card flex flex-col gap-3">
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h3 className="text-lg font-bold">{p.minat.nama}</h3>
                                    <div className="flex flex-wrap items-center gap-2 mt-1">
                                        <RumpunBadge rumpun={p.minat.rumpun} />
                                        <StatusBadge status={p.status} />
                                    </div>
                                </div>
                                {p.fasilitator && <span className="muted">Fasilitator: <strong className="text-[var(--color-text)]">{p.fasilitator.nama}</strong></span>}
                            </div>
                            {p.status === 'aktif' ? (
                                <>
                                    <div className="alert alert-info"><strong>Langkah berikutnya:</strong> {p.langkah_berikutnya}</div>
                                    {p.rencana_status && (
                                        <p className="muted">Rencana: {p.rencana_status} · {p.tujuan_tercapai}/{p.jumlah_tujuan} tujuan tercapai</p>
                                    )}
                                    {p.rujukan_terbaru && (
                                        <p className="text-sm">
                                            Rujukan Mentor: <Link to={`/rujukan/${p.rujukan_terbaru.id}`}>{p.rujukan_terbaru.mentor?.nama ?? 'Mentor'}</Link>{' '}
                                            <StatusBadge status={p.rujukan_terbaru.status} />
                                        </p>
                                    )}
                                    <div className="flex flex-wrap gap-2 mt-auto">
                                        {!p.asesmen_awal_ada && <Link to={`/pendampingan/${p.id}/asesmen/awal`} className="btn btn-primary btn-sm">Isi asesmen awal</Link>}
                                        {p.review_opened_at && !p.asesmen_akhir_ada && <Link to={`/pendampingan/${p.id}/asesmen/akhir`} className="btn btn-primary btn-sm">Isi asesmen akhir</Link>}
                                        <Link to={`/pendampingan/${p.id}`} className="btn btn-secondary btn-sm">Buka pendampingan</Link>
                                    </div>
                                </>
                            ) : (
                                <>
                                    <p className="muted">{p.langkah_berikutnya}</p>
                                    {p.alasan_penolakan && <p className="muted">Alasan penolakan: {p.alasan_penolakan}</p>}
                                    {p.alasan_pembatalan && <p className="muted">Alasan pembatalan: {p.alasan_pembatalan}</p>}
                                    <div className="flex flex-wrap gap-2 mt-auto">
                                        <Link to={`/pendampingan/${p.id}`} className="btn btn-secondary btn-sm">Lihat detail</Link>
                                        {['menunggu', 'belum_terhubung', 'ditolak'].includes(p.status) && (
                                            <button type="button" className="btn btn-danger btn-sm" disabled={batal.isPending} onClick={() => { if (window.confirm('Batalkan permintaan ini?')) batal.mutate(p.id); }}>
                                                Batalkan permintaan
                                            </button>
                                        )}
                                    </div>
                                </>
                            )}
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}

function FasilitatorDashboard() {
    const qc = useQueryClient();
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [pesan, setPesan] = useState('');
    const [error, setError] = useState('');
    const { data, isLoading } = useQuery({
        queryKey: ['dasbor', 'fasilitator'],
        queryFn: async () => (await api.get('/dasbor')).data.data as { beban: number; kapasitas: number; permintaan: PendampinganSummary[]; binaan: BinaanItem[] },
    });
    const terima = useMutation({
        mutationFn: async (id: string) => api.post(`/pendampingan/${id}/terima`),
        onSuccess: (res) => {
            const status = res.data.data.status;
            setPesan(status === 'belum_terhubung' ? 'Permintaan dialihkan ke Admin karena kapasitas penuh.' : 'Permintaan diterima.');
            qc.invalidateQueries({ queryKey: ['dasbor'] });
            qc.invalidateQueries({ queryKey: ['pendampingan'] });
        },
        onError: (e) => { setErrors(fieldErrors(e)); setError(errorMessage(e)); },
    });
    const tolak = useMutation({
        mutationFn: async ({ id, alasan }: { id: string; alasan: string }) => api.post(`/pendampingan/${id}/tolak`, { alasan }),
        onSuccess: () => { setPesan('Permintaan ditolak.'); qc.invalidateQueries({ queryKey: ['dasbor'] }); },
        onError: (e) => { setErrors(fieldErrors(e)); setError(errorMessage(e)); },
    });
    if (isLoading) return <Loading />;
    const d = data!;
    const kelompok = d.binaan.reduce<Record<string, BinaanItem[]>>((acc, p) => {
        const key = `${p.minat.rumpun_label}|${p.minat.nama}`;
        acc[key] = [...(acc[key] ?? []), p];
        return acc;
    }, {});

    return (
        <div className="space-y-6">
            <div className="card flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="text-2xl font-bold">Beranda Fasilitator</h2>
                    <p className="muted">Tanggapi permintaan dan dampingi kader binaan Anda.</p>
                </div>
                <div className="text-right">
                    <p className="muted">Beban aktif</p>
                    <p className="text-xl font-bold">{d.beban}/{d.kapasitas}</p>
                </div>
            </div>
            {pesan && <Alert variant="success">{pesan}</Alert>}
            {error && <Alert variant="danger">{error}</Alert>}
            <ErrorList errors={errors} />

            <section className="space-y-3">
                <h3 className="section-title">Permintaan menunggu respons</h3>
                {d.permintaan.length === 0 ? (
                    <div className="card"><p className="muted">Belum ada permintaan baru. Permintaan Kader akan muncul di sini.</p></div>
                ) : (
                    d.permintaan.map((p) => (
                        <div key={p.id} className="card space-y-3">
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p className="font-bold text-lg">{p.kader?.nama}</p>
                                    <div className="flex flex-wrap items-center gap-2 mt-1">
                                        <span className="font-medium">{p.minat.nama}</span>
                                        <RumpunBadge rumpun={p.minat.rumpun} />
                                        <StatusBadge status={p.status} />
                                    </div>
                                </div>
                                <span className="muted">Masuk {formatTanggal(p.created_at)}</span>
                            </div>
                            <div>
                                <p className="text-sm font-semibold">Motivasi</p>
                                <p className="text-sm">{p.motivasi}</p>
                            </div>
                            <div>
                                <p className="text-sm font-semibold">Tujuan awal</p>
                                <ul className="list-disc pl-5 text-sm">
                                    {p.tujuan_awal.map((t, i) => <li key={i}>{t}</li>)}
                                </ul>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <button type="button" className="btn btn-primary" disabled={terima.isPending} onClick={() => terima.mutate(p.id)}>Terima</button>
                                <details className="w-full">
                                    <summary className="btn btn-secondary">Tolak dengan alasan</summary>
                                    <form
                                        className="mt-2 space-y-2"
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            const fd = new FormData(e.currentTarget);
                                            tolak.mutate({ id: p.id, alasan: String(fd.get('alasan') ?? '') });
                                        }}
                                    >
                                        <label htmlFor={`alasan-${p.id}`} className="label">Alasan penolakan (5–500 karakter)</label>
                                        <textarea id={`alasan-${p.id}`} name="alasan" minLength={5} maxLength={500} required className="input" />
                                        <button type="submit" className="btn btn-danger btn-sm">Tolak permintaan</button>
                                    </form>
                                </details>
                            </div>
                        </div>
                    ))
                )}
            </section>

            <section className="space-y-3">
                <h3 className="section-title">Kader binaan</h3>
                {d.binaan.length === 0 ? (
                    <div className="card"><p className="muted">Belum ada pendampingan aktif.</p></div>
                ) : (
                    Object.entries(kelompok).map(([key, items]) => (
                        <div key={key} className="card space-y-3">
                            <div className="flex flex-wrap items-center gap-2">
                                <h4 className="font-bold">{key.split('|')[1]}</h4>
                                <span className="badge badge-neutral">{key.split('|')[0]}</span>
                                <span className="muted">({items.length} kader)</span>
                            </div>
                            {items.map((p) => (
                                <div key={p.id} className="card card-sm">
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <Link to={`/pendampingan/${p.id}`} className="font-semibold">{p.kader?.nama}</Link>
                                            <span className="muted block">Aktif sejak {formatTanggal(p.active_at)}</span>
                                        </div>
                                        <Link to={`/pendampingan/${p.id}`} className="btn btn-secondary btn-sm">Buka ruang kerja</Link>
                                    </div>
                                    {p.tanda.length > 0 && (
                                        <div className="flex flex-wrap gap-1 mt-2">
                                            {p.tanda.map((t) => <span key={t} className="badge badge-warning">! {t}</span>)}
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    ))
                )}
            </section>
        </div>
    );
}

function MentorDashboard() {
    const { data, isLoading } = useQuery({
        queryKey: ['dasbor', 'mentor'],
        queryFn: async () => (await api.get('/dasbor')).data.data as { menunggu: Rujukan[]; berjalan: Rujukan[]; riwayat: Rujukan[] },
    });
    if (isLoading) return <Loading />;
    const d = data!;
    const bagian = [
        { judul: 'Menunggu respons', items: d.menunggu, kosong: 'Belum ada rujukan yang menunggu respons.' },
        { judul: 'Sedang berjalan', items: d.berjalan, kosong: 'Belum ada rujukan yang sedang berjalan.' },
        { judul: 'Riwayat', items: d.riwayat, kosong: 'Belum ada riwayat rujukan.' },
    ];
    return (
        <div className="space-y-6">
            <PageHeader judul="Beranda Mentor" teks="Tanggapi rujukan kader yang relevan dengan keahlian Anda." />
            {bagian.map((b) => (
                <section key={b.judul} className="space-y-3">
                    <h3 className="section-title">{b.judul}</h3>
                    {b.items.length === 0 ? (
                        <div className="card"><p className="muted">{b.kosong}</p></div>
                    ) : (
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                            {b.items.map((r) => (
                                <Link key={r.id} to={`/rujukan/${r.id}`} className="card card-sm block no-underline text-[var(--color-text)] hover:border-[var(--color-primary)]">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="font-semibold">{r.kader?.nama}</span>
                                        <StatusBadge status={r.status} />
                                    </div>
                                    <p className="muted mt-1">{r.minat?.nama} · {formatTanggal(r.created_at)}</p>
                                    <p className="text-sm mt-2">{r.alasan_kebutuhan}</p>
                                </Link>
                            ))}
                        </div>
                    )}
                </section>
            ))}
        </div>
    );
}
