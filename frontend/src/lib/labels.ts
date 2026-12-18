export const STATUS_LABEL: Record<string, string> = {
    menunggu: 'Menunggu respons',
    belum_terhubung: 'Belum terhubung',
    ditolak: 'Ditolak',
    aktif: 'Aktif',
    dibatalkan: 'Dibatalkan',
    selesai: 'Selesai',
    diakhiri: 'Diakhiri',
    draf: 'Draf',
    terbuka: 'Terbuka',
    tercapai: 'Tercapai',
    tidak_tercapai: 'Belum tercapai',
    diterima: 'Diterima',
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
    selesai: 'success',
    diakhiri: 'neutral',
    draf: 'neutral',
    terbuka: 'neutral',
    tercapai: 'success',
    tidak_tercapai: 'danger',
    diterima: 'info',
    nonaktif: 'neutral',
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
