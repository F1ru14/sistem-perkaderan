# Dokumen Kebutuhan Produk (PRD)

> **Proyek:** Platform Digital Perkaderan IMM Uinsa Surabaya  
> **Dokumen:** Dokumen Kebutuhan Produk (PRD)  
> **Versi:** 0.12 (Draf)  
> **Status:** Draf  
> **Pemilik:** Bidang Perkaderan, IMM Uinsa Surabaya (Pemilik Produk)  
> **Terakhir Diperbarui:** 25 Desember 2026  
> **Terkait:** [BRD](./BRD.md) v0.10, [FSD](./FSD.md) v0.16, [TSD](./TSD.md) v0.9, [DESIGN](./DESIGN.md) v0.30

---

## 1. Ringkasan

**Produk / Fitur:** Platform Digital Perkaderan IMM Uinsa Surabaya — aplikasi web untuk pengembangan kader berbasis minat dan pendampingan berkelanjutan.

**Rumusan Masalah:**  
Kader di IMM Uinsa Surabaya saat ini mengembangkan diri secara informal. Mereka belum dikelompokkan berdasarkan minat, belum memiliki hubungan pendampingan yang dapat diandalkan, dan belum memiliki jalur yang jelas menuju Mentor (pakar/ahli) yang relevan. Pengurus tidak dapat melihat siapa yang sedang didampingi, di minat apa, seberapa sering, dan dengan hasil apa.

**Usulan Solusi:**  
Aplikasi web yang mengutamakan ponsel dengan empat aktor: Kader, Fasilitator, Mentor, dan Admin Perkaderan. Kader mendaftar mandiri dengan username dan password, lalu sebelum mengakses dasbor wajib melengkapi biodata, menyelesaikan **Tes Minat** (tes minat/kecenderungan), memilih **tepat 1 minat** dari 20 pilihan dalam empat rumpun (Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan), dan memilih **satu Fasilitator** yang cakupan rumpunnya mencakup rumpun minat Kader. Tes Minat menampilkan rekomendasi 3 minat teratas sebagai saran; Kader tetap bebas memilih minat aktif lain. Fasilitator dapat mencakup satu atau beberapa rumpun dan mendampingi Kader sesuai cakupan rumpunnya; setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif. Fasilitator memberi **3 penugasan** pada Rencana Pengembangan. Kader mengirim catatan dan tautan bukti untuk setiap penugasan; Fasilitator menerima atau meminta revisi. Setelah ketiga penugasan diterima, Fasilitator dapat membuat rujukan kepada Mentor aktif yang memiliki minat keahlian di rumpun yang sama dengan minat siklus Kader; Mentor dengan minat keahlian persis diprioritaskan. Setiap rumpun wajib memiliki sedikitnya satu Mentor aktif. Mentor dapat menambah beberapa catatan pertemuan, semuanya dapat dibaca Kader, lalu menutup rujukan dengan catatan hasil. Kader menulis refleksi dan rencana aksi; siklus minat hanya dapat ditutup setelah minimal satu rujukan Mentor selesai dan refleksi Kader terisi. Kontak Mentor tidak ditampilkan kepada Kader di aplikasi; Fasilitator memberikannya. Admin membuat akun non-Kader, mengelola katalog 20 minat, kapasitas dan cakupan rumpun Fasilitator, profil Mentor, semester, antrean pencocokan, dan dasbor dengan notifikasi dalam aplikasi.

**Indikator Keberhasilan:**
- Minimal 80% kader aktif memiliki 3 penugasan yang ditetapkan Fasilitator dalam 14 hari setelah pendampingan aktif (BO-001).
- Minimal 90% permintaan pendampingan per Kader mendapatkan Fasilitator yang menerima dalam 7 hari kalender (BO-002).
- Minimal 70% pendampingan aktif memiliki sedikitnya dua catatan sesi per bulan (BO-003).
- Minimal 75% kader dengan sedikitnya satu siklus minat selesai yang asesmen awal dan akhirnya meningkat minimal 1 poin pada skala 5 poin di sedikitnya satu kompetensi target minat (BO-004).
- 100% pendampingan aktif dan rujukan Mentor tercatat di platform, dengan 6 tinjauan dasbor bulanan diselesaikan per semester (BO-005).
- Minimal 80% rujukan Mentor mendapat respons dalam 3 hari kerja dan minimal 70% rujukan selesai dengan catatan hasil (BO-006).

**Target Rilis:** Peluncuran percontohan pada Minggu ke-10 setelah proyek dimulai (semester percontohan 26 minggu, target sekitar 150 kader); keputusan peluncuran penuh setelah Minggu ke-36. Tanggal pasti disesuaikan dengan kalender semester Uinsa.  
**Tujuan Bisnis yang Didukung:** BO-001, BO-002, BO-003, BO-004, BO-005, BO-006.

---

## 2. Tujuan & Bukan Tujuan

### Tujuan
- Pengunjung dapat memahami program melalui halaman informasi publik sebelum masuk atau mendaftar sebagai Kader.
- Kader menyelesaikan onboarding (biodata, Tes Minat, tepat 1 minat, satu Fasilitator) sebelum mengakses dasbor.
- Kader memperoleh rekomendasi minat dari Tes Minat sebelum menentukan pilihan; rekomendasi bersifat saran dan seluruh 20 minat aktif tetap dapat dipilih.
- Setiap Kader didampingi tepat satu Fasilitator yang cakupan rumpunnya mencakup rumpun minat Kader; Fasilitator dapat mencakup lebih dari satu rumpun dan setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif.
- Fasilitator memberi tepat 3 penugasan per Kader; Kader mengirim catatan dan tautan bukti; Fasilitator menerima atau meminta revisi.
- Setiap siklus minat memiliki proses yang terlihat: rujukan Mentor setelah 3 penugasan diterima, catatan pertemuan Mentor yang dapat dibaca Kader, refleksi dan rencana aksi, asesmen awal–akhir, dan tinjauan penutup.
- Fasilitator menjembatani Kader ke Mentor melalui rujukan yang tercatat; Mentor yang dapat dipilih adalah Mentor aktif dari rumpun yang sama dengan minat siklus, dengan prioritas minat keahlian persis. Setiap rumpun wajib memiliki sedikitnya satu Mentor aktif; Mentor mencatat pertemuan dan hasil tanpa kontak Mentor terpampang kepada Kader di aplikasi.
- Siklus minat baru tidak mengulang 3 penugasan; penutupan siklus mensyaratkan rujukan Mentor selesai dan refleksi Kader terisi.
- Pengurus dan Admin memperoleh visibilitas atas cakupan 4 rumpun dan 20 minat, beban Fasilitator per Kader, cakupan rumpun Fasilitator dan Mentor, ketersediaan Mentor, penugasan, rujukan, akun dorman, serta hasil.
- Interaksi cukup sederhana untuk relawan dan dapat digunakan dari ponsel di sela perkuliahan.

### Bukan Tujuan (Di Luar Ruang Lingkup)
- Mengganti kurikulum formal kaderisasi IMM atau menjadi sistem penilaian akademik kampus.
- Percakapan internal, panggilan video, atau berbagi berkas; catatan boleh memuat tautan ke alat eksternal.
- Unggah berkas bukti penugasan; bukti berupa catatan Kader dan tautan.
- Pengulangan 3 penugasan pada setiap siklus minat atau setiap semester.
- Pembayaran atau pengelolaan keuangan.
- Aplikasi seluler khusus iOS/Android.
- SSO kampus atau integrasi SIAKAD.
- Penonaktifan akun otomatis; sistem hanya menandai dan memberi notifikasi kepada Admin.
- Notifikasi surel atau WhatsApp di versi awal (WhatsApp ditunda ke P2).
- Sinkronisasi kalender (ditunda ke P2).
- Profil publik, portofolio, lencana, atau direktori alumni.
- Rekomendasi berbasis AI (rekomendasi minat pada MVP dihitung dari bobot jawaban tes yang ditetapkan).
- Pengelolaan bank soal Tes Minat oleh Admin pada MVP (bank soal awal disediakan melalui seeder; fitur pengelolaan direncanakan setelah percontohan).

---

## 3. Pengguna & Peran

| Peran | Deskripsi | Tujuan | Kendala | Konteks |
|---------|-----------|---------|---------|---------|
| Kader | Anggota aktif IMM Uinsa Surabaya yang mendaftar sendiri di platform | Melengkapi onboarding, mengerjakan Tes Minat, memilih tepat 1 minat, menyelesaikan 3 penugasan, membaca catatan Mentor, menulis refleksi dan rencana aksi, melihat kemajuan diri | Tidak punya titik awal yang jelas; bingung memilih minat; bergantung pada kenalan pribadi; tidak tahu pakar mana yang perlu dihubungi | Mahasiswa yang mengutamakan ponsel; membuka aplikasi di sela perkuliahan dan kegiatan organisasi |
| Fasilitator | Anggota IMM berpengalaman atau alumni yang mendampingi Kader sesuai cakupan rumpunnya | Membimbing Kader binaan secara terarah, melihat rekomendasi Tes Minat Kader, memberi 3 penugasan, mencatat sesi, menjembatani Kader ke Mentor satu rumpun yang tepat, menutup siklus minat | Tidak punya daftar Kader binaan yang terstruktur; tindak lanjut tersebar; rujukan terlupakan; beban tidak terlihat | Relawan dengan waktu terbatas; bertemu Kader secara luring atau daring |
| Mentor | Pakar/ahli pada satu atau beberapa minat yang terdaftar sebagai pengguna platform; cakupan rumpunnya diturunkan dari minat keahliannya | Menerima rujukan yang relevan dengan konteks jelas dari rumpun keahliannya, memberi arahan melalui beberapa catatan pertemuan, dan mencatat hasil | Rujukan datang tanpa konteks; tidak ada catatan tindak lanjut; diminta hal di luar keahliannya | Relawan/pakar dengan waktu terbatas; mengakses platform dari ponsel atau komputer saat menerima rujukan |
| Admin Perkaderan | Operator Bidang Perkaderan yang mengelola program | Mengelola akun non-Kader, katalog 20 minat, kapasitas dan cakupan rumpun Fasilitator, profil Mentor, pengecualian pencocokan, akun dorman, dan laporan | Koordinasi manual lewat obrolan; tidak ada data cakupan atau kemajuan; pengecualian tidak terlihat | Komputer atau ponsel; meninjau platform setiap minggu dan sebelum pertemuan bulanan Pengurus |

---

## 4. Skenario & Alur Penggunaan Utama

### Skenario 0: Pengunjung membuka halaman informasi publik
- **Aktor:** Pengunjung publik (belum masuk)
- **Prakondisi:** Aplikasi tersedia.
- **Alur:**
  1. Pengunjung membuka `/`; sistem menampilkan halaman informasi publik tanpa meminta login.
  2. Halaman menampilkan identitas program (Platform Digital Perkaderan IMM Uinsa Surabaya), ringkasan tujuan dan manfaat, 4 rumpun dan 20 minat, alur pendampingan (termasuk Tes Minat, 3 penugasan, dan rujukan Mentor), berita terbaru dari situs resmi IMM Uinsa Surabaya, FAQ singkat, dan footer.
  3. Pengunjung menekan tombol "Masuk" untuk menuju `/masuk`, atau "Daftar sebagai Kader" untuk menuju `/daftar`.
  4. Jika pengunjung sudah memiliki sesi masuk lalu membuka `/`, sistem mengarahkannya ke dasbor sesuai peran (atau ganti kata sandi bila wajib).
- **Hasil yang Diharapkan:** Pengunjung memahami program dan dapat menuju halaman masuk atau pendaftaran melalui tombol yang jelas.
- **Kasus Khusus:** Pengguna sudah masuk diarahkan ke dasbor; akses langsung ke `/masuk` atau `/daftar` tetap berfungsi; halaman tidak memuat data pribadi, daftar akun, atau kontak Mentor; bila sumber berita gagal dimuat, halaman tetap tampil dan menampilkan tautan ke situs resmi IMM Uinsa Surabaya.

