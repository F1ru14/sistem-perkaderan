export const STATUS_LABEL: Record<string, string> = {
    menunggu: 'Menunggu respons',
    belum_terhubung: 'Belum terhubung',
    ditolak: 'Ditolak',
    aktif: 'Aktif',
    dibatalkan: 'Dibatalkan',
    diakhiri: 'Diakhiri',
    diberikan: 'Diberikan',
    dikumpulkan: 'Dikumpulkan',
    revisi: 'Perlu revisi',
    diterima: 'Diterima',
    selesai: 'Selesai',
    nonaktif: 'Nonaktif',
    awal: 'Asesmen awal',
    akhir: 'Asesmen akhir',
};

export const STATUS_VARIANT: Record<string, string> = {
    menunggu: 'warning',
    belum_terhubung: 'warning',
    ditolak: 'danger',
    aktif: 'success',
    dibatalkan: 'neutral',
    diakhiri: 'neutral',
    diberikan: 'warning',
    dikumpulkan: 'info',
    revisi: 'danger',
    diterima: 'success',
    selesai: 'success',
    nonaktif: 'neutral',
    awal: 'info',
    akhir: 'info',
};

export const PERAN_LABEL: Record<string, string> = {
    kader: 'Kader',
    fasilitator: 'Fasilitator',
    mentor: 'Mentor',
    admin: 'Admin Perkaderan',
};

export const RUMPUN_LABEL: Record<string, string> = {
    entrepreneur: 'Entrepreneur',
    politisi: 'Politisi',
    akademisi: 'Akademisi',
    pengabdi_persyarikatan: 'Pengabdi Persyarikatan',
};

export function statusLabel(status: string): string {
    return STATUS_LABEL[status] ?? status;
}

export function statusVariant(status: string): string {
    return STATUS_VARIANT[status] ?? 'neutral';
}

export function statusIcon(status: string): string {
    const v = statusVariant(status);
    if (v === 'success') return '✓';
    if (v === 'danger') return '✕';
    if (v === 'warning') return '◷';
    if (v === 'info') return '●';
    return '○';
}
