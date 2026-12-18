import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { Loading } from '../components/Loading';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorCode, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal, formatWaktu, hariIniWib } from '../lib/format';
import type { PendampinganDetail, Sesi, Tujuan } from '../lib/types';

type Tab = 'ringkasan' | 'rencana' | 'sesi' | 'rujukan' | 'asesmen';

export default function PendampinganDetailPage() {
    const { id = '' } = useParams();
    const { user } = useAuth();
    const qc = useQueryClient();
    const navigate = useNavigate();
    const [tab, setTab] = useState<Tab>('ringkasan');
    const [pesan, setPesan] = useState('');
    const [error, setError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});

    const { data: p, isLoading } = useQuery({
        queryKey: ['pendampingan', id],
        queryFn: async () => (await api.get(`/pendampingan/${id}`)).data.data as PendampinganDetail,
        enabled: !!id,
    });

    const resetFeedback = () => { setPesan(''); setError(''); setErrors({}); };
    const sukses = (msg: string) => { resetFeedback(); setPesan(msg); qc.invalidateQueries({ queryKey: ['pendampingan', id] }); qc.invalidateQueries({ queryKey: ['dasbor'] }); };
    const gagal = (e: unknown) => { resetFeedback(); setErrors(fieldErrors(e)); setError(errorMessage(e)); };

    const aksi = useMutation({
        mutationFn: async ({ url, method = 'post', body }: { url: string; method?: 'post' | 'patch' | 'delete' | 'put'; body?: unknown; msg?: string }) => {
            const res = await api.request({ url, method, data: body });
            return res.data;
        },
        onSuccess: (_data, vars) => sukses(vars.msg ?? (vars.url.includes('batalkan') ? 'Permintaan berhasil dibatalkan.' : 'Perubahan berhasil disimpan.')),
        onError: gagal,
    });

    if (isLoading) return <Loading />;
    if (!p) return <Alert variant="danger">Data pendampingan tidak ditemukan atau tidak dapat diakses.</Alert>;

    const isKader = user?.role === 'kader';
    const canManage = user?.role === 'fasilitator' && p.fasilitator?.id === user.id && p.status === 'aktif';
    const canDraft = p.status === 'aktif' && p.rencana?.status === 'draf' && ((isKader) || canManage);
    const canPublish = canManage && p.rencana?.status === 'draf';
    const tabs: Array<{ key: Tab; label: string }> = [
        { key: 'ringkasan', label: 'Ringkasan' },
        { key: 'rencana', label: 'Rencana' },
        { key: 'sesi', label: 'Sesi' },
        { key: 'rujukan', label: 'Rujukan' },
        { key: 'asesmen', label: 'Asesmen' },
    ];

    return (
        <div className="space-y-4">
            <div className="card">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 className="text-2xl font-bold">{p.minat.nama}</h2>
                        <div className="flex flex-wrap items-center gap-2 mt-1">
                            <RumpunBadge rumpun={p.minat.rumpun} />
                            <StatusBadge status={p.status} />
                        </div>
                        <p className="muted mt-2">
                            Kader: <strong className="text-[var(--color-text)]">{p.kader?.nama}</strong> · Fasilitator:{' '}
                            <strong className="text-[var(--color-text)]">{p.fasilitator?.nama ?? 'Belum ditugaskan'}</strong>
                        </p>
                    </div>
                    {canManage && (
                        <div className="flex flex-wrap gap-2">
                            <button type="button" className="btn btn-primary btn-sm" onClick={() => setTab('sesi')}>Catat sesi</button>
                            <button type="button" className="btn btn-secondary btn-sm" onClick={() => setTab('rujukan')}>Buat rujukan</button>
                        </div>
                    )}
                </div>
                {['selesai', 'diakhiri'].includes(p.status) && (
                    <div className="alert alert-info mt-3">Pendampingan telah {p.status === 'selesai' ? 'selesai' : 'diakhiri'}. Data hanya dapat dibaca.</div>
                )}
            </div>

            {pesan && <Alert variant="success">{pesan}</Alert>}
            {error && <Alert variant="danger">{error}</Alert>}
            <ErrorList errors={errors} />

            <nav className="tabs" aria-label="Bagian pendampingan">
                {tabs.map((t) => (
                    <button key={t.key} type="button" className={tab === t.key ? 'active' : ''} onClick={() => setTab(t.key)} aria-current={tab === t.key ? 'page' : undefined}>
                        {t.label}
                    </button>
                ))}
            </nav>

            {tab === 'ringkasan' && <RingkasanTab p={p} onCancel={() => aksi.mutate({ url: `/pendampingan/${p.id}/batalkan` })} canCancel={isKader && ['menunggu', 'belum_terhubung', 'ditolak'].includes(p.status)} />}
            {tab === 'rencana' && (
                <RencanaTab
                    p={p}
                    canDraft={canDraft}
                    canManage={canManage}
                    canPublish={canPublish}
                    onAction={(url, method, body, msg) => aksi.mutate({ url, method, body, msg })}
                />
            )}
            {tab === 'sesi' && (
                <SesiTab
                    p={p}
                    canManage={canManage}
                    isKader={isKader && p.kader?.id === user?.id}
                    onAction={(url, method, body, msg) => aksi.mutate({ url, method, body, msg })}
                />
            )}
            {tab === 'rujukan' && (
                <RujukanTab
                    p={p}
                    canManage={canManage}
                    onCreated={(rujukanId) => { qc.invalidateQueries({ queryKey: ['pendampingan', id] }); navigate(`/rujukan/${rujukanId}`); }}
                    onError={gagal}
                />
            )}
            {tab === 'asesmen' && (
                <AsesmenTab
                    p={p}
                    canManage={canManage}
                    isKader={isKader}
                    onAction={(url, body, msg) => aksi.mutate({ url, body, msg })}
                    onError={gagal}
                    onSukses={sukses}
                />
            )}
        </div>
    );
}