### Skenario 1: Kader mendaftar, melengkapi onboarding, dan terhubung dengan satu Fasilitator
- **Aktor:** Kader; Fasilitator dan Admin Perkaderan sebagai penangan pengecualian
- **Prakondisi:** Admin telah mengatur 4 rumpun dan 20 minat aktif sesuai katalog rekomendasi (Lampiran A), masing-masing dengan 3–5 kompetensi; bank soal Tes Minat awal dari seeder tersedia; setiap rumpun memiliki sedikitnya satu Mentor aktif dan sedikitnya satu Fasilitator aktif dengan kapasitas tersedia.
- **Alur:**
  1. Kader membuka formulir pendaftaran mandiri dan membuat username unik serta password. Akun Kader langsung aktif tanpa persetujuan Admin. Kader diarahkan ke layar **Lengkapi Biodata** dan belum dapat membuka dasbor sebelum biodata lengkap.
  2. Kader mengisi nama lengkap, email unik, NIM unik, nomor WhatsApp, dan angkatan. Setelah biodata tersimpan, Kader diarahkan ke **Tes Minat**.
  3. Kader mengerjakan Tes Minat berupa soal minat/kecenderungan (bukan ujian benar-salah); semua soal aktif wajib dijawab. Setelah dikirim, sistem menampilkan **3 minat teratas** beserta rumpunnya sebagai rekomendasi. Kader dapat mengulang tes sebelum onboarding dikirim; hasil terakhir yang dipakai.
  4. Kader menekan "Lanjut pilih minat" dan masuk ke Orientasi Minat. Rekomendasi ditampilkan sebagai saran, tetapi Kader tetap dapat memilih **tepat 1 minat aktif** dari 20 pilihan. Sistem menampilkan rumpun minat (Entrepreneur, Politisi, Akademisi, atau Pengabdi Persyarikatan).
  5. Untuk minat yang dipilih, Kader menulis motivasi singkat (maks. 300 karakter) dan 1–3 tujuan awal (masing-masing maks. 200 karakter).
  6. Kader memilih **satu Fasilitator** dari daftar Fasilitator aktif yang kapasitasnya tersedia dan cakupan rumpunnya mencakup rumpun minat yang dipilih, atau memilih "tanpa preferensi".
  7. Saat onboarding dikirim, sistem memeriksa ulang seluruh syarat dalam satu transaksi:
     - Kader memiliki hasil Tes Minat dan memilih tepat 1 minat aktif.
     - Bila Fasilitator dipilih dan masih memenuhi syarat (aktif, kapasitas Kader aktif tersedia, cakupan rumpunnya mencakup rumpun minat Kader): dibuat satu permintaan pendampingan berstatus `menunggu` untuk Kader tersebut.
     - Bila tanpa preferensi: sistem memilih Fasilitator aktif yang cakupan rumpunnya mencakup rumpun minat Kader dengan jumlah Kader aktif paling sedikit; bila sama, dipilih ID Fasilitator terkecil. Bila tidak ada yang memenuhi syarat, status `belum_terhubung`.
     - Bila tidak ada Fasilitator memenuhi syarat: permintaan dibuat dengan status `belum_terhubung` dan masuk antrean Admin.
  8. Sistem menyimpan satu Kader Minat (minat, motivasi, tujuan awal) dan satu permintaan pendampingan. Setelah onboarding dikirim, Kader dapat mengakses dasbor dan melihat status permintaan; layar konfirmasi menampilkan minat, rumpun, rekomendasi tes, Fasilitator pilihan/otomatis, status, dan langkah berikutnya.
  9. Fasilitator menerima atau menolak permintaan dengan alasan; Admin menugaskan Fasilitator untuk permintaan `belum_terhubung`, `ditolak`, atau `menunggu` yang terlalu lama.
  10. Saat diterima, sistem membuat pendampingan `aktif` dan satu **siklus minat `aktif`** untuk minat Kader. Kader diminta mengisi asesmen awal dan menerima 3 penugasan dari Fasilitator.
- **Hasil yang Diharapkan:** Kader memperoleh rekomendasi minat, memilih satu minat, memiliki satu Fasilitator aktif, memiliki satu siklus minat aktif, dan mengetahui langkah berikutnya.
- **Kasus Khusus:** Tes Minat belum tersedia/bank soal kosong; Kader mencoba memilih minat sebelum tes selesai; Kader mengulang tes sebelum onboarding; Kader memilih minat di luar rekomendasi; tidak ada Fasilitator yang cakupan rumpunnya mencakup rumpun minat Kader; kapasitas penuh sebelum Fasilitator merespons; Fasilitator menolak; Kader memilih Fasilitator lain setelah ditolak; Kader membatalkan permintaan sebelum diterima; permintaan ganda saat pendampingan masih terbuka/aktif ditolak; permintaan satu Kader hanya satu (bukan satu per minat).

### Skenario 2: 3 penugasan dan pendampingan berkelanjutan
- **Aktor:** Kader dan Fasilitator
- **Prakondisi:** Pendampingan berstatus `aktif`; minat Kader memiliki siklus minat `aktif`.
- **Alur:**
  1. Kader mengisi asesmen awal untuk kompetensi target minat pada siklusnya (tenggat 7 hari sejak siklus aktif).
  2. Fasilitator memberi **3 penugasan** pada Rencana Pengembangan Kader: judul, instruksi, hasil yang diharapkan, dan tenggat. Penugasan berlaku untuk Kader (bukan per minat) dan hanya dibuat sekali per Kader.
  3. Kader mengerjakan penugasan lalu mengirim `catatan_kader` dan opsional tautan bukti. Fasilitator meninjau: menerima (`diterima`) atau meminta revisi (`revisi`) dengan umpan balik. Kader dapat mengirim ulang setelah revisi.
  4. Setelah ketiga penugasan `diterima`, Kader berstatus `siap_rujukan`. Status ini tidak diulang saat siklus baru.
  5. Setelah setiap pertemuan, Fasilitator mencatat tanggal, moda (`luring`/`daring`), topik, catatan pembahasan, tindak lanjut, dan tanggal sesi berikutnya (opsional). Kader membaca catatan dan menambahkan refleksi.
  6. Penutupan siklus diatur di Skenario 3 dan 4: siklus minat hanya dapat ditutup setelah ada rujukan Mentor selesai dan refleksi Kader.
- **Hasil yang Diharapkan:** Tiga penugasan selesai, sesi terdokumentasi, dan Kader siap dirujuk ke Mentor.
- **Kasus Khusus:** Penugasan lewat tenggat; Fasilitator belum memberi 3 penugasan setelah 14 hari; kiriman Kader menunggu tinjauan; revisi berulang; pendampingan dialihkan saat sebagian penugasan sudah diterima; tidak ada sesi lebih dari 30 hari.

### Skenario 3: Fasilitator menjembatani Kader kepada Mentor
- **Aktor:** Fasilitator; Mentor; Kader; Admin Perkaderan (pemantau)
- **Prakondisi:** Pendampingan `aktif`; Kader `siap_rujukan` (ketiga penugasan diterima); terdapat siklus minat `aktif`; setiap rumpun memiliki sedikitnya satu Mentor aktif; terdapat Mentor aktif yang memiliki minat keahlian di rumpun yang sama dengan minat siklus; Kader menyetujui datanya dibagikan kepada Mentor.
- **Alur:**
  1. Fasilitator membuat rujukan untuk siklus minat aktif: memilih Mentor aktif satu rumpun (Mentor dengan minat keahlian persis minat siklus ditampilkan lebih dulu), menuliskan alasan/kebutuhan, opsional menulis catatan untuk Mentor, dan mencentang persetujuan Kader.
  2. Sistem mengirim rujukan berstatus `menunggu` ke Mentor. Mentor melihat konteks Kader (nama, minat dan rumpun, motivasi, tujuan awal, alasan/kebutuhan, catatan Fasilitator) tanpa NIM dan nomor WhatsApp.
  3. Mentor menerima atau menolak dengan alasan. Jika diterima, status menjadi `diterima`; Fasilitator dapat melihat kontak Mentor dan memberikannya kepada Kader di luar platform. Kontak Mentor tidak ditampilkan kepada Kader di aplikasi.
  4. Selama rujukan `diterima`, Mentor dapat menambah beberapa **catatan pertemuan** (tanggal, catatan/arahan, opsional jadwal pertemuan berikutnya). Semua catatan dapat dibaca Kader, Fasilitator, dan Admin; tidak ada catatan internal.
  5. Setelah pertemuan cukup, Mentor menutup rujukan dengan status `selesai` dan catatan hasil wajib; rujukan hanya dapat ditutup bila sudah ada sedikitnya satu catatan pertemuan.
  6. Kader membaca status, nama Mentor, seluruh catatan pertemuan, dan catatan hasil, lalu menulis **refleksi dan rencana aksi** (1–3 langkah dengan tenggat). Fasilitator menerima notifikasi.
  7. Fasilitator dapat membatalkan rujukan `menunggu` atau `diterima` dengan alasan; Kader tidak dapat mengubah status rujukan.
- **Hasil yang Diharapkan:** Kader memperoleh arahan dari Mentor yang relevan, memahami catatan pertemuan, dan memiliki rencana tindak lanjut tertulis.
- **Kasus Khusus:** Mentor menolak atau tidak merespons lebih dari 3 hari kerja (Fasilitator dapat membatalkan dan merujuk ke Mentor lain); tidak ada Mentor aktif di rumpun minat siklus; rujukan selesai tetapi Kader belum mengisi refleksi; siklus atau pendampingan ditutup saat rujukan masih terbuka (rujukan otomatis dibatalkan); kontak Mentor tidak pernah tampil di sisi Kader.

### Skenario 4: Penutupan siklus minat dan pemantauan Admin
- **Aktor:** Fasilitator, Kader, Admin Perkaderan
- **Prakondisi:** Siklus minat berstatus `aktif`, asesmen awal terkirim, Kader `siap_rujukan`, dan terdapat sedikitnya satu rujukan Mentor `selesai` pada siklus itu yang refleksi dan rencana aksi Kader-nya sudah terisi.
- **Alur:**
  1. Fasilitator membuka tinjauan akhir siklus untuk siklus minat tersebut (tidak ada batas tanggal tetap).
  2. Kader mengisi asesmen akhir (tenggat 14 hari); Fasilitator menambahkan komentar tinjauan lalu menutup tinjauan.
  3. Penutupan menandai siklus minat `selesai`; rujukan dan catatan pertemuan pada siklus itu, refleksi/rencana aksi, dan asesmen menjadi hanya-baca. Rujukan lain yang masih `menunggu`/`diterima` pada siklus tersebut otomatis `dibatalkan` dengan alasan sistem. Catatan sesi Kader tetap dapat dibaca.
  4. Kader dapat memulai siklus baru untuk minat yang sama selama pendampingan masih `aktif`, dengan asesmen awal baru, tanpa mengulang 3 penugasan. Refleksi dan rencana aksi Kader dari siklus sebelumnya tetap menjadi riwayat.
  5. Admin memantau dasbor: permintaan `belum_terhubung`, `menunggu` >7 hari, 3 penugasan belum lengkap setelah 14 hari, penugasan lewat tenggat, kiriman penugasan menunggu tinjauan, pendampingan tanpa sesi >30 hari, rujukan Mentor `menunggu` >3 hari kerja, kelengkapan asesmen, akun dorman, beban Fasilitator per Kader, serta cakupan rumpun Fasilitator dan Mentor. Admin menugaskan/mengalihkan/membatalkan serta dapat mengakhiri pendampingan aktif dengan alasan; seluruh siklus aktif menjadi `diakhiri`.
  6. Admin menyelesaikan tinjauan bulanan ringkasan indikator BO-001 sampai BO-006.
- **Hasil yang Diharapkan:** Siklus minat ditutup dengan bukti arahan Mentor, refleksi, rencana aksi, dan pertumbuhan kompetensi; tidak ada permintaan, penugasan, rujukan, atau akun dorman yang terbengkalai tanpa keputusan; Pengurus menerima ringkasan bulanan berbasis bukti.
- **Kasus Khusus:** Fasilitator mencoba membuka tinjauan sebelum syarat terpenuhi; Kader belum mengisi refleksi/rencana aksi; asesmen akhir belum dikirim; Admin mengakhiri pendampingan aktif; Kader memulai siklus baru saat siklus lama sudah selesai.

### Skenario 5: Admin mengelola data induk dan pengecualian
- **Aktor:** Admin Perkaderan
- **Prakondisi:** Admin sudah masuk.
- **Alur:**
  1. Admin membuat akun Fasilitator, Mentor, dan Admin; mengelola katalog 4 rumpun, 20 minat, kompetensi; mengatur kapasitas dan cakupan rumpun Fasilitator per Kader aktif serta profil Mentor; mengatur semester aktif.
  2. Admin menangani antrean pendampingan (`belum_terhubung`/`ditolak`/`menunggu`): menugaskan, mengalihkan, atau membatalkan dengan alasan.
  3. Admin menindaklanjuti notifikasi akun dorman: menonaktifkan, membiarkan tetap aktif, atau mengaktifkan kembali.
  4. Admin memantau ringkasan bulanan dan mengekspor laporan bila perlu.
- **Hasil yang Diharapkan:** Data induk akurat, pencocokan berjalan, dan keputusan operasional tercatat.
- **Kasus Khusus:** Tidak ada Fasilitator memenuhi syarat atau tidak ada yang mencakup rumpun minat Kader; kapasitas penuh; Mentor terakhir untuk rumpun aktif atau Fasilitator terakhir untuk rumpun; akun dengan data aktif yang menghalangi penonaktifan; semester belum diatur.

---

## 5. Kebutuhan Fungsional

### Wajib Dimiliki (P0) — Versi Awal (MVP) / Penghambat Peluncuran

#### PR-001: Pendaftaran Mandiri Kader, Onboarding, & Pemilihan Minat
- **Deskripsi:** Kader mendaftar mandiri dengan username dan password; akun langsung aktif. Sebelum mengakses dasbor, Kader wajib melengkapi biodata, menyelesaikan Tes Minat (PR-013), memilih **tepat 1 minat** aktif, mengisi motivasi dan tujuan awal untuk minat tersebut, serta memilih satu Fasilitator yang cakupan rumpunnya mencakup rumpun minat Kader. Sistem membuat satu permintaan pendampingan per Kader.
- **Memenuhi:** BR-002 (menggunakan katalog dari BR-001 dan Tes Minat dari BR-013)
- **Cerita Pengguna:** Sebagai calon kader, saya ingin mendaftar, mengenali minat saya melalui tes, lalu memilih satu minat dan satu Fasilitator agar saya dapat mulai berkembang dengan fokus.
- **Kriteria Penerimaan:**
  - [ ] Kader mendaftar mandiri cukup dengan username unik dan password; akun Kader langsung aktif tanpa persetujuan Admin dan login menggunakan username. Setelah masuk, Kader wajib melengkapi biodata: nama lengkap, email unik, NIM unik, nomor WhatsApp, dan angkatan.
  - [ ] Kader belum dapat membuka dasbor atau memilih minat sebelum biodata lengkap dan Tes Minat selesai; permintaan API selain onboarding ditolak dengan pesan bahwa onboarding belum selesai.
  - [ ] Setelah biodata lengkap, Kader wajib menyelesaikan Tes Minat sebelum dapat memilih minat; sistem menampilkan rekomendasi 3 minat teratas sebagai saran, dan Kader tetap dapat memilih minat aktif lain.
  - [ ] Kader wajib memilih **tepat 1 minat aktif** dari 20 pilihan; permintaan tanpa minat atau lebih dari satu minat ditolak.
  - [ ] Minat yang dipilih menampilkan rumpunnya; sistem memetakan minat secara otomatis ke Entrepreneur, Politisi, Akademisi, atau Pengabdi Persyarikatan.
  - [ ] Minat yang dipilih wajib memiliki motivasi (maks. 300 karakter) dan 1–3 tujuan awal (masing-masing maks. 200 karakter).
  - [ ] Kader memilih tepat satu Fasilitator dari daftar Fasilitator aktif yang kapasitasnya tersedia dan cakupan rumpunnya mencakup rumpun minat Kader, atau memilih "tanpa preferensi". Daftar hanya menampilkan Fasilitator yang cakupannya mencakup rumpun minat terpilih.
  - [ ] Jika tanpa preferensi, sistem memilih Fasilitator aktif yang memenuhi syarat cakupan rumpun dengan jumlah Kader aktif paling sedikit; bila sama, dipilih secara deterministik (misalnya berdasarkan ID). Jika tidak ada, permintaan dibuat `belum_terhubung`.
  - [ ] Pengiriman onboarding membuat satu permintaan pendampingan per Kader dan menyimpan tepat 1 minat beserta motivasi/tujuan awal; status `menunggu` bila Fasilitator dipilih/direkomendasikan, atau `belum_terhubung`.
  - [ ] Setelah onboarding dikirim, dasbor Kader dapat diakses dan menampilkan status permintaan, minat/rumpun, serta langkah berikutnya. Kader tidak dapat memiliki dua permintaan terbuka/aktif sekaligus.
  - [ ] Permintaan `menunggu`, `belum_terhubung`, atau `ditolak` dapat dibatalkan oleh Kader; setelah `ditolak`/`dibatalkan`, Kader dapat memilih Fasilitator lain yang memenuhi cakupan rumpun minat tersimpan dan mengirim permintaan baru. Setelah pendampingan aktif, perubahan Fasilitator hanya melalui Admin.
  - [ ] Setelah pendampingan `diakhiri` atau siklus selesai, Kader dapat memulai permintaan/siklus baru sesuai aturan PR-002/PR-006; 3 penugasan tidak diulang.
