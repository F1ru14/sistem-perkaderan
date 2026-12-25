import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Link, Navigate } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { EmptyState, Loading, PageHeader } from '../components/Loading';
import { RingkasanRekomendasiMinat } from '../components/RekomendasiMinat';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal } from '../lib/format';
import { ruteKader } from '../lib/rute';
import type { PendampinganSummary, Rujukan, SiklusMinat } from '../lib/types';

type KaderItem = PendampinganSummary;
type BinaanItem = PendampinganSummary & { tanda: string[] };

export default function DashboardPage() {
    const { user } = useAuth();
    if (user?.role === 'admin') return <Navigate to="/admin/dasbor" replace />;
    const tujuan = ruteKader(user);
    if (tujuan) return <Navigate to={tujuan} replace />;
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
        onSuccess: () => { setError(''); qc.invalidateQueries({ queryKey: ['dasbor'] }); qc.invalidateQueries({ queryKey: ['pendampingan'] }); },
        onError: (e) => setError(errorMessage(e)),
    });
    const siklusBaru = useMutation({
        mutationFn: async (kaderMinatId: string) => api.post(`/kader/minat/${kaderMinatId}/siklus`),
        onSuccess: () => { setError(''); qc.invalidateQueries({ queryKey: ['dasbor'] }); qc.invalidateQueries({ queryKey: ['pendampingan'] }); },
        onError: (e) => setError(errorMessage(e)),
    });
    if (isLoading) return <Loading />;
    const items = data?.pendampingan ?? [];

    if (items.length === 0) {
        return (
            <div className="space-y-5">
                <PageHeader judul="Beranda Kader" teks="Pantau langkah berikutnya untuk setiap minat yang Anda pilih." />
                <EmptyState
                    judul="Kamu belum memilih minat"
                    teks={data?.ada_minat_aktif ? 'Pilih tepat 1 minat dan satu Fasilitator untuk mulai didampingi.' : 'Belum ada minat aktif. Hubungi Admin Perkaderan.'}
                    aksi={data?.ada_minat_aktif ? <Link to="/onboarding" className="btn btn-primary">Mulai orientasi minat</Link> : undefined}
                />
            </div>
        );
    }

    return (
        <div className="space-y-5">
            <PageHeader judul="Beranda Kader" teks="Langkah berikutnya untuk setiap siklus minatmu." />
            {error && <Alert variant="danger">{error}</Alert>}
            {items.map((p) => (
                <section key={p.id} className="space-y-3">
                    {p.status === 'aktif' ? (
                        <>
                            <div className="card flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p className="muted text-sm">Fasilitator</p>
                                    <p className="font-bold text-lg">{p.fasilitator?.nama ?? 'Belum ditugaskan'}</p>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="badge badge-neutral">{p.progres_penugasan?.diterima ?? 0}/3 penugasan diterima</span>
                                    {p.siap_rujukan && <span className="badge badge-success">Siap rujukan</span>}
                                    <StatusBadge status={p.status} />
                                    <Link to={`/pendampingan/${p.id}`} className="btn btn-secondary btn-sm">Buka pendampingan</Link>
                                </div>
                            </div>
                            <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                                {(p.siklus_minat ?? []).map((s) => (
                                    <KartuSiklus
                                        key={s.id}
                                        p={p}
                                        s={s}
                                        onSiklusBaru={() => {
                                            if (window.confirm(`Mulai siklus baru untuk minat ${s.minat.nama}?`)) siklusBaru.mutate(s.kader_minat_id);
                                        }}
                                        siklusBaruPending={siklusBaru.isPending}
                                    />
                                ))}
                            </div>
                        </>
                    ) : (
                        <div className="card space-y-3">
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <div className="flex flex-wrap items-center gap-2">
                                    <h3 className="text-lg font-bold">Permintaan pendampingan</h3>
                                    <StatusBadge status={p.status} />
                                </div>
                                <span className="muted">Dikirim {formatTanggal(p.created_at)}</span>
                            </div>
                            <ul className="space-y-1 text-sm">
                                {p.kader_minat.map((km) => (
                                    <li key={km.id} className="flex flex-wrap items-center gap-2">
                                        <span className="font-medium">{km.minat?.nama}</span>
                                        {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                                    </li>
                                ))}
                            </ul>
                            <p className="muted">{p.langkah_berikutnya}</p>
                            {p.fasilitator && <p className="text-sm">Fasilitator: <strong>{p.fasilitator.nama}</strong></p>}
                            {p.alasan_penolakan && <Alert variant="danger">Alasan penolakan: {p.alasan_penolakan}</Alert>}
                            {p.alasan_pembatalan && <Alert variant="danger">Alasan pembatalan: {p.alasan_pembatalan}</Alert>}
                            <div className="flex flex-wrap gap-2">
                                <Link to={`/pendampingan/${p.id}`} className="btn btn-secondary btn-sm">Lihat detail</Link>
                                {['ditolak', 'dibatalkan'].includes(p.status) && (
                                    <Link to="/onboarding" className="btn btn-primary btn-sm">Ajukan permintaan baru</Link>
                                )}
                                {['menunggu', 'belum_terhubung', 'ditolak'].includes(p.status) && (
                                    <button
                                        type="button"
                                        className="btn btn-danger btn-sm"
                                        disabled={batal.isPending}
                                        onClick={() => { if (window.confirm('Batalkan permintaan ini?')) batal.mutate(p.id); }}
                                    >
                                        Batalkan permintaan
                                    </button>
                                )}
                            </div>
                        </div>
                    )}
                </section>
            ))}
        </div>
    );
}

