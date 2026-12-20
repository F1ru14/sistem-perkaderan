import { useQuery } from '@tanstack/react-query';
import { useState } from 'react';
import { Link } from 'react-router-dom';
import { EmptyState, Loading, PageHeader } from '../components/Loading';
import { Pagination } from '../components/Pagination';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../features/auth/AuthContext';
import { api } from '../lib/api';
import { formatTanggal } from '../lib/format';
import type { Paginated, PendampinganSummary } from '../lib/types';

export default function PendampinganListPage() {
    const { user } = useAuth();
    const [page, setPage] = useState(1);
    const [status, setStatus] = useState('');
    const { data, isLoading } = useQuery({
        queryKey: ['pendampingan', 'list', page, status],
        queryFn: async () => (await api.get('/pendampingan', { params: { page, status: status || undefined } })).data as Paginated<PendampinganSummary>,
    });
    if (isLoading) return <Loading />;
    const daftar = data?.data ?? [];

    return (
        <div className="space-y-4">
            <PageHeader
                judul={user?.role === 'fasilitator' ? 'Kader Binaan & Riwayat' : 'Pendampingan Saya'}
                teks="Semua permintaan dan pendampingan Anda."
                aksi={user?.role === 'kader' ? <Link to="/onboarding" className="btn btn-primary">Orientasi minat</Link> : undefined}
            />
            <div className="card">
                <label htmlFor="status-filter" className="label">Filter status</label>
                <select id="status-filter" className="input max-w-xs" value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); }}>
                    <option value="">Semua status</option>
                    {['menunggu', 'belum_terhubung', 'ditolak', 'aktif', 'dibatalkan', 'diakhiri'].map((s) => (
                        <option key={s} value={s}>{s}</option>
                    ))}
                </select>
            </div>
            {daftar.length === 0 ? (
                <EmptyState judul="Belum ada pendampingan" />
            ) : (
                <>
                    <div className="space-y-3">
                        {daftar.map((p) => (
                            <div key={p.id} className="card card-sm flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        {p.kader_minat.map((km) => (
                                            <span key={km.id} className="inline-flex flex-wrap items-center gap-1 text-sm">
                                                <span className="font-semibold">{km.minat?.nama}</span>
                                                {km.minat && <RumpunBadge rumpun={km.minat.rumpun} />}
                                            </span>
                                        ))}
                                        <StatusBadge status={p.status} />
                                    </div>
                                    <p className="muted mt-1">
                                        {user?.role === 'kader' ? `Fasilitator: ${p.fasilitator?.nama ?? 'Belum ditugaskan'}` : `Kader: ${p.kader?.nama}`}
                                        {' · '}Dibuat {formatTanggal(p.created_at)}
                                    </p>
                                </div>
                                <Link to={`/pendampingan/${p.id}`} className="btn btn-secondary btn-sm">Buka</Link>
                            </div>
                        ))}
                    </div>
                    {data && <Pagination meta={data.meta} onPage={setPage} />}
                </>
            )}
        </div>
    );
}
