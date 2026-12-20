import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Alert, ErrorList } from '../components/Alert';
import { EmptyState, Loading, PageHeader } from '../components/Loading';
import { Pagination } from '../components/Pagination';
import { StatusBadge } from '../components/StatusBadge';
import { api, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal, formatWaktu } from '../lib/format';
import { PERAN_LABEL } from '../lib/labels';
import type { Paginated, User } from '../lib/types';

export default function AdminPenggunaPage() {
    const qc = useQueryClient();
    const [page, setPage] = useState(1);
    const [filter, setFilter] = useState<Record<string, string>>({});
    const [formFilter, setFormFilter] = useState<Record<string, string>>({});
    const [sandiSementara, setSandiSementara] = useState<{ nama: string; username: string; sandi: string } | null>(null);
    const [pesan, setPesan] = useState('');
    const [error, setError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});

    const { data, isLoading } = useQuery({
        queryKey: ['admin', 'pengguna', page, filter],
        queryFn: async () => (await api.get('/admin/pengguna', { params: { page, ...filter } })).data as Paginated<User>,
    });
    const { data: dorman } = useQuery({
        queryKey: ['admin', 'dorman'],
        queryFn: async () => (await api.get('/admin/akun-dorman')).data.data as User[],
    });
    const aksi = useMutation({
        mutationFn: async ({ url, method = 'post', body }: { url: string; method?: 'post' | 'patch'; body?: unknown }) => (await api.request({ url, method, data: body })).data,
        onSuccess: (res, vars) => {
            setError('');
            setErrors({});
            if (res?.data?.password_sementara) {
                setSandiSementara({ nama: res.data.user.name, username: res.data.user.username, sandi: res.data.data?.password_sementara ?? res.data.password_sementara });
            }
            setPesan(vars.url.includes('keputusan') ? 'Keputusan akun dorman dicatat.' : 'Aksi berhasil.');
            qc.invalidateQueries({ queryKey: ['admin', 'pengguna'] });
            qc.invalidateQueries({ queryKey: ['admin', 'dorman'] });
        },
        onError: (e) => { setPesan(''); setErrors(fieldErrors(e)); setError(errorMessage(e)); },
    });

    if (isLoading) return <Loading />;
    const daftar = data?.data ?? [];

    return (
        <div className="space-y-5">
            <PageHeader judul="Pengguna & Akun Dorman" teks="Kelola akun non-Kader, peran, reset password, status akun, dan keputusan akun dorman." />
            {sandiSementara && (
                <Alert variant="warning">
                    <p className="font-bold">Password sementara untuk {sandiSementara.nama} ({sandiSementara.username}):</p>
                    <p className="text-lg font-mono font-bold my-1 select-all">{sandiSementara.sandi}</p>
                    <p>Tampilkan sekali; bagikan secara aman. Pengguna wajib mengganti password saat pertama login.</p>
                </Alert>
            )}
            {pesan && <Alert variant="success">{pesan}</Alert>}
            {error && <Alert variant="danger">{error}</Alert>}
            <ErrorList errors={errors} />

            <div className="card">
                <details>
                    <summary className="btn btn-primary">Buat akun non-Kader</summary>
                    <form
                        className="mt-3 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-3 items-end"
                        onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); aksi.mutate({ url: '/admin/pengguna', body: { name: fd.get('name'), username: fd.get('username'), email: fd.get('email'), role: fd.get('role') } }); e.currentTarget.reset(); }}
                    >
                        <div><label className="label" htmlFor="name">Nama lengkap</label><input id="name" name="name" minLength={3} maxLength={100} required className="input" /></div>
                        <div><label className="label" htmlFor="username">Username</label><input id="username" name="username" minLength={3} maxLength={30} pattern="[A-Za-z0-9._-]+" autoCapitalize="none" spellCheck={false} required className="input" /></div>
                        <div><label className="label" htmlFor="email">Email</label><input id="email" name="email" type="email" required className="input" /></div>
                        <div>
                            <label className="label" htmlFor="role">Peran</label>
                            <select id="role" name="role" required className="input">
                                <option value="fasilitator">Fasilitator</option>
                                <option value="mentor">Mentor</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <button type="submit" className="btn btn-primary" disabled={aksi.isPending}>Buat akun</button>
                    </form>
                    <p className="field-hint mt-2">Kader mendaftar sendiri. Password sementara acak 12 karakter ditampilkan sekali.</p>
                </details>
            </div>

            {dorman && dorman.length > 0 && (
                <section className="card space-y-3">
                    <h3 className="section-title">Akun dorman menunggu keputusan</h3>
                    <p className="muted">Akun aktif yang tidak masuk 6 bulan berturut-turut. Sistem tidak menonaktifkan otomatis; data tetap tersimpan.</p>
                    {dorman.map((u) => (
                        <div key={u.id} className="card card-sm space-y-2">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p className="font-semibold">{u.name} <span className="muted">({PERAN_LABEL[u.role]})</span></p>
                                    <p className="muted">@{u.username}{u.email ? ` · ${u.email}` : ''} · Terakhir login: {u.last_login_at ? formatTanggal(u.last_login_at) : 'belum pernah'}</p>
                                </div>
                                <StatusBadge status={u.status} />
                            </div>
                            <form
                                className="grid grid-cols-1 md:grid-cols-4 gap-2 items-end"
                                onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); aksi.mutate({ url: `/admin/akun-dorman/${u.id}/keputusan`, body: { keputusan: fd.get('keputusan'), catatan: fd.get('catatan') || null } }); }}
                            >
                                <div>
                                    <label className="label" htmlFor={`kep-${u.id}`}>Keputusan</label>
                                    <select id={`kep-${u.id}`} name="keputusan" className="input">
                                        <option value="biarkan">Biarkan tetap aktif</option>
                                        <option value="nonaktifkan">Nonaktifkan</option>
                                        <option value="aktifkan_kembali">Aktifkan kembali</option>
                                    </select>
                                </div>
                                <div className="md:col-span-2"><label className="label" htmlFor={`cat-${u.id}`}>Catatan (opsional, maks. 500)</label><input id={`cat-${u.id}`} name="catatan" maxLength={500} className="input" /></div>
                                <button type="submit" className="btn btn-primary" disabled={aksi.isPending}>Simpan keputusan</button>
                            </form>
                        </div>
                    ))}
                </section>
            )}

            <form
                className="card grid grid-cols-1 sm:grid-cols-4 gap-3 items-end"
                onSubmit={(e) => { e.preventDefault(); setFilter(Object.fromEntries(Object.entries(formFilter).filter(([, v]) => v !== ''))); setPage(1); }}
            >
                <div><label className="label" htmlFor="q">Cari nama/username/email</label><input id="q" className="input" value={formFilter.q ?? ''} onChange={(e) => setFormFilter({ ...formFilter, q: e.target.value })} /></div>
                <div>
                    <label className="label" htmlFor="peran-filter">Peran</label>
                    <select id="peran-filter" className="input" value={formFilter.role ?? ''} onChange={(e) => setFormFilter({ ...formFilter, role: e.target.value })}>
                        <option value="">Semua peran</option>
                        {Object.entries(PERAN_LABEL).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                    </select>
                </div>
                <div>
                    <label className="label" htmlFor="status-filter">Status</label>
                    <select id="status-filter" className="input" value={formFilter.status ?? ''} onChange={(e) => setFormFilter({ ...formFilter, status: e.target.value })}>
                        <option value="">Semua status</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <button type="submit" className="btn btn-primary">Terapkan filter</button>
            </form>

            {daftar.length === 0 ? (
                <EmptyState judul="Belum ada pengguna sesuai filter" />
            ) : (
                <>
                    <div className="space-y-3">
                        {daftar.map((u) => (
                            <div key={u.id} className="card card-sm space-y-3">
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p className="font-semibold">{u.name} <span className="muted">({PERAN_LABEL[u.role]})</span></p>
                                        <p className="muted">@{u.username}{u.email ? ` · ${u.email}` : ''}{u.profil?.nim ? ` · NIM ${u.profil.nim} · Angkatan ${u.profil.angkatan}` : ''}</p>
                                        <p className="muted">Terdaftar {formatTanggal(u.created_at)} · Terakhir login: {u.last_login_at ? formatWaktu(u.last_login_at) : 'Belum pernah'}</p>
                                    </div>
                                    <div className="flex flex-wrap gap-1">
                                        <StatusBadge status={u.status} />
                                        {u.must_change_password && <span className="badge badge-warning">Wajib ganti password</span>}
                                    </div>
                                </div>
                                <div className="flex flex-wrap items-end gap-3">
                                    <form
                                        className="flex items-end gap-2"
                                        onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); aksi.mutate({ url: `/admin/pengguna/${u.id}`, method: 'patch', body: { role: fd.get('role') } }); }}
                                    >
                                        <div>
                                            <label className="label" htmlFor={`peran-${u.id}`}>Peran</label>
                                            <select id={`peran-${u.id}`} name="role" className="input" defaultValue={u.role}>
                                                {Object.entries(PERAN_LABEL).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                                            </select>
                                        </div>
                                        <button type="submit" className="btn btn-secondary btn-sm" disabled={aksi.isPending}>Ubah peran</button>
                                    </form>
                                    <button type="button" className="btn btn-secondary btn-sm" disabled={aksi.isPending} onClick={() => { if (window.confirm('Atur ulang password pengguna ini?')) aksi.mutate({ url: `/admin/pengguna/${u.id}/reset-sandi` }); }}>Reset Password</button>
                                    <button
                                        type="button"
                                        className={`btn btn-sm ${u.status === 'aktif' ? 'btn-danger' : 'btn-primary'}`}
                                        disabled={aksi.isPending}
                                        onClick={() => { if (window.confirm('Ubah status akun ini?')) aksi.mutate({ url: `/admin/pengguna/${u.id}/status`, body: { status: u.status === 'aktif' ? 'nonaktif' : 'aktif' } }); }}
                                    >
                                        {u.status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan'}
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                    {data && <Pagination meta={data.meta} onPage={setPage} />}
                </>
            )}
        </div>
    );
}