- **Catatan implementasi:** Kode saat ini sudah menerapkan gerbang onboarding dan aturan cakupan rumpun Fasilitator untuk model 1–3 minat; penyesuaian ke Tes Minat wajib, tepat 1 minat, dan satu siklus minat mengikuti PR-013 dan FSD v0.16.

#### PR-002: Pencocokan & Koneksi Fasilitator (Satu Kader Satu Fasilitator)
- **Deskripsi:** Fasilitator menanggapi permintaan pendampingan Kader; Admin menangani pengecualian, menugaskan Fasilitator secara manual, dan dapat mengalihkan pendampingan aktif.
- **Memenuhi:** BR-003
- **Cerita Pengguna:** Sebagai Fasilitator, saya ingin menerima atau menolak permintaan Kader berdasarkan kapasitas saya, agar saya dapat mendampingi Kader secara layak.
- **Kriteria Penerimaan:**
  - [ ] Status pendampingan adalah `menunggu`, `belum_terhubung`, `ditolak`, `aktif`, `dibatalkan`, dan `diakhiri`.
  - [ ] Fasilitator melihat konteks permintaan (biodata ringkas Kader, minat dan rumpun, motivasi, tujuan awal, hasil rekomendasi Tes Minat, beban Kader aktif saat ini) dan dapat menerima atau menolak.
  - [ ] Penolakan wajib menyertakan alasan; Kader melihat alasannya dan dapat memilih Fasilitator lain yang memenuhi syarat, atau Admin menugaskan satu.
  - [ ] Kapasitas Fasilitator adalah jumlah maksimum Kader dengan pendampingan `aktif`; kapasitas diberlakukan saat penerimaan dan penugasan Admin. Fasilitator yang penuh tidak dapat menerima atau ditugaskan.
  - [ ] Satu Kader hanya memiliki satu minat; satu Fasilitator mendampingi Kader selama cakupan rumpunnya mencakup rumpun minat Kader. Cakupan rumpun Fasilitator diatur Admin dan dapat memuat satu sampai empat rumpun.
  - [ ] Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif. Admin tidak dapat melepas cakupan rumpun dari Fasilitator aktif atau menonaktifkan/mengubah perannya jika membuat rumpun tersebut tidak memiliki Fasilitator aktif. Pelepasan cakupan rumpun juga ditolak bila Fasilitator masih memiliki pendampingan `aktif` dengan Kader yang minatnya berada di rumpun tersebut, atau Mentor masih memiliki rujukan `menunggu`/`diterima` pada rumpun tersebut; Admin harus mengalihkan/mengakhiri pendampingan atau menyelesaikan/membatalkan rujukan lebih dulu. Perpindahan rumpun minat juga ditolak bila Fasilitator pendamping Kader aktif atau Mentor rujukan aktif tidak mencakup rumpun tujuan.
  - [ ] Jika kapasitas penuh atau cakupan rumpun tidak lagi sesuai sebelum permintaan `menunggu` diterima, permintaan menjadi `belum_terhubung` dan masuk antrean Admin.
  - [ ] Penerimaan mengubah status menjadi `aktif`, mengisi `active_at`, membuat satu siklus minat `aktif` untuk minat Kader, dan menampilkannya di dasbor Kader dan Fasilitator.
  - [ ] Admin dapat menugaskan permintaan `menunggu`, `belum_terhubung`, atau `ditolak` kepada Fasilitator yang memenuhi syarat kapasitas dan cakupan rumpun Kader; Admin dapat mengalihkan pendampingan `aktif` ke Fasilitator lain yang memenuhi syarat dengan alasan wajib.
  - [ ] Pengalihan memindahkan akses ke Fasilitator baru, mencabut akses Fasilitator sebelumnya, mempertahankan seluruh riwayat (3 penugasan, sesi, siklus minat, rujukan, catatan pertemuan, asesmen, refleksi), serta mencatat perubahan (aktor, waktu, alasan).
  - [ ] Admin dapat membatalkan permintaan nonaktif dengan alasan wajib; Kader dapat membatalkan permintaannya yang nonaktif.
  - [ ] Admin dapat mengakhiri pendampingan `aktif` dengan alasan wajib; status menjadi `diakhiri`, seluruh siklus minat aktif menjadi `diakhiri`, rujukan terbuka dibatalkan, dan seluruh catatan menjadi hanya-baca.
  - [ ] Detail pendampingan menampilkan Fasilitator saat ini dan riwayat penugasan.

#### PR-003: Rencana Pengembangan — 3 Penugasan Kader
- **Deskripsi:** Setiap pendampingan aktif memiliki satu Rencana Pengembangan berisi tepat 3 penugasan untuk Kader, diberikan oleh Fasilitator. Penugasan hanya dibuat sekali per Kader dan tidak diulang pada siklus baru. Bukti berupa catatan Kader dan tautan (tanpa unggah berkas).
- **Memenuhi:** BR-004
- **Cerita Pengguna:** Sebagai Fasilitator, saya ingin memberi 3 penugasan yang jelas kepada Kader, agar Kader memiliki bekal dan bukti belajar sebelum saya rekomendasikan kepada Mentor. Sebagai Kader, saya ingin mengirim hasil kerja dan menerima umpan balik.
- **Kriteria Penerimaan:**
  - [ ] Setelah pendampingan `aktif`, Fasilitator dapat membuat penugasan Kader; maksimum dan target akhir tepat 3 penugasan (bukan 1–3 tujuan, tanpa draf/terbitkan). Setiap penugasan berisi judul, instruksi, hasil yang diharapkan, dan tenggat.
  - [ ] Penugasan dimiliki Kader/pendampingan (berlaku untuk minat Kader, bukan per siklus minat); penugasan tidak dibuat ulang saat Kader memulai siklus minat baru.
  - [ ] Selama penugasan berstatus `diberikan`, Fasilitator dapat menyunting atau menghapusnya; setelah Kader mengirim (`dikumpulkan`), isi penugasan terkunci.
  - [ ] Kader mengirim hasil dengan catatan wajib (10–1000 karakter) dan tautan bukti opsional (URL http/https, maks. 500 karakter); status menjadi `dikumpulkan`. Kader dapat menyunting kiriman selama status `dikumpulkan` atau `revisi`; setelah `diterima` terkunci.
  - [ ] Fasilitator meninjau kiriman `dikumpulkan`: menerima (`diterima`) atau meminta revisi (`revisi`) dengan umpan balik wajib (5–500 karakter).
  - [ ] Setiap perubahan status, kiriman, dan umpan balik mencatat aktor dan waktu; riwayat terlihat oleh Kader, Fasilitator, dan Admin.
  - [ ] Setelah ketiga penugasan `diterima`, sistem menetapkan `siap_rujukan` untuk Kader. Status ini bertahan untuk siklus berikutnya dan tidak diulang; pembuatan rujukan Mentor mensyaratkan status ini.
  - [ ] Penugasan yang lewat tenggat dan belum `diterima` ditandai di dasbor Kader/Fasilitator/Admin; pendampingan aktif yang belum memiliki 3 penugasan setelah 14 hari ditandai di dasbor Admin dan Fasilitator.
  - [ ] Jika pendampingan dialihkan, seluruh penugasan dan riwayat tetap; Fasilitator baru dapat meninjau. Jika pendampingan diakhiri, seluruh penugasan menjadi hanya-baca.
- **Catatan implementasi:** Tabel/endpoint lama `rencana_pengembangan`/`tujuan_pengembangan` perlu diganti atau dimigrasikan; lihat TSD.

#### PR-004: Sesi Pendampingan & Refleksi
- **Deskripsi:** Fasilitator mencatat sesi pendampingan dengan Kader (berlaku untuk hubungan Kader–Fasilitator, bukan per minat); Kader membaca catatan dan menambahkan refleksi. Kebaruan sesi menjadi bagian pemantauan keberlanjutan.
- **Memenuhi:** BR-005
- **Cerita Pengguna:** Sebagai Fasilitator, saya ingin mencatat sesi dalam waktu kurang dari dua menit dari ponsel, agar keberlanjutan pendampingan terdokumentasi tanpa pekerjaan administrasi tambahan.
- **Kriteria Penerimaan:**
  - [ ] Hanya Fasilitator yang saat ini ditugaskan yang dapat membuat catatan sesi untuk pendampingan berstatus `aktif`.
  - [ ] Isian wajib: tanggal sesi (tidak di masa depan), moda (`luring` atau `daring`), topik, dan catatan pembahasan.
  - [ ] Isian opsional: tindak lanjut dan tanggal sesi berikutnya (harus di masa depan jika diisi).
  - [ ] Kader dapat melihat semua catatan sesi pendampingannya dan menambahkan satu refleksi per sesi (maks. 500 karakter); Kader dapat menyunting refleksinya sendiri.
  - [ ] Fasilitator dapat menyunting catatan sesi; suntingan ditandai "disunting" beserta waktu; catatan tidak dapat dihapus.
  - [ ] Catatan sesi hanya terlihat oleh Kader, Fasilitator saat ini, dan Admin.
  - [ ] "Tanggal sesi terakhir" adalah tanggal sesi terbaru; pendampingan aktif tanpa sesi lebih dari 30 hari, atau belum ada sesi 30 hari setelah aktif, ditandai di dasbor Admin dan Fasilitator.
  - [ ] Jumlah sesi per bulan dihitung per pendampingan untuk pelaporan BO-003.