function RingkasanTab({ p, onCancel, canCancel }: { p: PendampinganDetail; onCancel: () => void; canCancel: boolean }) {
    const { user } = useAuth();
    return (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div className="card lg:col-span-2 space-y-4">
                <div>
                    <h3 className="section-title mb-1">Motivasi</h3>
                    <p>{p.motivasi}</p>
                </div>
                <div>
                    <h3 className="section-title mb-1">Tujuan awal</h3>
                    <ul className="list-disc pl-5 space-y-1">
                        {p.tujuan_awal.map((t, i) => <li key={i}>{t}</li>)}
                    </ul>
                </div>
                {p.alasan_penolakan && <Alert variant="danger">Alasan penolakan: {p.alasan_penolakan}</Alert>}
                {p.alasan_pembatalan && <Alert variant="danger">Alasan pembatalan: {p.alasan_pembatalan}</Alert>}
                {p.alasan_pengakhiran && <Alert variant="warning">Alasan pengakhiran: {p.alasan_pengakhiran}</Alert>}
                {canCancel && (
                    <button type="button" className="btn btn-danger btn-sm" onClick={() => { if (window.confirm('Batalkan permintaan ini?')) onCancel(); }}>
                        Batalkan permintaan
                    </button>
                )}
                {user?.role === 'admin' && <Link to="/admin/antrean" className="btn btn-secondary btn-sm">Kelola di Antrean Admin</Link>}
            </div>
            <div className="card space-y-3">
                <h3 className="section-title">Informasi siklus</h3>
                <dl className="text-sm space-y-1">
                    <div className="flex justify-between gap-2"><dt className="muted">Dibuat</dt><dd>{formatWaktu(p.created_at)}</dd></div>
                    <div className="flex justify-between gap-2"><dt className="muted">Aktif sejak</dt><dd>{formatWaktu(p.active_at)}</dd></div>
                    <div className="flex justify-between gap-2"><dt className="muted">Ditutup</dt><dd>{formatWaktu(p.closed_at)}</dd></div>
                    <div className="flex justify-between gap-2"><dt className="muted">Tinjauan dibuka</dt><dd>{formatWaktu(p.review_opened_at)}</dd></div>
                </dl>
                {p.riwayat.length > 0 && (
                    <div>
                        <h4 className="font-semibold text-sm mb-1">Riwayat penugasan &amp; status</h4>
                        <ul className="space-y-2 text-sm">
                            {p.riwayat.map((r) => (
                                <li key={r.id} className="border-l-2 border-[var(--color-border)] pl-2">
                                    <span className="font-medium">{r.jenis === 'penugasan' ? 'Penugasan' : 'Status'}</span>
                                    {r.status_tujuan && <>: {r.status_asal ?? 'baru'} → {r.status_tujuan}</>}
                                    {r.alasan && <span className="block muted">{r.alasan}</span>}
                                    <span className="block muted">{formatTanggal(r.created_at)} · {r.aktor?.nama ?? 'Sistem'}</span>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </div>
        </div>
    );
}

function TujuanForm({ initial, onSubmit, submitLabel }: { initial?: Tujuan; onSubmit: (data: { judul: string; indikator_keberhasilan: string; tanggal_target: string }) => void; submitLabel: string }) {
    const [judul, setJudul] = useState(initial?.judul ?? '');
    const [indikator, setIndikator] = useState(initial?.indikator_keberhasilan ?? '');
    const [tanggal, setTanggal] = useState(initial?.tanggal_target ?? '');
    return (
        <form
            className="space-y-2"
            onSubmit={(e) => {
                e.preventDefault();
                onSubmit({ judul, indikator_keberhasilan: indikator, tanggal_target: tanggal });
            }}
        >
            <div>
                <label className="label">Judul (5–120 karakter)</label>
                <input className="input" minLength={5} maxLength={120} required value={judul} onChange={(e) => setJudul(e.target.value)} />
            </div>
            <div>
                <label className="label">Indikator keberhasilan (5–300 karakter)</label>
                <textarea className="input" minLength={5} maxLength={300} required value={indikator} onChange={(e) => setIndikator(e.target.value)} />
            </div>
            <div>
                <label className="label">Tanggal target</label>
                <input className="input" type="date" min={hariIniWib()} required value={tanggal} onChange={(e) => setTanggal(e.target.value)} />
            </div>
            <button type="submit" className="btn btn-primary btn-sm">{submitLabel}</button>
        </form>
    );
}

function RencanaTab({ p, canDraft, canManage, canPublish, onAction }: {
    p: PendampinganDetail;
    canDraft: boolean;
    canManage: boolean;
    canPublish: boolean;
    onAction: (url: string, method: 'post' | 'patch' | 'delete', body: unknown, msg: string) => void;
}) {
    const rencana = p.rencana;
    return (
        <div className="space-y-4">
            <div className="card flex flex-wrap items-center justify-between gap-2">
                <h3 className="section-title">Rencana Pengembangan</h3>
                {rencana && <StatusBadge status={rencana.status} />}
            </div>
            {!rencana ? (
                <div className="card"><p className="muted">Rencana belum tersedia.</p></div>
            ) : (
                <>
                    {rencana.tujuan.length === 0 && <div className="card"><p className="muted">Belum ada tujuan. Tambahkan 1–3 tujuan pengembangan.</p></div>}
                    {rencana.tujuan.map((t) => (
                        <div key={t.id} className="card space-y-3">
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h4 className="font-bold">{t.judul}</h4>
                                    <p className="text-sm mt-1">{t.indikator_keberhasilan}</p>
                                    <p className="muted mt-1">Target: {formatTanggal(t.tanggal_target)}</p>
                                </div>
                                <StatusBadge status={t.status} />
                            </div>
                            {canDraft && (
                                <details>
                                    <summary className="btn btn-secondary btn-sm">Sunting tujuan</summary>
                                    <div className="mt-3 space-y-3">
                                        <TujuanForm initial={t} submitLabel="Simpan perubahan" onSubmit={(data) => onAction(`/tujuan/${t.id}`, 'patch', data, 'Tujuan berhasil diperbarui.')} />
                                        <button type="button" className="btn btn-danger btn-sm" onClick={() => { if (window.confirm('Hapus tujuan ini?')) onAction(`/tujuan/${t.id}`, 'delete', undefined, 'Tujuan dihapus.'); }}>Hapus tujuan</button>
                                    </div>
                                </details>
                            )}
                            {rencana.status === 'aktif' && canManage && (
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <form
                                        className="space-y-2"
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            const status = String(new FormData(e.currentTarget).get('status') ?? '');
                                            onAction(`/tujuan/${t.id}`, 'patch', { status }, 'Status tujuan diperbarui.');
                                        }}
                                    >
                                        <label className="label" htmlFor={`status-${t.id}`}>Status tujuan</label>
                                        <select id={`status-${t.id}`} name="status" className="input" defaultValue={t.status}>
                                            <option value="terbuka">Terbuka</option>
                                            <option value="tercapai">Tercapai</option>
                                            <option value="tidak_tercapai">Belum tercapai</option>
                                        </select>
                                        <button type="submit" className="btn btn-secondary btn-sm">Perbarui status</button>
                                    </form>
                                    <details>
                                        <summary className="btn btn-secondary btn-sm">Ubah tanggal target</summary>
                                        <form
                                            className="mt-2 space-y-2"
                                            onSubmit={(e) => {
                                                e.preventDefault();
                                                const fd = new FormData(e.currentTarget);
                                                onAction(`/tujuan/${t.id}`, 'patch', { tanggal_target: fd.get('tanggal_target'), alasan: fd.get('alasan') }, 'Tanggal target diperbarui.');
                                            }}
                                        >
                                            <label className="label" htmlFor={`target-${t.id}`}>Tanggal target baru</label>
                                            <input id={`target-${t.id}`} name="tanggal_target" type="date" min={hariIniWib()} defaultValue={t.tanggal_target} required className="input" />
                                            <label className="label" htmlFor={`alasan-${t.id}`}>Alasan perubahan (5–500 karakter)</label>
                                            <textarea id={`alasan-${t.id}`} name="alasan" minLength={5} maxLength={500} required className="input" />
                                            <button type="submit" className="btn btn-primary btn-sm">Simpan tanggal</button>
                                        </form>
                                    </details>
                                </div>
                            )}
                            {t.riwayat && t.riwayat.length > 0 && (
                                <details>
                                    <summary className="muted cursor-pointer">Riwayat perubahan tujuan</summary>
                                    <ul className="text-sm mt-2 space-y-1">
                                        {t.riwayat.map((r) => <li key={r.id}>{r.jenis === 'tanggal' ? 'Tanggal' : 'Status'}: {r.nilai_lama} → {r.nilai_baru} · {formatTanggal(r.created_at)}{r.alasan ? ` · ${r.alasan}` : ''}</li>)}
                                    </ul>
                                </details>
                            )}
                        </div>
                    ))}
                    {canDraft && rencana.tujuan.length < 3 && (
                        <div className="card">
                            <h4 className="font-semibold mb-3">Tambah tujuan ({rencana.tujuan.length}/3)</h4>
                            <TujuanForm submitLabel="Tambah tujuan" onSubmit={(data) => onAction(`/pendampingan/${p.id}/rencana/tujuan`, 'post', data, 'Tujuan berhasil ditambahkan.')} />
                        </div>
                    )}
                    {canPublish && (
                        <div className="card">
                            <p className="text-sm mb-3">Rencana harus memiliki 1–3 tujuan valid dan tanggal target tidak sebelum hari ini. Setelah diterbitkan, judul dan indikator terkunci.</p>
                            <button type="button" className="btn btn-primary" disabled={rencana.tujuan.length < 1 || rencana.tujuan.length > 3} onClick={() => { if (window.confirm('Terbitkan rencana pengembangan ini?')) onAction(`/rencana/${rencana.id}/terbitkan`, 'post', undefined, 'Rencana berhasil diterbitkan.'); }}>
                                Terbitkan rencana
                            </button>
                        </div>
                    )}
                </>
            )}
        </div>
    );
}

function SesiTab({ p, canManage, isKader, onAction }: {
    p: PendampinganDetail;
    canManage: boolean;
    isKader: boolean;
    onAction: (url: string, method: 'post' | 'patch' | 'put', body: unknown, msg: string) => void;
}) {
    const kosong = { tanggal_sesi: hariIniWib(), moda: 'luring', topik: '', catatan_pembahasan: '', tindak_lanjut: '', tanggal_sesi_berikutnya: '' };
    const [form, setForm] = useState(kosong);
    return (
        <div className="space-y-4">
            {canManage && (
                <div className="card">
                    <h3 className="section-title mb-3">Catat sesi baru</h3>
                    <form
                        className="space-y-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            onAction(`/pendampingan/${p.id}/sesi`, 'post', { ...form, tindak_lanjut: form.tindak_lanjut || null, tanggal_sesi_berikutnya: form.tanggal_sesi_berikutnya || null }, 'Catatan sesi berhasil disimpan.');
                            setForm(kosong);
                        }}
                    >
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label className="label" htmlFor="tanggal_sesi">Tanggal sesi</label>
                                <input id="tanggal_sesi" type="date" max={hariIniWib()} required className="input" value={form.tanggal_sesi} onChange={(e) => setForm({ ...form, tanggal_sesi: e.target.value })} />
                            </div>
                            <div>
                                <span className="label">Moda</span>
                                <div className="flex gap-2">
                                    {['luring', 'daring'].map((m) => (
                                        <label key={m} className="btn btn-secondary flex-1 justify-center cursor-pointer">
                                            <input type="radio" name="moda" value={m} className="mr-2" checked={form.moda === m} onChange={() => setForm({ ...form, moda: m })} /> {m === 'luring' ? 'Luring' : 'Daring'}
                                        </label>
                                    ))}
                                </div>
                            </div>
                        </div>
                        <div>
                            <label className="label" htmlFor="topik">Topik (3–150 karakter)</label>
                            <input id="topik" minLength={3} maxLength={150} required className="input" value={form.topik} onChange={(e) => setForm({ ...form, topik: e.target.value })} />
                        </div>
                        <div>
                            <label className="label" htmlFor="catatan_pembahasan">Catatan pembahasan (10–3000 karakter)</label>
                            <textarea id="catatan_pembahasan" minLength={10} maxLength={3000} required className="input" value={form.catatan_pembahasan} onChange={(e) => setForm({ ...form, catatan_pembahasan: e.target.value })} />
                        </div>
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label className="label" htmlFor="tindak_lanjut">Tindak lanjut (opsional)</label>
                                <textarea id="tindak_lanjut" maxLength={1000} className="input" value={form.tindak_lanjut} onChange={(e) => setForm({ ...form, tindak_lanjut: e.target.value })} />
                            </div>
                            <div>
                                <label className="label" htmlFor="tanggal_sesi_berikutnya">Tanggal sesi berikutnya (opsional)</label>
                                <input id="tanggal_sesi_berikutnya" type="date" className="input" value={form.tanggal_sesi_berikutnya} onChange={(e) => setForm({ ...form, tanggal_sesi_berikutnya: e.target.value })} />
                            </div>
                        </div>
                        <button type="submit" className="btn btn-primary">Simpan catatan sesi</button>
                    </form>
                </div>
            )}
            {p.catatan_sesi.length === 0 ? (
                <div className="card"><p className="muted">Belum ada catatan sesi.</p></div>
            ) : (
                p.catatan_sesi.map((s) => <SesiCard key={s.id} s={s} canManage={canManage} isKader={isKader} pAktif={p.status === 'aktif'} onAction={onAction} />)
            )}
        </div>
    );
}

function SesiCard({ s, canManage, isKader, pAktif, onAction }: {
    s: Sesi;
    canManage: boolean;
    isKader: boolean;
    pAktif: boolean;
    onAction: (url: string, method: 'post' | 'patch' | 'put', body: unknown, msg: string) => void;
}) {
    const [refleksi, setRefleksi] = useState(s.refleksi?.isi ?? '');
    return (
        <div className="card space-y-3">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h4 className="font-bold">{s.topik}</h4>
                    <p className="muted">{formatTanggal(s.tanggal_sesi)} · {s.moda === 'luring' ? 'Luring' : 'Daring'} · dicatat {s.fasilitator?.nama}</p>
                </div>
                {s.disunting_pada && <span className="badge badge-neutral">Disunting {formatTanggal(s.disunting_pada)}</span>}
            </div>
            <p className="whitespace-pre-line">{s.catatan_pembahasan}</p>
            {s.tindak_lanjut && <p className="text-sm"><strong>Tindak lanjut:</strong> {s.tindak_lanjut}</p>}
            {s.tanggal_sesi_berikutnya && <p className="text-sm"><strong>Sesi berikutnya:</strong> {formatTanggal(s.tanggal_sesi_berikutnya)}</p>}
            <div className="border-t border-[var(--color-border)] pt-3">
                <h5 className="font-semibold text-sm mb-1">Refleksi Kader</h5>
                {s.refleksi ? <p className="whitespace-pre-line text-sm">{s.refleksi.isi}</p> : <p className="muted">Belum ada refleksi.</p>}
                {isKader && pAktif && (
                    <form className="mt-2 space-y-2" onSubmit={(e) => { e.preventDefault(); onAction(`/sesi/${s.id}/refleksi`, 'put', { isi: refleksi }, 'Refleksi berhasil disimpan.'); }}>
                        <label className="label" htmlFor={`refleksi-${s.id}`}>{s.refleksi ? 'Sunting refleksi (maks. 500 karakter)' : 'Tambah refleksi (maks. 500 karakter)'}</label>
                        <textarea id={`refleksi-${s.id}`} maxLength={500} required className="input" value={refleksi} onChange={(e) => setRefleksi(e.target.value)} />
                        <button type="submit" className="btn btn-primary btn-sm">Simpan refleksi</button>
                    </form>
                )}
            </div>
            {canManage && (
                <details>
                    <summary className="btn btn-secondary btn-sm">Sunting catatan sesi</summary>
                    <form
                        className="mt-3 space-y-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            const fd = new FormData(e.currentTarget);
                            onAction(`/sesi/${s.id}`, 'patch', {
                                tanggal_sesi: fd.get('tanggal_sesi'),
                                moda: fd.get('moda'),
                                topik: fd.get('topik'),
                                catatan_pembahasan: fd.get('catatan_pembahasan'),
                                tindak_lanjut: fd.get('tindak_lanjut') || null,
                                tanggal_sesi_berikutnya: fd.get('tanggal_sesi_berikutnya') || null,
                            }, 'Catatan sesi berhasil disunting.');
                        }}
                    >
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label className="label" htmlFor={`tgl-${s.id}`}>Tanggal sesi</label>
                                <input id={`tgl-${s.id}`} name="tanggal_sesi" type="date" max={hariIniWib()} defaultValue={s.tanggal_sesi} required className="input" />
                            </div>
                            <div>
                                <span className="label">Moda</span>
                                <div className="flex gap-2">
                                    {['luring', 'daring'].map((m) => (
                                        <label key={m} className="btn btn-secondary flex-1 justify-center cursor-pointer">
                                            <input type="radio" name="moda" value={m} className="mr-2" defaultChecked={s.moda === m} /> {m === 'luring' ? 'Luring' : 'Daring'}
                                        </label>
                                    ))}
                                </div>
                            </div>
                        </div>
                        <div>
                            <label className="label" htmlFor={`topik-${s.id}`}>Topik</label>
                            <input id={`topik-${s.id}`} name="topik" defaultValue={s.topik} minLength={3} maxLength={150} required className="input" />
                        </div>
                        <div>
                            <label className="label" htmlFor={`catatan-${s.id}`}>Catatan pembahasan</label>
                            <textarea id={`catatan-${s.id}`} name="catatan_pembahasan" defaultValue={s.catatan_pembahasan} minLength={10} maxLength={3000} required className="input" />
                        </div>
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label className="label" htmlFor={`tl-${s.id}`}>Tindak lanjut</label>
                                <textarea id={`tl-${s.id}`} name="tindak_lanjut" defaultValue={s.tindak_lanjut ?? ''} maxLength={1000} className="input" />
                            </div>
                            <div>
                                <label className="label" htmlFor={`next-${s.id}`}>Tanggal sesi berikutnya</label>
                                <input id={`next-${s.id}`} name="tanggal_sesi_berikutnya" type="date" defaultValue={s.tanggal_sesi_berikutnya ?? ''} className="input" />
                            </div>
                        </div>
                        <button type="submit" className="btn btn-primary btn-sm">Simpan suntingan</button>
                    </form>
                </details>
            )}
        </div>
    );
}

