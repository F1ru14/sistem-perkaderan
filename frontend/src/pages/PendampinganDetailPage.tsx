import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { Loading } from '../components/Loading';
import { RingkasanRekomendasiMinat } from '../components/RekomendasiMinat';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorCode, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal, formatWaktu, hariIniWib } from '../lib/format';
import type { PendampinganDetail, Penugasan, Sesi, SiklusMinat } from '../lib/types';

type Tab = 'ringkasan' | 'penugasan' | 'sesi' | 'siklus' | 'asesmen';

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
    const sukses = (msg: string) => {
        resetFeedback();
        setPesan(msg);
        qc.invalidateQueries({ queryKey: ['pendampingan', id] });
        qc.invalidateQueries({ queryKey: ['dasbor'] });
    };
    const gagal = (e: unknown) => { resetFeedback(); setErrors(fieldErrors(e)); setError(errorMessage(e)); };

    const aksi = useMutation({
        mutationFn: async ({ url, method = 'post', body }: { url: string; method?: 'post' | 'patch' | 'delete' | 'put'; body?: unknown; msg?: string }) => {
            const res = await api.request({ url, method, data: body });
            return res.data;
        },
        onSuccess: (_data, vars) => sukses(vars.msg ?? 'Perubahan berhasil disimpan.'),
        onError: gagal,
    });

    if (isLoading) return <Loading />;
    if (!p) return <Alert variant="danger">Data pendampingan tidak ditemukan atau tidak dapat diakses.</Alert>;

    const isKaderPemilik = user?.role === 'kader' && p.kader?.id === user.id;
    const canManage = user?.role === 'fasilitator' && p.fasilitator?.id === user.id && p.status === 'aktif';
    const tabs: Array<{ key: Tab; label: string }> = [
        { key: 'ringkasan', label: 'Ringkasan' },
        { key: 'penugasan', label: 'Penugasan' },
        { key: 'sesi', label: 'Sesi' },
        { key: 'siklus', label: 'Siklus Minat/Rujukan' },
        { key: 'asesmen', label: 'Asesmen' },
    ];

    return (
        <div className="space-y-4">
            <div className="card">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 className="text-2xl font-bold">{user?.role === 'fasilitator' ? `Ruang Kerja: ${p.kader?.nama ?? 'Kader'}` : 'Pendampingan Saya'}</h2>
                        <div className="flex flex-wrap items-center gap-2 mt-2">
                            {p.kader_minat.map((km) => (
                                <span key={km.id} className="inline-flex flex-wrap items-center gap-1 text-sm">
                                    <span className="font-medium">{km.minat?.nama}</span>
                                    {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                                </span>
                            ))}
                            <StatusBadge status={p.status} />
                            {p.siap_rujukan && <span className="badge badge-success">Siap rujukan</span>}
                        </div>
                        <p className="muted mt-2">
                            Kader: <strong className="text-[var(--color-text)]">{p.kader?.nama}</strong> · Fasilitator:{' '}
                            <strong className="text-[var(--color-text)]">{p.fasilitator?.nama ?? 'Belum ditugaskan'}</strong>
                            {' · '}Progres 3 penugasan: <strong className="text-[var(--color-text)]">{p.progres_penugasan.diterima}/3 diterima</strong>
                        </p>
                    </div>
                    {canManage && (
                        <div className="flex flex-wrap gap-2">
                            <button type="button" className="btn btn-primary btn-sm" onClick={() => setTab('penugasan')}>Tambah penugasan</button>
                            <button type="button" className="btn btn-secondary btn-sm" onClick={() => setTab('sesi')}>Catat sesi</button>
                            <button type="button" className="btn btn-secondary btn-sm" onClick={() => setTab('siklus')}>Buat rujukan</button>
                        </div>
                    )}
                </div>
                {p.status === 'diakhiri' && (
                    <div className="alert alert-info mt-3">Pendampingan telah diakhiri. Data hanya dapat dibaca.</div>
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

            {tab === 'ringkasan' && (
                <RingkasanTab
                    p={p}
                    isKaderPemilik={isKaderPemilik}
                    onCancel={() => aksi.mutate({ url: `/pendampingan/${p.id}/batalkan`, msg: 'Permintaan berhasil dibatalkan.' })}
                />
            )}
            {tab === 'penugasan' && (
                <PenugasanTab p={p} canManage={canManage} isKaderPemilik={isKaderPemilik} onAction={(url, method, body, msg) => aksi.mutate({ url, method, body, msg })} />
            )}
            {tab === 'sesi' && (
                <SesiTab p={p} canManage={canManage} isKaderPemilik={isKaderPemilik} onAction={(url, method, body, msg) => aksi.mutate({ url, method, body, msg })} />
            )}
            {tab === 'siklus' && (
                <SiklusTab
                    p={p}
                    canManage={canManage}
                    isKaderPemilik={isKaderPemilik}
                    onAction={(url, method, body, msg) => aksi.mutate({ url, method, body, msg })}
                    onCreatedRujukan={(rujukanId) => { qc.invalidateQueries({ queryKey: ['pendampingan', id] }); navigate(`/rujukan/${rujukanId}`); }}
                    onError={gagal}
                    onSukses={sukses}
                />
            )}
            {tab === 'asesmen' && <AsesmenTab p={p} isKaderPemilik={isKaderPemilik} />}
        </div>
    );
}

function RingkasanTab({ p, isKaderPemilik, onCancel }: { p: PendampinganDetail; isKaderPemilik: boolean; onCancel: () => void }) {
    const { user } = useAuth();
    const canCancel = isKaderPemilik && ['menunggu', 'belum_terhubung', 'ditolak'].includes(p.status);
    return (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div className="card lg:col-span-2 space-y-4">
                <h3 className="section-title">Minat &amp; konteks Kader</h3>
                {p.kader_minat.map((km) => (
                    <div key={km.id} className="card card-sm space-y-2">
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="font-bold">{km.minat?.nama}</span>
                            {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                        </div>
                        <div>
                            <p className="text-sm font-semibold">Motivasi</p>
                            <p className="text-sm">{km.motivasi}</p>
                        </div>
                        <div>
                            <p className="text-sm font-semibold">Tujuan awal</p>
                            <ul className="list-disc pl-5 text-sm">
                                {km.tujuan_awal.map((t, i) => <li key={i}>{t}</li>)}
                            </ul>
                        </div>
                    </div>
                ))}
                <RingkasanRekomendasiMinat hasil={p.tes_minat_hasil} />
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
                <h3 className="section-title">Informasi pendampingan</h3>
                <dl className="text-sm space-y-1">
                    <div className="flex justify-between gap-2"><dt className="muted">Dibuat</dt><dd>{formatWaktu(p.created_at)}</dd></div>
                    <div className="flex justify-between gap-2"><dt className="muted">Aktif sejak</dt><dd>{formatWaktu(p.active_at)}</dd></div>
                    <div className="flex justify-between gap-2"><dt className="muted">Ditutup</dt><dd>{formatWaktu(p.closed_at)}</dd></div>
                </dl>
                {p.riwayat.length > 0 && (
                    <div>
                        <h4 className="font-semibold text-sm mb-1">Riwayat penugasan &amp; status</h4>
                        <ul className="space-y-2 text-sm">
                            {p.riwayat.map((r) => (
                                <li key={r.id} className="border-l-2 border-[var(--color-border)] pl-2">
                                    <span className="font-medium">{r.jenis === 'penugasan' ? 'Penugasan' : 'Status'}</span>
                                    {r.status_tujuan && <>: {r.status_asal ?? 'baru'} → {r.status_tujuan}</>}
                                    {r.fasilitator_asal && r.fasilitator_tujuan && (
                                        <span className="block muted">{r.fasilitator_asal.nama ?? 'Fasilitator lama'} → {r.fasilitator_tujuan.nama ?? 'Fasilitator baru'}</span>
                                    )}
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

type ActionFn = (url: string, method: 'post' | 'patch' | 'delete' | 'put', body: unknown, msg: string) => void;

function PenugasanTab({ p, canManage, isKaderPemilik, onAction }: {
    p: PendampinganDetail;
    canManage: boolean;
    isKaderPemilik: boolean;
    onAction: ActionFn;
}) {
    const kosong = { judul: '', instruksi: '', hasil_diharapkan: '', tenggat: '' };
    const [form, setForm] = useState(kosong);
    const daftar = p.penugasan ?? [];

    return (
        <div className="space-y-4">
            <div className="card flex flex-wrap items-center justify-between gap-2">
                <h3 className="section-title">Rencana Pengembangan: 3 Penugasan Kader</h3>
                <div className="flex flex-wrap items-center gap-2">
                    <span className="badge badge-neutral">{daftar.length}/3 penugasan</span>
                    <span className="badge badge-neutral">{p.progres_penugasan.diterima}/3 diterima</span>
                    {p.siap_rujukan && <span className="badge badge-success">Siap rujukan</span>}
                </div>
            </div>

            {daftar.length === 0 && (
                <div className="card">
                    <p className="muted">
                        {canManage ? 'Belum ada penugasan. Berikan 3 penugasan untuk Kader ini.' : 'Belum ada penugasan. Fasilitator akan memberikan 3 penugasan.'}
                    </p>
                </div>
            )}

            {canManage && daftar.length < 3 && p.status === 'aktif' && (
                <div className="card">
                    <h4 className="font-semibold mb-3">Tambah penugasan ({daftar.length}/3)</h4>
                    <form
                        className="space-y-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            onAction(`/pendampingan/${p.id}/penugasan`, 'post', form, 'Penugasan berhasil ditambahkan.');
                            setForm(kosong);
                        }}
                    >
                        <div>
                            <label htmlFor="judul-penugasan" className="label">Judul (5–120 karakter)</label>
                            <input id="judul-penugasan" minLength={5} maxLength={120} required className="input" value={form.judul} onChange={(e) => setForm({ ...form, judul: e.target.value })} />
                        </div>
                        <div>
                            <label htmlFor="instruksi-penugasan" className="label">Instruksi (10–1000 karakter)</label>
                            <textarea id="instruksi-penugasan" minLength={10} maxLength={1000} required className="input" value={form.instruksi} onChange={(e) => setForm({ ...form, instruksi: e.target.value })} />
                        </div>
                        <div>
                            <label htmlFor="hasil-penugasan" className="label">Hasil yang diharapkan (5–300 karakter)</label>
                            <textarea id="hasil-penugasan" minLength={5} maxLength={300} required className="input" value={form.hasil_diharapkan} onChange={(e) => setForm({ ...form, hasil_diharapkan: e.target.value })} />
                        </div>
                        <div>
                            <label htmlFor="tenggat-penugasan" className="label">Tenggat</label>
                            <input id="tenggat-penugasan" type="date" min={hariIniWib()} required className="input" value={form.tenggat} onChange={(e) => setForm({ ...form, tenggat: e.target.value })} />
                        </div>
                        <button type="submit" className="btn btn-primary">Simpan penugasan</button>
                    </form>
                </div>
            )}

            {daftar.map((t) => (
                <PenugasanCard key={t.id} t={t} p={p} canManage={canManage && p.status === 'aktif'} isKaderPemilik={isKaderPemilik} onAction={onAction} />
            ))}
        </div>
    );
}

function PenugasanCard({ t, p, canManage, isKaderPemilik, onAction }: {
    t: Penugasan;
    p: PendampinganDetail;
    canManage: boolean;
    isKaderPemilik: boolean;
    onAction: ActionFn;
}) {
    const [kirim, setKirim] = useState({ catatan_kader: t.catatan_kader ?? '', tautan_bukti: t.tautan_bukti ?? '' });
    const pAktif = p.status === 'aktif';
    const bisaKirim = isKaderPemilik && pAktif && ['diberikan', 'revisi', 'dikumpulkan'].includes(t.status);

    return (
        <div className="card space-y-3">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h4 className="font-bold">{t.slot}. {t.judul}</h4>
                    <p className="muted">Tenggat {formatTanggal(t.tenggat)}</p>
                </div>
                <div className="flex flex-wrap gap-1">
                    <StatusBadge status={t.status} />
                    {t.lewat_tenggat && <span className="badge badge-warning">Penugasan lewat tenggat</span>}
                </div>
            </div>
            <div className="text-sm space-y-2">
                <div><p className="font-semibold">Instruksi</p><p className="whitespace-pre-line">{t.instruksi}</p></div>
                <div><p className="font-semibold">Hasil yang diharapkan</p><p>{t.hasil_diharapkan}</p></div>
                {t.catatan_kader && <div><p className="font-semibold">Catatan Kader</p><p className="whitespace-pre-line">{t.catatan_kader}</p></div>}
                {t.tautan_bukti && (
                    <p>
                        <span className="font-semibold">Tautan bukti:</span>{' '}
                        <a href={t.tautan_bukti} target="_blank" rel="noopener noreferrer">{t.tautan_bukti}</a>
                    </p>
                )}
                {t.umpan_balik && <Alert variant="warning"><strong>Umpan balik revisi:</strong> {t.umpan_balik}</Alert>}
                {t.dikumpulkan_pada && <p className="muted">Dikirim {formatWaktu(t.dikumpulkan_pada)}</p>}
                {t.ditinjau_pada && <p className="muted">Ditinjau {formatWaktu(t.ditinjau_pada)}</p>}
            </div>

            {canManage && t.status === 'diberikan' && (
                <details>
                    <summary className="btn btn-secondary btn-sm">Sunting penugasan</summary>
                    <form
                        className="mt-3 space-y-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            const fd = new FormData(e.currentTarget);
                            onAction(`/penugasan/${t.id}`, 'patch', {
                                judul: fd.get('judul'),
                                instruksi: fd.get('instruksi'),
                                hasil_diharapkan: fd.get('hasil_diharapkan'),
                                tenggat: fd.get('tenggat'),
                            }, 'Penugasan berhasil disunting.');
                        }}
                    >
                        <div><label className="label" htmlFor={`judul-${t.id}`}>Judul</label><input id={`judul-${t.id}`} name="judul" minLength={5} maxLength={120} required defaultValue={t.judul} className="input" /></div>
                        <div><label className="label" htmlFor={`instruksi-${t.id}`}>Instruksi</label><textarea id={`instruksi-${t.id}`} name="instruksi" minLength={10} maxLength={1000} required defaultValue={t.instruksi} className="input" /></div>
                        <div><label className="label" htmlFor={`hasil-${t.id}`}>Hasil yang diharapkan</label><textarea id={`hasil-${t.id}`} name="hasil_diharapkan" minLength={5} maxLength={300} required defaultValue={t.hasil_diharapkan} className="input" /></div>
                        <div><label className="label" htmlFor={`tenggat-${t.id}`}>Tenggat</label><input id={`tenggat-${t.id}`} name="tenggat" type="date" min={hariIniWib()} required defaultValue={t.tenggat} className="input" /></div>
                        <div className="flex flex-wrap gap-2">
                            <button type="submit" className="btn btn-primary btn-sm">Simpan suntingan</button>
                            <button
                                type="button"
                                className="btn btn-danger btn-sm"
                                onClick={() => { if (window.confirm('Hapus penugasan ini? Slot akan tersedia lagi.')) onAction(`/penugasan/${t.id}`, 'delete', undefined, 'Penugasan dihapus.'); }}
                            >
                                Hapus penugasan
                            </button>
                        </div>
                    </form>
                </details>
            )}

            {canManage && t.status === 'dikumpulkan' && (
                <div className="grid grid-cols-1 md:grid-cols-2 gap-3 border-t border-[var(--color-border)] pt-3">
                    <button
                        type="button"
                        className="btn btn-primary"
                        onClick={() => { if (window.confirm('Terima penugasan ini?')) onAction(`/penugasan/${t.id}/terima`, 'post', undefined, 'Penugasan diterima.'); }}
                    >
                        Terima penugasan
                    </button>
                    <details>
                        <summary className="btn btn-secondary w-full">Minta revisi</summary>
                        <form
                            className="mt-2 space-y-2"
                            onSubmit={(e) => {
                                e.preventDefault();
                                const fd = new FormData(e.currentTarget);
                                onAction(`/penugasan/${t.id}/minta-revisi`, 'post', { umpan_balik: fd.get('umpan_balik') }, 'Permintaan revisi dikirim.');
                            }}
                        >
                            <label htmlFor={`umpan-${t.id}`} className="label">Umpan balik revisi (5–500 karakter)</label>
                            <textarea id={`umpan-${t.id}`} name="umpan_balik" minLength={5} maxLength={500} required className="input" />
                            <button type="submit" className="btn btn-danger btn-sm">Minta revisi</button>
                        </form>
                    </details>
                </div>
            )}

            {bisaKirim && (
                <form
                    className="space-y-2 border-t border-[var(--color-border)] pt-3"
                    onSubmit={(e) => {
                        e.preventDefault();
                        onAction(`/penugasan/${t.id}/kirim`, 'post', { catatan_kader: kirim.catatan_kader, tautan_bukti: kirim.tautan_bukti || null }, t.status === 'revisi' ? 'Kiriman revisi berhasil dikirim.' : 'Hasil penugasan berhasil dikirim.');
                    }}
                >
                    <label htmlFor={`catatan-${t.id}`} className="label">Catatan hasil (10–1000 karakter)</label>
                    <textarea id={`catatan-${t.id}`} minLength={10} maxLength={1000} required className="input" value={kirim.catatan_kader} onChange={(e) => setKirim({ ...kirim, catatan_kader: e.target.value })} />
                    <label htmlFor={`tautan-${t.id}`} className="label">Tautan bukti (opsional, http/https)</label>
                    <input id={`tautan-${t.id}`} type="url" maxLength={500} placeholder="https://…" className="input" value={kirim.tautan_bukti} onChange={(e) => setKirim({ ...kirim, tautan_bukti: e.target.value })} />
                    <button type="submit" className="btn btn-primary btn-sm">
                        {t.status === 'revisi' ? 'Kirim ulang hasil' : t.status === 'dikumpulkan' ? 'Sunting kiriman' : 'Kirim hasil'}
                    </button>
                </form>
            )}

            {t.riwayat && t.riwayat.length > 0 && (
                <details>
                    <summary className="muted cursor-pointer">Riwayat perubahan penugasan</summary>
                    <ul className="text-sm mt-2 space-y-1">
                        {t.riwayat.map((r) => (
                            <li key={r.id}>{r.jenis} · {formatTanggal(r.created_at)}{r.aktor ? ` · ${r.aktor}` : ''}</li>
                        ))}
                    </ul>
                </details>
            )}
        </div>
    );
}

function SesiTab({ p, canManage, isKaderPemilik, onAction }: {
    p: PendampinganDetail;
    canManage: boolean;
    isKaderPemilik: boolean;
    onAction: ActionFn;
}) {
    const kosong = { tanggal_sesi: hariIniWib(), moda: 'luring', topik: '', catatan_pembahasan: '', tindak_lanjut: '', tanggal_sesi_berikutnya: '' };
    const [form, setForm] = useState(kosong);
    return (
        <div className="space-y-4">
            {canManage && p.status === 'aktif' && (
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
                p.catatan_sesi.map((s) => <SesiCard key={s.id} s={s} canManage={canManage && p.status === 'aktif'} isKaderPemilik={isKaderPemilik} pAktif={p.status === 'aktif'} onAction={onAction} />)
            )}
        </div>
    );
}

function SesiCard({ s, canManage, isKaderPemilik, pAktif, onAction }: {
    s: Sesi;
    canManage: boolean;
    isKaderPemilik: boolean;
    pAktif: boolean;
    onAction: ActionFn;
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
                {isKaderPemilik && pAktif && (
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

function SiklusTab({ p, canManage, isKaderPemilik, onAction, onCreatedRujukan, onError, onSukses }: {
    p: PendampinganDetail;
    canManage: boolean;
    isKaderPemilik: boolean;
    onAction: ActionFn;
    onCreatedRujukan: (id: string) => void;
    onError: (e: unknown) => void;
    onSukses: (msg: string) => void;
}) {
    if (p.siklus_minat.length === 0) {
        return <div className="card"><p className="muted">Belum ada siklus minat. Siklus dibuat saat permintaan pendampingan diterima.</p></div>;
    }

    return (
        <div className="space-y-5">
            {p.siklus_minat.map((s) => (
                <SiklusCard
                    key={s.id}
                    p={p}
                    s={s as SiklusMinat}
                    canManage={canManage}
                    isKaderPemilik={isKaderPemilik}
                    onAction={onAction}
                    onCreatedRujukan={onCreatedRujukan}
                    onError={onError}
                    onSukses={onSukses}
                />
            ))}
        </div>
    );
}

function SiklusCard({ p, s, canManage, isKaderPemilik, onAction, onCreatedRujukan, onError, onSukses }: {
    p: PendampinganDetail;
    s: SiklusMinat;
    canManage: boolean;
    isKaderPemilik: boolean;
    onAction: ActionFn;
    onCreatedRujukan: (id: string) => void;
    onError: (e: unknown) => void;
    onSukses: (msg: string) => void;
}) {
    const [komentar, setKomentar] = useState(s.review_comment ?? '');
    const [konfirmasi, setKonfirmasi] = useState(false);
    const rujukanSelesaiRefleksi = s.rujukan.some((r) => r.status === 'selesai' && r.refleksi && r.refleksi.rencana_aksi.length > 0);
    const syaratKurang = [
        !s.asesmen.awal ? 'Asesmen awal Kader belum dikirim.' : null,
        !p.siap_rujukan ? 'Kader belum menyelesaikan 3 penugasan.' : null,
        !rujukanSelesaiRefleksi ? 'Selesaikan minimal satu rujukan Mentor dan refleksi Kader sebelum menutup siklus.' : null,
    ].filter(Boolean) as string[];

    const tutup = async (e: React.FormEvent) => {
        e.preventDefault();
        try {
            await api.post(`/siklus/${s.id}/tinjauan/tutup`, {
                komentar_tinjauan: komentar,
                konfirmasi_tanpa_asesmen_akhir: !s.asesmen.akhir ? konfirmasi : false,
            });
            onSukses('Tinjauan akhir siklus ditutup.');
        } catch (err) {
            if (errorCode(err) === 'KONFIRMASI_DIPERLUKAN') {
                if (window.confirm(errorMessage(err))) {
                    try {
                        await api.post(`/siklus/${s.id}/tinjauan/tutup`, { komentar_tinjauan: komentar, konfirmasi_tanpa_asesmen_akhir: true });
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
        <section className="card space-y-4">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h3 className="font-bold text-lg">{s.minat.nama}</h3>
                    <div className="flex flex-wrap items-center gap-2 mt-1">
                        <RumpunBadge rumpun={s.minat.rumpun} />
                        <StatusBadge status={s.status} />
                    </div>
                </div>
                <Link to={`/pendampingan/${p.id}/asesmen/${s.id}/awal`} className="btn btn-secondary btn-sm">Lihat asesmen</Link>
            </div>

            <dl className="text-sm grid grid-cols-1 sm:grid-cols-2 gap-1">
                <div><dt className="muted">Siklus aktif</dt><dd>{formatWaktu(s.active_at)}</dd></div>
                <div><dt className="muted">Tinjauan dibuka</dt><dd>{formatWaktu(s.review_opened_at)}</dd></div>
                <div><dt className="muted">Tinjauan ditutup</dt><dd>{formatWaktu(s.review_closed_at)}</dd></div>
            </dl>

            {s.review_comment && <Alert variant="info"><strong>Komentar tinjauan:</strong> {s.review_comment}</Alert>}

            {isKaderPemilik && p.status === 'aktif' && s.status !== 'aktif' && (
                <button
                    type="button"
                    className="btn btn-primary btn-sm"
                    onClick={() => { if (window.confirm(`Mulai siklus baru untuk minat ${s.minat.nama}?`)) onAction(`/kader/minat/${s.kader_minat_id}/siklus`, 'post', undefined, 'Siklus minat baru dimulai.'); }}
                >
                    Mulai siklus baru
                </button>
            )}

            {canManage && s.status === 'aktif' && (
                <div className="border-t border-[var(--color-border)] pt-4 space-y-3">
                    <h4 className="section-title">Tinjauan akhir siklus</h4>
                    {!s.review_opened_at ? (
                        <>
                            {syaratKurang.map((pesan) => <Alert key={pesan} variant="warning">{pesan}</Alert>)}
                            <button
                                type="button"
                                className="btn btn-primary"
                                disabled={syaratKurang.length > 0}
                                onClick={() => { if (window.confirm('Buka tinjauan akhir siklus? Kader akan dapat mengisi asesmen akhir.')) onAction(`/siklus/${s.id}/tinjauan/buka`, 'post', undefined, 'Tinjauan akhir siklus dibuka.'); }}
                            >
                                Buka tinjauan akhir siklus
                            </button>
                        </>
                    ) : (
                        <>
                            <p className="muted">Tinjauan dibuka {formatWaktu(s.review_opened_at)}.</p>
                            {!s.asesmen.akhir && <Alert variant="warning">Asesmen akhir Kader belum dikirim. Menutup tinjauan akan membuat asesmen akhir tidak dapat diisi.</Alert>}
                            <form className="space-y-3" onSubmit={tutup}>
                                <div>
                                    <label htmlFor={`komentar-${s.id}`} className="label">Komentar tinjauan (5–500 karakter)</label>
                                    <textarea id={`komentar-${s.id}`} minLength={5} maxLength={500} required className="input" value={komentar} onChange={(e) => setKomentar(e.target.value)} />
                                </div>
                                {!s.asesmen.akhir && (
                                    <label className="flex items-start gap-2 text-sm">
                                        <input type="checkbox" className="mt-1 w-5 h-5 accent-[var(--color-primary)]" checked={konfirmasi} onChange={(e) => setKonfirmasi(e.target.checked)} />
                                        <span>Saya memahami asesmen akhir belum dikirim dan tetap ingin menutup tinjauan.</span>
                                    </label>
                                )}
                                <button type="submit" className="btn btn-primary">Tutup tinjauan akhir siklus</button>
                            </form>
                        </>
                    )}
                </div>
            )}

            <div className="border-t border-[var(--color-border)] pt-4 space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h4 className="section-title">Rujukan Mentor</h4>
                    {s.status === 'aktif' && <span className="muted text-sm">Minat: {s.minat.nama}</span>}
                </div>
                {s.rujukan.length === 0 ? (
                    <p className="muted">Belum ada rujukan Mentor.</p>
                ) : (
                    s.rujukan.map((r) => (
                        <div key={r.id} className="card card-sm flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-semibold">{r.mentor.nama}</span>
                                    <StatusBadge status={r.status} />
                                </div>
                                <p className="muted mt-1">Dibuat {formatTanggal(r.created_at)} · {r.jumlah_catatan_pertemuan} catatan pertemuan</p>
                                {r.alasan_kebutuhan && <p className="text-sm mt-1">{r.alasan_kebutuhan}</p>}
                            </div>
                            <Link to={`/rujukan/${r.id}`} className="btn btn-secondary btn-sm">Detail rujukan</Link>
                        </div>
                    ))
                )}

                {canManage && s.status === 'aktif' && (
                    !p.siap_rujukan ? (
                        <Alert variant="warning">Selesaikan 3 penugasan terlebih dahulu.</Alert>
                    ) : (s.mentor_tersedia ?? []).length === 0 ? (
                        <Alert variant="warning">Belum ada Mentor aktif untuk rumpun ini.</Alert>
                    ) : (
                        <details>
                            <summary className="btn btn-primary btn-sm">Buat rujukan Mentor</summary>
                            <FormRujukan s={s} onCreated={onCreatedRujukan} onError={onError} />
                        </details>
                    )
                )}
            </div>
        </section>
    );
}

function FormRujukan({ s, onCreated, onError }: { s: SiklusMinat; onCreated: (id: string) => void; onError: (e: unknown) => void }) {
    const [form, setForm] = useState({ mentor_id: '', alasan_kebutuhan: '', catatan_untuk_mentor: '', persetujuan_kader: false });
    const mentors = s.mentor_tersedia ?? [];
    const buat = useMutation({
        mutationFn: async () => (await api.post(`/siklus/${s.id}/rujukan`, {
            ...form,
            catatan_untuk_mentor: form.catatan_untuk_mentor || null,
        })).data.data,
        onSuccess: (r) => onCreated(r.id),
        onError: (e) => onError(e),
    });
    return (
        <form className="mt-3 space-y-3" onSubmit={(e) => { e.preventDefault(); buat.mutate(); }}>
            <div>
                <label htmlFor={`mentor-${s.id}`} className="label">Mentor (kontak hanya terlihat Admin/Fasilitator)</label>
                <select id={`mentor-${s.id}`} required className="input" value={form.mentor_id} onChange={(e) => setForm({ ...form, mentor_id: e.target.value })}>
                    <option value="">Pilih Mentor</option>
                    {mentors.map((m) => (
                        <option key={m.id} value={m.id}>
                            {m.minat_sama ? 'Minat sama' : 'Satu rumpun'} · {m.nama}{m.jabatan_organisasi ? `, ${m.jabatan_organisasi}` : ''} · {(m.minat_keahlian ?? []).join(', ')} · {m.contact_email || m.contact_whatsapp}
                        </option>
                    ))}
                </select>
                <p className="field-hint">Mentor dengan minat keahlian yang sama dengan siklus ini ditampilkan lebih dulu. Mentor dari rumpun yang sama juga dapat dipilih.</p>
            </div>
            <div>
                <label htmlFor={`alasan-${s.id}`} className="label">Alasan/kebutuhan (5–500 karakter)</label>
                <textarea id={`alasan-${s.id}`} minLength={5} maxLength={500} required className="input" value={form.alasan_kebutuhan} onChange={(e) => setForm({ ...form, alasan_kebutuhan: e.target.value })} />
            </div>
            <div>
                <label htmlFor={`catatan-${s.id}`} className="label">Catatan untuk Mentor (opsional, maks. 500)</label>
                <textarea id={`catatan-${s.id}`} maxLength={500} className="input" value={form.catatan_untuk_mentor} onChange={(e) => setForm({ ...form, catatan_untuk_mentor: e.target.value })} />
            </div>
            <label className="flex items-start gap-2 text-sm">
                <input type="checkbox" className="mt-1 w-5 h-5 accent-[var(--color-primary)]" checked={form.persetujuan_kader} onChange={(e) => setForm({ ...form, persetujuan_kader: e.target.checked })} />
                <span>Kader menyetujui nama, minat dan rumpun, motivasi, serta tujuan awalnya dibagikan kepada Mentor ini.</span>
            </label>
            <button type="submit" className="btn btn-primary" disabled={buat.isPending || !form.persetujuan_kader}>
                {buat.isPending ? 'Mengirim…' : 'Kirim rujukan'}
            </button>
        </form>
    );
}

function AsesmenTab({ p, isKaderPemilik }: { p: PendampinganDetail; isKaderPemilik: boolean }) {
    const pAktif = p.status === 'aktif';
    return (
        <div className="space-y-4">
            {p.siklus_minat.length === 0 && <div className="card"><p className="muted">Belum ada siklus minat. Pilih minat terlebih dahulu.</p></div>}
            {p.siklus_minat.map((s) => {
                const awal = s.asesmen.awal;
                const akhir = s.asesmen.akhir;
                const awalMap = new Map((awal?.skor ?? []).map((x) => [x.kompetensi_id, x.skor]));
                const akhirMap = new Map((akhir?.skor ?? []).map((x) => [x.kompetensi_id, x.skor]));
                const bisaAwal = isKaderPemilik && pAktif && s.status === 'aktif';
                const bisaAkhir = isKaderPemilik && pAktif && s.status === 'aktif' && !!s.review_opened_at;
                return (
                    <div key={s.id} className="card space-y-3">
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h3 className="section-title">{s.minat.nama}</h3>
                                <p className="muted text-sm">Status siklus: {s.status}</p>
                            </div>
                            {isKaderPemilik && s.status === 'aktif' && pAktif && (
                                <div className="flex flex-wrap gap-2">
                                    {bisaAwal && (
                                        <Link to={`/pendampingan/${p.id}/asesmen/${s.id}/awal`} className="btn btn-primary btn-sm">
                                            {awal ? (awal.locked ? 'Lihat asesmen awal' : 'Sunting asesmen awal') : 'Isi asesmen awal'}
                                        </Link>
                                    )}
                                    {bisaAkhir && (
                                        <Link to={`/pendampingan/${p.id}/asesmen/${s.id}/akhir`} className="btn btn-primary btn-sm">
                                            {akhir ? (akhir.locked ? 'Lihat asesmen akhir' : 'Sunting asesmen akhir') : 'Isi asesmen akhir'}
                                        </Link>
                                    )}
                                </div>
                            )}
                        </div>
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                            <div className="card card-sm">
                                <p className="font-semibold">Asesmen awal</p>
                                {awal ? <p className="muted">Terkirim {formatWaktu(awal.submitted_at)}{awal.locked ? ' · Terkunci' : ` · dapat disunting sampai ${formatWaktu(awal.editable_until)}`}</p> : <p className="muted">Belum dikirim. Tenggat 7 hari sejak siklus aktif ({formatTanggal(s.active_at)}).</p>}
                            </div>
                            <div className="card card-sm">
                                <p className="font-semibold">Asesmen akhir</p>
                                {akhir ? <p className="muted">Terkirim {formatWaktu(akhir.submitted_at)}{akhir.locked ? ' · Terkunci' : ` · dapat disunting sampai ${formatWaktu(akhir.editable_until)}`}</p> : s.review_opened_at ? <p className="muted">Belum dikirim. Tenggat 14 hari sejak tinjauan dibuka ({formatTanggal(s.review_opened_at)}).</p> : <p className="muted">Tersedia setelah Fasilitator membuka tinjauan akhir siklus.</p>}
                            </div>
                        </div>
                        {s.minat.kompetensi && s.minat.kompetensi.length > 0 && (
                            <div className="overflow-x-auto">
                                <table className="table">
                                    <thead><tr><th>Kompetensi</th><th>Awal</th><th>Akhir</th></tr></thead>
                                    <tbody>
                                        {s.minat.kompetensi.map((k) => (
                                            <tr key={k.id}><td>{k.nama}</td><td>{awalMap.get(k.id) ?? '-'}</td><td>{akhirMap.get(k.id) ?? '-'}</td></tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        {s.asesmen.perbandingan && (
                            <div>
                                <h4 className="font-semibold mb-2">Perbandingan awal–akhir</h4>
                                <div className="overflow-x-auto">
                                    <table className="table">
                                        <thead><tr><th>Kompetensi</th><th>Awal</th><th>Akhir</th><th>Selisih</th></tr></thead>
                                        <tbody>
                                            {s.asesmen.perbandingan.map((row, i) => (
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
                    </div>
                );
            })}
            {p.siklus_minat.length > 0 && !p.siklus_minat.some((s) => s.review_comment) && (
                <p className="muted text-sm">Komentar tinjauan akan tampil setelah Fasilitator menutup tinjauan akhir siklus.</p>
            )}
        </div>
    );
}