#### PR-005: Rujukan ke Mentor, Catatan Pertemuan, & Refleksi Kader
- **Deskripsi:** Fasilitator menjembatani Kader pada siklus minat aktif kepada Mentor aktif dari rumpun yang sama dengan minat siklus, dengan prioritas Mentor yang minat keahliannya persis sama, setelah ketiga penugasan Kader diterima. Setiap rumpun wajib memiliki sedikitnya satu Mentor aktif. Mentor menerima/menolak, menambah beberapa catatan pertemuan yang dapat dibaca Kader, lalu menutup rujukan dengan catatan hasil. Kader menulis refleksi dan rencana aksi. Kontak Mentor tidak ditampilkan kepada Kader di aplikasi; Fasilitator memberikannya.
- **Memenuhi:** BR-006
- **Cerita Pengguna:** Sebagai Fasilitator, saya ingin membuat rujukan hanya setelah Kader menyelesaikan 3 penugasan, agar Kader siap menerima arahan pakar. Sebagai Mentor, saya ingin mencatat setiap pertemuan dan hasil tanpa beban administratif. Sebagai Kader, saya ingin membaca arahan Mentor dan menuliskan rencana tindak lanjut.
- **Kriteria Penerimaan:**
  - [ ] Hanya Fasilitator saat ini yang dapat membuat rujukan untuk siklus minat `aktif` jika Kader `siap_rujukan` (ketiga penugasan diterima). Jika belum, permintaan ditolak dengan pesan "Kader belum menyelesaikan 3 penugasan." dan kode `BELUM_SIAP_RUJUKAN`.
  - [ ] Fasilitator memilih Mentor aktif yang memiliki minat keahlian di rumpun yang sama dengan minat siklus; Mentor dengan minat keahlian persis minat siklus ditampilkan lebih dulu, lalu Mentor satu rumpun lainnya. Setiap rumpun wajib memiliki sedikitnya satu Mentor aktif; jika tidak ada Mentor satu rumpun, pembuatan rujukan ditolak dan kondisi terlihat di dasbor Admin.
  - [ ] Cakupan rumpun Mentor diturunkan dari minat keahliannya. Admin tidak dapat mencabut minat keahlian atau menonaktifkan Mentor jika membuat suatu rumpun tidak memiliki Mentor aktif.
  - [ ] Isian wajib: Mentor, alasan/kebutuhan (maks. 500 karakter), dan centang persetujuan Kader bahwa nama, minat dan rumpun, motivasi, serta tujuan awal boleh dibagikan kepada Mentor. Isian opsional: catatan untuk Mentor (maks. 500 karakter).
  - [ ] Status rujukan adalah `menunggu`, `diterima`, `ditolak`, `dibatalkan`, dan `selesai`.
  - [ ] Mentor melihat rujukan `menunggu` beserta konteks Kader (nama, minat dan rumpun, motivasi, tujuan awal, alasan/kebutuhan, catatan Fasilitator) tanpa NIM dan nomor WhatsApp. Mentor dapat menerima atau menolak dengan alasan (maks. 500 karakter).
  - [ ] Detail rujukan (tanpa kontak Mentor untuk Kader) hanya dapat diakses oleh Mentor yang dirujuk, Kader terkait, Admin, dan Fasilitator saat ini; setelah pengalihan, Fasilitator baru dapat melihat riwayat rujukan sedangkan Fasilitator sebelumnya kehilangan akses.
  - [ ] Kontak Mentor hanya ditampilkan kepada Admin dan Fasilitator saat ini pada pilihan Mentor/detail rujukan, serta Mentor pada profilnya sendiri; tidak pernah ditampilkan kepada Kader di halaman, dasbor, notifikasi, atau ekspor untuk peran lain.
  - [ ] Saat Mentor menerima, status menjadi `diterima`; sistem tidak menampilkan kontak Mentor kepada Kader. Fasilitator mendapat notifikasi untuk memberikan kontak Mentor kepada Kader di luar platform.
  - [ ] Selama `diterima`, Mentor dapat menambah beberapa catatan pertemuan; setiap catatan wajib berisi tanggal pertemuan (tidak di masa depan), catatan/arahan (maks. 1000 karakter), dan opsional tanggal pertemuan berikutnya (harus di masa depan). Mentor dapat menyunting catatan; catatan tidak dapat dihapus.
  - [ ] Semua catatan pertemuan dapat dibaca oleh Mentor, Kader terkait, Fasilitator saat ini, dan Admin; tidak ada kolom catatan internal yang disembunyikan dari Kader.
  - [ ] Mentor menandai rujukan `selesai` hanya jika sudah ada sedikitnya satu catatan pertemuan dan mengisi catatan hasil wajib (maks. 1000 karakter). Setelah `selesai`, catatan pertemuan dan hasil menjadi hanya-baca; notifikasi dikirim ke Fasilitator dan Kader.
  - [ ] Fasilitator dapat membatalkan rujukan `menunggu` atau `diterima` dengan alasan wajib (maks. 500 karakter); Kader tidak dapat mengubah status rujukan.
  - [ ] Setelah rujukan `selesai`, Kader dapat mengirim tepat satu refleksi dan rencana aksi: `isi` refleksi (5–500 karakter) dan `rencana_aksi` 1–3 langkah, masing-masing berisi tindakan (5–200 karakter) dan tenggat (tanggal ≥ hari ini). Kader dapat menyuntingnya selama siklus minat `aktif`; setelah siklus selesai/diakhiri menjadi hanya-baca.
  - [ ] Refleksi dan rencana aksi Kader dapat dibaca oleh Kader, Fasilitator saat ini, dan Admin; pengiriman memicu notifikasi ke Fasilitator. Tidak ada catatan internal Mentor yang tersembunyi.
  - [ ] Setiap perubahan status, catatan pertemuan, refleksi, dan rencana aksi mencatat aktor dan waktu; riwayat terlihat oleh pihak berwenang.
  - [ ] Rujukan `menunggu` lebih dari 3 hari kerja ditandai di dasbor Admin dan Fasilitator dan memicu notifikasi dalam aplikasi (PR-009).
  - [ ] Menutup siklus minat (`selesai` atau `diakhiri`) otomatis membatalkan rujukan yang masih `menunggu` atau `diterima` pada siklus tersebut dengan alasan sistem "siklus minat ditutup"; riwayat tetap tersimpan.
  - [ ] Data kontak Mentor tidak pernah muncul di dasbor, notifikasi, atau tampilan Kader mana pun.

#### PR-006: Asesmen Diri Kompetensi & Siklus Minat
- **Deskripsi:** Setiap minat menetapkan 3–5 kompetensi target. Setiap siklus minat memiliki asesmen awal dan akhir; siklus dimulai saat pendampingan menjadi aktif dan ditutup melalui tinjauan akhir siklus setelah syarat Mentor dan refleksi terpenuhi. Siklus tidak dibatasi tanggal tetap.
- **Memenuhi:** BR-007
- **Cerita Pengguna:** Sebagai Kader, saya ingin menilai keyakinan diri pada awal dan akhir siklus minat agar melihat pertumbuhan saya. Sebagai Fasilitator/Pengurus, saya ingin siklus ditutup setelah ada tindak lanjut nyata dari Mentor dan refleksi Kader.
- **Kriteria Penerimaan:**
  - [ ] Setiap minat aktif memiliki 3–5 kompetensi yang ditetapkan Admin sebelum minat dapat dipilih.
  - [ ] Pendampingan `aktif` memiliki satu siklus minat `aktif` untuk minat Kader. Siklus minat dimulai saat pendampingan `aktif` dan berakhir saat ditutup menjadi `selesai` atau diakhiri Admin menjadi `diakhiri`; tidak ada tanggal kedaluwarsa tetap dan dapat berlangsung lintas semester.
  - [ ] Setelah siklus minat `selesai` atau `diakhiri`, selama pendampingan masih `aktif`, Kader dapat memulai siklus baru untuk minat yang sama; siklus baru memiliki asesmen awal baru dan tidak mengulang 3 penugasan. Status `siap_rujukan` tetap berlaku.
  - [ ] Asesmen awal tersedia saat siklus minat `aktif` dan jatuh tempo dalam 7 hari; asesmen akhir tersedia saat Fasilitator membuka tinjauan akhir siklus dan jatuh tempo dalam 14 hari.
  - [ ] Kader menilai setiap kompetensi dengan skala bilangan bulat 1–5 (1 = pemula, 3 = mampu dengan arahan, 5 = percaya diri dan mampu membimbing orang lain) dan boleh menambahkan satu komentar per asesmen (maks. 500 karakter).
  - [ ] Hanya Kader yang dapat mengirim asesmennya; Fasilitator dan Admin dapat melihat tetapi tidak dapat menyunting. Asesmen yang sudah dikirim dapat disunting Kader selama 7 hari, lalu terkunci.
  - [ ] Tinjauan akhir siklus hanya dapat dibuka Fasilitator jika: siklus minat `aktif`; asesmen awal sudah dikirim; Kader `siap_rujukan`; dan terdapat sedikitnya satu rujukan Mentor pada siklus itu berstatus `selesai` yang refleksi serta rencana aksi Kader-nya sudah terisi.
  - [ ] Fasilitator menambahkan satu komentar tinjauan (maks. 500 karakter) dan menutup tinjauan. Jika asesmen akhir belum dikirim, sistem menampilkan peringatan konfirmasi; Fasilitator dapat membatalkan atau melanjutkan. Penutupan menandai siklus minat `selesai`, mengunci rujukan, catatan pertemuan, refleksi/rencana aksi, dan asesmen pada siklus itu, serta membatalkan rujukan yang masih `menunggu`/`diterima`.
  - [ ] Admin dapat mengakhiri pendampingan `aktif` lebih awal dengan alasan wajib; status pendampingan menjadi `diakhiri`, siklus minat aktif menjadi `diakhiri`, rujukan terbuka dibatalkan, dan semua catatan menjadi hanya-baca.
  - [ ] Pertumbuhan per kompetensi dihitung sebagai skor akhir dikurangi skor awal; selisih +1 atau lebih dihitung sebagai peningkatan. Perbandingan hanya untuk Kader pemilik, Fasilitator saat ini, dan Admin; tidak pernah publik atau nilai formal.
  - [ ] Asesmen awal/akhir yang belum dikirim sampai tenggat masing-masing ditandai terlambat di dasbor; rujukan `selesai` yang belum direfleksikan Kader ditandai pada dasbor Fasilitator dan Admin.
- **Catatan implementasi:** Kode saat ini sudah menerapkan siklus minat per Kader–minat dan syarat penutupan siklus.

#### PR-007: Data Induk, Katalog, & Manajemen Pengguna oleh Admin
- **Deskripsi:** Admin mengelola katalog 4 rumpun dan 20 minat beserta kompetensi, akun non-Kader, peran, kapasitas dan cakupan rumpun Fasilitator, profil Mentor, semester, serta keputusan atas akun dorman.
- **Memenuhi:** BR-001, BR-003, BR-008
- **Cerita Pengguna:** Sebagai Admin, saya ingin mengelola katalog, akun, kapasitas Fasilitator, dan data Mentor di satu tempat, agar pencocokan dan rujukan berjalan di atas data yang akurat.
- **Kriteria Penerimaan:**
  - [ ] Sistem menyediakan empat rumpun tetap: Entrepreneur, Politisi, Akademisi, dan Pengabdi Persyarikatan; setiap minat wajib dipetakan ke tepat satu rumpun.
  - [ ] Admin mengelola 20 minat dengan nama, deskripsi, rumpun, 3–5 kompetensi, dan status aktif/nonaktif; minat tidak dapat diaktifkan jika kompetensinya kurang dari 3 atau lebih dari 5, atau rumpunnya belum memiliki sedikitnya satu Mentor aktif. Perubahan rumpun minat ditolak jika membuat rumpun lama kehilangan seluruh Mentor aktifnya.
  - [ ] Katalog rekomendasi 20 minat beserta rumpun, deskripsi, dan kompetensinya tercantum pada Lampiran A; Admin dapat menyunting katalog selama aturan aktivasi dan pencatatan audit terpenuhi.
  - [ ] Minat nonaktif disembunyikan dari pilihan baru; siklus minat yang sudah ada tidak terpengaruh. Minat yang sudah dirujuk tidak dapat dihapus, hanya dinonaktifkan.
  - [ ] Admin membuat akun untuk peran Fasilitator, Mentor, dan Admin (nama, username unik, email unik, peran, kata sandi sementara); pengguna wajib mengganti kata sandi sementara saat pertama kali masuk dan login menggunakan username. Kader mendaftar sendiri melalui PR-001.
  - [ ] Admin dapat melihat akun Kader yang mendaftar mandiri, mengubah peran, mengatur ulang kata sandi, serta menonaktifkan atau mengaktifkan kembali akun semua peran.
  - [ ] Akun nonaktif tidak dapat masuk dan dikecualikan dari pencocokan/rujukan; riwayat tetap dapat dibaca Admin. Akun Admin aktif terakhir tidak dapat dinonaktifkan atau diturunkan perannya.
  - [ ] Admin mengatur **kapasitas Kader aktif** (bilangan bulat 1–999) dan **cakupan rumpun** (satu sampai empat rumpun) untuk setiap Fasilitator; kapasitas adalah jumlah maksimum Kader dengan pendampingan `aktif`. Kapasitas tidak boleh diatur di bawah jumlah Kader aktif saat ini. Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif; perubahan cakupan ditolak jika membuat rumpun tanpa Fasilitator aktif.
  - [ ] Admin mengatur konfigurasi semester aktif (nama, tanggal mulai, tanggal selesai) yang menjadi periode bawaan dasbor; hanya satu semester dapat berstatus aktif pada satu waktu.
  - [ ] Admin mengelola profil Mentor: minat keahlian (sedikitnya satu minat aktif), jabatan/organisasi (opsional), biografi singkat (opsional, maks. 300 karakter), serta email dan/atau nomor WhatsApp Mentor (wajib, sedikitnya satu). Cakupan rumpun Mentor dihitung dari minat keahliannya.
  - [ ] Fasilitator dengan pendampingan `aktif` tidak dapat dinonaktifkan sebelum pendampingan dialihkan atau diakhiri. Fasilitator yang satu-satunya Fasilitator aktif untuk suatu rumpun tidak dapat dinonaktifkan atau diubah perannya sebelum ada pengganti.
  - [ ] Mentor dengan rujukan `menunggu` atau `diterima` tidak dapat dinonaktifkan sebelum rujukan selesai, ditolak, atau dibatalkan. Mentor yang satu-satunya Mentor aktif untuk suatu rumpun tidak dapat dinonaktifkan atau kehilangan minat keahlian terakhirnya di rumpun itu sebelum ada pengganti.
  - [ ] Kader dengan pendampingan `aktif` atau permintaan terbuka tidak dapat dinonaktifkan sebelum pendampingan diakhiri atau permintaan dibatalkan.
  - [ ] Sistem menandai akun aktif yang tidak masuk selama 6 bulan berturut-turut sebagai akun dorman dan mengirim notifikasi dalam aplikasi kepada Admin; Admin memutuskan menonaktifkan, membiarkan, atau mengaktifkan kembali. Tidak ada penonaktifan atau penghapusan data otomatis.
  - [ ] Setiap perubahan Admin atas peran, status akun, katalog, kompetensi, kapasitas/cakupan rumpun Fasilitator, profil Mentor, penugasan, semester, dan keputusan akun dorman dicatat dalam catatan audit beserta aktor dan waktu.
  - [ ] Pengelolaan bank soal Tes Minat (tambah/ubah/kurangi) oleh Admin **belum termasuk MVP**; pada MVP bank soal diisi melalui seeder dan ditampilkan sebagai bagian dari PR-013, dengan struktur data yang siap dikelola Admin pada pengembangan berikutnya.