function RujukanTab({ p, canManage, onCreated, onError }: {
    p: PendampinganDetail;
    canManage: boolean;
    onCreated: (id: string) => void;
    onError: (e: unknown) => void;
}) {
    const [form, setForm] = useState({ mentor_id: '', alasan_kebutuhan: '', tujuan_id: '', catatan_untuk_mentor: '', persetujuan_kader: false });
    const [error, setError] = useState('');
    const mentors = p.mentor_tersedia ?? [];
    const buat = useMutation({
        mutationFn: async () => (await api.post(`/pendampingan/${p.id}/rujukan`, { ...form, tujuan_id: form.tujuan_id || undefined, catatan_untuk_mentor: form.catatan_untuk_mentor || null })).data.data,
        onSuccess: (r) => onCreated(r.id),
        onError: (e) => { setError(errorMessage(e)); onError(e); },
    });
    return (
        <div className="space-y-4">
            {canManage && (
                <div className="card">
                    <h3 className="section-title mb-3">Buat rujukan Mentor</h3>
                    {mentors.length === 0 ? (
                        <Alert variant="warning">Belum ada Mentor aktif untuk minat ini. Catat kebutuhan pada tindak lanjut sesi dan hubungi Admin.</Alert>
                    ) : (
                        <form className="space-y-3" onSubmit={(e) => { e.preventDefault(); setError(''); buat.mutate(); }}>
                            {error && <Alert variant="danger">{error}</Alert>}
                            <div>
                                <label className="label" htmlFor="mentor_id">Mentor (kontak hanya terlihat Admin/Fasilitator)</label>
                                <select id="mentor_id" required className="input" value={form.mentor_id} onChange={(e) => setForm({ ...form, mentor_id: e.target.value })}>
                                    <option value="">Pilih Mentor</option>
                                    {mentors.map((m) => (
                                        <option key={m.id} value={m.id}>
                                            {m.nama}{m.jabatan_organisasi ? `, ${m.jabatan_organisasi}` : ''} · {m.contact_email || m.contact_whatsapp}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="label" htmlFor="alasan_kebutuhan">Alasan/kebutuhan (5–500 karakter)</label>
                                <textarea id="alasan_kebutuhan" minLength={5} maxLength={500} required className="input" value={form.alasan_kebutuhan} onChange={(e) => setForm({ ...form, alasan_kebutuhan: e.target.value })} />
                            </div>
                            <div>
                                <label className="label" htmlFor="tujuan_id">Tujuan terkait (opsional)</label>
                                <select id="tujuan_id" className="input" value={form.tujuan_id} onChange={(e) => setForm({ ...form, tujuan_id: e.target.value })}>
                                    <option value="">Tidak ditautkan</option>
                                    {(p.rencana?.tujuan ?? []).map((t) => <option key={t.id} value={t.id}>{t.judul}</option>)}
                                </select>
                            </div>
                            <div>
                                <label className="label" htmlFor="catatan_untuk_mentor">Catatan untuk Mentor (opsional, maks. 500)</label>
                                <textarea id="catatan_untuk_mentor" maxLength={500} className="input" value={form.catatan_untuk_mentor} onChange={(e) => setForm({ ...form, catatan_untuk_mentor: e.target.value })} />
                            </div>
                            <label className="flex items-start gap-2 text-sm">
                                <input type="checkbox" className="mt-1 w-5 h-5 accent-[var(--color-primary)]" checked={form.persetujuan_kader} onChange={(e) => setForm({ ...form, persetujuan_kader: e.target.checked })} />
                                <span>Kader menyetujui nama, minat dan rumpun, motivasi, serta tujuan pengembangannya dibagikan kepada Mentor ini.</span>
                            </label>
                            <button type="submit" className="btn btn-primary" disabled={buat.isPending || !form.persetujuan_kader}>{buat.isPending ? 'Mengirim…' : 'Kirim rujukan'}</button>
                        </form>
                    )}
                </div>
            )}
            {p.rujukan.length === 0 ? (
                <div className="card"><p className="muted">Belum ada rujukan Mentor.</p></div>
            ) : (
                p.rujukan.map((r) => (
                    <div key={r.id} className="card card-sm flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="font-semibold">{r.mentor.nama}</span>
                                <StatusBadge status={r.status} />
                            </div>
                            <p className="muted mt-1">Dibuat {formatTanggal(r.created_at)}</p>
                            {r.alasan_kebutuhan && <p className="text-sm mt-1">{r.alasan_kebutuhan}</p>}
                            {r.status === 'diterima' && <p className="muted mt-1">Kontak Mentor dapat dilihat Fasilitator/Admin pada detail rujukan dan diberikan kepada Kader di luar platform.</p>}
                        </div>
                        <Link to={`/rujukan/${r.id}`} className="btn btn-secondary btn-sm">Detail rujukan</Link>
                    </div>
                ))
            )}
        </div>
    );
}

function AsesmenTab({ p, canManage, isKader, onAction, onError, onSukses }: {
    p: PendampinganDetail;
    canManage: boolean;
    isKader: boolean;
    onAction: (url: string, body: unknown, msg: string) => void;
    onError: (e: unknown) => void;
    onSukses: (msg: string) => void;
}) {
    const [komentar, setKomentar] = useState(p.review_comment ?? '');
    const [konfirmasi, setKonfirmasi] = useState(false);
    const awal = p.asesmen.awal;
    const akhir = p.asesmen.akhir;
    const skorMap = (a: typeof awal) => new Map((a?.skor ?? []).map((s) => [s.kompetensi_id, s.skor]));
    const awalMap = skorMap(awal);
    const akhirMap = skorMap(akhir);

    const tutup = async (e: React.FormEvent) => {
        e.preventDefault();
        const body = { komentar_tinjauan: komentar, konfirmasi_tanpa_asesmen_akhir: konfirmasi };
        try {
            await api.post(`/pendampingan/${p.id}/tinjauan/tutup`, body);
            onSukses('Tinjauan akhir siklus ditutup.');
        } catch (err) {
            if (errorCode(err) === 'KONFIRMASI_DIPERLUKAN') {
                if (window.confirm(errorMessage(err))) {
                    try {
                        await api.post(`/pendampingan/${p.id}/tinjauan/tutup`, { ...body, konfirmasi_tanpa_asesmen_akhir: true });
                        onSukses('Tinjauan akhir siklus ditutup.');
                    } catch (e2) {
                        onError(e2);
                    }
                }
            } else {
                onError(err);
            }
        }
    };

    return (
        <div className="space-y-4">
            <div className="card space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 className="section-title">Asesmen Diri Kompetensi</h3>
                        <p className="muted">Skala 1–5: 1 pemula, 3 mampu dengan arahan, 5 percaya diri dan mampu membimbing orang lain.</p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {(awal || isKader) && <Link to={`/pendampingan/${p.id}/asesmen/awal`} className="btn btn-secondary btn-sm">Asesmen awal</Link>}
                        {(akhir || (isKader && p.review_opened_at)) && <Link to={`/pendampingan/${p.id}/asesmen/akhir`} className="btn btn-secondary btn-sm">Asesmen akhir</Link>}
                    </div>
                </div>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                    <div className="card card-sm">
                        <p className="font-semibold">Asesmen awal</p>
                        {awal ? <p className="muted">Terkirim {formatWaktu(awal.submitted_at)}{awal.locked ? ' · Terkunci' : ''}</p> : <p className="muted">Belum dikirim. Tenggat 7 hari sejak pendampingan aktif ({formatTanggal(p.active_at)}).</p>}
                    </div>
                    <div className="card card-sm">
                        <p className="font-semibold">Asesmen akhir</p>
                        {akhir ? <p className="muted">Terkirim {formatWaktu(akhir.submitted_at)}{akhir.locked ? ' · Terkunci' : ''}</p> : p.review_opened_at ? <p className="muted">Belum dikirim. Tenggat 14 hari sejak tinjauan dibuka ({formatTanggal(p.review_opened_at)}).</p> : <p className="muted">Tersedia setelah Fasilitator membuka tinjauan akhir siklus.</p>}
                    </div>
                </div>
                {(p.minat.kompetensi ?? []).length > 0 && (
                    <div className="overflow-x-auto">
                        <table className="table">
                            <thead><tr><th>Kompetensi</th><th>Awal</th><th>Akhir</th></tr></thead>
                            <tbody>
                                {(p.minat.kompetensi ?? []).map((k) => (
                                    <tr key={k.id}><td>{k.nama}</td><td>{awalMap.get(k.id) ?? '-'}</td><td>{akhirMap.get(k.id) ?? '-'}</td></tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {p.asesmen.perbandingan && (
                <div className="card">
                    <h3 className="section-title mb-2">Perbandingan awal–akhir</h3>
                    <div className="overflow-x-auto">
                        <table className="table">
                            <thead><tr><th>Kompetensi</th><th>Awal</th><th>Akhir</th><th>Selisih</th></tr></thead>
                            <tbody>
                                {p.asesmen.perbandingan.map((row, i) => (
                                    <tr key={i}>
                                        <td>{row.kompetensi}</td><td>{row.awal}</td><td>{row.akhir}</td>
                                        <td><span className={`badge ${row.meningkat ? 'badge-success' : 'badge-neutral'}`}>{row.selisih > 0 ? '+' : ''}{row.selisih}</span> {row.meningkat ? 'Meningkat' : ''}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}

            {canManage && (
                <div className="card space-y-3">
                    <h3 className="section-title">Tinjauan akhir siklus</h3>
                    {!p.review_opened_at ? (
                        <>
                            <p className="muted">Tinjauan hanya dapat dibuka setelah asesmen awal dikirim dan rencana pengembangan berstatus aktif.</p>
                            {!awal && <Alert variant="warning">Asesmen awal kader belum dikirim.</Alert>}
                            {p.rencana?.status !== 'aktif' && <Alert variant="warning">Rencana pengembangan belum diterbitkan.</Alert>}
                            <button type="button" className="btn btn-primary" disabled={!awal || p.rencana?.status !== 'aktif'} onClick={() => { if (window.confirm('Buka tinjauan akhir siklus? Kader akan dapat mengisi asesmen akhir.')) onAction(`/pendampingan/${p.id}/tinjauan/buka`, {}, 'Tinjauan akhir siklus dibuka.'); }}>
                                Buka tinjauan akhir siklus
                            </button>
                        </>
                    ) : p.status === 'aktif' ? (
                        <>
                            <p className="muted">Tinjauan dibuka {formatWaktu(p.review_opened_at)}.</p>
                            {!akhir && <Alert variant="warning">Asesmen akhir kader belum dikirim. Menutup tinjauan akan membuat asesmen akhir tidak dapat diisi.</Alert>}
                            <form className="space-y-3" onSubmit={tutup}>
                                <div>
                                    <label htmlFor="komentar_tinjauan" className="label">Komentar tinjauan (5–500 karakter)</label>
                                    <textarea id="komentar_tinjauan" minLength={5} maxLength={500} required className="input" value={komentar} onChange={(e) => setKomentar(e.target.value)} />
                                </div>
                                {!akhir && (
                                    <label className="flex items-start gap-2 text-sm">
                                        <input type="checkbox" className="mt-1 w-5 h-5 accent-[var(--color-primary)]" checked={konfirmasi} onChange={(e) => setKonfirmasi(e.target.checked)} />
                                        <span>Saya memahami asesmen akhir belum dikirim dan tetap ingin menutup tinjauan.</span>
                                    </label>
                                )}
                                <button type="submit" className="btn btn-primary">Tutup tinjauan akhir siklus</button>
                            </form>
                        </>
                    ) : (
                        <>
                            <p className="muted">Tinjauan ditutup {formatWaktu(p.review_closed_at)}.</p>
                            <p><strong>Komentar tinjauan:</strong> {p.review_comment}</p>
                        </>
                    )}
                </div>
            )}
            {!canManage && p.review_comment && (
                <div className="card">
                    <h3 className="section-title mb-1">Komentar tinjauan</h3>
                    <p>{p.review_comment}</p>
                </div>
            )}
        </div>
    );
}
