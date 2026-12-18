import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Alert } from '../components/Alert';
import { EmptyState, Loading, PageHeader } from '../components/Loading';
import { Pagination } from '../components/Pagination';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorMessage } from '../lib/api';
import { formatWaktu } from '../lib/format';
import type { Notifikasi, Paginated } from '../lib/types';

export default function NotifikasiPage() {
    const { user } = useAuth();
    const navigate = useNavigate();
    const qc = useQueryClient();
    const [page, setPage] = useState(1);
    const [error, setError] = useState('');
    const { data, isLoading } = useQuery({
        queryKey: ['notifikasi', 'list', page],
        queryFn: async () => (await api.get('/notifikasi', { params: { page } })).data as Paginated<Notifikasi>,
    });
    const baca = useMutation({
        mutationFn: async (n: Notifikasi) => {
            await api.post(`/notifikasi/${n.id}/baca`);
            return n;
        },
        onSuccess: (n) => {
            qc.invalidateQueries({ queryKey: ['notifikasi'] });
            if (n.entitas_jenis === 'pendampingan') navigate(`/pendampingan/${n.entitas_id}`);
            else if (n.entitas_jenis === 'rujukan') navigate(`/rujukan/${n.entitas_id}`);
            else if (n.entitas_jenis === 'pengguna' && user?.role === 'admin') navigate('/admin/pengguna');
        },
        onError: (e) => setError(errorMessage(e)),
    });
    const bacaSemua = useMutation({
        mutationFn: async () => api.post('/notifikasi/baca-semua'),
        onSuccess: () => qc.invalidateQueries({ queryKey: ['notifikasi'] }),
        onError: (e) => setError(errorMessage(e)),
    });
    if (isLoading) return <Loading />;

    return (
        <div className="space-y-4">
            <PageHeader
                judul="Pusat Notifikasi"
                teks="Notifikasi dalam aplikasi untuk tindakan yang perlu ditindaklanjuti."
                aksi={<button type="button" className="btn btn-secondary" onClick={() => bacaSemua.mutate()} disabled={bacaSemua.isPending}>Tandai semua sudah dibaca</button>}
            />
            {error && <Alert variant="danger">{error}</Alert>}
            {!data || data.data.length === 0 ? (
                <EmptyState judul="Belum ada notifikasi" />
            ) : (
                <>
                    <div className="space-y-2">
                        {data.data.map((n) => (
                            <div key={n.id} className={`card card-sm ${n.dibaca_pada ? '' : 'border-[var(--color-primary)] bg-[var(--color-primary-soft)]'}`}>
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            {!n.dibaca_pada && <span className="badge badge-info"><span aria-hidden="true">●</span> Belum dibaca</span>}
                                            <span className="font-semibold">{n.judul}</span>
                                        </div>
                                        <p className="text-sm mt-1">{n.pesan}</p>
                                        <p className="muted mt-1">{formatWaktu(n.created_at)}</p>
                                    </div>
                                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => baca.mutate(n)}>Buka</button>
                                </div>
                            </div>
                        ))}
                    </div>
                    <Pagination meta={data.meta} onPage={setPage} />
                </>
            )}
        </div>
    );
}