#### PR-008: Dasbor Pemantauan
- **Deskripsi:** Dasbor sesuai peran menampilkan status Kader, permintaan pendampingan, 3 penugasan, siklus minat, rujukan dan catatan pertemuan Mentor, asesmen, refleksi Kader, akun dorman, serta ringkasan bulanan Admin.
- **Memenuhi:** BR-008
- **Cerita Pengguna:** Sebagai Admin, saya ingin melihat hambatan dan kemajuan secara sekilas, agar saya dapat bertindak sebelum Kader berhenti di tengah proses dan melapor ke Pengurus dengan data yang kredibel.
- **Kriteria Penerimaan:**
  - [ ] Beranda Kader menampilkan langkah berikutnya: melengkapi onboarding (termasuk menyelesaikan Tes Minat), mengerjakan/mengirim penugasan, memperbaiki penugasan setelah revisi, mengisi asesmen awal, membaca catatan pertemuan Mentor, menulis refleksi dan rencana aksi, mengisi asesmen akhir, atau memulai siklus baru; status permintaan dan rujukan tampil tanpa kontak Mentor.
  - [ ] Beranda Fasilitator menampilkan permintaan pendampingan yang menunggu respons, daftar Kader binaan beserta minat/rumpun dan hasil rekomendasi Tes Minat, beban terhadap kapasitas, progres 3 penugasan, penugasan lewat tenggat, kiriman penugasan yang menunggu tinjauan, asesmen terlambat, pendampingan tanpa sesi >30 hari, rujukan `menunggu` >3 hari kerja, dan rujukan `selesai` yang belum direfleksikan Kader.
  - [ ] Beranda Mentor menampilkan rujukan `menunggu` yang perlu direspons, rujukan `diterima` berjalan (dengan pintasan menambah catatan pertemuan dan menutup rujukan), serta riwayat `selesai`/`ditolak`/`dibatalkan` miliknya.
  - [ ] Dasbor Admin memakai semester aktif sebagai periode bawaan dan dapat disaring berdasarkan periode (semester), rumpun, minat, Fasilitator, dan Mentor.
  - [ ] Dasbor Admin menampilkan: Kader terdaftar dan Kader aktif (metrik); permintaan pendampingan per status dan umur; `belum_terhubung`; `menunggu` >7 hari; pendampingan `aktif` per Fasilitator dibandingkan kapasitas Kader; sebaran siklus minat per rumpun/minat; pendampingan aktif yang belum memiliki 3 penugasan setelah 14 hari; penugasan lewat tenggat yang belum `diterima`; penugasan `dikumpulkan`; pendampingan aktif tanpa sesi >30 hari; kelengkapan asesmen awal dan akhir; rujukan Mentor per status; rujukan `menunggu` >3 hari kerja; rujukan `selesai` yang belum direfleksikan; cakupan rumpun Mentor aktif dan peringatan rumpun tanpa Mentor; jumlah Mentor ahli per minat; akun dorman yang menunggu keputusan Admin.
  - [ ] Dasbor Admin menampilkan indikator BO-001 sampai BO-006: persentase pendampingan yang memiliki 3 penugasan ditetapkan dalam 14 hari, persentase permintaan pendampingan yang diterima dalam 7 hari, persentase pendampingan aktif dengan sedikitnya 2 catatan sesi per bulan, persentase Kader terasesmen yang meningkat minimal 1 poin pada sedikitnya satu kompetensi, persentase rujukan yang direspons dalam 3 hari kerja, dan persentase rujukan yang selesai dengan catatan hasil.
  - [ ] Setiap metrik dan tanda menaut ke daftar rekaman terkait yang sudah tersaring agar Admin dapat segera bertindak.
  - [ ] Tampilan ringkasan bulanan hanya-baca menyajikan indikator BO-001 sampai BO-006 untuk periode terpilih; angka dasbor selalu sesuai rekaman sumber pada saat kueri.
  - [ ] Akses dibatasi sesuai peran: Kader hanya melihat catatannya sendiri, Fasilitator hanya melihat Kader yang ditugaskan kepadanya, Mentor hanya melihat rujukan yang ditujukan kepadanya beserta konteks Kader terkait, dan Admin melihat seluruh catatan. Hasil Tes Minat dan rekomendasi dapat dilihat Kader, Fasilitator saat ini, dan Admin; Mentor tidak dapat melihatnya. Kontak Mentor tidak ditampilkan di dasbor.

#### PR-009: Notifikasi & Pengingat Dalam Aplikasi
- **Deskripsi:** Notifikasi dalam aplikasi memberi tahu pengguna tentang tindakan yang perlu ditindaklanjuti (permintaan, penugasan, catatan pertemuan Mentor, refleksi, rujukan, asesmen), peringatan Admin untuk langkah terlambat, dan penandaan akun dorman. Versi awal tidak mengirim email atau WhatsApp.
- **Memenuhi:** BR-009
- **Cerita Pengguna:** Sebagai pengguna, saya ingin mendapat pemberitahuan di aplikasi ketika ada hal yang membutuhkan perhatian saya, agar permintaan, penugasan, pendampingan, rujukan, dan keputusan akun tidak tertahan.
- **Kriteria Penerimaan:**
  - [ ] Notifikasi dalam aplikasi muncul untuk: Kader baru mendaftar (Admin); permintaan pendampingan baru `menunggu` (Fasilitator); permintaan diterima/ditolak (Kader); permintaan dibatalkan oleh Kader (Fasilitator) atau Admin (Kader dan Fasilitator); penugasan/pengalihan Admin (Kader dan Fasilitator); **penugasan diberikan (Kader); penugasan dikumpulkan (Fasilitator); revisi penugasan (Kader); penugasan diterima (Kader);** catatan sesi baru (Kader); rujukan baru (Mentor); rujukan diterima/ditolak (Fasilitator dan Kader); **catatan pertemuan Mentor baru (Fasilitator dan Kader);** rujukan selesai (Fasilitator dan Kader); **refleksi dan rencana aksi Kader dikirim (Fasilitator);** rujukan dibatalkan (Fasilitator, Mentor, dan Kader); tinjauan akhir siklus dibuka (Kader); asesmen dikirim (Fasilitator); **siklus minat baru dimulai (Fasilitator)**.
  - [ ] Peringatan Admin dalam aplikasi muncul untuk: permintaan `menunggu` >3 hari; `belum_terhubung` >7 hari; **3 penugasan belum lengkap ditetapkan >14 hari sejak pendampingan aktif; penugasan lewat tenggat dan belum `diterima`;** pendampingan aktif tanpa sesi >30 hari; rujukan Mentor `menunggu` >3 hari kerja; akun aktif yang tidak masuk 6 bulan berturut-turut (akun dorman).
  - [ ] Notifikasi akun dorman dibuat satu kali saat akun melewati 6 bulan tanpa masuk dan tidak berulang sampai akun kembali masuk lalu kembali memenuhi syarat dorman; notifikasi ini tidak mengubah status akun.
  - [ ] Seluruh notifikasi pada versi awal hanya tampil di dalam aplikasi; tidak ada pengiriman email atau WhatsApp.
  - [ ] Pengguna melihat jumlah belum dibaca, dapat menandai notifikasi sebagai sudah dibaca, dapat membuka rekaman terkait dari notifikasi, dan tidak menerima notifikasi ganda untuk peristiwa yang sama.
  - [ ] Notifikasi dan tautannya tidak pernah menampilkan kontak Mentor kepada Kader; catatan pertemuan Mentor yang dikirim ke Kader tidak memuat kontak Mentor.

#### PR-012: Halaman Informasi Publik
- **Deskripsi:** Halaman informasi publik di `/` yang dapat diakses tanpa login untuk memperkenalkan Platform Digital Perkaderan IMM Uinsa Surabaya sebelum pengunjung masuk atau mendaftar. Halaman menyediakan tombol yang jelas menuju halaman Masuk dan pendaftaran Kader.
- **Memenuhi:** BR-012
- **Cerita Pengguna:** Sebagai calon kader atau pengunjung, saya ingin melihat informasi lengkap tentang program, rumpun minat, dan alur pendampingan terlebih dahulu, agar saya memahami manfaatnya sebelum memutuskan masuk atau mendaftar.
- **Kriteria Penerimaan:**
  - [ ] Halaman informasi publik tersedia di `/` dan dapat diakses tanpa login; halaman hanya memanggil endpoint publik berita (`GET /api/berita`) untuk mengambil berita dari situs resmi IMM Uinsa Surabaya, tidak memanggil API terproteksi, dan tidak memuat data pribadi, daftar akun, statistik operasional, atau kontak Mentor.
  - [ ] Halaman memuat: identitas program, ringkasan tujuan/manfaat, 4 rumpun tetap dan 20 minat dari PRD Lampiran A (dengan tab saring rumpun dan dialog detail kompetensi target), alur pendampingan yang mencakup onboarding, Tes Minat, pemilihan satu minat dan Fasilitator, 3 penugasan, rujukan Mentor, catatan pertemuan dan refleksi, asesmen/tinjauan, berita terbaru dari situs resmi IMM Uinsa Surabaya, FAQ singkat berbentuk accordion, dan footer. Bagian peran pengguna tidak ditampilkan.
  - [ ] Bagian berita memiliki keadaan memuat, kosong, dan gagal muat; saat kosong atau gagal muat, pengunjung melihat pesan yang jelas dan tautan ke situs resmi IMM Uinsa Surabaya tanpa menghalangi tombol Masuk dan Daftar sebagai Kader.
  - [ ] Tombol/tautan "Masuk" mengarah ke `/masuk` dan "Daftar sebagai Kader" mengarah ke `/daftar`; kedua tombol terlihat jelas di bagian atas halaman dan dapat dijangkau dari ponsel.
  - [ ] Pengguna yang sudah memiliki sesi masuk dan membuka `/` diarahkan ke dasbor sesuai perannya (atau `/ganti-kata-sandi` bila wajib mengganti kata sandi).
  - [ ] Halaman menggunakan Bahasa Indonesia, responsif mulai lebar 360 px, memenuhi target aksesibilitas WCAG 2.1 AA, dan menempatkan logo putih IMM Uinsa hanya pada permukaan marun sesuai DESIGN.
  - [ ] Halaman informasi publik tidak mengubah perilaku autentikasi, pendaftaran, atau fitur aplikasi terautentikasi lainnya.

#### PR-013: Tes Minat & Rekomendasi Minat
- **Deskripsi:** Setelah melengkapi biodata dan sebelum memilih minat, Kader wajib mengerjakan Tes Minat berupa soal minat/kecenderungan tentang 4 rumpun dan 20 minat. Sistem menampilkan rekomendasi minat sebagai saran; Kader tetap bebas memilih satu minat aktif dari 20 minat. Bank soal awal disediakan melalui seeder; pengelolaan bank soal oleh Admin direncanakan setelah percontohan.
- **Memenuhi:** BR-013
- **Cerita Pengguna:** Sebagai calon kader, saya ingin menjawab beberapa pertanyaan tentang minat dan kecenderungan saya agar memperoleh gambaran minat yang cocok sebelum memilih satu bidang yang akan saya tekuni.
- **Kriteria Penerimaan:**
  - [ ] Tes Minat wajib dan menjadi bagian gerbang onboarding: Kader tidak dapat membuka orientasi pemilihan minat atau mengirim onboarding sebelum tes selesai; setelah biodata tersimpan, Kader diarahkan ke Tes Minat.
  - [ ] Bank soal awal berisi 20 soal pilihan ganda minat/kecenderungan; setiap soal memiliki opsi jawaban dan setiap opsi memiliki bobot ke satu atau beberapa minat. Bank soal diisi melalui seeder; Admin belum dapat menambah, mengubah, atau mengurangi soal pada MVP (direncanakan pada pengembangan berikutnya).
  - [ ] Kader menjawab semua soal aktif (satu opsi per soal) tanpa batas waktu; tersedia progres pengerjaan, navigasi kembali, dan peninjauan jawaban sebelum mengirim.
  - [ ] Sistem menghitung skor per minat aktif di backend menggunakan bobot jawaban; bobot tidak dikirim ke frontend. Sistem menampilkan **3 minat teratas** beserta rumpunnya sebagai rekomendasi, tanpa persentase skor atau alasan.
  - [ ] Rekomendasi bersifat saran: Kader dapat memilih minat aktif mana pun dari 20 minat, baik yang direkomendasikan maupun tidak. Rekomendasi ditampilkan sebagai penanda pada layar Orientasi Minat.
  - [ ] Kader dapat mengulang Tes Minat sebelum onboarding dikirim; setiap percobaan disimpan dan hasil terakhir yang dipakai. Setelah onboarding dikirim, tes terkunci (tidak dapat diulang) dan hasil tetap dapat dilihat.
  - [ ] Hasil Tes Minat dan rekomendasi dapat dilihat Kader, Fasilitator saat ini, dan Admin; Mentor tidak dapat melihatnya. Jawaban/mentah tes tidak ditampilkan kepada peran lain di luar Kader dan Admin.
  - [ ] Bila bank soal aktif belum tersedia, layar menampilkan "Tes Minat belum tersedia. Hubungi Admin Perkaderan." dan onboarding tidak dapat dikirim. Bila tidak ada minat aktif, Kader diberi pesan untuk menghubungi Admin.
  - [ ] Kader yang sudah menyelesaikan onboarding sebelum fitur Tes Minat berlaku tidak diwajibkan mengikuti tes secara retroaktif.
- **Catatan implementasi:** Fitur ini belum diterapkan di kode; acuan perilaku dan kontrak teknis ada pada FSD v0.16 dan TSD v0.9.

### Sebaiknya Dimiliki (P1) — Setelah Peluncuran

#### PR-010: Ekspor Laporan
- **Deskripsi:** Admin dapat mengekspor data operasional dan hasil sebagai berkas CSV UTF-8 untuk evaluasi semester dan pelaporan kepada Pengurus.
- **Memenuhi:** BR-010
- **Cerita Pengguna:** Sebagai Admin, saya ingin mengekspor rekaman yang sudah tersaring, agar saya dapat menganalisisnya dan melampirkan bukti pada laporan semester.
- **Kriteria Penerimaan:**
  - [ ] Kumpulan data yang dapat diekspor: akun dan Kader, pendampingan, penugasan Kader, catatan sesi, rujukan Mentor, catatan pertemuan Mentor, serta perbandingan asesmen awal dan akhir per siklus minat.
  - [ ] Ekspor mengikuti saringan periode, rumpun, minat, Fasilitator, dan Mentor yang sedang diterapkan; berkas dapat dibuka dengan benar di aplikasi lembar kerja umum.
  - [ ] Ekspor tidak pernah menyertakan nilai cacah kata sandi atau kata sandi sementara.
  - [ ] Data kontak Mentor hanya disertakan pada ekspor rujukan yang dilakukan Admin.
  - [ ] Hanya Admin yang dapat mengekspor, dan setiap ekspor dicatat di catatan audit (aktor, waktu, kumpulan data, saringan).

