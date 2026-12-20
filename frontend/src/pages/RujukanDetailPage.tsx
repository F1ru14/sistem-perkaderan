import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { Alert, ErrorList } from '../components/Alert';
import { Loading } from '../components/Loading';
import { RumpunBadge } from '../components/RumpunBadge';
import { StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorMessage, fieldErrors } from '../lib/api';
import { formatTanggal, formatWaktu, hariIniWib, tambahHari } from '../lib/format';
import type { CatatanPertemuan, LangkahRencanaAksi, Rujukan } from '../lib/types';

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
            qc.invalidateQueries({ queryKey: ['pendampingan'] });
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
    const isMentor = role === 'mentor';
    const bolehRespons = isMentor && r.status === 'menunggu';
    const bolehKelolaMentor = isMentor && r.status === 'diterima';
    const bolehBatal = role === 'fasilitator' && ['menunggu', 'diterima'].includes(r.status);
    const kembali = isMentor ? '/rujukan' : r.pendampingan_id ? `/pendampingan/${r.pendampingan_id}` : '/dasbor';

    return (
        <div className="space-y-4">
            <div className="card">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 className="text-2xl font-bold">Rujukan Mentor</h2>
                        <p className="muted mt-1">
                            {r.minat ? `${r.minat.nama} · ` : ''}Kader: {r.kader?.nama ?? '-'}
                        </p>
                        <div className="flex flex-wrap items-center gap-2 mt-2">
                            {r.minat && <RumpunBadge rumpun={r.minat.rumpun} />}
                            <StatusBadge status={r.status} />
                            {r.siklus_status && <span className="badge badge-neutral">Siklus: {r.siklus_status}</span>}
                        </div>
                    </div>
                    <Link to={kembali} className="btn btn-secondary btn-sm">
                        {isMentor ? 'Kembali ke rujukan' : 'Kembali ke pendampingan'}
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
                            {r.alasan_kebutuhan && (
                                <div>
                                    <h4 className="font-semibold text-sm">Alasan/kebutuhan</h4>
                                    <p className="text-sm">{r.alasan_kebutuhan}</p>
                                </div>
                            )}
                        </>
                    ) : (
                        <>
                            <div>
                                <h3 className="section-title mb-2">Konteks Kader</h3>
                                <dl className="text-sm space-y-1">
                                    <div><dt className="inline muted">Nama: </dt><dd className="inline">{r.kader?.nama}</dd></div>
                                    <div><dt className="inline muted">Minat: </dt><dd className="inline">{r.minat?.nama} ({r.minat?.rumpun_label})</dd></div>
                                </dl>
                            </div>
                            {r.motivasi && <div><h4 className="font-semibold text-sm">Motivasi</h4><p className="text-sm">{r.motivasi}</p></div>}
                            {r.tujuan_awal && r.tujuan_awal.length > 0 && (
                                <div>
                                    <h4 className="font-semibold text-sm">Tujuan awal</h4>
                                    <ul className="list-disc pl-5 text-sm">{r.tujuan_awal.map((t, i) => <li key={i}>{t}</li>)}</ul>
                                </div>
                            )}
                            <div><h4 className="font-semibold text-sm">Alasan/kebutuhan</h4><p className="text-sm">{r.alasan_kebutuhan}</p></div>
                            {r.catatan_untuk_mentor && <div><h4 className="font-semibold text-sm">Catatan untuk Mentor</h4><p className="text-sm whitespace-pre-line">{r.catatan_untuk_mentor}</p></div>}
                        </>
                    )}

                    {r.alasan_penolakan && <Alert variant="danger">Alasan penolakan: {r.alasan_penolakan}</Alert>}
                    {r.alasan_pembatalan && <Alert variant="danger">Alasan pembatalan: {r.alasan_pembatalan}</Alert>}

                    <div className="border-t border-[var(--color-border)] pt-4 space-y-3">
                        <h3 className="section-title">Catatan Pertemuan Mentor</h3>
                        {r.catatan_pertemuan.length === 0 ? (
                            <p className="muted">Belum ada catatan pertemuan.</p>
                        ) : (
                            <div className="space-y-3">
                                {r.catatan_pertemuan.map((c) => (
                                    <CatatanPertemuanCard
                                        key={c.id}
                                        c={c}
                                        bisaSunting={bolehKelolaMentor}
                                        onAction={(url, method, body, msg) => {
                                            setPesan(msg);
                                            aksi.mutate({ url, method, body });
                                        }}
                                    />
                                ))}
                            </div>
                        )}
                        {bolehKelolaMentor && (
                            <FormTambahPertemuan rujukanId={r.id} onAction={(body) => aksi.mutate({ url: `/rujukan/${r.id}/pertemuan`, body })} />
                        )}
                    </div>

                    {r.catatan_hasil && (
                        <div className="border-t border-[var(--color-border)] pt-4">
                            <h3 className="section-title mb-1">Catatan Hasil</h3>
                            <p className="text-sm whitespace-pre-line">{r.catatan_hasil}</p>
                        </div>
                    )}

                    {!isMentor && r.refleksi && (
                        <div className="border-t border-[var(--color-border)] pt-4">
                            <h3 className="section-title mb-1">Refleksi &amp; Rencana Aksi Kader</h3>
                            <p className="text-sm whitespace-pre-line">{r.refleksi.isi}</p>
                            <ol className="list-decimal pl-5 text-sm mt-2 space-y-1">
                                {r.refleksi.rencana_aksi.map((item, i) => (
                                    <li key={i}>{item.tindakan} <span className="muted">(tenggat {formatTanggal(item.tenggat)})</span></li>
                                ))}
                            </ol>
                        </div>
                    )}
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
                            <h3 className="section-title">Tutup rujukan</h3>
                            {r.catatan_pertemuan.length === 0 ? (
                                <Alert variant="warning">Tambahkan minimal satu catatan pertemuan sebelum menutup rujukan.</Alert>
                            ) : (
                                <form
                                    className="space-y-2"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        if (!window.confirm('Tandai rujukan selesai? Catatan pertemuan dan hasil akan terkunci.')) return;
                                        const fd = new FormData(e.currentTarget);
                                        aksi.mutate({ url: `/rujukan/${r.id}/selesai`, body: { catatan_hasil: fd.get('catatan_hasil') } });
                                    }}
                                >
                                    <label htmlFor="catatan_hasil" className="label">Catatan hasil (5–1000 karakter)</label>
                                    <textarea id="catatan_hasil" name="catatan_hasil" minLength={5} maxLength={1000} required className="input" />
                                    <button type="submit" className="btn btn-primary btn-sm">Tandai selesai</button>
                                </form>
                            )}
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
                        <div className="card space-y-3">
                            <h3 className="section-title">Refleksi &amp; Rencana Aksi</h3>
                            {r.bisa_refleksi ? (
                                <FormRefleksi rujukan={r} onAction={(body) => aksi.mutate({ url: `/rujukan/${r.id}/refleksi`, method: 'put', body })} />
                            ) : (
                                <>
                                    <Alert variant="info">Siklus minat atau pendampingan tidak aktif. Refleksi dan rencana aksi hanya dapat dibaca.</Alert>
                                    {r.refleksi ? (
                                        <>
                                            <p className="text-sm whitespace-pre-line">{r.refleksi.isi}</p>
                                            <ol className="list-decimal pl-5 text-sm space-y-1">
                                                {r.refleksi.rencana_aksi.map((item, i) => <li key={i}>{item.tindakan} ({formatTanggal(item.tenggat)})</li>)}
                                            </ol>
                                        </>
                                    ) : <p className="muted">Refleksi belum diisi.</p>}
                                </>
                            )}
                        </div>
                    )}

                    {isKader && r.status !== 'selesai' && (
                        <div className="card">
                            <p className="muted text-sm">Refleksi dapat diisi setelah rujukan selesai.</p>
                        </div>
                    )}
                </div>
            </div>

            {!isKader && r.riwayat && r.riwayat.length > 0 && (
                <div className="card">
                    <h3 className="section-title mb-2">Riwayat rujukan</h3>
                    <ul className="space-y-2 text-sm">
                        {r.riwayat.map((h) => (
                            <li key={h.id} className="border-l-2 border-[var(--color-border)] pl-2">
                                {h.jenis === 'status' && <>{h.status_asal ?? 'Baru'} → {h.status_tujuan} · </>}
                                {h.jenis !== 'status' && <>{h.jenis} · </>}
                                {formatWaktu(h.created_at)}
                                {h.catatan && <span className="block muted">{h.catatan}</span>}
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </div>
    );
}

function CatatanPertemuanCard({ c, bisaSunting, onAction }: {
    c: CatatanPertemuan;
    bisaSunting: boolean;
    onAction: (url: string, method: 'post' | 'patch' | 'put', body: unknown, msg: string) => void;
}) {
    return (
        <div className="card card-sm space-y-2">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="font-semibold">{formatTanggal(c.tanggal_pertemuan)}</p>
                {c.disunting_pada && <span className="badge badge-neutral">Disunting {formatTanggal(c.disunting_pada)}</span>}
            </div>
            <p className="text-sm whitespace-pre-line">{c.catatan}</p>
            {c.tanggal_pertemuan_berikutnya && <p className="text-sm"><strong>Pertemuan berikutnya:</strong> {formatTanggal(c.tanggal_pertemuan_berikutnya)}</p>}
            {bisaSunting && (
                <details>
                    <summary className="btn btn-secondary btn-sm">Sunting catatan pertemuan</summary>
                    <form
                        className="mt-3 space-y-2"
                        onSubmit={(e) => {
                            e.preventDefault();
                            const fd = new FormData(e.currentTarget);
                            onAction(`/pertemuan/${c.id}`, 'patch', {
                                tanggal_pertemuan: fd.get('tanggal_pertemuan'),
                                catatan: fd.get('catatan'),
                                tanggal_pertemuan_berikutnya: fd.get('tanggal_pertemuan_berikutnya') || null,
                            }, 'Catatan pertemuan berhasil disunting.');
                        }}
                    >
                        <div>
                            <label className="label" htmlFor={`tgl-${c.id}`}>Tanggal pertemuan</label>
                            <input id={`tgl-${c.id}`} name="tanggal_pertemuan" type="date" max={hariIniWib()} required defaultValue={c.tanggal_pertemuan} className="input" />
                        </div>
                        <div>
                            <label className="label" htmlFor={`catatan-${c.id}`}>Catatan pertemuan (5–1000 karakter)</label>
                            <textarea id={`catatan-${c.id}`} name="catatan" minLength={5} maxLength={1000} required defaultValue={c.catatan} className="input" />
                        </div>
                        <div>
                            <label className="label" htmlFor={`next-${c.id}`}>Tanggal pertemuan berikutnya (opsional)</label>
                            <input id={`next-${c.id}`} name="tanggal_pertemuan_berikutnya" type="date" min={tambahHari(hariIniWib(), 1)} defaultValue={c.tanggal_pertemuan_berikutnya ?? ''} className="input" />
                        </div>
                        <button type="submit" className="btn btn-primary btn-sm">Simpan suntingan</button>
                    </form>
                </details>
            )}
        </div>
    );
}

function FormTambahPertemuan({ rujukanId, onAction }: { rujukanId: string; onAction: (body: unknown) => void }) {
    return (
        <details className="card card-sm" open>
            <summary className="btn btn-primary btn-sm">Tambah catatan pertemuan</summary>
            <form
                className="mt-3 space-y-2"
                onSubmit={(e) => {
                    e.preventDefault();
                    const form = e.currentTarget;
                    const fd = new FormData(form);
                    onAction({
                        tanggal_pertemuan: fd.get('tanggal_pertemuan'),
                        catatan: fd.get('catatan'),
                        tanggal_pertemuan_berikutnya: fd.get('tanggal_pertemuan_berikutnya') || null,
                    });
                    form.reset();
                }}
            >
                <div>
                    <label className="label" htmlFor={`tambah-tgl-${rujukanId}`}>Tanggal pertemuan</label>
                    <input id={`tambah-tgl-${rujukanId}`} name="tanggal_pertemuan" type="date" max={hariIniWib()} defaultValue={hariIniWib()} required className="input" />
                </div>
                <div>
                    <label className="label" htmlFor={`tambah-catatan-${rujukanId}`}>Catatan/arahan (5–1000 karakter)</label>
                    <textarea id={`tambah-catatan-${rujukanId}`} name="catatan" minLength={5} maxLength={1000} required className="input" />
                </div>
                <div>
                    <label className="label" htmlFor={`tambah-next-${rujukanId}`}>Tanggal pertemuan berikutnya (opsional)</label>
                    <input id={`tambah-next-${rujukanId}`} name="tanggal_pertemuan_berikutnya" type="date" min={tambahHari(hariIniWib(), 1)} className="input" />
                </div>
                <button type="submit" className="btn btn-primary btn-sm">Simpan catatan pertemuan</button>
            </form>
        </details>
    );
}

function FormRefleksi({ rujukan, onAction }: { rujukan: Rujukan; onAction: (body: unknown) => void }) {
    const [isi, setIsi] = useState(rujukan.refleksi?.isi ?? '');
    const [langkah, setLangkah] = useState<LangkahRencanaAksi[]>(
        rujukan.refleksi?.rencana_aksi?.length ? rujukan.refleksi.rencana_aksi : [{ tindakan: '', tenggat: tambahHari(hariIniWib(), 7) }],
    );
    useEffect(() => {
        setIsi(rujukan.refleksi?.isi ?? '');
        setLangkah(rujukan.refleksi?.rencana_aksi?.length ? rujukan.refleksi.rencana_aksi : [{ tindakan: '', tenggat: tambahHari(hariIniWib(), 7) }]);
    }, [rujukan.refleksi]);

    return (
        <form className="space-y-3" onSubmit={(e) => { e.preventDefault(); onAction({ isi, rencana_aksi: langkah }); }}>
            <div>
                <label htmlFor="isi-refleksi" className="label">Refleksi (5–500 karakter)</label>
                <textarea id="isi-refleksi" minLength={5} maxLength={500} required className="input" value={isi} onChange={(e) => setIsi(e.target.value)} />
            </div>
            <div className="space-y-2">
                <span className="label">Rencana aksi (1–3 langkah)</span>
                {langkah.map((item, idx) => (
                    <div key={idx} className="card card-sm space-y-2">
                        <div>
                            <label htmlFor={`tindakan-${idx}`} className="label">Tindakan {idx + 1} (5–200 karakter)</label>
                            <input
                                id={`tindakan-${idx}`}
                                minLength={5}
                                maxLength={200}
                                required
                                className="input"
                                value={item.tindakan}
                                onChange={(e) => {
                                    const baru = [...langkah];
                                    baru[idx] = { ...baru[idx], tindakan: e.target.value };
                                    setLangkah(baru);
                                }}
                            />
                        </div>
                        <div>
                            <label htmlFor={`tenggat-${idx}`} className="label">Tenggat tindakan {idx + 1}</label>
                            <input
                                id={`tenggat-${idx}`}
                                type="date"
                                min={hariIniWib()}
                                required
                                className="input"
                                value={item.tenggat}
                                onChange={(e) => {
                                    const baru = [...langkah];
                                    baru[idx] = { ...baru[idx], tenggat: e.target.value };
                                    setLangkah(baru);
                                }}
                            />
                        </div>
                        {langkah.length > 1 && (
                            <button type="button" className="btn btn-danger btn-sm" onClick={() => setLangkah(langkah.filter((_, i) => i !== idx))}>Hapus langkah</button>
                        )}
                    </div>
                ))}
                {langkah.length < 3 && (
                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => setLangkah([...langkah, { tindakan: '', tenggat: tambahHari(hariIniWib(), 7) }])}>Tambah langkah</button>
                )}
            </div>
            <button type="submit" className="btn btn-primary btn-sm">{rujukan.refleksi ? 'Simpan perubahan refleksi' : 'Simpan refleksi & rencana aksi'}</button>
        </form>
    );
}
