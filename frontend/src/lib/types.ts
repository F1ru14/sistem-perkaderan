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
    siklus_minat_count?: number;
    kader_minat_count?: number;
}

export interface User {
    id: string;
    name: string;
    username: string;
    email: string | null;
    role: Role;
    status: 'aktif' | 'nonaktif';
    must_change_password: boolean;
    onboarding_selesai?: boolean;
    tes_minat_selesai?: boolean;
    last_login_at?: string | null;
    created_at?: string;
    updated_at?: string;
    profil?: any;
}

export interface RekomendasiMinat {
    minat_id: string;
    nama: string;
    rumpun: string;
}

export interface TesMinatSoal {
    id: string;
    urutan: number;
    teks: string;
    opsi: Array<{ id: string; urutan: number; teks: string }>;
}

export interface TesMinatHasil {
    rekomendasi: RekomendasiMinat[];
    minat_dipilih?: RekomendasiMinat | null;
    percobaan_ke: number;
    dibuat_pada: string;
}

export interface KaderMinat {
    id: string;
    kader_id: string;
    minat_id: string;
    minat: MinatRingkas | null;
    motivasi: string;
    tujuan_awal: string[];
    created_at?: string;
    updated_at?: string;
}

export interface PenugasanRiwayat {
    id: string;
    jenis: string;
    nilai_lama: string | null;
    nilai_baru: string | null;
    aktor_id: string | null;
    aktor?: string | null;
    created_at: string;
}