### Menarik untuk Dimiliki (P2) — Pertimbangan Masa Depan

#### PR-011: Notifikasi WhatsApp & Sinkronisasi Kalender
- **Deskripsi:** Pengingat tindakan dapat dikirim melalui WhatsApp, dan tanggal sesi berikutnya yang dicatat dapat ditambahkan ke kalender pengguna.
- **Memenuhi:** BR-011

---

## 6. Kebutuhan Non-Fungsional

### Kinerja
- Halaman dimuat kurang dari 2 detik pada koneksi 4G; aksi API umum merespons dalam 500 ms pada p95.
- Kueri dasbor dan daftar kembali dalam 1 detik untuk skala yang diharapkan.
- Pencatatan sesi dapat diselesaikan dalam satu layar formulir yang ringkas, tanpa langkah tambahan selain mengisi catatan dan menyimpan.
- Pemberian dan pengiriman penugasan dapat diselesaikan dalam satu layar formulir ringkas; tautan bukti tidak memerlukan unggah berkas.
- Pengerjaan dan penilaian Tes Minat (20 soal) berlangsung ringan di ponsel; perpindahan soal dan pengiriman jawaban terasa langsung tanpa memuat ulang halaman.

### Keamanan & Privasi
- Pendaftaran mandiri Kader divalidasi (username unik dan kebijakan kata sandi kuat, pembatasan laju pendaftaran), pelengkapan biodata memvalidasi email dan NIM unik, serta autentikasi menggunakan username dan kata sandi dengan pencacahan kata sandi yang kuat (Argon2id atau bcrypt), masa berlaku sesi, pembatasan percobaan masuk, dan perlindungan terhadap kerentanan web umum (OWASP Top 10).
- Otorisasi diberlakukan di sisi server pada setiap permintaan: Kader → catatan sendiri; Fasilitator → Kader yang ditugaskan; Mentor → rujukan yang ditujukan kepadanya; Admin → seluruh catatan. Hasil Tes Minat dan rekomendasi hanya dapat diakses Kader, Fasilitator saat ini, dan Admin; Mentor tidak dapat melihatnya.
- Bobot dan kunci jawaban Tes Minat hanya disimpan dan diproses di backend; API untuk Kader tidak mengirim bobot soal.
- Seluruh lalu lintas melalui HTTPS (TLS 1.2+); data terenkripsi saat disimpan di penyedia layanan.
- Kumpulkan data pribadi seperlunya. Kontak Mentor dapat dilihat oleh Admin dan Fasilitator (pada pilihan Mentor dan detail rujukan), serta oleh Mentor pada profilnya sendiri; kontak Mentor tidak pernah ditampilkan kepada Kader di aplikasi.
- Tangani data pribadi sesuai UU PDP No. 27/2022 dan aturan kampus, terbitkan pemberitahuan privasi, dan sampaikan bahwa data disimpan di basis data tanpa penghapusan otomatis; akun dorman ditandai untuk keputusan Admin.
- Catatan audit untuk perubahan peran, status akun, katalog, kapasitas Fasilitator, profil Mentor, penugasan/pengalihan, keputusan akun dorman, dan ekspor.

### Skalabilitas
- Dirancang untuk skala IMM Uinsa: kapasitas uji hingga 500 akun terdaftar, 150 Kader aktif, 50 Fasilitator, 40 Mentor, 20 minat, dan 10.000 catatan sesi tanpa perancangan ulang.
- Indeks basis data pada peran/status pengguna, tanggal masuk terakhir, rumpun/minat, status/Fasilitator pendampingan, status/siklus minat, status penugasan, tanggal sesi, status/Mentor rujukan, percobaan Tes Minat, dan periode asesmen.

### Aksesibilitas
- Target WCAG 2.1 AA: navigasi papan ketik, fokus terlihat, label semantik, kontras teks 4,5:1, status tidak hanya disampaikan melalui warna, dan target sentuh minimal 44×44 px.
- Antarmuka dan pesan kesalahan menggunakan Bahasa Indonesia yang jelas.

### Platform / Dukungan Peramban
- Aplikasi web responsif yang mengutamakan ponsel, mendukung lebar layar mulai 360 px.
- Dua versi terbaru Chrome, Safari, Firefox, dan Edge; peramban Android 10+ dan iOS 15+.
- Tidak ada aplikasi seluler khusus; tidak ada mode luring di MVP.

### Ketersediaan & Perlindungan Data
- Target ketersediaan 99% selama semester; pencadangan basis data otomatis harian dengan prosedur pemulihan terdokumentasi (target RPO 24 jam, RTO 24 jam).

---

## 7. Pengalaman Pengguna & Desain

### Prinsip Desain
- **Satu langkah berikutnya yang jelas:** setiap dasbor dan halaman detail memberi tahu pengguna apa yang perlu dilakukan selanjutnya.
- **Status selalu terlihat:** status permintaan, penugasan, siklus, asesmen, rujukan, dan refleksi memakai label yang jelas, bukan hanya warna.
- **Ringan secara desain:** pencatatan sesi, pengiriman penugasan, dan refleksi harus cukup cepat untuk dilakukan dari ponsel.
- **Dikelompokkan berdasarkan rumpun dan minat:** Kader, Fasilitator, dan Admin melihat data dalam dua tingkat ini; penugasan dan sesi berada di tingkat Kader–Fasilitator.
- **Privasi sesuai peran:** data pribadi dan kontak hanya muncul di tempat yang memang dibutuhkan peran tersebut; kontak Mentor tidak tampil untuk Kader.

### Layar & Alur
Peta layar tingkat tinggi (tata letak dan status rinci ditentukan dalam [DESIGN.md](./DESIGN.md) dan [FSD.md](./FSD.md)):
- Publik: halaman informasi publik (`/`) berisi ringkasan program, 4 rumpun dan 20 minat, alur pendampingan (termasuk 3 penugasan dan rujukan Mentor), berita terbaru dari situs resmi IMM Uinsa Surabaya, serta tombol Masuk dan Daftar sebagai Kader.
- Autentikasi & onboarding: pendaftaran mandiri Kader dengan username dan password, masuk dengan username, pelengkapan biodata Kader setelah masuk, Tes Minat wajib beserta layar hasil rekomendasi, orientasi pemilihan satu minat + pemilihan satu Fasilitator, ganti kata sandi saat pertama masuk untuk akun buatan Admin, dan pengaturan ulang kata sandi melalui Admin.
- Kader: dasbor langkah berikutnya, Rencana Pengembangan (3 penugasan), siklus minat (rujukan Mentor, catatan pertemuan, refleksi dan rencana aksi, asesmen), sesi pendampingan, pusat notifikasi, profil.
- Fasilitator: beranda permintaan dan Kader binaan, ruang kerja Kader (hasil Tes Minat/rekomendasi, 3 penugasan, sesi, siklus minat, rujukan Mentor, tinjauan akhir), pusat notifikasi.
- Mentor: beranda rujukan masuk, detail rujukan beserta konteks Kader, daftar catatan pertemuan, catatan hasil, pusat notifikasi.
- Admin: antrean pencocokan, pengguna dan akun dorman, katalog 4 rumpun dan 20 minat beserta kompetensi, kapasitas Fasilitator, profil dan minat keahlian Mentor, semester, dasbor dan ringkasan bulanan, ekspor laporan, pusat notifikasi.

### Interaksi Utama
| Interaksi | Pemicu | Perilaku | Umpan Balik |
|-----------|--------|----------|-------------|
| Buka halaman informasi publik | Pengunjung membuka `/` | Menampilkan informasi program, 4 rumpun dan 20 minat, alur, berita terbaru, serta tombol Masuk dan Daftar | Halaman tampil tanpa login; berita memiliki keadaan memuat/kosong/gagal; pengguna masuk diarahkan ke dasbor |
| Kerjakan Tes Minat | Kader mengirim jawaban tes setelah biodata lengkap | Semua soal aktif wajib dijawab; skor dihitung backend; satu percobaan disimpan; dapat diulang sebelum onboarding | Layar hasil menampilkan 3 rekomendasi minat; tombol lanjut ke pemilihan minat; pesan galat bila jawaban belum lengkap |
| Selesaikan onboarding | Kader mengirim Tes Minat, tepat 1 minat, motivasi/tujuan, dan pilihan Fasilitator | Sistem memvalidasi hasil tes, satu minat, rumpun, dan membuat satu permintaan pendampingan | Status `menunggu` atau `belum_terhubung`; dasbor terbuka dengan langkah berikutnya |
| Terima atau tolak permintaan | Fasilitator menanggapi permintaan | Terima membuat pendampingan aktif dan siklus minat aktif; tolak wajib beralasan | Status diperbarui di kedua dasbor; Kader melihat pilihan berikutnya |
| Beri penugasan | Fasilitator menyimpan penugasan (maks. 3) | Wajib judul, instruksi, hasil yang diharapkan, dan tenggat | Penugasan muncul di dasbor Kader; penghitung "x/3" |
| Kirim penugasan | Kader mengirim catatan dan tautan bukti | Mengubah status menjadi `dikumpulkan`; tautan harus URL valid | Status diperbarui; Fasilitator mendapat notifikasi |
| Tinjau penugasan | Fasilitator menerima atau meminta revisi | Terima mengunci penugasan; revisi wajib umpan balik | Kader mendapat notifikasi; setelah 3 diterima, status `siap_rujukan` |
| Catat sesi | Fasilitator menyimpan formulir sesi | Memvalidasi tanggal dan isian wajib | Sesi muncul di linimasa; tanda sesi terakhir hilang |
| Buat rujukan Mentor | Fasilitator menyimpan rujukan pada siklus minat | Hanya jika `siap_rujukan`; memilih Mentor aktif yang sesuai dan mencentang persetujuan Kader | Rujukan muncul di beranda Mentor; kontak Mentor tidak tampil untuk Kader |
| Respons rujukan | Mentor menerima atau menolak | Terima mengubah status menjadi `diterima`; tolak wajib alasan | Fasilitator mendapat kontak Mentor dan memberikannya kepada Kader di luar platform |
| Tambah catatan pertemuan | Mentor menyimpan catatan pertemuan | Wajib tanggal dan catatan; dapat menambah beberapa catatan | Catatan tampil untuk Kader, Fasilitator, dan Admin; Kader mendapat notifikasi |
| Tutup rujukan | Mentor menandai `selesai` | Wajib sedikitnya satu catatan pertemuan dan catatan hasil | Catatan terkunci; Kader dan Fasilitator mendapat notifikasi |
| Refleksi Kader | Kader mengirim refleksi dan rencana aksi | Refleksi 5–500 karakter; 1–3 langkah dengan tenggat | Fasilitator mendapat notifikasi; syarat penutupan siklus terpenuhi |
| Tinjauan akhir siklus | Fasilitator membuka/menutup tinjauan | Syarat: asesmen awal, `siap_rujukan`, rujukan selesai dengan refleksi, komentar | Kader mengisi asesmen akhir; siklus menjadi `selesai` dan catatan terkunci |
| Pengalihan/pengakhiran Admin | Admin mengalihkan atau mengakhiri pendampingan | Wajib Fasilitator baru (saat pengalihan) atau alasan (keduanya) | Akses berpindah atau siklus aktif menjadi `diakhiri`; riwayat dipertahankan |
| Tindak lanjut akun dorman | Sistem mendeteksi akun tidak masuk 6 bulan | Notifikasi ke Admin; status akun tidak berubah otomatis | Admin memutuskan nonaktifkan, biarkan, atau aktifkan kembali |

---

## 8. Peluncuran & Rilis

**Kriteria Peluncuran:**
- Semua kriteria penerimaan P0 lulus Uji Penerimaan Pengguna (UAT), termasuk pemeriksaan akses untuk keempat peran, Tes Minat wajib, pemilihan tepat 1 minat, dan migrasi aturan Opsi B (satu Fasilitator per Kader, 3 penugasan, catatan pertemuan Mentor).
- Bank soal Tes Minat awal (20 soal pilihan ganda beserta opsi dan bobot) telah ditinjau Bidang Perkaderan dan hasil rekomendasi diuji untuk seluruh 20 minat.
- Katalog rekomendasi pada Lampiran A telah ditinjau Bidang Perkaderan; empat rumpun dan 20 minat aktif terkonfigurasi, masing-masing dengan 3–5 kompetensi dan sedikitnya satu Mentor aktif.
- Fasilitator aktif dengan kapasitas Kader total yang memadai untuk target sekitar 150 Kader; Admin telah dilatih tentang pencocokan Kader–Fasilitator, kapasitas per Kader, data induk, pengelolaan Mentor, keputusan akun dorman, dan tinjauan bulanan.
- Pemberitahuan privasi dan teks persetujuan Kader untuk berbagi data kepada Mentor telah disetujui; aturan penyimpanan data tanpa penghapusan otomatis telah disosialisasikan.
- Pencadangan dan pemulihan telah diuji; metrik dasbor telah diverifikasi terhadap data percontohan; notifikasi dalam aplikasi diuji.

**Rencana Peluncuran:**
- **Tahap 1 — Percontohan (satu semester, 26 minggu):** Peluncuran pada Minggu ke-10 dengan target sekitar 150 Kader, 4 rumpun, 20 minat aktif, Fasilitator dengan kapasitas Kader memadai, serta sedikitnya 1 Mentor aktif dan 1 Fasilitator aktif per rumpun. Kumpulkan data dasar, tinjau pada tengah percontohan (Minggu ke-23) dan akhir percontohan (Minggu ke-36) terhadap BO-001 sampai BO-006.
- **Tahap 2 — Peluncuran penuh:** Jika target tercapai atau terdapat rencana perbaikan yang kredibel, buka seluruh kapasitas Fasilitator dan Mentor yang disetujui untuk Kader berikutnya dan aktifkan butir P1 (ekspor laporan).
- **Tahap 3 — Peningkatan:** Evaluasi butir P2 berdasarkan volume rujukan dan kebutuhan keterlibatan.

