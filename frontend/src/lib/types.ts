export type Role = 'kader' | 'fasilitator' | 'mentor' | 'admin';

export interface MinatRingkas {
    id: string;
    nama: string;
    rumpun: string;
    rumpun_label: string;
}

export interface Kompetensi {
    id: string;
    nama: string;
    urutan: number;
}

export interface Minat extends MinatRingkas {
    deskripsi: string;
    kompetensi?: Kompetensi[];
    status?: string;
    mentor_aktif_count?: number;
    pendampingan_count?: number;
}

export interface User {
    id: string;
    name: string;
    email: string;
    role: Role;
    status: 'aktif' | 'nonaktif';
    must_change_password: boolean;
    last_login_at?: string | null;
    created_at?: string;
    updated_at?: string;
    profil?: any;
}

export interface Tujuan {
    id: string;
    rencana_id: string;
    judul: string;
    indikator_keberhasilan: string;
    tanggal_target: string;
    status: 'terbuka' | 'tercapai' | 'tidak_tercapai';
    riwayat?: Array<{
        id: string;
        jenis: string;
        nilai_lama: string | null;
        nilai_baru: string;
        alasan: string | null;
        aktor_id: string | null;
        created_at: string;
    }>;
    created_at: string;
    updated_at: string;
}

export interface Rencana {
    id: string;
    pendampingan_id: string;
    status: 'draf' | 'aktif' | 'selesai';
    published_at: string | null;
    completed_at: string | null;
    tujuan: Tujuan[];
    created_at: string;
    updated_at: string;
}

export interface RefleksiSesi {
    id: string;
    catatan_sesi_id: string;
    kader_id: string;
    isi: string;
    created_at: string;
    updated_at: string;
}

export interface Sesi {
    id: string;
    pendampingan_id: string;
    fasilitator: { id: string; nama: string } | null;
    tanggal_sesi: string;
    moda: 'luring' | 'daring';
    topik: string;
    catatan_pembahasan: string;
    tindak_lanjut: string | null;
    tanggal_sesi_berikutnya: string | null;
    disunting_pada: string | null;
    refleksi: RefleksiSesi | null;
    created_at: string;
    updated_at: string;
}

export interface Asesmen {
    id: string;
    pendampingan_id: string;
    jenis: 'awal' | 'akhir';
    komentar: string | null;
    submitted_at: string;
    locked_at: string | null;
    locked: boolean;
    editable_until: string;
    skor: Array<{ kompetensi_id: string; kompetensi_nama: string | null; skor: number }>;
    created_at: string;
    updated_at: string;
}

export interface RefleksiRujukan {
    id: string;
    rujukan_id: string;
    kader_id: string;
    isi: string;
    created_at: string;
    updated_at: string;
}

export interface Rujukan {
    id: string;
    pendampingan_id: string;
    status: 'menunggu' | 'diterima' | 'ditolak' | 'dibatalkan' | 'selesai';
    mentor: {
        id: string;
        nama: string;
        jabatan_organisasi?: string | null;
        contact_email?: string | null;
        contact_whatsapp?: string | null;
    };
    kader?: { id: string; nama: string } | null;
    minat?: MinatRingkas | null;
    tujuan_id?: string | null;
    tujuan_terkait?: { id: string; judul: string; indikator_keberhasilan: string } | null;
    motivasi?: string | null;
    tujuan_awal?: string[];
    alasan_kebutuhan?: string;
    catatan_untuk_mentor?: string | null;
    catatan_pendampingan?: string | null;
    catatan_hasil?: string | null;
    alasan_penolakan?: string | null;
    alasan_pembatalan?: string | null;
    contact_email?: string | null;
    contact_whatsapp?: string | null;
    persetujuan_kader_at?: string | null;
    responded_at?: string | null;
    completed_at?: string | null;
    cancelled_at?: string | null;
    riwayat?: Array<{
        id: string;
        status_asal: string | null;
        status_tujuan: string;
        aktor_id: string | null;
        catatan: string | null;
        created_at: string;
    }>;
    refleksi?: RefleksiRujukan | null;
    created_at: string;
    updated_at: string;
}

export interface PerbandinganRow {
    kompetensi: string;
    awal: number;
    akhir: number;
    selisih: number;
    meningkat: boolean;
}

