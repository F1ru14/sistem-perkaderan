import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { Loading } from '../components/Loading';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal, formatWaktu } from '../lib/format';
import type { Rujukan } from '../lib/types';

export default function RujukanDetailPage() {
    const { id = '' } = useParams();
    const { user } = useAuth();
    const qc = useQueryClient();
    const [pesan, setPesan] = useState('');
    const [error, setError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const { data: r, isLoading } = useQuery({
        queryKey: ['rujukan', id],
        queryFn: async () => (await api.get(`/rujukan/${id}`)).data.data as Rujukan,
        enabled: !!id,
    });
    const aksi = useMutation({
        mutationFn: async ({ url, method = 'post', body }: { url: string; method?: 'post' | 'patch' | 'put'; body?: unknown }) => (await api.request({ url, method, data: body })).data,
        onSuccess: () => {
            setError('');
            setErrors({});
            setPesan('Perubahan berhasil disimpan.');
            qc.invalidateQueries({ queryKey: ['rujukan', id] });
            qc.invalidateQueries({ queryKey: ['dasbor'] });
        },
        onError: (e) => {
            setPesan('');
            setErrors(fieldErrors(e));
            setError(errorMessage(e));
        },
    });

    if (isLoading) return <Loading />;
    if (!r) return <Alert variant="danger">Data rujukan tidak ditemukan atau tidak dapat diakses.</Alert>;
    const role = user?.role;
    const isKader = role === 'kader';
    const bolehRespons = role === 'mentor' && r.status === 'menunggu';
    const bolehKelolaMentor = role === 'mentor' && r.status === 'diterima';
    const bolehBatal = role === 'fasilitator' && ['menunggu', 'diterima'].includes(r.status);

    return (
        <div className="space-y-4">
            <div className="card">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 className="text-2xl font-bold">Rujukan Mentor</h2>
                        {!isKader && (
                            <p className="muted mt-1">
                                {r.minat ? `${r.minat.nama} · ` : ''}Kader: {r.kader?.nama ?? '-'}
                            </p>
                        )}
                        <div className="flex flex-wrap items-center gap-2 mt-2">
                            {r.minat && <RumpunBadge rumpun={r.minat.rumpun} />}
                            <StatusBadge status={r.status} />
                        </div>
                    </div>
                    <Link to={isKader ? `/pendampingan/${r.pendampingan_id}` : role === 'mentor' ? '/rujukan' : `/pendampingan/${r.pendampingan_id}`} className="btn btn-secondary btn-sm">
                        {role === 'mentor' ? 'Kembali ke rujukan' : 'Kembali ke pendampingan'}
                    </Link>
                </div>
            </div>

            {pesan && <Alert variant="success">{pesan}</Alert>}
            {error && <Alert variant="danger">{error}</Alert>}
            <ErrorList errors={errors} />

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div className="card lg:col-span-2 space-y-4">
                    {isKader ? (
                        <>
                            <div>
                                <h3 className="section-title mb-1">Mentor</h3>
                                <p className="font-semibold">{r.mentor.nama}</p>
                            </div>
                            {r.catatan_hasil && (
                                <div>
                                    <h4 className="font-semibold text-sm">Catatan hasil</h4>
                                    <p className="text-sm whitespace-pre-line">{r.catatan_hasil}</p>
                                </div>
                            )}
                        </>
                    ) : (
                        <>
                            <div>
                                <h3 className="section-title mb-1">Konteks kader</h3>
                                <p className="text-sm"><strong>Nama:</strong> {r.kader?.nama}</p>
                                <p className="text-sm"><strong>Minat:</strong> {r.minat?.nama} ({r.minat?.rumpun_label})</p>
                            </div>
                            {r.motivasi && <div><h4 className="font-semibold text-sm">Motivasi</h4><p className="text-sm">{r.motivasi}</p></div>}
                            {r.tujuan_awal && (
                                <div>
                                    <h4 className="font-semibold text-sm">Tujuan awal</h4>
                                    <ul className="list-disc pl-5 text-sm">{r.tujuan_awal.map((t, i) => <li key={i}>{t}</li>)}</ul>
                                </div>
                            )}
                            <div><h4 className="font-semibold text-sm">Alasan/kebutuhan</h4><p className="text-sm">{r.alasan_kebutuhan}</p></div>
                            {r.tujuan_terkait && (
                                <div><h4 className="font-semibold text-sm">Tujuan terkait</h4><p className="text-sm">{r.tujuan_terkait.judul}, {r.tujuan_terkait.indikator_keberhasilan}</p></div>
                            )}
                            {r.catatan_untuk_mentor && <div><h4 className="font-semibold text-sm">Catatan untuk Mentor</h4><p className="text-sm whitespace-pre-line">{r.catatan_untuk_mentor}</p></div>}
                            {r.catatan_hasil && <div><h4 className="font-semibold text-sm">Catatan hasil</h4><p className="text-sm whitespace-pre-line">{r.catatan_hasil}</p></div>}
                        </>
                    )}
                    {r.alasan_penolakan && <Alert variant="danger">Alasan penolakan: {r.alasan_penolakan}</Alert>}
                    {r.alasan_pembatalan && <Alert variant="danger">Alasan pembatalan: {r.alasan_pembatalan}</Alert>}
                </div>

                <div className="space-y-4">
                    <div className="card space-y-2">
                        <h3 className="section-title">Mentor</h3>
                        <p className="font-semibold">{r.mentor.nama}</p>
                        {!isKader && r.mentor.jabatan_organisasi && <p className="muted">{r.mentor.jabatan_organisasi}</p>}
                        {!isKader && (r.contact_email || r.contact_whatsapp) && (
                            <div className="text-sm border-t border-[var(--color-border)] pt-2">
                                <p className="font-semibold">Kontak Mentor (khusus Admin/Fasilitator)</p>
                                {r.contact_email && <p>Email: {r.contact_email}</p>}
                                {r.contact_whatsapp && <p>WhatsApp: {r.contact_whatsapp}</p>}
                            </div>
                        )}
                        <p className="muted">Dibuat {formatTanggal(r.created_at)}</p>
                    </div>

                    {bolehRespons && (
                        <div className="card space-y-3">
                            <h3 className="section-title">Respons rujukan</h3>
                            <button type="button" className="btn btn-primary w-full" onClick={() => aksi.mutate({ url: `/rujukan/${r.id}/terima` })}>Terima rujukan</button>
                            <details>
                                <summary className="btn btn-secondary w-full">Tolak dengan alasan</summary>
                                <form className="mt-2 space-y-2" onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); aksi.mutate({ url: `/rujukan/${r.id}/tolak`, body: { alasan: fd.get('alasan') } }); }}>
                                    <label htmlFor="alasan_tolak" className="label">Alasan penolakan (5–500 karakter)</label>
                                    <textarea id="alasan_tolak" name="alasan" minLength={5} maxLength={500} required className="input" />
                                    <button type="submit" className="btn btn-danger btn-sm">Tolak rujukan</button>
                                </form>
                            </details>
                        </div>
                    )}

                    {bolehKelolaMentor && (
                        <div className="card space-y-3">
                            <h3 className="section-title">Catatan pendampingan</h3>
                            <form className="space-y-2" onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); aksi.mutate({ url: `/rujukan/${r.id}/catatan`, method: 'patch', body: { catatan_pendampingan: fd.get('catatan_pendampingan') || null } }); }}>
                                <label htmlFor="catatan_pendampingan" className="label">Catatan internal (maks. 1000 karakter)</label>
                                <textarea id="catatan_pendampingan" name="catatan_pendampingan" maxLength={1000} defaultValue={r.catatan_pendampingan ?? ''} className="input" />
                                <button type="submit" className="btn btn-secondary btn-sm">Simpan catatan</button>
                            </form>
                            <form className="space-y-2" onSubmit={(e) => { e.preventDefault(); if (!window.confirm('Tandai rujukan selesai?')) return; const fd = new FormData(e.currentTarget); aksi.mutate({ url: `/rujukan/${r.id}/selesai`, body: { catatan_hasil: fd.get('catatan_hasil') } }); }}>
                                <label htmlFor="catatan_hasil" className="label">Catatan hasil (5–1000 karakter)</label>
                                <textarea id="catatan_hasil" name="catatan_hasil" minLength={5} maxLength={1000} required className="input" />
                                <button type="submit" className="btn btn-primary btn-sm">Tandai selesai</button>
                            </form>
                        </div>
                    )}

                    {bolehBatal && (
                        <div className="card space-y-2">
                            <h3 className="section-title">Batalkan rujukan</h3>
                            <details>
                                <summary className="btn btn-danger btn-sm">Batalkan rujukan</summary>
                                <form className="mt-2 space-y-2" onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); aksi.mutate({ url: `/rujukan/${r.id}/batal`, body: { alasan: fd.get('alasan') } }); }}>
                                    <label htmlFor="alasan_batal" className="label">Alasan pembatalan (5–500 karakter)</label>
                                    <textarea id="alasan_batal" name="alasan" minLength={5} maxLength={500} required className="input" />
                                    <button type="submit" className="btn btn-danger btn-sm">Batalkan rujukan</button>
                                </form>
                            </details>
                        </div>
                    )}

                    {isKader && r.status === 'selesai' && (
                        <div className="card space-y-2">
                            <h3 className="section-title">Refleksi hasil</h3>
                            {r.refleksi && <p className="text-sm whitespace-pre-line">{r.refleksi.isi}</p>}
                            <form className="space-y-2" onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); aksi.mutate({ url: `/rujukan/${r.id}/refleksi`, method: 'put', body: { isi: fd.get('isi') } }); }}>
                                <label htmlFor="isi" className="label">Refleksi Anda (maks. 500 karakter)</label>
                                <textarea id="isi" name="isi" maxLength={500} required className="input" defaultValue={r.refleksi?.isi ?? ''} />
                                <button type="submit" className="btn btn-primary btn-sm">Simpan refleksi</button>
                            </form>
                        </div>
                    )}
                </div>
            </div>

            {!isKader && r.catatan_pendampingan && (
                <div className="card">
                    <h3 className="section-title mb-1">Catatan pendampingan internal Mentor</h3>
                    <p className="whitespace-pre-line">{r.catatan_pendampingan}</p>
                </div>
            )}

            <div className="card">
                <h3 className="section-title mb-2">Riwayat rujukan</h3>
                {!r.riwayat || r.riwayat.length === 0 ? (
                    <p className="muted">Belum ada riwayat.</p>
                ) : (
                    <ul className="space-y-2 text-sm">
                        {r.riwayat.map((h) => (
                            <li key={h.id} className="border-l-2 border-[var(--color-border)] pl-2">
                                {h.status_asal ?? 'Baru'} → {h.status_tujuan} · {formatWaktu(h.created_at)}
                                {h.catatan && <span className="block muted">{h.catatan}</span>}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </div>
    );
}
