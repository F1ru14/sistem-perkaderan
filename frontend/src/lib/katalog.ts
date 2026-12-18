export interface MinatPublik {
    nama: string;
    deskripsi: string;
}

export interface RumpunPublik {
    kode: string;
    label: string;
    minat: MinatPublik[];
}

export const RUMPUN_PUBLIK: RumpunPublik[] = [
    {
        kode: 'entrepreneur',
        label: "Entrepreneur",
        minat: [
            { nama: "Kewirausahaan Sosial", deskripsi: "Merancang dan mengelola usaha yang memberi dampak sosial berkelanjutan." },
            { nama: "Bisnis Digital & Pemasaran", deskripsi: "Membangun dan memasarkan produk atau jasa melalui kanal digital secara etis." },
            { nama: "Manajemen Keuangan & Pembukuan Usaha", deskripsi: "Mengelola keuangan usaha kecil secara tertib dan akuntabel." },
            { nama: "Pengembangan Produk & Inovasi", deskripsi: "Mengubah ide menjadi produk atau layanan yang layak dan bermanfaat." },
            { nama: "Kemandirian Ekonomi & Koperasi Mahasiswa", deskripsi: "Mengelola usaha bersama dan koperasi mahasiswa secara partisipatif dan berkelanjutan." },
        ],
    },
    {
        kode: 'politisi',
        label: "Politisi",
        minat: [
            { nama: "Kebijakan Publik & Analisis Isu", deskripsi: "Menganalisis kebijakan publik dan isu kemahasiswaan berbasis data." },
            { nama: "Advokasi & Hak Mahasiswa", deskripsi: "Memperjuangkan hak dan kepentingan mahasiswa secara santun dan berbasis data." },
            { nama: "Kepemimpinan Organisasi", deskripsi: "Memimpin organisasi atau tim secara efektif, partisipatif, dan berintegritas." },
            { nama: "Komunikasi Publik & Debat", deskripsi: "Menyampaikan gagasan secara jelas, logis, dan meyakinkan di ruang publik." },
            { nama: "Literasi Hukum & Tata Kelola Organisasi", deskripsi: "Memahami aturan organisasi, hukum dasar, dan tata kelola yang baik." },
        ],
    },
    {
        kode: 'akademisi',
        label: "Akademisi",
        minat: [
            { nama: "Penulisan Ilmiah & Publikasi", deskripsi: "Menulis karya ilmiah yang sistematis dan layak dipublikasikan." },
            { nama: "Metodologi Penelitian", deskripsi: "Merancang dan melaksanakan penelitian secara valid dan etis." },
            { nama: "Literasi Data & Statistik", deskripsi: "Mengolah dan menafsirkan data untuk mendukung kesimpulan." },
            { nama: "Kajian Keislaman & Pemikiran Islam", deskripsi: "Mendalami dan mengontekstualisasikan pemikiran Islam." },
            { nama: "Bahasa Asing untuk Kajian Akademik", deskripsi: "Menggunakan bahasa Arab atau Inggris untuk memahami dan menyampaikan kajian akademik." },
        ],
    },
    {
        kode: 'pengabdi_persyarikatan',
        label: "Pengabdi Persyarikatan",
        minat: [
            { nama: "Dakwah & Komunikasi Islami", deskripsi: "Menyampaikan pesan Islam yang relevan, santun, dan kontekstual." },
            { nama: "Pengabdian Masyarakat & Pemberdayaan", deskripsi: "Merancang dan melaksanakan program pengabdian yang memberdayakan masyarakat." },
            { nama: "Filantropi & Manajemen Amal Usaha", deskripsi: "Mengelola kegiatan sosial dan amal usaha secara amanah dan transparan." },
            { nama: "Kaderisasi & Pembinaan Anggota", deskripsi: "Membina anggota baru dalam nilai, identitas, dan kehidupan organisasi." },
            { nama: "Resolusi Konflik & Mediasi", deskripsi: "Menangani perbedaan dan konflik secara konstruktif dan damai." },
        ],
    },
];

export const TOTAL_MINAT_PUBLIK = RUMPUN_PUBLIK.reduce((total, r) => total + r.minat.length, 0);
