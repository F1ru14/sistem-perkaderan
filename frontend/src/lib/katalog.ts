export interface MinatPublik {
    nama: string;
    deskripsi: string;
    kompetensi: string[];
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
            {
                nama: "Kewirausahaan Sosial",
                deskripsi: "Merancang dan mengelola usaha yang memberi dampak sosial berkelanjutan.",
                kompetensi: ["Memetakan masalah sosial dan peluang usaha", "Menyusun model bisnis sosial", "Mengelola keuangan dan operasional usaha mikro", "Mengukur dampak sosial"],
            },
            {
                nama: "Bisnis Digital & Pemasaran",
                deskripsi: "Membangun dan memasarkan produk atau jasa melalui kanal digital secara etis.",
                kompetensi: ["Menyusun strategi pemasaran digital", "Membuat konten pemasaran yang etis", "Mengelola kanal penjualan digital", "Menganalisis kinerja pemasaran"],
            },
            {
                nama: "Manajemen Keuangan & Pembukuan Usaha",
                deskripsi: "Mengelola keuangan usaha kecil secara tertib dan akuntabel.",
                kompetensi: ["Menyusun anggaran usaha", "Mencatat transaksi dan laporan keuangan sederhana", "Menghitung harga pokok dan margin", "Mengelola arus kas"],
            },
            {
                nama: "Pengembangan Produk & Inovasi",
                deskripsi: "Mengubah ide menjadi produk atau layanan yang layak dan bermanfaat.",
                kompetensi: ["Melakukan riset kebutuhan pengguna", "Membuat prototipe sederhana", "Menguji dan menyempurnakan produk", "Menyusun rencana pengembangan produk"],
            },
            {
                nama: "Kemandirian Ekonomi & Koperasi Mahasiswa",
                deskripsi: "Mengelola usaha bersama dan koperasi mahasiswa secara partisipatif dan berkelanjutan.",
                kompetensi: ["Menyusun tata kelola usaha bersama", "Mengelola simpanan dan pembagian hasil secara adil", "Memimpin tim usaha", "Menyusun rencana keberlanjutan usaha"],
            },
        ],
    },
    {
        kode: 'politisi',
        label: "Politisi",
        minat: [
            {
                nama: "Kebijakan Publik & Analisis Isu",
                deskripsi: "Menganalisis kebijakan publik dan isu kemahasiswaan berbasis data.",
                kompetensi: ["Mengumpulkan dan memverifikasi data isu", "Menganalisis dampak kebijakan", "Menyusun rekomendasi kebijakan", "Menulis analisis isu secara sistematis"],
            },
            {
                nama: "Advokasi & Hak Mahasiswa",
                deskripsi: "Memperjuangkan hak dan kepentingan mahasiswa secara santun dan berbasis data.",
                kompetensi: ["Memetakan pemangku kepentingan", "Menyusun rencana advokasi", "Bernegosiasi dan berargumentasi", "Memobilisasi dukungan secara damai"],
            },
            {
                nama: "Kepemimpinan Organisasi",
                deskripsi: "Memimpin organisasi atau tim secara efektif, partisipatif, dan berintegritas.",
                kompetensi: ["Menyusun visi dan rencana kerja", "Membangun tim dan mendelegasikan tugas", "Mengambil keputusan secara musyawarah", "Mengevaluasi kinerja organisasi"],
            },
            {
                nama: "Komunikasi Publik & Debat",
                deskripsi: "Menyampaikan gagasan secara jelas, logis, dan meyakinkan di ruang publik.",
                kompetensi: ["Menyusun argumen yang logis", "Berbicara di depan publik", "Berdebat secara santun", "Menulis opini atau rilis pers"],
            },
            {
                nama: "Literasi Hukum & Tata Kelola Organisasi",
                deskripsi: "Memahami aturan organisasi, hukum dasar, dan tata kelola yang baik.",
                kompetensi: ["Memahami AD/ART dan peraturan organisasi", "Menerapkan transparansi dan akuntabilitas", "Menyusun dokumen organisasi", "Mengelola kepatuhan dan risiko"],
            },
        ],
    },
    {
        kode: 'akademisi',
        label: "Akademisi",
        minat: [
            {
                nama: "Penulisan Ilmiah & Publikasi",
                deskripsi: "Menulis karya ilmiah yang sistematis dan layak dipublikasikan.",
                kompetensi: ["Menyusun pertanyaan penelitian", "Menelaah literatur", "Menulis artikel ilmiah sesuai kaidah", "Menyunting dan merevisi tulisan"],
            },
            {
                nama: "Metodologi Penelitian",
                deskripsi: "Merancang dan melaksanakan penelitian secara valid dan etis.",
                kompetensi: ["Memilih desain penelitian", "Menyusun instrumen penelitian", "Mengumpulkan dan mengolah data", "Menafsirkan hasil penelitian"],
            },
            {
                nama: "Literasi Data & Statistik",
                deskripsi: "Mengolah dan menafsirkan data untuk mendukung kesimpulan.",
                kompetensi: ["Memahami statistik dasar", "Menggunakan alat analisis data", "Membaca visualisasi data", "Menyajikan temuan data"],
            },
            {
                nama: "Kajian Keislaman & Pemikiran Islam",
                deskripsi: "Mendalami dan mengontekstualisasikan pemikiran Islam.",
                kompetensi: ["Menelaah sumber klasik dan kontemporer", "Menyusun argumen keislaman yang kontekstual", "Menulis kajian keislaman", "Menyampaikan kajian secara sistematis"],
            },
            {
                nama: "Bahasa Asing untuk Kajian Akademik",
                deskripsi: "Menggunakan bahasa Arab atau Inggris untuk memahami dan menyampaikan kajian akademik.",
                kompetensi: ["Membaca sumber berbahasa asing", "Menerjemahkan teks akademik", "Menulis ringkasan dan kutipan", "Mempresentasikan gagasan sederhana"],
            },
        ],
    },
    {
        kode: 'pengabdi_persyarikatan',
        label: "Pengabdi Persyarikatan",
        minat: [
            {
                nama: "Dakwah & Komunikasi Islami",
                deskripsi: "Menyampaikan pesan Islam yang relevan, santun, dan kontekstual.",
                kompetensi: ["Menyusun materi dakwah yang kontekstual", "Berkomunikasi empatik dengan audiens beragam", "Menggunakan media digital secara etis", "Mengevaluasi respons audiens"],
            },
            {
                nama: "Pengabdian Masyarakat & Pemberdayaan",
                deskripsi: "Merancang dan melaksanakan program pengabdian yang memberdayakan masyarakat.",
                kompetensi: ["Memetakan kebutuhan masyarakat", "Merancang program partisipatif", "Memfasilitasi kegiatan bersama warga", "Mengevaluasi dampak program"],
            },
            {
                nama: "Filantropi & Manajemen Amal Usaha",
                deskripsi: "Mengelola kegiatan sosial dan amal usaha secara amanah dan transparan.",
                kompetensi: ["Menyusun rencana program filantropi", "Menghimpun dan menyalurkan donasi secara transparan", "Melaporkan penggunaan dana", "Menjaga kepatuhan dan amanah"],
            },
            {
                nama: "Kaderisasi & Pembinaan Anggota",
                deskripsi: "Membina anggota baru dalam nilai, identitas, dan kehidupan organisasi.",
                kompetensi: ["Memahami nilai dan identitas Muhammadiyah", "Menyusun program pembinaan", "Memfasilitasi diskusi dan pelatihan", "Mendampingi pertumbuhan anggota"],
            },
            {
                nama: "Resolusi Konflik & Mediasi",
                deskripsi: "Menangani perbedaan dan konflik secara konstruktif dan damai.",
                kompetensi: ["Memetakan akar konflik", "Mendengarkan secara aktif", "Memfasilitasi musyawarah", "Menyusun kesepakatan bersama"],
            },
        ],
    },
];

export const TOTAL_MINAT_PUBLIK = RUMPUN_PUBLIK.reduce((total, r) => total + r.minat.length, 0);
