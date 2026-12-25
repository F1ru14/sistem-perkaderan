import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { EmptyState, Loading, PageHeader } from '../components/Loading';
import { Pagination } from '../components/Pagination';
import { RingkasanRekomendasiMinat } from '../components/RekomendasiMinat';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { api, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal } from '../lib/format';
import { RUMPUN_LABEL } from '../lib/labels';
import type { Minat, Paginated, PendampinganDetail, PendampinganSummary } from '../lib/types';

export default function AdminAntreanPage() {
    const qc = useQueryClient();
    const [page, setPage] = useState(1);
    const [filter, setFilter] = useState<Record<string, string>>({});
    const [formFilter, setFormFilter] = useState<Record<string, string>>({});
    const [selected, setSelected] = useState<string | null>(null);
    const [pesan, setPesan] = useState('');
    const [error, setError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});

    const { data, isLoading } = useQuery({
        queryKey: ['admin', 'antrean', page, filter],
        queryFn: async () => (await api.get('/pendampingan', { params: { page, ...filter } })).data as Paginated<PendampinganSummary>,
    });
    const { data: minatList } = useQuery({
        queryKey: ['admin', 'minat'],
        queryFn: async () => (await api.get('/admin/minat')).data.data as Minat[],
    });
    const { data: detail } = useQuery({
        queryKey: ['pendampingan', selected],
        enabled: !!selected,
        queryFn: async () => (await api.get(`/pendampingan/${selected}`)).data.data as PendampinganDetail,
    });
    const aksi = useMutation({
        mutationFn: async ({ url, body }: { url: string; body?: unknown }) => (await api.post(url, body)).data,
        onSuccess: () => {
            setPesan('Aksi berhasil disimpan.');
            setError('');
            setErrors({});
            qc.invalidateQueries({ queryKey: ['admin', 'antrean'] });
            qc.invalidateQueries({ queryKey: ['pendampingan', selected] });
            qc.invalidateQueries({ queryKey: ['dasbor'] });
        },
        onError: (e) => { setPesan(''); setErrors(fieldErrors(e)); setError(errorMessage(e)); },
    });

    if (isLoading) return <Loading />;
    const daftar = data?.data ?? [];

    return (
        <div className="space-y-4">
            <PageHeader judul="Antrean Pencocokan" teks="Tangani permintaan yang belum terhubung, menunggu, ditolak, atau alihkan/akhiri pendampingan aktif." />
            {pesan && <Alert variant="success">{pesan}</Alert>}
            {error && <Alert variant="danger">{error}</Alert>}
            <ErrorList errors={errors} />
            <form
                className="card grid grid-cols-1 sm:grid-cols-4 gap-3 items-end"
                onSubmit={(e) => { e.preventDefault(); setFilter(Object.fromEntries(Object.entries(formFilter).filter(([, v]) => v !== ''))); setPage(1); setSelected(null); }}
            >
                <div>
                    <label htmlFor="status" className="label">Status</label>
                    <select id="status" className="input" value={formFilter.status ?? ''} onChange={(e) => setFormFilter({ ...formFilter, status: e.target.value })}>
                        <option value="">Semua status</option>
                        {['menunggu', 'belum_terhubung', 'ditolak', 'aktif', 'dibatalkan', 'diakhiri'].map((s) => <option key={s} value={s}>{s}</option>)}
                    </select>
                </div>
                <div>
                    <label htmlFor="rumpun" className="label">Rumpun</label>
                    <select id="rumpun" className="input" value={formFilter.rumpun ?? ''} onChange={(e) => setFormFilter({ ...formFilter, rumpun: e.target.value })}>
                        <option value="">Semua rumpun</option>
                        {Object.entries(RUMPUN_LABEL).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                    </select>
                </div>
                <div>
                    <label htmlFor="minat_id" className="label">Minat</label>
                    <select id="minat_id" className="input" value={formFilter.minat_id ?? ''} onChange={(e) => setFormFilter({ ...formFilter, minat_id: e.target.value })}>
                        <option value="">Semua minat</option>
                        {(minatList ?? []).map((m) => <option key={m.id} value={m.id}>{m.nama}</option>)}
                    </select>
                </div>
                <button type="submit" className="btn btn-primary">Terapkan filter</button>
            </form>

            {daftar.length === 0 ? (
                <EmptyState judul="Tidak ada permintaan yang menunggu tindakan" />
            ) : (
                <>
                    <div className="space-y-3">
                        {daftar.map((p) => (
                            <div key={p.id} className={`card card-sm ${selected === p.id ? 'border-[var(--color-primary)]' : ''}`}>
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-semibold">{p.kader?.nama}</span>
                                            <StatusBadge status={p.status} />
                                        </div>
                                        <div className="flex flex-wrap items-center gap-2 mt-1">
                                            {p.kader_minat.map((km) => (
                                                <span key={km.id} className="inline-flex items-center gap-1 text-sm">
                                                    <span>{km.minat?.nama}</span>
                                                    {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                                                </span>
                                            ))}
                                            <span className="muted">· Dibuat {formatTanggal(p.created_at)}</span>
                                        </div>
                                        <p className="text-sm mt-1">Fasilitator saat ini: <strong>{p.fasilitator?.nama ?? 'Belum ada'}</strong></p>
                                    </div>
                                    <div className="flex gap-2">
                                        <button type="button" className="btn btn-secondary btn-sm" onClick={() => setSelected(selected === p.id ? null : p.id)}>
                                            {selected === p.id ? 'Tutup panel' : 'Tangani'}
                                        </button>
                                        <Link to={`/pendampingan/${p.id}`} className="btn btn-ghost btn-sm">Detail</Link>
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                    {data && <Pagination meta={data.meta} onPage={setPage} />}
                </>
            )}

            {selected && detail && (
                <div className="card space-y-3 border-[var(--color-primary)]">
                    <h3 className="section-title">Panel penanganan: {detail.kader?.nama}</h3>
                    <div className="space-y-2">
                        {detail.kader_minat.map((km) => (
                            <div key={km.id} className="card card-sm">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-semibold">{km.minat?.nama}</span>
                                    {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                                </div>
                                <p className="text-sm mt-1"><strong>Motivasi:</strong> {km.motivasi}</p>
                                <ul className="list-disc pl-5 text-sm">{km.tujuan_awal.map((t, i) => <li key={i}>{t}</li>)}</ul>
                            </div>
                        ))}
                        <RingkasanRekomendasiMinat hasil={detail.tes_minat_hasil} />
                    </div>
                    {['menunggu', 'belum_terhubung', 'ditolak'].includes(detail.status) && (
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <form
                                className="card card-sm space-y-2"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    const fd = new FormData(e.currentTarget);
                                    aksi.mutate({ url: `/admin/pendampingan/${detail.id}/tugaskan`, body: { fasilitator_id: fd.get('fasilitator_id'), catatan_admin: fd.get('catatan_admin') || null } });
                                }}
                            >
                                <h4 className="font-semibold">Tugaskan Fasilitator</h4>
                                {(detail.fasilitator_tersedia ?? []).length === 0 ? <Alert variant="warning">Tidak ada Fasilitator memenuhi syarat saat ini.</Alert> : (
                                    <>
                                        <label className="label" htmlFor="tugaskan-fas">Fasilitator</label>
                                        <select id="tugaskan-fas" name="fasilitator_id" required className="input">
                                            <option value="">Pilih Fasilitator</option>
                                            {(detail.fasilitator_tersedia ?? []).map((f) => <option key={f.id} value={f.id}>{f.nama}, beban {f.beban_aktif}/{f.kapasitas}</option>)}
                                        </select>
                                        <label className="label" htmlFor="tugaskan-catatan">Catatan (opsional, maks. 500)</label>
                                        <textarea id="tugaskan-catatan" name="catatan_admin" maxLength={500} className="input" />
                                        <button type="submit" className="btn btn-primary btn-sm" disabled={aksi.isPending}>Tugaskan</button>
                                    </>
                                )}
                            </form>
                            <form
                                className="card card-sm space-y-2"
                                onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); aksi.mutate({ url: `/admin/pendampingan/${detail.id}/batalkan`, body: { alasan: fd.get('alasan') } }); }}
                            >
                                <h4 className="font-semibold">Batalkan permintaan</h4>
                                <label className="label" htmlFor="batal-alasan">Alasan pembatalan (5–500 karakter)</label>
                                <textarea id="batal-alasan" name="alasan" minLength={5} maxLength={500} required className="input" />
                                <button type="submit" className="btn btn-danger btn-sm" disabled={aksi.isPending}>Batalkan permintaan</button>
                            </form>
                        </div>
                    )}
                    {detail.status === 'aktif' && (
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <form
                                className="card card-sm space-y-2"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    const fd = new FormData(e.currentTarget);
                                    aksi.mutate({ url: `/admin/pendampingan/${detail.id}/alihkan`, body: { fasilitator_id: fd.get('fasilitator_id'), alasan: fd.get('alasan') } });
                                }}
                            >
                                <h4 className="font-semibold">Alihkan Fasilitator</h4>
                                {(() => {
                                    const kandidat = (detail.fasilitator_tersedia ?? []).filter((f) => f.id !== detail.fasilitator?.id);
                                    return kandidat.length === 0 ? <Alert variant="warning">Tidak ada Fasilitator lain yang memenuhi syarat.</Alert> : (
                                        <>
                                            <label className="label" htmlFor="alih-fas">Fasilitator baru</label>
                                            <select id="alih-fas" name="fasilitator_id" required className="input">
                                                <option value="">Pilih Fasilitator</option>
                                                {kandidat.map((f) => <option key={f.id} value={f.id}>{f.nama}, beban {f.beban_aktif}/{f.kapasitas}</option>)}
                                            </select>
                                            <label className="label" htmlFor="alih-alasan">Alasan pengalihan (5–500 karakter)</label>
                                            <textarea id="alih-alasan" name="alasan" minLength={5} maxLength={500} required className="input" />
                                            <button type="submit" className="btn btn-primary btn-sm" disabled={aksi.isPending}>Alihkan</button>
                                        </>
                                    );
                                })()}
                            </form>
                            <form
                                className="card card-sm space-y-2"
                                onSubmit={(e) => { e.preventDefault(); if (!window.confirm('Akhiri pendampingan aktif ini?')) return; const fd = new FormData(e.currentTarget); aksi.mutate({ url: `/admin/pendampingan/${detail.id}/akhiri`, body: { alasan: fd.get('alasan') } }); }}
                            >
                                <h4 className="font-semibold">Akhiri pendampingan</h4>
                                <p className="muted text-sm">Seluruh siklus minat aktif akan diakhiri, rujukan terbuka dibatalkan, dan seluruh catatan terkunci.</p>
                                <label className="label" htmlFor="akhir-alasan">Alasan pengakhiran (5–500 karakter)</label>
                                <textarea id="akhir-alasan" name="alasan" minLength={5} maxLength={500} required className="input" />
                                <button type="submit" className="btn btn-danger btn-sm" disabled={aksi.isPending}>Akhiri pendampingan</button>
                            </form>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