**Peristiwa Analitik:**

| Peristiwa | Pemicu | Properti | Tujuan |
|------------|--------|----------|--------|
| `tes_minat_selesai` | Kader mengirim jawaban Tes Minat | `id_rekomendasi_utama`, `jumlah_soal`, `percobaan_ke` | Memantau penggunaan Tes Minat dan sebaran rekomendasi |
| `onboarding_dikirim` | Kader mengirim onboarding (tes, minat, Fasilitator) | `id_minat`, `punya_preferensi`, `status_permintaan` | Mengukur permintaan per Kader/rumpun dan hasil pengarahan (BO-002) |
| `koneksi_diterima` | Fasilitator atau Admin mengaktifkan pendampingan | `jumlah_hari_sejak_permintaan`, `ditugaskan_oleh`, `id_minat` | Mengukur kecepatan pencocokan dan tingkat pengecualian (BO-002) |
| `penugasan_ditetapkan` | Fasilitator membuat penugasan ketiga (penugasan lengkap 3) | `id_pendampingan`, `jumlah_hari_sejak_aktivasi`, `jumlah_penugasan` | Mengukur ketepatan waktu penetapan 3 penugasan (BO-001) |
| `penugasan_diterima` | Fasilitator menerima kiriman penugasan Kader | `id_penugasan`, `jumlah_hari_sejak_diberikan` | Memantau penyelesaian penugasan |
| `sesi_dicatat` | Fasilitator menyimpan catatan sesi | `id_pendampingan`, `jumlah_hari_sejak_sesi_sebelumnya` | Memantau keberlanjutan pendampingan (BO-003) |
| `rujukan_dibuat` | Fasilitator membuat rujukan Mentor | `id_minat`, `id_rumpun`, `id_mentor`, `jumlah_hari_sejak_siap_rujukan` | Mengukur volume dan kecepatan penjembatanan ke Mentor (BO-006) |
| `pertemuan_mentor_dicatat` | Mentor menambah catatan pertemuan | `id_rujukan`, `jumlah_pertemuan` | Memantau keterlibatan Mentor |
| `rujukan_direspons` | Mentor menerima atau menolak rujukan | `status_tujuan`, `jumlah_hari_sejak_rujukan` | Mengukur kecepatan respons Mentor (BO-006) |
| `rujukan_ditutup` | Rujukan menjadi `selesai` atau `dibatalkan` | `status_tujuan`, `id_minat`, `jumlah_pertemuan` | Mengukur penyelesaian rujukan (BO-006) |
| `refleksi_kader_dikirim` | Kader mengirim refleksi dan rencana aksi | `id_minat`, `jumlah_langkah_rencana_aksi` | Memantau tindak lanjut setelah pertemuan Mentor |
| `asesmen_dikirim` | Kader mengirim asesmen awal atau akhir | `jenis_asesmen`, `rata_rata_skor` (tanpa komentar) | Mengukur kelengkapan asesmen dan pertumbuhan (BO-004) |
| `siklus_dimulai` | Kader memulai siklus minat baru | `id_minat`, `nomor_siklus` | Memantau siklus berulang tanpa mengulang 3 penugasan |
| `dasbor_dibuka` | Admin membuka ringkasan bulanan | `periode` | Mengukur kebiasaan tinjauan bulanan (BO-005) |

> Peristiwa analitik hanya menyimpan ID dan agregat; nama, kontak, dan catatan bebas tidak disertakan.

---

## 9. Ketergantungan, Risiko & Pertanyaan Terbuka

### Ketergantungan

| Ketergantungan | Penanggung Jawab | Dampak jika Terlambat |
|----------------|------------------|------------------------|
| Persetujuan BRD/PRD dan lingkup percontohan | Pengurus IMM Uinsa Surabaya, Bidang Perkaderan | Pembangunan tertunda dan lingkup melenceng |
| Peninjauan dan persetujuan Bidang Perkaderan atas katalog 20 minat rekomendasi (Lampiran A) beserta 3–5 kompetensi per minat | Bidang Perkaderan | Katalog belum final untuk percontohan; rujukan dan asesmen belum memiliki dasar yang disepakati |
| Peninjauan bank soal Tes Minat awal (20 soal, opsi, bobot per minat) | Bidang Perkaderan | Tes Minat tidak tersedia atau rekomendasi tidak relevan |
| Daftar Fasilitator aktif dengan kapasitas Kader dan cakupan rumpun; sedikitnya 1 Fasilitator aktif per rumpun | Admin Perkaderan | Tidak ada sisi pasokan untuk pencocokan rumpun; percontohan tidak dapat diluncurkan |
| Daftar Mentor dengan minat keahlian, kontak, dan persetujuan; sedikitnya 1 Mentor aktif per rumpun (cakupan diturunkan dari minat keahlian) | Bidang Perkaderan, Admin Perkaderan | Rumpun tanpa Mentor aktif; rujukan Mentor untuk rumpun tersebut tidak dapat berjalan |
| Penyesuaian kode dan migrasi data dari model lama ke model saat ini (satu Fasilitator per Kader dengan cakupan rumpun, Tes Minat wajib, tepat 1 minat, 3 penugasan, catatan pertemuan, refleksi) | Pengembang / Pemelihara | Implementasi tidak sesuai aturan; data lama tidak dapat dipakai |
| Server, domain melalui Cloudflare (CF), dan akses pemelihara | Pemohon / Pemelihara | Tidak ada lingkungan UAT atau peluncuran |
| Pemberitahuan privasi dan teks persetujuan Kader serta kontak Mentor | Pengurus IMM Uinsa Surabaya | Peluncuran harus ditunda demi kepatuhan |
| Sumber dana dari proposal dan kepastian biaya server/domain | Pemohon / Pengurus IMM Uinsa Surabaya | Peluncuran dapat tertunda atau kapasitas server tidak memadai |
| Ketersediaan waktu Mentor selama percontohan | Mentor | Rujukan tidak menghasilkan dampak nyata bagi Kader |

### Risiko

| Risiko | Kemungkinan | Dampak | Mitigasi |
|--------|-------------|--------|----------|
| Fasilitator kelebihan beban untuk 150 Kader | Sedang | Tinggi | Batas kapasitas Kader aktif, visibilitas beban, pengalihan oleh Admin, target pencocokan 7 hari, hitung kebutuhan Fasilitator sebelum peluncuran |
| Fasilitator kurang menguasai minat spesifik Kader karena pembinaan lintas minat | Sedang | Sedang | Satu Kader fokus pada satu minat; peran Fasilitator sebagai pembina proses dan jembatan; cakupan rumpun Fasilitator dibatasi dan diatur Admin; pakar minat tetap Mentor melalui rujukan; pilih Mentor satu rumpun dengan prioritas minat yang sama |
| Soal Tes Minat bias atau tidak relevan sehingga rekomendasi menyesatkan | Sedang | Sedang | Tinjau bank soal bersama Bidang Perkaderan sebelum percontohan; rekomendasi hanya saran; Kader dapat mengulang tes sebelum onboarding dikirim; evaluasi sebaran rekomendasi saat percontohan; sediakan pengelolaan bank soal pada pengembangan berikutnya |
| Mentor satu rumpun kurang spesifik pada minat siklus Kader | Sedang | Sedang | Prioritaskan Mentor yang minat keahliannya persis sama, tampilkan minat keahlian dan rumpun pada pilihan, wajibkan alasan kebutuhan, pantau sebaran Mentor ahli per minat |
| Katalog 20 minat rekomendasi belum ditinjau atau disesuaikan Bidang Perkaderan | Sedang | Tinggi | Tinjau Lampiran A sebelum Minggu ke-9, sunting melalui Admin bila perlu, verifikasi Mentor aktif per rumpun dan sebaran Mentor ahli per minat |
| Kebutuhan Mentor tidak sebanding dengan 20 minat dalam 4 rumpun aktif | Sedang | Tinggi | Rekrut sedikitnya 1 Mentor aktif per rumpun sebelum rumpun dapat dilayani, pantau cakupan rumpun dan sebaran Mentor ahli per minat di dasbor, jadwalkan penambahan Mentor |
| 3 penugasan tidak relevan, terlalu sulit, atau tidak ditinjau | Sedang | Tinggi | Panduan penulisan penugasan untuk Fasilitator, status dan tenggat yang jelas, tanda lewat tenggat dan menunggu tinjauan, evaluasi contoh penugasan saat percontohan |
| Kader tidak menyelesaikan penugasan, refleksi, atau asesmen | Sedang | Tinggi | Dorongan langkah berikutnya, tanda lewat tenggat, notifikasi dalam aplikasi, formulir ringan, orientasi melalui Pengurus |
| Fasilitator melewatkan pencatatan sesi | Sedang | Tinggi | Formulir catatan sesi ringkas, tanda tidak aktif 30 hari, notifikasi dalam aplikasi, tinjauan bulanan |
| Mentor lambat atau tidak merespons rujukan | Sedang | Sedang | Hanya Mentor aktif yang dapat dirujuk, tanda 3 hari kerja, pengingat dalam aplikasi, Fasilitator dapat membatalkan dan merujuk ke Mentor lain |
| Catatan pertemuan Mentor tidak lengkap atau Kader tidak menulis refleksi | Sedang | Sedang | Wajib minimal satu catatan pertemuan untuk menutup rujukan; semua catatan dapat dibaca Kader; refleksi dan rencana aksi wajib sebelum siklus ditutup; tanda di dasbor |
| Kontak Mentor atau data pribadi bocor | Rendah | Tinggi | Akses sesuai peran, kontak Mentor tidak ditampilkan kepada Kader, hanya Admin/Fasilitator/Mentor pemilik data, catatan audit, tanpa kontak di dasbor |
| Skor asesmen diri terlalu tinggi atau tidak konsisten | Sedang | Sedang | Anker 1–5 yang jelas, 3–5 kompetensi konkret per minat, komentar tinjauan Fasilitator, triangulasi dengan catatan sesi, bukan nilai formal |
| Akun dorman menumpuk tanpa keputusan | Sedang | Sedang | Tanda otomatis setelah 6 bulan tanpa masuk, notifikasi ke Admin, daftar keputusan di dasbor, data tetap tersimpan |
| Kode dan data lama belum mengikuti aturan baru (termasuk Tes Minat dan satu minat) | Sedang | Tinggi | Rencana migrasi di TSD, uji regresi FSD, cadangan sebelum migrasi, rilis backend lebih dulu dengan kompatibilitas mundur |
| Perluasan lingkup menunda peluncuran | Sedang | Sedang | Bekukan P0, tunda P1/P2, perubahan wajib disetujui Pemilik Produk |
| Ketergantungan pada satu pemelihara | Sedang | Sedang | Arsitektur sederhana, dokumentasi operasional di TSD, sedikitnya dua Admin dan satu pemelihara cadangan |

### Pertanyaan Terbuka
Tidak ada pertanyaan terbuka yang menghambat. Keputusan Opsi B (satu Kader satu Fasilitator), 3 penugasan sekali per Kader, catatan pertemuan Mentor yang dapat dibaca Kader, syarat penutupan siklus, Tes Minat wajib dengan bank soal awal dari seeder serta rekomendasi 3 minat sebagai saran, dan pemilihan tepat 1 minat sudah ditetapkan. Beberapa hal sengaja dikosongkan dan dicatat di [BRD](./BRD.md): tanggal mulai percontohan, nama pemelihara, dan kolom nama/tanda tangan persetujuan BRD.

---

## Lampiran

### Referensi
- [Dokumen Kebutuhan Bisnis (BRD)](./BRD.md)
- [Dokumen Spesifikasi Fungsional (FSD)](./FSD.md)
- [Dokumen Spesifikasi Teknis (TSD)](./TSD.md)
- [Dokumen Desain (DESIGN)](./DESIGN.md)

### Lampiran A — Katalog Minat yang Direkomendasikan

Katalog berikut adalah rekomendasi produk: 20 minat dalam 4 rumpun, masing-masing dengan deskripsi dan 4 kompetensi target. Admin dapat menyunting katalog melalui PR-007, dan Bidang Perkaderan meninjau kesesuaiannya sebelum percontohan.

#### A.1 Rumpun Entrepreneur

| No | Minat | Deskripsi | Kompetensi Target |
|----|-------|-----------|-------------------|
| 1 | Kewirausahaan Sosial | Merancang dan mengelola usaha yang memberi dampak sosial berkelanjutan. | Memetakan masalah sosial dan peluang usaha; Menyusun model bisnis sosial; Mengelola keuangan dan operasional usaha mikro; Mengukur dampak sosial |
| 2 | Bisnis Digital & Pemasaran | Membangun dan memasarkan produk atau jasa melalui kanal digital secara etis. | Menyusun strategi pemasaran digital; Membuat konten pemasaran yang etis; Mengelola kanal penjualan digital; Menganalisis kinerja pemasaran |
| 3 | Manajemen Keuangan & Pembukuan Usaha | Mengelola keuangan usaha kecil secara tertib dan akuntabel. | Menyusun anggaran usaha; Mencatat transaksi dan laporan keuangan sederhana; Menghitung harga pokok dan margin; Mengelola arus kas |
| 4 | Pengembangan Produk & Inovasi | Mengubah ide menjadi produk atau layanan yang layak dan bermanfaat. | Melakukan riset kebutuhan pengguna; Membuat prototipe sederhana; Menguji dan menyempurnakan produk; Menyusun rencana pengembangan produk |
| 5 | Kemandirian Ekonomi & Koperasi Mahasiswa | Mengelola usaha bersama dan koperasi mahasiswa secara partisipatif dan berkelanjutan. | Menyusun tata kelola usaha bersama; Mengelola simpanan dan pembagian hasil secara adil; Memimpin tim usaha; Menyusun rencana keberlanjutan usaha |

