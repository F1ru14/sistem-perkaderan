import { useQuery } from '@tanstack/react-query';
import { Link, useNavigate } from 'react-router-dom';
import { Alert } from '../components/Alert';
import { EmptyState, Loading, PageHeader } from '../components/Loading';
import { RumpunBadge } from '../components/RumpunBadge';
import { useAuth } from '../features/auth/AuthContext';
import { api, errorCode, errorMessage } from '../lib/api';
import { formatTanggal } from '../lib/format';
import type { TesMinatHasil } from '../lib/types';

export default function HasilTesMinatPage() {
    const { user } = useAuth();
    const navigate = useNavigate();
    const { data: hasil, isLoading, error, refetch } = useQuery({
        queryKey: ['tes-minat-hasil'],
        queryFn: async () => (await api.get('/tes-minat/hasil')).data.data as TesMinatHasil,
        retry: false,
    });

    if (isLoading) return <Loading teks="Memuat hasil Tes Minat…" />;

    if (error) {
        if (errorCode(error) === 'NOT_FOUND') {
            return (
                <div className="space-y-5">
                    <PageHeader judul="Hasil Tes Minat" />
                    <EmptyState
                        judul="Belum ada hasil Tes Minat"
                        teks={user?.onboarding_selesai ? 'Kamu sudah menyelesaikan onboarding sebelum fitur Tes Minat berlaku.' : 'Kerjakan Tes Minat terlebih dahulu sebelum memilih minat.'}
                        aksi={
                            user?.onboarding_selesai
                                ? <Link to="/dasbor" className="btn btn-primary">Kembali ke beranda</Link>
                                : <Link to="/onboarding/tes-minat" className="btn btn-primary">Kerjakan Tes Minat</Link>
                        }
                    />
                </div>
            );
        }
        return (
            <div className="space-y-5">
                <PageHeader judul="Hasil Tes Minat" />
                <div className="card space-y-3">
                    <Alert variant="danger">{errorMessage(error, 'Gagal memuat hasil Tes Minat.')}</Alert>
                    <button type="button" className="btn btn-primary" onClick={() => refetch()}>Coba lagi</button>
                </div>
            </div>
        );
    }

    if (!hasil) return null;
    const terkunci = Boolean(user?.onboarding_selesai);
    const ulangi = () => {
        if (window.confirm('Ulangi Tes Minat? Hasil terakhir akan menggantikan rekomendasi yang tampil, sedangkan riwayat percobaan lama tetap tersimpan.')) {
            navigate('/onboarding/tes-minat');
        }
    };

    return (
        <div className="space-y-5">
            <PageHeader judul="Rekomendasi Minat untukmu" teks="Tiga minat teratas berdasarkan jawaban Tes Minatmu." />

            <div className="card space-y-4">
                {hasil.rekomendasi.length === 0 ? (
                    <Alert variant="warning">Belum ada rekomendasi minat aktif. Kamu dapat mengulang tes atau memilih minat aktif lain.</Alert>
                ) : (
                    <ol className="space-y-2">
                        {hasil.rekomendasi.map((item, i) => (
                            <li key={item.minat_id} className="flex items-start gap-3 rounded-xl border border-[var(--color-border)] p-3">
                                <span className="text-xl font-bold leading-none text-[var(--color-primary)] pt-0.5" aria-hidden="true">{i + 1}</span>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-semibold">{item.nama}</span>
                                    <RumpunBadge rumpun={item.rumpun} />
                                </div>
                            </li>
                        ))}
                    </ol>
                )}
                <Alert variant="info">Ini hanya saran. Kamu tetap dapat memilih minat lain.</Alert>
                <p className="muted">Hasil terakhir · percobaan ke-{hasil.percobaan_ke} · {formatTanggal(hasil.dibuat_pada)}</p>

                {hasil.minat_dipilih && (
                    <div className="border-t border-[var(--color-border)] pt-3">
                        <p className="text-sm font-semibold">Minat yang dipilih</p>
                        <p className="mt-1 flex flex-wrap items-center gap-2">
                            <span>{hasil.minat_dipilih.nama}</span>
                            <RumpunBadge rumpun={hasil.minat_dipilih.rumpun} />
                        </p>
                    </div>
                )}
                {terkunci && <Alert variant="info">Tes Minat terkunci setelah onboarding dikirim. Hasil terakhir tetap dapat kamu lihat.</Alert>}
            </div>

            <div className="flex flex-wrap gap-2">
                {!terkunci && (
                    <>
                        <Link to="/onboarding" className="btn btn-primary">Lanjut pilih minat</Link>
                        <button type="button" className="btn btn-secondary" onClick={ulangi}>Ulangi tes</button>
                    </>
                )}
                {terkunci && <Link to="/dasbor" className="btn btn-primary">Kembali ke beranda</Link>}
            </div>
        </div>
    );
}