export interface PendampinganSummary {
    id: string;
    kader: { id: string; nama: string; email?: string } | null;
    fasilitator: { id: string; nama: string; email?: string } | null;
    minat: MinatRingkas & { kompetensi?: Kompetensi[] };
    status: string;
    motivasi: string;
    tujuan_awal: string[];
    alasan_penolakan: string | null;
    alasan_pembatalan: string | null;
    alasan_pengakhiran: string | null;
    active_at: string | null;
    closed_at: string | null;
    review_opened_at: string | null;
    review_closed_at: string | null;
    rencana_status: string | null;
    jumlah_tujuan: number;
    tujuan_tercapai: number;
    asesmen_awal_ada: boolean;
    asesmen_akhir_ada: boolean;
    rujukan_terbaru: { id: string; status: string; mentor: { id: string; nama: string } | null } | null;
    langkah_berikutnya?: string;
    tanda?: string[];
    created_at: string;
    updated_at: string;
}

export interface MentorTersedia {
    id: string;
    nama: string;
    jabatan_organisasi: string | null;
    contact_email: string | null;
    contact_whatsapp: string | null;
}

export interface FasilitatorTersedia {
    id: string;
    nama: string;
    beban_aktif: number;
    kapasitas: number;
}

export interface PendampinganDetail extends PendampinganSummary {
    review_comment: string | null;
    riwayat: Array<{
        id: string;
        jenis: string;
        status_asal: string | null;
        status_tujuan: string | null;
        fasilitator_asal: { id: string; nama: string | null } | null;
        fasilitator_tujuan: { id: string; nama: string | null } | null;
        aktor: { id: string; nama: string | null } | null;
        alasan: string | null;
        created_at: string;
    }>;
    rencana: Rencana | null;
    catatan_sesi: Sesi[];
    rujukan: Rujukan[];
    asesmen: {
        awal: Asesmen | null;
        akhir: Asesmen | null;
        perbandingan: PerbandinganRow[] | null;
    };
    mentor_tersedia?: MentorTersedia[];
    fasilitator_tersedia?: FasilitatorTersedia[];
}

export interface Notifikasi {
    id: string;
    jenis: string;
    judul: string;
    pesan: string;
    entitas_jenis: string;
    entitas_id: string;
    dibaca_pada: string | null;
    created_at: string;
}

export interface Semester {
    id: string;
    nama: string;
    tanggal_mulai: string;
    tanggal_selesai: string;
    aktif: boolean;
    created_at?: string;
    updated_at?: string;
}

export interface Indikator {
    kode: string;
    judul: string;
    pembilang: number;
    penyebut: number;
    teks: string;
    nilai: number | null;
}

export interface AdminDasborData {
    semester_aktif: Semester | null;
    semester_terpilih: Semester | null;
    semesters: Semester[];
    filter: Record<string, string>;
    bulan: string;
    indikator: Indikator[];
    operasional: {
        kader_terdaftar: number;
        kader_aktif: number;
        pendampingan_aktif: number;
        status_permintaan: Record<string, number>;
        rujukan_status: Record<string, number>;
        kelengkapan_asesmen: { total_aktif: number; asesmen_awal: number; asesmen_akhir: number };
        per_minat: Array<{ rumpun: string; minat: string; jumlah: number }>;
        per_fasilitator: Array<{ nama: string; aktif: number; kapasitas: number }>;
        mentor_per_minat: Array<{ nama: string; rumpun: string; jumlah: number }>;
        pendampingan_total: number;
        rujukan_total: number;
    };
    ambang: {
        permintaan_menunggu: PendampinganSummary[];
        permintaan_belum_terhubung: PendampinganSummary[];
        rencana_draf: PendampinganSummary[];
        tanpa_sesi: PendampinganSummary[];
        asesmen_awal_terlambat: PendampinganSummary[];
        asesmen_akhir_terlambat: PendampinganSummary[];
        rujukan_menunggu: Array<{
            id: string;
            status: string;
            kader: { id: string; nama: string } | null;
            minat: { id: string; nama: string } | null;
            mentor: { id: string; nama: string } | null;
            created_at: string;
        }>;
        akun_dorman: Array<{ id: string; name: string; email: string; role: string; status: string; last_login_at: string | null; created_at: string }>;
    };
}

export interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export interface Paginated<T> {
    data: T[];
    meta: PaginationMeta;
}

export interface BeritaPublik {
    judul: string;
    tautan: string;
    tanggal_publikasi: string;
    ringkasan: string;
    gambar: string | null;
}
