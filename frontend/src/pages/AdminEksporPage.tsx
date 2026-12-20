import { useQuery } from '@tanstack/react-query';
import { useState } from 'react';
import { Alert } from '../components/Alert';
import { PageHeader } from '../components/Loading';
import { api, errorMessage } from '../lib/api';
import { RUMPUN_LABEL } from '../lib/labels';
import type { Minat, Paginated, Semester, User } from '../lib/types';

export default function AdminEksporPage() {
    const [dataset, setDataset] = useState('akun');
    const [params, setParams] = useState<Record<string, string>>({});
    const [loading, setLoading] = useState(false);
    const [pesan, setPesan] = useState('');
    const [error, setError] = useState('');

    const { data: semesters } = useQuery({ queryKey: ['admin', 'semester'], queryFn: async () => (await api.get('/admin/semester')).data.data as Semester[] });
    const { data: minatList } = useQuery({ queryKey: ['admin', 'minat'], queryFn: async () => (await api.get('/admin/minat')).data.data as Minat[] });
    const { data: fasList } = useQuery({ queryKey: ['admin', 'fas-export'], queryFn: async () => (await api.get('/admin/pengguna', { params: { role: 'fasilitator', per_page: 100 } })).data as Paginated<User> });
    const { data: mentorList } = useQuery({ queryKey: ['admin', 'mentor-export'], queryFn: async () => (await api.get('/admin/pengguna', { params: { role: 'mentor', per_page: 100 } })).data as Paginated<User> });

    const unduh = async (e: React.FormEvent) => {
        e.preventDefault();
        setLoading(true);
        setPesan('');
        setError('');
        try {
            const q = Object.fromEntries(Object.entries(params).filter(([, v]) => v !== ''));
            const res = await api.get(`/admin/ekspor/${dataset}`, { params: q, responseType: 'blob' });
            const disposition = String(res.headers['content-disposition'] ?? '');
            const match = /filename="?([^";]+)"?/i.exec(disposition);
            const filename = match?.[1] ?? `ekspor_${dataset}.csv`;
            const blob = new Blob([res.data], { type: 'text/csv;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(url);
            setPesan('Ekspor selesai.');
        } catch (err) {
            setError(errorMessage(err, 'Gagal mengunduh berkas ekspor.'));
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="space-y-4">
            <PageHeader judul="Ekspor Laporan" teks="Unduh data operasional dan hasil sebagai CSV UTF-8. Hanya Admin yang dapat mengekspor; setiap ekspor dicatat di audit." />
            {pesan && <Alert variant="success">{pesan}</Alert>}
            {error && <Alert variant="danger">{error}</Alert>}
            <form onSubmit={unduh} className="card space-y-3">
                <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label htmlFor="dataset" className="label">Kumpulan data</label>
                        <select id="dataset" className="input" value={dataset} onChange={(e) => setDataset(e.target.value)}>
                            <option value="akun">Akun &amp; Kader</option>
                            <option value="pendampingan">Pendampingan</option>
                            <option value="penugasan">Penugasan Kader</option>
                            <option value="sesi">Catatan sesi</option>
                            <option value="rujukan">Rujukan Mentor</option>
                            <option value="pertemuan">Catatan pertemuan Mentor</option>
                            <option value="asesmen">Perbandingan asesmen</option>
                        </select>
                    </div>
                    <div>
                        <label htmlFor="semester_id" className="label">Periode semester (opsional)</label>
                        <select id="semester_id" className="input" value={params.semester_id ?? ''} onChange={(e) => setParams({ ...params, semester_id: e.target.value })}>
                            <option value="">Semua periode</option>
                            {(semesters ?? []).map((s) => <option key={s.id} value={s.id}>{s.nama}{s.aktif ? ' (aktif)' : ''}</option>)}
                        </select>
                    </div>
                    <div>
                        <label htmlFor="rumpun" className="label">Rumpun (opsional)</label>
                        <select id="rumpun" className="input" value={params.rumpun ?? ''} onChange={(e) => setParams({ ...params, rumpun: e.target.value })}>
                            <option value="">Semua rumpun</option>
                            {Object.entries(RUMPUN_LABEL).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                        </select>
                    </div>
                    <div>
                        <label htmlFor="minat_id" className="label">Minat (opsional)</label>
                        <select id="minat_id" className="input" value={params.minat_id ?? ''} onChange={(e) => setParams({ ...params, minat_id: e.target.value })}>
                            <option value="">Semua minat</option>
                            {(minatList ?? []).map((m) => <option key={m.id} value={m.id}>{m.nama}</option>)}
                        </select>
                    </div>
                    <div>
                        <label htmlFor="fasilitator_id" className="label">Fasilitator (opsional)</label>
                        <select id="fasilitator_id" className="input" value={params.fasilitator_id ?? ''} onChange={(e) => setParams({ ...params, fasilitator_id: e.target.value })}>
                            <option value="">Semua Fasilitator</option>
                            {(fasList?.data ?? []).map((u) => <option key={u.id} value={u.id}>{u.name}</option>)}
                        </select>
                    </div>
                    <div>
                        <label htmlFor="mentor_id" className="label">Mentor (opsional)</label>
                        <select id="mentor_id" className="input" value={params.mentor_id ?? ''} onChange={(e) => setParams({ ...params, mentor_id: e.target.value })}>
                            <option value="">Semua Mentor</option>
                            {(mentorList?.data ?? []).map((u) => <option key={u.id} value={u.id}>{u.name}</option>)}
                        </select>
                    </div>
                </div>
                <button type="submit" className="btn btn-primary" disabled={loading}>{loading ? 'Menyiapkan berkas…' : 'Unduh CSV'}</button>
                <ul className="muted list-disc pl-5 space-y-1">
                    <li>Berkas tidak pernah memuat hash atau password sementara.</li>
                    <li>Kontak Mentor hanya disertakan pada ekspor rujukan yang dilakukan Admin.</li>
                    <li>Bila tidak ada data sesuai filter, berkas tetap terunduh berisi judul kolom saja.</li>
                </ul>
            </form>
        </div>
    );
}
