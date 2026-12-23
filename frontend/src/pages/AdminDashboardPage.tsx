import { useQuery } from '@tanstack/react-query';
import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Alert } from '../components/Alert';
import { Loading, PageHeader } from '../components/Loading';
import { api } from '../lib/api';
import { formatBulan, formatTanggal } from '../lib/format';
import { RUMPUN_LABEL, statusLabel } from '../lib/labels';
import type { AdminDasborData, Indikator, Paginated, Semester, User } from '../lib/types';

interface RingkasanData {
    semester_terpilih: Semester | null;
    semesters?: Semester[];
    bulan: string;
    indikator: Indikator[];
    sumber: Array<{ jenis: string; judul: string; jumlah: number }>;
}

export default function AdminDashboardPage({ ringkasanMode = false }: { ringkasanMode?: boolean }) {
    const [filter, setFilter] = useState<Record<string, string>>({});
    const [form, setForm] = useState<Record<string, string>>({});

    const { data, isLoading, error } = useQuery({
        queryKey: ['admin', ringkasanMode ? 'ringkasan' : 'dasbor', filter],
        queryFn: async () => {
            const url = ringkasanMode ? '/admin/ringkasan-bulanan' : '/admin/dasbor';
            return (await api.get(url, { params: filter })).data.data as AdminDasborData | RingkasanData;
        },
    });
    const { data: minatList } = useQuery({
        queryKey: ['admin', 'minat'],
        queryFn: async () => (await api.get('/admin/minat')).data.data as Array<{ id: string; nama: string; status: string }>,
    });
    const { data: fasList } = useQuery({
        queryKey: ['admin', 'pengguna', 'fasilitator-options'],
        queryFn: async () => (await api.get('/admin/pengguna', { params: { role: 'fasilitator', per_page: 100 } })).data as Paginated<User>,
    });
    const { data: mentorList } = useQuery({
        queryKey: ['admin', 'pengguna', 'mentor-options'],
        queryFn: async () => (await api.get('/admin/pengguna', { params: { role: 'mentor', per_page: 100 } })).data as Paginated<User>,
    });

    if (isLoading) return <Loading />;
    if (error) return <Alert variant="danger">Gagal memuat data. Coba lagi.</Alert>;
    if (!data) return null;

    const apply = (e: React.FormEvent) => {
        e.preventDefault();
        setFilter(Object.fromEntries(Object.entries(form).filter(([, v]) => v !== '')));
    };

    if (ringkasanMode) {
        const r = data as RingkasanData;
        return (
            <div className="space-y-5">
                <PageHeader judul="Ringkasan Bulanan (Hanya Baca)" teks="Indikator BO-001 sampai BO-006 untuk periode terpilih." aksi={<Link to="/admin/dasbor" className="btn btn-secondary btn-sm">Kembali ke dasbor</Link>} />
                <form onSubmit={apply} className="card grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div>
                        <label htmlFor="semester_id" className="label">Periode semester</label>
                        <select id="semester_id" className="input" value={form.semester_id ?? ''} onChange={(e) => setForm({ ...form, semester_id: e.target.value })}>
                            <option value="">Semester aktif</option>
                            {(r.semesters ?? []).map((s) => (
                                <option key={s.id} value={s.id}>{s.nama}{s.aktif ? ' (aktif)' : ''}</option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <label htmlFor="bulan" className="label">Bulan BO-003</label>
                        <input id="bulan" type="month" className="input" value={form.bulan ?? ''} onChange={(e) => setForm({ ...form, bulan: e.target.value })} />
                    </div>
                    <button type="submit" className="btn btn-primary">Terapkan filter</button>
                </form>
                {r.semester_terpilih && (
                    <div className="alert alert-info">
                        Periode: <strong>{r.semester_terpilih.nama}</strong> ({formatTanggal(r.semester_terpilih.tanggal_mulai)} – {formatTanggal(r.semester_terpilih.tanggal_selesai)}) · Bulan BO-003: {formatBulan(r.bulan)}
                    </div>
                )}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    {r.indikator.map((ind, i) => (
                        <div key={`${ind.kode}-${i}`} className="card card-sm">
                            <p className="muted">{ind.kode} · {ind.judul}</p>
                            <p className="metric mt-1">{ind.teks}</p>
                            <p className="muted mt-1">{ind.pembilang}/{ind.penyebut} rekaman</p>
                        </div>
                    ))}
                </div>
                <div className="card">
                    <h3 className="section-title mb-2">Sumber data</h3>
                    <ul className="list-disc pl-5 text-sm space-y-1">
                        {r.sumber.map((s) => <li key={s.jenis}>{s.judul}: {s.jumlah}</li>)}
                    </ul>
                </div>
            </div>
        );
    }

    const d = data as AdminDasborData;
    const ambangList: Array<{ key: keyof AdminDasborData['ambang']; judul: string }> = [
        { key: 'permintaan_menunggu', judul: 'Permintaan menunggu >3 hari' },
        { key: 'permintaan_belum_terhubung', judul: 'Belum terhubung >7 hari' },
        { key: 'penugasan_belum_lengkap', judul: '3 penugasan belum lengkap >14 hari' },
        { key: 'penugasan_lewat_tenggat', judul: 'Penugasan lewat tenggat' },
        { key: 'penugasan_dikumpulkan', judul: 'Penugasan dikumpulkan menunggu tinjauan' },
        { key: 'tanpa_sesi', judul: 'Tanpa sesi >30 hari' },
        { key: 'asesmen_awal_terlambat', judul: 'Asesmen awal terlambat' },
        { key: 'asesmen_akhir_terlambat', judul: 'Asesmen akhir terlambat' },
        { key: 'rujukan_menunggu', judul: 'Rujukan menunggu >3 hari kerja' },
        { key: 'rujukan_selesai_belum_refleksi', judul: 'Rujukan selesai belum direfleksikan' },
        { key: 'akun_dorman', judul: 'Akun dorman' },
    ];

    const labelItem = (item: any) => {
        if (item.kader) {
            const minat = item.minat?.nama ?? item.minat ?? item.judul ?? (item.kader_minat ?? []).map((km: { minat?: { nama?: string } }) => km.minat?.nama).filter(Boolean).join(', ');
            return `${item.kader.nama} · ${minat}`;
        }
        if (item.name) return `${item.name} (${item.username ?? item.email ?? '-'})`;
        return item.minat?.nama ?? item.judul ?? '-';
    };

    return (
        <div className="space-y-5">
            <PageHeader judul="Dasbor Pemantauan" teks="Indikator BO-001 sampai BO-006 dan kondisi operasional program." aksi={<Link to="/admin/ringkasan-bulanan" className="btn btn-secondary btn-sm">Lihat ringkasan bulanan</Link>} />
            <form onSubmit={apply} className="card grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                    <label htmlFor="semester_id" className="label">Periode semester</label>
                    <select id="semester_id" className="input" value={form.semester_id ?? ''} onChange={(e) => setForm({ ...form, semester_id: e.target.value })}>
                        <option value="">Semester aktif</option>
                        {d.semesters.map((s) => <option key={s.id} value={s.id}>{s.nama}{s.aktif ? ' (aktif)' : ''}</option>)}
                    </select>
                </div>
                <div>
                    <label htmlFor="bulan" className="label">Bulan indikator BO-003</label>
                    <input id="bulan" type="month" className="input" value={form.bulan ?? ''} onChange={(e) => setForm({ ...form, bulan: e.target.value })} />
                </div>
                <div>
                    <label htmlFor="rumpun" className="label">Rumpun</label>
                    <select id="rumpun" className="input" value={form.rumpun ?? ''} onChange={(e) => setForm({ ...form, rumpun: e.target.value })}>
                        <option value="">Semua rumpun</option>
                        {Object.entries(RUMPUN_LABEL).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                    </select>
                </div>
                <div>
                    <label htmlFor="minat_id" className="label">Minat</label>
                    <select id="minat_id" className="input" value={form.minat_id ?? ''} onChange={(e) => setForm({ ...form, minat_id: e.target.value })}>
                        <option value="">Semua minat</option>
                        {(minatList ?? []).map((m) => <option key={m.id} value={m.id}>{m.nama}</option>)}
                    </select>
                </div>
                <div>
                    <label htmlFor="fasilitator_id" className="label">Fasilitator</label>
                    <select id="fasilitator_id" className="input" value={form.fasilitator_id ?? ''} onChange={(e) => setForm({ ...form, fasilitator_id: e.target.value })}>
                        <option value="">Semua Fasilitator</option>
                        {(fasList?.data ?? []).map((u) => <option key={u.id} value={u.id}>{u.name}</option>)}
                    </select>
                </div>
                <div>
                    <label htmlFor="mentor_id" className="label">Mentor</label>
                    <select id="mentor_id" className="input" value={form.mentor_id ?? ''} onChange={(e) => setForm({ ...form, mentor_id: e.target.value })}>
                        <option value="">Semua Mentor</option>
                        {(mentorList?.data ?? []).map((u) => <option key={u.id} value={u.id}>{u.name}</option>)}
                    </select>
                </div>
                <div className="flex items-end gap-2 sm:col-span-2 lg:col-span-3">
                    <button type="submit" className="btn btn-primary">Terapkan filter</button>
                    <button type="button" className="btn btn-secondary" onClick={() => { setForm({}); setFilter({}); }}>Atur ulang</button>
                </div>
            </form>

            {!d.semester_aktif && !d.semester_terpilih ? (
                <div className="card text-center py-8">
                    <h3 className="section-title mb-1">Semester aktif belum diatur</h3>
                    <p className="muted mb-3">Statistik periode tidak ditampilkan sampai semester diatur atau dipilih.</p>
                    <Link to="/admin/fasilitator-mentor-semester" className="btn btn-primary">Atur semester</Link>
                </div>
            ) : (
                <>
                    {d.semester_terpilih && (
                        <div className="alert alert-info">
                            Periode: <strong>{d.semester_terpilih.nama}</strong> ({formatTanggal(d.semester_terpilih.tanggal_mulai)} – {formatTanggal(d.semester_terpilih.tanggal_selesai)}) · Bulan BO-003: {formatBulan(d.bulan)}
                        </div>
                    )}
                    <section>
                        <h3 className="section-title mb-2">Indikator hasil BO-001 – BO-006</h3>
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            {d.indikator.map((ind, i) => (
                                <div key={`${ind.kode}-${i}`} className="card card-sm">
                                    <p className="muted">{ind.kode} · {ind.judul}</p>
                                    <p className="metric mt-1">{ind.teks}</p>
                                    <p className="muted mt-1">{ind.pembilang}/{ind.penyebut} rekaman</p>
                                </div>
                            ))}
                        </div>
                    </section>
                    <section>
                        <h3 className="section-title mb-2">Ringkasan operasional</h3>
                        <div className="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            <div className="card card-sm"><p className="muted">Kader terdaftar</p><p className="metric">{d.operasional.kader_terdaftar}</p></div>
                            <div className="card card-sm"><p className="muted">Kader aktif</p><p className="metric">{d.operasional.kader_aktif}</p></div>
                            <div className="card card-sm"><p className="muted">Pendampingan aktif</p><p className="metric">{d.operasional.pendampingan_aktif}</p></div>
                            <div className="card card-sm">
                                <p className="muted">Kelengkapan asesmen (siklus aktif)</p>
                                <p className="text-lg font-bold">{d.operasional.kelengkapan_asesmen.asesmen_awal}/{d.operasional.kelengkapan_asesmen.total_aktif} awal</p>
                                <p className="text-lg font-bold">{d.operasional.kelengkapan_asesmen.asesmen_akhir}/{d.operasional.kelengkapan_asesmen.total_aktif} akhir</p>
                            </div>
                        </div>
                        <div className="card card-sm mt-3 space-y-2">
                            <div>
                                <p className="text-sm font-semibold mb-1">Permintaan per status (periode)</p>
                                <div className="flex flex-wrap gap-2">
                                    {Object.entries(d.operasional.status_permintaan).length === 0 ? <span className="muted">Belum ada data.</span> : Object.entries(d.operasional.status_permintaan).map(([s, n]) => <span key={s} className="badge badge-neutral">{statusLabel(s)}: {n}</span>)}
                                </div>
                            </div>
                            <div>
                                <p className="text-sm font-semibold mb-1">Rujukan Mentor per status (periode)</p>
                                <div className="flex flex-wrap gap-2">
                                    {Object.entries(d.operasional.rujukan_status).length === 0 ? <span className="muted">Belum ada data.</span> : Object.entries(d.operasional.rujukan_status).map(([s, n]) => <span key={s} className="badge badge-neutral">{statusLabel(s)}: {n}</span>)}
                                </div>
                            </div>
                        </div>
                    </section>
                    <section>
                        <h3 className="section-title mb-2">Daftar prioritas &amp; ambang</h3>
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                            {ambangList.map((a) => {
                                const items = d.ambang[a.key] as Array<any>;
                                return (
                                    <div key={a.key} className="card card-sm">
                                        <div className="flex items-center justify-between gap-2">
                                            <p className="font-semibold">{a.judul}</p>
                                            <span className={`badge ${items.length > 0 ? 'badge-warning' : 'badge-neutral'}`}>{items.length}</span>
                                        </div>
                                        {items.length === 0 ? <p className="muted mt-1">Tidak ada.</p> : (
                                            <ul className="list-disc pl-5 text-sm mt-1">
                                                {items.slice(0, 3).map((item) => (
                                                    <li key={item.id}>
                                                        {item.pendampingan_id ? <Link to={`/pendampingan/${item.pendampingan_id}`}>{labelItem(item)}</Link> : labelItem(item)}
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                    <section className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div className="card">
                            <h3 className="section-title mb-2">Sebaran siklus minat per rumpun/minat</h3>
                            {d.operasional.per_minat.length === 0 ? <p className="muted">Belum ada siklus minat.</p> : (
                                <div className="overflow-x-auto">
                                    <table className="table">
                                        <thead><tr><th>Rumpun</th><th>Minat</th><th>Siklus</th></tr></thead>
                                        <tbody>{d.operasional.per_minat.map((row, i) => <tr key={i}><td>{row.rumpun}</td><td>{row.minat}</td><td>{row.jumlah}</td></tr>)}</tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                        <div className="card">
                            <h3 className="section-title mb-2">Beban Fasilitator</h3>
                            <div className="overflow-x-auto">
                                <table className="table">
                                    <thead><tr><th>Fasilitator</th><th>Aktif</th><th>Kapasitas</th></tr></thead>
                                    <tbody>
                                        {d.operasional.per_fasilitator.length === 0 ? <tr><td colSpan={3} className="muted">Belum ada Fasilitator aktif.</td></tr> : d.operasional.per_fasilitator.map((row, i) => (
                                            <tr key={i}>
                                                <td>{row.nama}</td><td>{row.aktif}</td>
                                                <td>{row.kapasitas} {row.kapasitas > 0 && row.aktif >= row.kapasitas && <span className="badge badge-warning">Penuh</span>}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div className="card lg:col-span-2">
                            <h3 className="section-title mb-2">Cakupan rumpun Mentor aktif</h3>
                            <div className="overflow-x-auto">
                                <table className="table">
                                    <thead><tr><th>Rumpun</th><th>Mentor aktif</th><th>Status</th></tr></thead>
                                    <tbody>
                                        {d.operasional.mentor_per_rumpun.map((row) => (
                                            <tr key={row.rumpun}>
                                                <td>{row.label}</td>
                                                <td>{row.jumlah}</td>
                                                <td>
                                                    {row.jumlah === 0
                                                        ? <span className="badge badge-danger">Belum ada Mentor</span>
                                                        : <span className="badge badge-success">Tercakup</span>}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            <p className="field-hint mt-2">Setiap rumpun wajib memiliki sedikitnya satu Mentor aktif. Cakupan dihitung dari minat keahlian Mentor.</p>
                        </div>
                        <div className="card lg:col-span-2">
                            <h3 className="section-title mb-2">Mentor ahli per minat</h3>
                            <div className="overflow-x-auto">
                                <table className="table">
                                    <thead><tr><th>Rumpun</th><th>Minat</th><th>Mentor ahli</th></tr></thead>
                                    <tbody>
                                        {d.operasional.mentor_per_minat.map((row, i) => (
                                            <tr key={i}>
                                                <td>{row.rumpun}</td><td>{row.nama}</td>
                                                <td>{row.jumlah}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                </>
            )}
        </div>
    );
}
