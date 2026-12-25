import { RumpunBadge } from './RumpunBadge';
import type { TesMinatHasil } from '../lib/types';

export function RingkasanRekomendasiMinat({ hasil, judul = 'Rekomendasi Tes Minat' }: { hasil?: TesMinatHasil | null; judul?: string }) {
    if (!hasil) return null;
    return (
        <div className="space-y-2 text-sm">
            <p className="font-semibold">{judul}</p>
            {hasil.rekomendasi.length === 0 ? (
                <p className="muted">Belum ada rekomendasi minat aktif.</p>
            ) : (
                <ul className="space-y-1">
                    {hasil.rekomendasi.map((item) => (
                        <li key={item.minat_id} className="flex flex-wrap items-center gap-2">
                            <span>{item.nama}</span>
                            <RumpunBadge rumpun={item.rumpun} />
                        </li>
                    ))}
                </ul>
            )}
            {hasil.minat_dipilih && (
                <p className="muted">
                    Minat dipilih: {hasil.minat_dipilih.nama} ({<RumpunBadge rumpun={hasil.minat_dipilih.rumpun} />})
                </p>
            )}
        </div>
    );
}
