import { useQuery } from '@tanstack/react-query';
import { useState } from 'react';
import { Link } from 'react-router-dom';
import { EmptyState, Loading, PageHeader } from '../components/Loading';
import { Pagination } from '../components/Pagination';
import { StatusBadge } from '../components/StatusBadge';
import { api } from '../lib/api';
import { formatTanggal } from '../lib/format';
import type { Paginated, Rujukan } from '../lib/types';

export default function RujukanListPage() {
    const [page, setPage] = useState(1);
    const [status, setStatus] = useState('');
    const { data, isLoading } = useQuery({
        queryKey: ['rujukan', 'list', page, status],
        queryFn: async () => (await api.get('/rujukan', { params: { page, status: status || undefined } })).data as Paginated<Rujukan>,
    });
    if (isLoading) return <Loading />;
    const daftar = data?.data ?? [];
    return (
        <div className="space-y-4">
            <PageHeader judul="Rujukan Mentor" teks="Rujukan yang ditujukan kepada Anda." />
            <div className="card">
                <label htmlFor="status-rujukan" className="label">Filter status</label>
                <select id="status-rujukan" className="input max-w-xs" value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); }}>
                    <option value="">Semua status</option>
                    {['menunggu', 'diterima', 'selesai', 'ditolak', 'dibatalkan'].map((s) => <option key={s} value={s}>{s}</option>)}
                </select>
            </div>
            {daftar.length === 0 ? (
                <EmptyState judul="Belum ada rujukan Mentor" />
            ) : (
                <>
                    <div className="space-y-3">
                        {daftar.map((r) => (
                            <Link key={r.id} to={`/rujukan/${r.id}`} className="card card-sm block no-underline text-[var(--color-text)] hover:border-[var(--color-primary)]">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="font-semibold">{r.kader?.nama} · {r.minat?.nama}</span>
                                    <StatusBadge status={r.status} />
                                </div>
                                <p className="muted mt-1">Dibuat {formatTanggal(r.created_at)}</p>
                                <p className="text-sm mt-1">{r.alasan_kebutuhan}</p>
                            </Link>
                        ))}
                    </div>
                    {data && <Pagination meta={data.meta} onPage={setPage} />}
                </>
            )}
        </div>
    );
}