function KartuSiklus({ p, s, onSiklusBaru, siklusBaruPending }: {
    p: KaderItem;
    s: SiklusMinat;
    onSiklusBaru: () => void;
    siklusBaruPending: boolean;
}) {
    const rujukanTerbaru = (s.rujukan ?? [])[0] ?? null;
    const rujukanSelesai = (s.rujukan ?? []).find((r) => r.status === 'selesai');
    const revisi = (p.penugasan ?? []).find((t) => t.status === 'revisi');
    const diberikan = (p.penugasan ?? []).find((t) => t.status === 'diberikan');
    const refleksiBelum = rujukanSelesai && !rujukanSelesai.refleksi;

    return (
        <div className="card flex flex-col gap-3">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h3 className="text-lg font-bold">{s.minat.nama}</h3>
                    <div className="flex flex-wrap items-center gap-2 mt-1">
                        <RumpunBadge rumpun={s.minat.rumpun} />
                        <StatusBadge status={s.status} />
                    </div>
                </div>
                <span className="badge badge-neutral">{p.progres_penugasan?.diterima ?? 0}/3 diterima</span>
            </div>

            {p.siap_rujukan && <span className="badge badge-success w-fit">Siap rujukan</span>}

            <div className="alert alert-info">
                <strong>Langkah berikutnya:</strong> {s.langkah_berikutnya ?? p.langkah_berikutnya}
            </div>

            {rujukanTerbaru && (
                <p className="text-sm">
                    Rujukan Mentor:{' '}
                    <Link to={`/rujukan/${rujukanTerbaru.id}`}>{rujukanTerbaru.mentor?.nama ?? 'Mentor'}</Link>{' '}
                    <StatusBadge status={rujukanTerbaru.status} />
                </p>
            )}

            <div className="flex flex-wrap gap-2 mt-auto">
                {s.status === 'aktif' && !s.asesmen.awal && (
                    <Link to={`/pendampingan/${p.id}/asesmen/${s.id}/awal`} className="btn btn-primary btn-sm">Isi asesmen awal</Link>
                )}
                {s.status === 'aktif' && (revisi || diberikan) && (
                    <Link to={`/pendampingan/${p.id}`} className="btn btn-primary btn-sm">
                        {revisi ? 'Kirim ulang revisi' : 'Kerjakan penugasan'}
                    </Link>
                )}
                {s.status === 'aktif' && refleksiBelum && (
                    <Link to={`/rujukan/${rujukanSelesai!.id}`} className="btn btn-primary btn-sm">Tulis refleksi &amp; rencana aksi</Link>
                )}
                {s.status === 'aktif' && s.review_opened_at && !s.asesmen.akhir && (
                    <Link to={`/pendampingan/${p.id}/asesmen/${s.id}/akhir`} className="btn btn-primary btn-sm">Isi asesmen akhir</Link>
                )}
                {s.status !== 'aktif' && p.status === 'aktif' && (
                    <button type="button" className="btn btn-primary btn-sm" disabled={siklusBaruPending} onClick={onSiklusBaru}>
                        Mulai siklus baru
                    </button>
                )}
                <Link to={`/pendampingan/${p.id}`} className="btn btn-secondary btn-sm">Buka pendampingan</Link>
            </div>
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
            setPesan(status === 'belum_terhubung' ? 'Permintaan dialihkan ke Admin karena kapasitas penuh.' : 'Permintaan diterima. Siklus minat Kader sudah dibuat.');
            setError('');
            setErrors({});
            qc.invalidateQueries({ queryKey: ['dasbor'] });
            qc.invalidateQueries({ queryKey: ['pendampingan'] });
        },
        onError: (e) => { setErrors(fieldErrors(e)); setError(errorMessage(e)); },
    });
    const tolak = useMutation({
        mutationFn: async ({ id, alasan }: { id: string; alasan: string }) => api.post(`/pendampingan/${id}/tolak`, { alasan }),
        onSuccess: () => { setPesan('Permintaan ditolak.'); setError(''); setErrors({}); qc.invalidateQueries({ queryKey: ['dasbor'] }); },
        onError: (e) => { setErrors(fieldErrors(e)); setError(errorMessage(e)); },
    });
    if (isLoading) return <Loading />;
    const d = data!;

    return (
        <div className="space-y-6">
            <div className="card flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="text-2xl font-bold">Beranda Fasilitator</h2>
                    <p className="muted">Tanggapi permintaan dan dampingi kader binaan Anda sesuai cakupan rumpun.</p>
                </div>
                <div className="text-right">
                    <p className="muted">Beban Kader aktif</p>
                    <p className="text-xl font-bold">{d.beban}/{d.kapasitas}</p>
                </div>
            </div>
            {pesan && <Alert variant="success">{pesan}</Alert>}
            {error && <Alert variant="danger">{error}</Alert>}
            <ErrorList errors={errors} />

            <section className="space-y-3">
                <h3 className="section-title">Permintaan menunggu respons</h3>
                {d.permintaan.length === 0 ? (
                    <div className="card"><p className="muted">Belum ada permintaan baru.</p></div>
                ) : (
                    d.permintaan.map((p) => (
                        <div key={p.id} className="card space-y-3">
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p className="font-bold text-lg">{p.kader?.nama}</p>
                                    <div className="flex flex-wrap items-center gap-2 mt-1">
                                        {p.kader_minat.map((km) => (
                                            <span key={km.id} className="inline-flex flex-wrap items-center gap-1 text-sm">
                                                <span className="font-medium">{km.minat?.nama}</span>
                                                {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                                            </span>
                                        ))}
                                        <StatusBadge status={p.status} />
                                    </div>
                                </div>
                                <span className="muted">Masuk {formatTanggal(p.created_at)}</span>
                            </div>
                            <div className="space-y-2">
                                {p.kader_minat.map((km) => (
                                    <div key={km.id} className="card card-sm">
                                        <p className="font-semibold text-sm">{km.minat?.nama}</p>
                                        <p className="text-sm mt-1"><span className="font-medium">Motivasi:</span> {km.motivasi}</p>
                                        <p className="text-sm font-medium mt-1">Tujuan awal:</p>
                                        <ul className="list-disc pl-5 text-sm">
                                            {km.tujuan_awal.map((t, i) => <li key={i}>{t}</li>)}
                                        </ul>
                                    </div>
                                ))}
                                <RingkasanRekomendasiMinat hasil={p.tes_minat_hasil} />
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
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        {d.binaan.map((p) => (
                            <div key={p.id} className="card space-y-3">
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <Link to={`/pendampingan/${p.id}`} className="font-bold text-lg">{p.kader?.nama}</Link>
                                        <p className="muted">Aktif sejak {formatTanggal(p.active_at)}</p>
                                    </div>
                                    <span className="badge badge-neutral">{p.progres_penugasan?.diterima ?? 0}/3 diterima</span>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    {p.kader_minat.map((km) => (
                                        <span key={km.id} className="inline-flex flex-wrap items-center gap-1 text-sm">
                                            <span className="font-medium">{km.minat?.nama}</span>
                                            {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                                        </span>
                                    ))}
                                    {p.siap_rujukan && <span className="badge badge-success">Siap rujukan</span>}
                                </div>
                                {p.tanda.length > 0 && (
                                    <div className="flex flex-wrap gap-1">
                                        {p.tanda.map((t) => <span key={t} className="badge badge-warning">! {t}</span>)}
                                    </div>
                                )}
                                <RingkasanRekomendasiMinat hasil={p.tes_minat_hasil} />
                                <Link to={`/pendampingan/${p.id}`} className="btn btn-secondary btn-sm w-fit">Buka ruang kerja</Link>
                            </div>
                        ))}
                    </div>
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
                                    {r.status === 'diterima' && <p className="text-sm mt-1">{r.jumlah_catatan_pertemuan} catatan pertemuan</p>}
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