#### A.2 Rumpun Politisi

| No | Minat | Deskripsi | Kompetensi Target |
|----|-------|-----------|-------------------|
| 6 | Kebijakan Publik & Analisis Isu | Menganalisis kebijakan publik dan isu kemahasiswaan berbasis data. | Mengumpulkan dan memverifikasi data isu; Menganalisis dampak kebijakan; Menyusun rekomendasi kebijakan; Menulis analisis isu secara sistematis |
| 7 | Advokasi & Hak Mahasiswa | Memperjuangkan hak dan kepentingan mahasiswa secara santun dan berbasis data. | Memetakan pemangku kepentingan; Menyusun rencana advokasi; Bernegosiasi dan berargumentasi; Memobilisasi dukungan secara damai |
| 8 | Kepemimpinan Organisasi | Memimpin organisasi atau tim secara efektif, partisipatif, dan berintegritas. | Menyusun visi dan rencana kerja; Membangun tim dan mendelegasikan tugas; Mengambil keputusan secara musyawarah; Mengevaluasi kinerja organisasi |
| 9 | Komunikasi Publik & Debat | Menyampaikan gagasan secara jelas, logis, dan meyakinkan di ruang publik. | Menyusun argumen yang logis; Berbicara di depan publik; Berdebat secara santun; Menulis opini atau rilis pers |
| 10 | Literasi Hukum & Tata Kelola Organisasi | Memahami aturan organisasi, hukum dasar, dan tata kelola yang baik. | Memahami AD/ART dan peraturan organisasi; Menerapkan transparansi dan akuntabilitas; Menyusun dokumen organisasi; Mengelola kepatuhan dan risiko |

#### A.3 Rumpun Akademisi

| No | Minat | Deskripsi | Kompetensi Target |
|----|-------|-----------|-------------------|
| 11 | Penulisan Ilmiah & Publikasi | Menulis karya ilmiah yang sistematis dan layak dipublikasikan. | Menyusun pertanyaan penelitian; Menelaah literatur; Menulis artikel ilmiah sesuai kaidah; Menyunting dan merevisi tulisan |
| 12 | Metodologi Penelitian | Merancang dan melaksanakan penelitian secara valid dan etis. | Memilih desain penelitian; Menyusun instrumen penelitian; Mengumpulkan dan mengolah data; Menafsirkan hasil penelitian |
| 13 | Literasi Data & Statistik | Mengolah dan menafsirkan data untuk mendukung kesimpulan. | Memahami statistik dasar; Menggunakan alat analisis data; Membaca visualisasi data; Menyajikan temuan data |
| 14 | Kajian Keislaman & Pemikiran Islam | Mendalami dan mengontekstualisasikan pemikiran Islam. | Menelaah sumber klasik dan kontemporer; Menyusun argumen keislaman yang kontekstual; Menulis kajian keislaman; Menyampaikan kajian secara sistematis |
| 15 | Bahasa Asing untuk Kajian Akademik | Menggunakan bahasa Arab atau Inggris untuk memahami dan menyampaikan kajian akademik. | Membaca sumber berbahasa asing; Menerjemahkan teks akademik; Menulis ringkasan dan kutipan; Mempresentasikan gagasan sederhana |

#### A.4 Rumpun Pengabdi Persyarikatan

| No | Minat | Deskripsi | Kompetensi Target |
|----|-------|-----------|-------------------|
| 16 | Dakwah & Komunikasi Islami | Menyampaikan pesan Islam yang relevan, santun, dan kontekstual. | Menyusun materi dakwah yang kontekstual; Berkomunikasi empatik dengan audiens beragam; Menggunakan media digital secara etis; Mengevaluasi respons audiens |
| 17 | Pengabdian Masyarakat & Pemberdayaan | Merancang dan melaksanakan program pengabdian yang memberdayakan masyarakat. | Memetakan kebutuhan masyarakat; Merancang program partisipatif; Memfasilitasi kegiatan bersama warga; Mengevaluasi dampak program |
| 18 | Filantropi & Manajemen Amal Usaha | Mengelola kegiatan sosial dan amal usaha secara amanah dan transparan. | Menyusun rencana program filantropi; Menghimpun dan menyalurkan donasi secara transparan; Melaporkan penggunaan dana; Menjaga kepatuhan dan amanah |
| 19 | Kaderisasi & Pembinaan Anggota | Membina anggota baru dalam nilai, identitas, dan kehidupan organisasi. | Memahami nilai dan identitas Muhammadiyah; Menyusun program pembinaan; Memfasilitasi diskusi dan pelatihan; Mendampingi pertumbuhan anggota |
| 20 | Resolusi Konflik & Mediasi | Menangani perbedaan dan konflik secara konstruktif dan damai. | Memetakan akar konflik; Mendengarkan secara aktif; Memfasilitasi musyawarah; Menyusun kesepakatan bersama |

### Glosarium
- **Kader:** Anggota IMM Uinsa Surabaya yang mendaftar sendiri dan menggunakan platform untuk pengembangan berbasis minat.
- **Perkaderan:** Proses pengembangan kader di IMM.
- **Rumpun:** Empat kelompok besar minat: Entrepreneur, Politisi, Akademisi, dan Pengabdi Persyarikatan.
- **Minat:** Salah satu dari 20 pilihan pengembangan yang dapat dipilih Kader; setiap Kader memilih tepat satu minat yang terpetakan ke tepat satu rumpun dan memiliki 3–5 kompetensi target.
- **Tes Minat:** Tes minat/kecenderungan wajib sebelum Kader memilih minat; berisi soal pilihan ganda dengan bobot ke minat dan menghasilkan rekomendasi minat sebagai saran.
- **Rekomendasi Minat:** Tiga minat teratas hasil perhitungan jawaban Tes Minat yang ditampilkan kepada Kader tanpa persentase/alasan; Kader tetap bebas memilih minat aktif lain.
- **Fasilitator:** Pendamping yang ditugaskan kepada Kader; mendampingi Kader pada minat tunggal sesuai cakupan rumpunnya, memberi 3 penugasan, mencatat sesi, dan menjembatani Kader kepada Mentor. Cakupan rumpun diatur Admin dan setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif.
- **Mentor:** Pakar/ahli pada satu atau beberapa minat yang memiliki akun platform, menerima rujukan dari rumpun keahliannya, menambah catatan pertemuan, memberi arahan, dan mencatat hasil. Cakupan rumpun diturunkan dari minat keahliannya dan setiap rumpun wajib memiliki sedikitnya satu Mentor aktif.
- **Cakupan Rumpun:** Daftar rumpun yang menjadi wilayah pembinaan Fasilitator (disimpan eksplisit) atau wilayah keahlian Mentor (diturunkan dari minat keahliannya). Menjadi syarat pencocokan Kader–Fasilitator dan Fasilitator–Mentor.
- **Admin Perkaderan:** Pengelola operasional platform dari Bidang Perkaderan.
- **Pendampingan:** Hubungan antara satu Kader dan satu Fasilitator; memiliki status permintaan/aktif/diakhiri dan mencakup 3 penugasan serta sesi.
- **Siklus Minat:** Satu siklus pengembangan untuk minat tunggal Kader; berisi rujukan Mentor, catatan pertemuan, refleksi dan rencana aksi, asesmen awal/akhir, serta status `aktif`/`selesai`/`diakhiri`. Siklus dapat berakhir lalu dimulai lagi untuk minat yang sama dengan asesmen awal baru.
- **Rencana Pengembangan:** Wadah tepat 3 penugasan per Kader pada pendampingan; tidak diulang saat siklus baru.
- **Penugasan Kader:** Tugas dari Fasilitator berisi judul, instruksi, hasil yang diharapkan, tenggat, status (`diberikan`/`dikumpulkan`/`revisi`/`diterima`), catatan Kader, tautan bukti, dan umpan balik.
- **Rujukan Mentor:** Pencatatan oleh Fasilitator untuk menjembatani Kader kepada Mentor pada satu siklus minat setelah ketiga penugasan diterima.
- **Catatan Pertemuan Mentor:** Catatan hasil pertemuan yang ditambahkan Mentor selama rujukan `diterima`; dapat lebih dari satu dan dapat dibaca Kader, Fasilitator, dan Admin.
- **Refleksi & Rencana Aksi:** Tulisan Kader setelah rujukan Mentor selesai, berisi refleksi dan 1–3 langkah tindak lanjut beserta tenggat; wajib terisi sebelum siklus ditutup.
- **Asesmen Awal / Akhir:** Penilaian diri Kader pada skala 1–5 untuk setiap kompetensi target minat di awal dan akhir siklus minat.
- **Siap Rujukan:** Status Kader setelah ketiga penugasan diterima; bertahan untuk siklus berikutnya.
- **Belum Terhubung:** Status permintaan pendampingan ketika tidak ada Fasilitator yang memenuhi syarat sehingga Admin harus bertindak.
- **Akun Dorman:** Akun aktif yang tidak pernah masuk selama 6 bulan berturut-turut; ditandai untuk keputusan Admin, tidak dinonaktifkan otomatis.
- **Dasbor:** Halaman ringkasan status dan metrik sesuai peran pengguna.

### Riwayat Perubahan
| Tanggal | Versi | Perubahan | Penulis |
|---------|-------|-----------|---------|
| 17 Des 2026 | 0.1 | Draf awal berdasarkan ringkasan inisiatif dan BRD | Pemilik Produk |
| 17 Des 2026 | 0.2 | Judul proyek ditetapkan; empat aktor (Kader, Fasilitator, Mentor, Admin Perkaderan); rujukan ke Mentor menjadi kebutuhan P0; dokumen diterjemahkan ke Bahasa Indonesia | Pemilik Produk |
| 18 Des 2026 | 0.3 | Katalog 4 rumpun dan 20 minat; kader memilih 1–3 minat; pendaftaran mandiri kader; aturan Fasilitator 2 minat; kontak Mentor tidak tampil untuk kader; notifikasi dalam aplikasi menjadi P0; siklus tanpa batas tetap; akun dorman 6 bulan diputuskan Admin; target 150 kader; dana proposal, server disesuaikan, domain Cloudflare, pemeliharaan pemohon | Pemilik Produk |
| 18 Des 2026 | 0.4 | Lampiran A: katalog rekomendasi 20 minat, 4 rumpun, deskripsi, dan 4 kompetensi per minat; kader mengisi biodata terlebih dahulu dan langsung aktif setelah registrasi; kontak Mentor dapat dilihat Admin/Fasilitator/Mentor pemilik data dan tidak pernah untuk Kader; pertanyaan terbuka diselesaikan | Pemilik Produk |
| 18 Des 2026 | 0.5 | Penyelarasan untuk FSD: Admin dapat membatalkan permintaan nonaktif dengan alasan; tinjauan akhir siklus mensyaratkan rencana `aktif` dan menutup rencana otomatis; notifikasi pembatalan permintaan ditambahkan; Admin mengatur semester aktif untuk periode bawaan dasbor | Pemilik Produk |
| 18 Des 2026 | 0.6 | Menambahkan PR-012 halaman informasi publik (Skenario 0, tujuan, layar, interaksi) dengan tombol Masuk dan Daftar sebagai Kader; menyelaraskan referensi dokumen | Pemilik Produk |
| 18 Des 2026 | 0.7 | Mengganti bagian peran pengguna dan FAQ pada PR-012 dengan berita terbaru dari situs resmi IMM Uinsa Surabaya melalui endpoint publik; memperbarui Skenario 0, layar, interaksi, dan kriteria penerimaan | Pemilik Produk |
| 18 Des 2026 | 0.8 | Menambahkan kembali FAQ singkat berbentuk accordion, tab rumpun dengan indikator geser, dan dialog detail kompetensi minat pada PR-012; memperbarui kriteria penerimaan | Pemilik Produk |
| 20 Des 2026 | 0.9 | Mengubah autentikasi menjadi login dengan username; pendaftaran Kader cukup username dan password, biodata lain diisi setelah masuk; memperbarui PR-001, PR-007, NFR, dan layar autentikasi | Pemilik Produk |
| 20 Des 2026 | 0.10 | Opsi B: satu Kader satu Fasilitator (tanpa cakupan minat), gerbang onboarding, 3 penugasan per Kader menggantikan rencana 1–3 tujuan, rujukan Mentor setelah 3 penugasan diterima, catatan pertemuan Mentor berulang yang dapat dibaca Kader, refleksi dan rencana aksi, syarat penutupan siklus minat, pembaruan tujuan–PR-009/010/012, indikator, layar, analitik, risiko, dan glosarium | Pemilik Produk |
| 23 Des 2026 | 0.11 | Cakupan rumpun Fasilitator (satu atau beberapa rumpun, diatur Admin, setiap rumpun memiliki sedikitnya satu Fasilitator aktif); pencocokan Mentor per rumpun dengan prioritas minat keahlian persis dan kewajiban setiap rumpun memiliki sedikitnya satu Mentor aktif; pembaruan ringkasan, tujuan, peran, skenario, PR-001, PR-002, PR-005, PR-007, PR-008, ketergantungan, risiko, glosarium | Pemilik Produk |
| 25 Des 2026 | 0.12 | Menambahkan PR-013 Tes Minat & Rekomendasi Minat (tes minat/kecenderungan wajib, bank soal awal 20 soal melalui seeder, rekomendasi 3 minat sebagai saran, boleh diulang sebelum onboarding, hasil untuk Kader/Fasilitator/Admin, pengelolaan bank soal Admin sebagai rencana berikutnya); mengubah pemilihan minat menjadi tepat 1 minat; memperbarui ringkasan, tujuan, persona, skenario, PR-001/002/003/006/007/008/012, NFR, UX, analitik, peluncuran, ketergantungan, risiko, dan glosarium | Pemilik Produk |
