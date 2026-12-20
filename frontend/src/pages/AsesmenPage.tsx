import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { Loading } from '../components/Loading';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorMessage, fieldErrors } from '../lib/api';
import { formatWaktu } from '../lib/format';
import type { PendampinganDetail } from '../lib/types';

export default function AsesmenPage() {
    const { id = '', siklusId = '', jenis = 'awal' } = useParams();
    const { user } = useAuth();
    const qc = useQueryClient();
    const [skor, setSkor] = useState<Record<string, number>>({});
    const [komentar, setKomentar] = useState('');
    const [error, setError] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [pesan, setPesan] = useState('');

    const { data: p, isLoading } = useQuery({
        queryKey: ['pendampingan', id],
        queryFn: async () => (await api.get(`/pendampingan/${id}`)).data.data as PendampinganDetail,
        enabled: !!id,
    });
    const siklus = p?.siklus_minat.find((s) => s.id === siklusId);
    const asesmen = siklus?.asesmen[jenis as 'awal' | 'akhir'] ?? null;
    const kompetensi = siklus?.minat.kompetensi ?? [];

    useEffect(() => {
        if (!siklus) return;
        const awal = siklus.asesmen[jenis as 'awal' | 'akhir'];
        const map: Record<string, number> = {};
        (siklus.minat.kompetensi ?? []).forEach((k) => {
            map[k.id] = awal?.skor.find((s) => s.kompetensi_id === k.id)?.skor ?? 0;
        });
        setSkor(map);
        setKomentar(awal?.komentar ?? '');
    }, [siklus, jenis]);

    const simpan = useMutation({
        mutationFn: async () => {
            const payload = {
                skor: Object.entries(skor).map(([kompetensi_id, nilai]) => ({ kompetensi_id, skor: nilai })),
                komentar: komentar || null,
            };
            if (asesmen) return (await api.patch(`/asesmen/${asesmen.id}`, payload)).data;
            return (await api.post(`/siklus/${siklusId}/asesmen/${jenis}`, payload)).data;
        },
        onSuccess: () => {
            setError('');
            setErrors({});
            setPesan(asesmen ? 'Asesmen berhasil diperbarui.' : 'Asesmen berhasil dikirim.');
            qc.invalidateQueries({ queryKey: ['pendampingan', id] });
            qc.invalidateQueries({ queryKey: ['dasbor'] });
        },
        onError: (e) => {
            setPesan('');
            setErrors(fieldErrors(e));
            setError(errorMessage(e));
        },
    });

    if (isLoading) return <Loading />;
    if (!p) return <Alert variant="danger">Data tidak ditemukan.</Alert>;
    if (!siklus) return <Alert variant="danger">Siklus minat tidak ditemukan.</Alert>;
    if (!['awal', 'akhir'].includes(jenis)) return <Alert variant="danger">Jenis asesmen tidak valid.</Alert>;

    const isKaderPemilik = user?.role === 'kader' && p.kader?.id === user.id;
    const label = jenis === 'awal' ? 'Asesmen Awal' : 'Asesmen Akhir';
    const tersedia = jenis === 'awal' || !!siklus.review_opened_at;
    const siklusAktif = siklus.status === 'aktif' && p.status === 'aktif';
    const bisaIsi = isKaderPemilik && siklusAktif && tersedia && (!asesmen || !asesmen.locked);

    return (
        <div className="space-y-4">
            <div className="card">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 className="text-2xl font-bold">{label}</h2>
                        <p className="muted mt-1">{siklus.minat.nama} · Kader: {p.kader?.nama}</p>
                        <div className="flex flex-wrap items-center gap-2 mt-2">
                            <RumpunBadge rumpun={siklus.minat.rumpun} />
                            <StatusBadge status={siklus.status} />
                        </div>
                    </div>
                    <Link to={`/pendampingan/${p.id}`} className="btn btn-secondary btn-sm">Kembali ke pendampingan</Link>
                </div>
                {!siklusAktif && (
                    <div className="alert alert-info mt-3">Siklus minat atau pendampingan tidak aktif. Asesmen hanya dapat dibaca.</div>
                )}
            </div>
            {pesan && <Alert variant="success">{pesan}</Alert>}
            {error && <Alert variant="danger">{error}</Alert>}
            <ErrorList errors={errors} />
            {asesmen && asesmen.locked && <Alert variant="info">Asesmen ini terkunci dan tidak dapat disunting lagi.</Alert>}
            {asesmen && !asesmen.locked && (
                <Alert variant="info">Terkirim {formatWaktu(asesmen.submitted_at)}. Dapat disunting sampai {formatWaktu(asesmen.editable_until)}.</Alert>
            )}

            {!tersedia ? (
                <div className="card"><p className="muted">Asesmen akan tersedia setelah Fasilitator membuka tinjauan akhir siklus.</p></div>
            ) : bisaIsi ? (
                <form
                    className="card space-y-4"
                    onSubmit={(e) => { e.preventDefault(); setPesan(''); setError(''); simpan.mutate(); }}
                >
                    <p className="muted">Nilai keyakinan Anda pada setiap kompetensi target (1 = pemula, 3 = mampu dengan arahan, 5 = percaya diri dan mampu membimbing orang lain).</p>
                    {kompetensi.map((k) => (
                        <fieldset key={k.id} className="card card-sm">
                            <legend className="font-semibold mb-2">{k.nama}</legend>
                            <div className="flex flex-wrap gap-2">
                                {[
                                    [1, '1 Pemula'],
                                    [2, '2'],
                                    [3, '3 Mampu dengan arahan'],
                                    [4, '4'],
                                    [5, '5 Percaya diri'],
                                ].map(([nilai, teks]) => (
                                    <label key={nilai} className="btn btn-secondary btn-sm cursor-pointer">
                                        <input
                                            type="radio"
                                            name={`skor-${k.id}`}
                                            className="mr-1"
                                            checked={skor[k.id] === nilai}
                                            onChange={() => setSkor({ ...skor, [k.id]: Number(nilai) })}
                                            required
                                        />{' '}
                                        {teks}
                                    </label>
                                ))}
                            </div>
                        </fieldset>
                    ))}
                    <div>
                        <label htmlFor="komentar" className="label">Komentar (opsional, maks. 500 karakter)</label>
                        <textarea id="komentar" maxLength={500} className="input" value={komentar} onChange={(e) => setKomentar(e.target.value)} />
                    </div>
                    <button type="submit" className="btn btn-primary" disabled={simpan.isPending}>
                        {simpan.isPending ? 'Menyimpan…' : asesmen ? 'Simpan perubahan asesmen' : 'Kirim asesmen'}
                    </button>
                </form>
            ) : (
                <div className="card">
                    {asesmen ? (
                        <div className="overflow-x-auto">
                            <table className="table">
                                <thead><tr><th>Kompetensi</th><th>Skor</th></tr></thead>
                                <tbody>
                                    {kompetensi.map((k) => (
                                        <tr key={k.id}><td>{k.nama}</td><td>{asesmen.skor.find((s) => s.kompetensi_id === k.id)?.skor ?? '-'}</td></tr>
                                    ))}
                                </tbody>
                            </table>
                            {asesmen.komentar && <p className="mt-3"><strong>Komentar:</strong> {asesmen.komentar}</p>}
                        </div>
                    ) : (
                        <p className="muted">Asesmen belum dikirim.</p>
                    )}
                </div>
            )}

            {siklus.asesmen.perbandingan && (
                <div className="card">
                    <h3 className="section-title mb-2">Perbandingan awal–akhir</h3>
                    <div className="overflow-x-auto">
                        <table className="table">
                            <thead><tr><th>Kompetensi</th><th>Awal</th><th>Akhir</th><th>Selisih</th></tr></thead>
                            <tbody>
                                {siklus.asesmen.perbandingan.map((row, i) => (
                                    <tr key={i}>
                                        <td>{row.kompetensi}</td><td>{row.awal}</td><td>{row.akhir}</td>
                                        <td><span className={`badge ${row.meningkat ? 'badge-success' : 'badge-neutral'}`}>{row.selisih > 0 ? '+' : ''}{row.selisih}</span> {row.meningkat ? 'Meningkat' : ''}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}
        </div>
    );
}