export interface Penugasan {
    id: string;
    pendampingan_id: string;
    slot: number;
    judul: string;
    instruksi: string;
    hasil_diharapkan: string;
    tenggat: string;
    status: 'diberikan' | 'dikumpulkan' | 'revisi' | 'diterima';
    catatan_kader: string | null;
    tautan_bukti: string | null;
    dikumpulkan_pada: string | null;
    umpan_balik: string | null;
    ditinjau_pada: string | null;
    ditinjau_oleh: { id: string; nama: string | null } | null;
    dibuat_oleh: string;
    lewat_tenggat: boolean;
    riwayat?: PenugasanRiwayat[];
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
    siklus_minat_id: string;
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

export interface LangkahRencanaAksi {
    tindakan: string;
    tenggat: string;
}

export interface RefleksiRujukan {
    id: string;
    rujukan_id: string;
    kader_id: string;
    isi: string;
    rencana_aksi: LangkahRencanaAksi[];
    created_at: string;
    updated_at: string;
}

export interface CatatanPertemuan {
    id: string;
    rujukan_id: string;
    tanggal_pertemuan: string;
    catatan: string;
    tanggal_pertemuan_berikutnya: string | null;
    disunting_pada: string | null;
    created_at: string;
    updated_at: string;
}

export interface Rujukan {
    id: string;
    siklus_minat_id: string;
    pendampingan_id?: string | null;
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
    motivasi?: string | null;
    tujuan_awal?: string[];
    alasan_kebutuhan?: string;
    catatan_untuk_mentor?: string | null;
    catatan_hasil?: string | null;
    alasan_penolakan?: string | null;
    alasan_pembatalan?: string | null;
    contact_email?: string | null;
    contact_whatsapp?: string | null;
    persetujuan_kader_at?: string | null;
    responded_at?: string | null;
    completed_at?: string | null;
    cancelled_at?: string | null;
    jumlah_catatan_pertemuan: number;
    catatan_pertemuan: CatatanPertemuan[];
    siklus_status?: string | null;
    bisa_refleksi?: boolean;
    riwayat?: Array<{
        id: string;
        jenis?: string;
        status_asal: string | null;
        status_tujuan: string | null;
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

export interface MentorTersedia {
    id: string;
    nama: string;
    jabatan_organisasi: string | null;
    contact_email: string | null;
    contact_whatsapp: string | null;
    minat_keahlian?: string[];
    rumpun?: string[];
    minat_sama?: boolean;
}

export interface FasilitatorTersedia {
    id: string;
    nama: string;
    beban_aktif: number;
    kapasitas: number;
    rumpun: string[];
}

export interface SiklusMinat {
    id: string;
    pendampingan_id: string;
    kader_id: string;
    kader_minat_id: string;
    minat_id: string;
    minat: Minat;
    status: 'aktif' | 'selesai' | 'diakhiri';
    active_at: string | null;
    review_opened_at: string | null;
    review_comment: string | null;
    review_closed_at: string | null;
    closed_at: string | null;
    closed_by: string | null;
    asesmen: {
        awal: Asesmen | null;
        akhir: Asesmen | null;
        perbandingan: PerbandinganRow[] | null;
    };
    rujukan: Rujukan[];
    mentor_tersedia?: MentorTersedia[];
    langkah_berikutnya?: string;
    created_at: string;
    updated_at: string;
}

export interface ProgresPenugasan {
    total: number;
    diterima: number;
    dikumpulkan: number;
    revisi: number;
    diberikan: number;
}

export interface PendampinganSummary {
    id: string;
    kader: { id: string; nama: string; email?: string } | null;
    fasilitator: { id: string; nama: string; email?: string } | null;
    status: string;
    alasan_penolakan: string | null;
    alasan_pembatalan: string | null;
    alasan_pengakhiran: string | null;
    active_at: string | null;
    closed_at: string | null;
    siap_rujukan: boolean;
    kader_minat: KaderMinat[];
    tes_minat_hasil?: TesMinatHasil | null;
    siklus_minat?: SiklusMinat[];
    penugasan?: Penugasan[];
    progres_penugasan?: ProgresPenugasan;
    langkah_berikutnya?: string;
    tanda?: string[];
    created_at: string;
    updated_at: string;
}

export interface PendampinganDetail extends PendampinganSummary {
    siklus_minat: SiklusMinat[];
    penugasan: Penugasan[];
    progres_penugasan: ProgresPenugasan;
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
    catatan_sesi: Sesi[];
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
        mentor_per_rumpun: Array<{ rumpun: string; label: string; jumlah: number }>;
        pendampingan_total: number;
        rujukan_total: number;
    };
    ambang: {
        permintaan_menunggu: PendampinganSummary[];
        permintaan_belum_terhubung: PendampinganSummary[];
        penugasan_belum_lengkap: PendampinganSummary[];
        penugasan_lewat_tenggat: Array<{ id: string; pendampingan_id: string; judul: string; status: string; tenggat: string; kader: { id: string; nama: string } | null; minat: string }>;
        penugasan_dikumpulkan: Array<{ id: string; pendampingan_id: string; judul: string; status: string; tenggat: string; kader: { id: string; nama: string } | null; minat: string }>;
        tanpa_sesi: PendampinganSummary[];
        asesmen_awal_terlambat: Array<{ id: string; pendampingan_id: string; status: string; kader: { id: string; nama: string } | null; minat: { id: string; nama: string } | null }>;
        asesmen_akhir_terlambat: Array<{ id: string; pendampingan_id: string; status: string; kader: { id: string; nama: string } | null; minat: { id: string; nama: string } | null }>;
        rujukan_menunggu: Array<{ id: string; status: string; pendampingan_id: string | null; kader: { id: string; nama: string } | null; minat: { id: string; nama: string } | null; mentor: { id: string; nama: string } | null; created_at: string }>;
        rujukan_selesai_belum_refleksi: Array<{ id: string; status: string; pendampingan_id: string | null; kader: { id: string; nama: string } | null; minat: { id: string; nama: string } | null; mentor: { id: string; nama: string } | null; created_at: string }>;
        akun_dorman: Array<{ id: string; name: string; username?: string; email: string | null; role: string; status: string; last_login_at: string | null; created_at: string }>;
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
