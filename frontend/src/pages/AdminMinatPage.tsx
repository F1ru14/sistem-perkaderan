import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useEffect, useState } from 'react';
import { Alert, ErrorList } from '../components/Alert';
import { Loading, PageHeader } from '../components/Loading';
import { StatusBadge } from '../components/StatusBadge';
import { api, errorMessage, fieldErrors } from '../lib/api';
import { RUMPUN_LABEL } from '../lib/labels';
import type { Minat } from '../lib/types';

interface FormMinat {
    id?: string;
    nama: string;
    deskripsi: string;
    rumpun: string;
    status: string;
    kompetensi: string[];
}

const kosong: FormMinat = { nama: '', deskripsi: '', rumpun: 'entrepreneur', status: 'nonaktif', kompetensi: ['', '', ''] };

export default function AdminMinatPage() {
    const qc = useQueryClient();
    const [form, setForm] = useState<FormMinat>(kosong);
    const [editing, setEditing] = useState(false);
    const [pesan, setPesan] = useState('');
    const [error, setError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});

    const { data, isLoading } = useQuery({
        queryKey: ['admin', 'minat'],
        queryFn: async () => (await api.get('/admin/minat')).data.data as Minat[],
    });
    useEffect(() => {
        if (!editing) setForm(kosong);
    }, [editing]);

    const simpan = useMutation({
        mutationFn: async () => {
            const body = {
                nama: form.nama,
                deskripsi: form.deskripsi,
                rumpun: form.rumpun,
                status: form.status,
                kompetensi: form.kompetensi.filter((k) => k.trim() !== '').map((nama, i) => ({ nama: nama.trim(), urutan: i + 1 })),
            };
            if (form.id) return (await api.patch(`/admin/minat/${form.id}`, body)).data;
            return (await api.post('/admin/minat', body)).data;
        },
        onSuccess: () => {
            setPesan('Minat berhasil disimpan.');
            setError('');
            setErrors({});
            setEditing(false);
            setForm(kosong);
            qc.invalidateQueries({ queryKey: ['admin', 'minat'] });
            qc.invalidateQueries({ queryKey: ['minat'] });
        },
        onError: (e) => { setPesan(''); setErrors(fieldErrors(e)); setError(errorMessage(e)); },
    });

    if (isLoading) return <Loading />;
    const daftar = data ?? [];
    const mulaiEdit = (m: Minat) => {
        setForm({
            id: m.id,
            nama: m.nama,
            deskripsi: m.deskripsi,
            rumpun: m.rumpun,
            status: m.status ?? 'nonaktif',
            kompetensi: (m.kompetensi ?? []).map((k) => k.nama),
        });
        setEditing(true);
        setPesan('');
        setError('');
        setErrors({});
    };

    return (
        <div className="space-y-5">
            <PageHeader judul="Katalog Minat & Kompetensi" teks="4 rumpun tetap dan 20 minat. Minat aktif wajib memiliki 3–5 kompetensi dan rumpunnya memiliki sedikitnya satu Mentor aktif." />
            {pesan && <Alert variant="success">{pesan}</Alert>}
            {error && <Alert variant="danger">{error}</Alert>}
            <ErrorList errors={errors} />

            <div className="card space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h3 className="section-title">{editing ? 'Sunting Minat' : 'Tambah Minat Baru'}</h3>
                    {editing && <button type="button" className="btn btn-secondary btn-sm" onClick={() => { setEditing(false); setForm(kosong); }}>Batal sunting</button>}
                </div>
                <form
                    className="space-y-3"
                    onSubmit={(e) => { e.preventDefault(); setPesan(''); setError(''); simpan.mutate(); }}
                >
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label className="label" htmlFor="nama">Nama minat (3–100 karakter)</label>
                            <input id="nama" minLength={3} maxLength={100} required className="input" value={form.nama} onChange={(e) => setForm({ ...form, nama: e.target.value })} />
                        </div>
                        <div>
                            <label className="label" htmlFor="rumpun">Rumpun</label>
                            <select id="rumpun" className="input" value={form.rumpun} onChange={(e) => setForm({ ...form, rumpun: e.target.value })}>
                                {Object.entries(RUMPUN_LABEL).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                            </select>
                        </div>
                        <div>
                            <label className="label" htmlFor="status">Status</label>
                            <select id="status" className="input" value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })}>
                                <option value="nonaktif">Nonaktif</option>
                                <option value="aktif">Aktif</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label className="label" htmlFor="deskripsi">Deskripsi (10–500 karakter)</label>
                        <textarea id="deskripsi" minLength={10} maxLength={500} required className="input" value={form.deskripsi} onChange={(e) => setForm({ ...form, deskripsi: e.target.value })} />
                    </div>
                    <div className="space-y-2">
                        <span className="label">Kompetensi target (3–5 item, masing-masing 3–120 karakter)</span>
                        {form.kompetensi.map((k, idx) => (
                            <div key={idx} className="flex gap-2">
                                <input
                                    className="input"
                                    placeholder={`Kompetensi ${idx + 1}`}
                                    maxLength={120}
                                    required={idx < 3}
                                    value={k}
                                    onChange={(e) => {
                                        const baru = [...form.kompetensi];
                                        baru[idx] = e.target.value;
                                        setForm({ ...form, kompetensi: baru });
                                    }}
                                />
                                {form.kompetensi.length > 3 && (
                                    <button type="button" className="btn btn-danger btn-sm" onClick={() => setForm({ ...form, kompetensi: form.kompetensi.filter((_, i) => i !== idx) })}>Hapus</button>
                                )}
                            </div>
                        ))}
                        {form.kompetensi.length < 5 && (
                            <button type="button" className="btn btn-secondary btn-sm" onClick={() => setForm({ ...form, kompetensi: [...form.kompetensi, ''] })}>Tambah kompetensi</button>
                        )}
                    </div>
                    <button type="submit" className="btn btn-primary" disabled={simpan.isPending}>{simpan.isPending ? 'Menyimpan…' : editing ? 'Simpan perubahan' : 'Simpan minat'}</button>
                </form>
            </div>

            {Object.entries(RUMPUN_LABEL).map(([key, label]) => {
                const items = daftar.filter((m) => m.rumpun === key);
                return (
                    <section key={key} className="space-y-3">
                        <h3 className="section-title">{label} ({items.length})</h3>
                        {items.length === 0 ? <div className="card"><p className="muted">Belum ada minat pada rumpun ini.</p></div> : items.map((m) => (
                            <div key={m.id} className="card card-sm space-y-2">
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-semibold">{m.nama}</span>
                                            <StatusBadge status={m.status ?? 'nonaktif'} />
                                        </div>
                                        <p className="muted mt-1">{m.deskripsi}</p>
                                        <p className="muted mt-1">Kompetensi: {(m.kompetensi ?? []).map((k) => k.nama).join('; ')}</p>
                                        <p className="muted mt-1">Mentor ahli minat ini: {m.mentor_aktif_count ?? 0} · Siklus minat: {m.siklus_minat_count ?? 0}</p>
                                    </div>
                                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => mulaiEdit(m)}>Sunting</button>
                                </div>
                            </div>
                        ))}
                    </section>
                );
            })}
        </div>
    );
}
