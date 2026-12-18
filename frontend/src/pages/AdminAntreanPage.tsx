import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { EmptyState, Loading, PageHeader } from '../components/Loading';
import { Pagination } from '../components/Pagination';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { api, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal } from '../lib/format';
import type { Paginated, PendampinganDetail, PendampinganSummary } from '../lib/types';

export default function AdminAntreanPage() {
    const qc = useQueryClient();
    const [page, setPage] = useState(1);
    const [status, setStatus] = useState('');
    const [selected, setSelected] = useState<string | null>(null);
    const [pesan, setPesan] = useState('');
    const [error, setError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});

    const { data, isLoading } = useQuery({
        queryKey: ['admin', 'antrean', page, status],
        queryFn: async () => (await api.get('/pendampingan', { params: { page, status: status || undefined } })).data as Paginated<PendampinganSummary>,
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
            <div className="card">
                <label htmlFor="status" className="label">Filter status</label>
                <select id="status" className="input max-w-xs" value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); setSelected(null); }}>
                    <option value="">Semua status</option>
                    {['menunggu', 'belum_terhubung', 'ditolak', 'aktif', 'dibatalkan', 'selesai', 'diakhiri'].map((s) => <option key={s} value={s}>{s}</option>)}
                </select>
            </div>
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
                                        <p className="muted mt-1">{p.minat.nama} · <RumpunBadge rumpun={p.minat.rumpun} /> · Dibuat {formatTanggal(p.created_at)}</p>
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
                    <h3 className="section-title">Panel penanganan: {detail.kader?.nama} · {detail.minat.nama}</h3>
                    <p className="text-sm"><strong>Motivasi:</strong> {detail.motivasi}</p>
                    <div className="text-sm">
                        <strong>Tujuan awal:</strong>
                        <ul className="list-disc pl-5">{detail.tujuan_awal.map((t, i) => <li key={i}>{t}</li>)}</ul>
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
                                {(detail.fasilitator_tersedia ?? []).length === 0 ? <Alert variant="warning">Tidak ada Fasilitator lain yang memenuhi syarat.</Alert> : (
                                    <>
                                        <label className="label" htmlFor="alih-fas">Fasilitator baru</label>
                                        <select id="alih-fas" name="fasilitator_id" required className="input">
                                            <option value="">Pilih Fasilitator</option>
                                            {(detail.fasilitator_tersedia ?? []).map((f) => <option key={f.id} value={f.id}>{f.nama}, beban {f.beban_aktif}/{f.kapasitas}</option>)}
                                        </select>
                                        <label className="label" htmlFor="alih-alasan">Alasan pengalihan (5–500 karakter)</label>
                                        <textarea id="alih-alasan" name="alasan" minLength={5} maxLength={500} required className="input" />
                                        <button type="submit" className="btn btn-primary btn-sm" disabled={aksi.isPending}>Alihkan</button>
                                    </>
                                )}
                            </form>
                            <form
                                className="card card-sm space-y-2"
                                onSubmit={(e) => { e.preventDefault(); if (!window.confirm('Akhiri pendampingan aktif ini?')) return; const fd = new FormData(e.currentTarget); aksi.mutate({ url: `/admin/pendampingan/${detail.id}/akhiri`, body: { alasan: fd.get('alasan') } }); }}
                            >
                                <h4 className="font-semibold">Akhiri pendampingan</h4>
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
