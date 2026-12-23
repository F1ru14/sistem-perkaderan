import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Alert, ErrorList } from '../components/Alert';
import { Loading, PageHeader } from '../components/Loading';
import { StatusBadge } from '../components/StatusBadge';
import { api, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal } from '../lib/format';
import { RUMPUN_LABEL } from '../lib/labels';
import type { Minat, Paginated, Semester, User } from '../lib/types';

type Tab = 'fasilitator' | 'mentor' | 'semester';

export default function AdminFasilitatorMentorSemesterPage() {
    const qc = useQueryClient();
    const [tab, setTab] = useState<Tab>('fasilitator');
    const [pesan, setPesan] = useState('');
    const [error, setError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});

    const { data: minatList } = useQuery({
        queryKey: ['admin', 'minat'],
        queryFn: async () => (await api.get('/admin/minat')).data.data as Minat[],
    });
    const { data: fasList, isLoading: loadFas } = useQuery({
        queryKey: ['admin', 'fasilitator-list'],
        queryFn: async () => (await api.get('/admin/pengguna', { params: { role: 'fasilitator', per_page: 100 } })).data as Paginated<User>,
    });
    const { data: mentorList, isLoading: loadMentor } = useQuery({
        queryKey: ['admin', 'mentor-list'],
        queryFn: async () => (await api.get('/admin/pengguna', { params: { role: 'mentor', per_page: 100 } })).data as Paginated<User>,
    });
    const { data: semesterList, isLoading: loadSemester } = useQuery({
        queryKey: ['admin', 'semester'],
        queryFn: async () => (await api.get('/admin/semester')).data.data as Semester[],
    });

    const aksi = useMutation({
        mutationFn: async ({ url, method = 'patch', body }: { url: string; method?: 'post' | 'patch'; body?: unknown }) => (await api.request({ url, method, data: body })).data,
        onSuccess: () => {
            setPesan('Perubahan berhasil disimpan.');
            setError('');
            setErrors({});
            qc.invalidateQueries({ queryKey: ['admin'] });
        },
        onError: (e) => { setPesan(''); setErrors(fieldErrors(e)); setError(errorMessage(e)); },
    });

    const minatAktif = (minatList ?? []).filter((m) => m.status === 'aktif');
    const isLoading = tab === 'fasilitator' ? loadFas : tab === 'mentor' ? loadMentor : loadSemester;
    if (isLoading) return <Loading />;

    return (
        <div className="space-y-5">
            <PageHeader judul="Fasilitator, Mentor, & Semester" teks="Atur kapasitas Kader aktif Fasilitator, profil Mentor, dan konfigurasi semester." />
            {pesan && <Alert variant="success">{pesan}</Alert>}
            {error && <Alert variant="danger">{error}</Alert>}
            <ErrorList errors={errors} />
            <nav className="tabs">
                {([['fasilitator', 'Fasilitator'], ['mentor', 'Mentor'], ['semester', 'Semester']] as Array<[Tab, string]>).map(([key, label]) => (
                    <button key={key} type="button" className={tab === key ? 'active' : ''} onClick={() => { setTab(key); setPesan(''); setError(''); setErrors({}); }}>{label}</button>
                ))}
            </nav>

            {tab === 'fasilitator' && (
                <div className="space-y-3">
                    {(fasList?.data ?? []).length === 0 && <div className="card"><p className="muted">Belum ada akun Fasilitator.</p></div>}
                    {(fasList?.data ?? []).map((u) => (
                        <div key={u.id} className="card space-y-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p className="font-semibold">{u.name} <span className="muted">(@{u.username})</span></p>
                                    <p className="muted">Kapasitas: {u.profil?.kapasitas ?? '-'} · Beban Kader aktif: {u.profil?.beban_aktif ?? 0}</p>
                                    <p className="muted">Cakupan rumpun: {(u.profil?.rumpun ?? []).map((r: string) => RUMPUN_LABEL[r] ?? r).join(', ') || '-'}</p>
                                </div>
                                <StatusBadge status={u.status} />
                            </div>
                            <form
                                className="space-y-3"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    const fd = new FormData(e.currentTarget);
                                    aksi.mutate({ url: `/admin/fasilitator/${u.id}`, body: { kapasitas: Number(fd.get('kapasitas')), rumpun: fd.getAll('rumpun') } });
                                }}
                            >
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div>
                                        <label className="label" htmlFor={`kap-${u.id}`}>Kapasitas Kader aktif (1–999)</label>
                                        <input id={`kap-${u.id}`} name="kapasitas" type="number" min={1} max={999} required className="input" defaultValue={u.profil?.kapasitas ?? 10} />
                                        <p className="field-hint">Tidak boleh di bawah jumlah Kader aktif.</p>
                                    </div>
                                    <fieldset>
                                        <legend className="label">Cakupan rumpun (sedikitnya satu)</legend>
                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-1">
                                            {Object.entries(RUMPUN_LABEL).map(([kunci, label]) => (
                                                <label key={kunci} className="flex items-center gap-2 min-h-11 text-sm">
                                                    <input type="checkbox" name="rumpun" value={kunci} defaultChecked={(u.profil?.rumpun ?? []).includes(kunci)} className="w-4 h-4 accent-[var(--color-primary)]" />
                                                    <span>{label}</span>
                                                </label>
                                            ))}
                                        </div>
                                        <p className="field-hint">Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif.</p>
                                    </fieldset>
                                </div>
                                <button type="submit" className="btn btn-primary btn-sm" disabled={aksi.isPending}>Simpan kapasitas dan cakupan</button>
                            </form>
                        </div>
                    ))}
                </div>
            )}

            {tab === 'mentor' && (
                <div className="space-y-3">
                    {(mentorList?.data ?? []).length === 0 && <div className="card"><p className="muted">Belum ada akun Mentor.</p></div>}
                    {(mentorList?.data ?? []).map((u) => (
                        <div key={u.id} className="card space-y-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p className="font-semibold">{u.name} <span className="muted">(@{u.username})</span></p>
                                    <p className="muted">Cakupan rumpun: {(u.profil?.rumpun ?? []).map((r: string) => RUMPUN_LABEL[r] ?? r).join(', ') || '-'}</p>
                                </div>
                                <StatusBadge status={u.status} />
                            </div>
                            <form
                                className="space-y-3"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    const fd = new FormData(e.currentTarget);
                                    aksi.mutate({
                                        url: `/admin/mentor/${u.id}`,
                                        body: {
                                            minat_keahlian: fd.getAll('minat_keahlian'),
                                            jabatan_organisasi: fd.get('jabatan_organisasi') || null,
                                            biografi: fd.get('biografi') || null,
                                            contact_email: fd.get('contact_email') || null,
                                            contact_whatsapp: fd.get('contact_whatsapp') || null,
                                        },
                                    });
                                }}
                            >
                                <fieldset>
                                    <legend className="label">Minat keahlian (sedikitnya satu minat aktif)</legend>
                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-1 max-h-48 overflow-y-auto border border-[var(--color-border)] rounded-lg p-2">
                                        {minatAktif.map((m) => {
                                            const checked = (u.profil?.minat_keahlian ?? []).some((x: { id: string }) => x.id === m.id);
                                            return (
                                                <label key={m.id} className="flex items-center gap-2 text-sm min-h-11">
                                                    <input type="checkbox" name="minat_keahlian" value={m.id} defaultChecked={checked} className="w-4 h-4 accent-[var(--color-primary)]" />
                                                    <span>{m.nama} <span className="muted text-xs">{m.rumpun_label}</span></span>
                                                </label>
                                            );
                                        })}
                                    </div>
                                    <p className="field-hint mt-1">Cakupan rumpun Mentor dihitung dari minat keahlian yang dipilih. Setiap rumpun wajib memiliki sedikitnya satu Mentor aktif.</p>
                                </fieldset>
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div><label className="label" htmlFor={`jab-${u.id}`}>Jabatan/organisasi (opsional, maks. 150)</label><input id={`jab-${u.id}`} name="jabatan_organisasi" maxLength={150} className="input" defaultValue={u.profil?.jabatan_organisasi ?? ''} /></div>
                                    <div><label className="label" htmlFor={`bio-${u.id}`}>Biografi singkat (opsional, maks. 300)</label><input id={`bio-${u.id}`} name="biografi" maxLength={300} className="input" defaultValue={u.profil?.biografi ?? ''} /></div>
                                    <div><label className="label" htmlFor={`em-${u.id}`}>Kontak email</label><input id={`em-${u.id}`} name="contact_email" type="email" className="input" defaultValue={u.profil?.contact_email ?? ''} /></div>
                                    <div>
                                        <label className="label" htmlFor={`wa-${u.id}`}>Kontak WhatsApp</label>
                                        <input id={`wa-${u.id}`} name="contact_whatsapp" type="tel" className="input" defaultValue={u.profil?.contact_whatsapp ?? ''} />
                                        <p className="field-hint">Format 08… atau 628…; sedikitnya satu kontak (email atau WhatsApp) wajib diisi.</p>
                                    </div>
                                </div>
                                <button type="submit" className="btn btn-primary btn-sm" disabled={aksi.isPending}>Simpan Profil Mentor</button>
                            </form>
                        </div>
                    ))}
                </div>
            )}

            {tab === 'semester' && (
                <div className="space-y-3">
                    <div className="card">
                        <details>
                            <summary className="btn btn-primary">Tambah semester</summary>
                            <form
                                className="mt-3 grid grid-cols-1 md:grid-cols-4 gap-3 items-end"
                                onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); aksi.mutate({ url: '/admin/semester', method: 'post', body: { nama: fd.get('nama'), tanggal_mulai: fd.get('tanggal_mulai'), tanggal_selesai: fd.get('tanggal_selesai') } }); e.currentTarget.reset(); }}
                            >
                                <div><label className="label" htmlFor="nama-semester">Nama semester (3–50 karakter)</label><input id="nama-semester" name="nama" minLength={3} maxLength={50} required className="input" /></div>
                                <div><label className="label" htmlFor="mulai">Tanggal mulai</label><input id="mulai" name="tanggal_mulai" type="date" required className="input" /></div>
                                <div><label className="label" htmlFor="selesai">Tanggal selesai</label><input id="selesai" name="tanggal_selesai" type="date" required className="input" /></div>
                                <button type="submit" className="btn btn-primary" disabled={aksi.isPending}>Simpan semester</button>
                            </form>
                        </details>
                    </div>
                    {(semesterList ?? []).length === 0 && <div className="card"><p className="muted">Belum ada semester. Tambahkan semester pertama.</p></div>}
                    {(semesterList ?? []).map((s) => (
                        <div key={s.id} className="card space-y-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-semibold">{s.nama}</span>
                                    {s.aktif ? <span className="badge badge-success">Aktif</span> : <span className="badge badge-neutral">Tidak aktif</span>}
                                </div>
                                {!s.aktif && (
                                    <button type="button" className="btn btn-primary btn-sm" disabled={aksi.isPending} onClick={() => { if (window.confirm('Jadikan semester ini aktif? Semester aktif sebelumnya akan dinonaktifkan.')) aksi.mutate({ url: `/admin/semester/${s.id}/aktifkan`, method: 'post' }); }}>Aktifkan semester</button>
                                )}
                            </div>
                            <form
                                className="grid grid-cols-1 md:grid-cols-4 gap-3 items-end"
                                onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); aksi.mutate({ url: `/admin/semester/${s.id}`, body: { nama: fd.get('nama'), tanggal_mulai: fd.get('tanggal_mulai'), tanggal_selesai: fd.get('tanggal_selesai') } }); }}
                            >
                                <div><label className="label" htmlFor={`nama-${s.id}`}>Nama semester</label><input id={`nama-${s.id}`} name="nama" minLength={3} maxLength={50} required className="input" defaultValue={s.nama} /></div>
                                <div><label className="label" htmlFor={`mulai-${s.id}`}>Tanggal mulai</label><input id={`mulai-${s.id}`} name="tanggal_mulai" type="date" required className="input" defaultValue={s.tanggal_mulai} /></div>
                                <div><label className="label" htmlFor={`selesai-${s.id}`}>Tanggal selesai</label><input id={`selesai-${s.id}`} name="tanggal_selesai" type="date" required className="input" defaultValue={s.tanggal_selesai} /></div>
                                <button type="submit" className="btn btn-secondary" disabled={aksi.isPending}>Simpan perubahan</button>
                            </form>
                            <p className="muted">Periode: {formatTanggal(s.tanggal_mulai)} – {formatTanggal(s.tanggal_selesai)}</p>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
