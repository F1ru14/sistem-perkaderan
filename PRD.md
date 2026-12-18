# Dokumen Kebutuhan Produk (PRD)

> **Proyek:** Platform Digital Perkaderan IMM Uinsa Surabaya  
> **Dokumen:** Dokumen Kebutuhan Produk (PRD)  
> **Versi:** 0.7 (Draf)  
> **Status:** Draf  
> **Pemilik:** Bidang Perkaderan, IMM Uinsa Surabaya (Pemilik Produk)  
> **Terakhir Diperbarui:** 18 Desember 2026  
> **Terkait:** [BRD](./BRD.md) v0.6, [FSD](./FSD.md) v0.11, [TSD](./TSD.md) v0.5, [DESIGN](./DESIGN.md) v0.23

---

## 1. Ringkasan

**Produk / Fitur:** Platform Digital Perkaderan IMM Uinsa Surabaya — aplikasi web untuk pengembangan kader berbasis minat dan pendampingan berkelanjutan.

**Rumusan Masalah:**  
Kader di IMM Uinsa Surabaya saat ini mengembangkan diri secara informal. Mereka belum dikelompokkan berdasarkan minat, belum memiliki hubungan pendampingan yang dapat diandalkan, dan belum memiliki jalur yang jelas menuju Mentor (pakar/ahli) yang relevan. Pengurus tidak dapat melihat siapa yang sedang didampingi, di minat apa, seberapa sering, dan dengan hasil apa.

**Usulan Solusi:**  
Aplikasi web yang mengutamakan ponsel dengan empat aktor: Kader, Fasilitator, Mentor, dan Admin Perkaderan. Kader mengisi biodata pada formulir pendaftaran mandiri, lalu akunnya langsung aktif dan ia memilih 1–3 minat dari 20 pilihan yang tersebar dalam empat rumpun: Entrepreneur, Politisi, Akademisi, dan Pengabdi Persyarikatan. Sistem memetakan setiap minat ke rumpunnya dan menghubungkan kader dengan Fasilitator yang membina minat tersebut; satu Fasilitator membina maksimal 2 minat dan mendampingi maksimal 2 minat untuk kader yang sama, sehingga minat ketiga ditangani Fasilitator lain. Setiap pendampingan memiliki siklus tanpa batas tanggal tetap, rencana pengembangan singkat, catatan sesi, dan rujukan kepada Mentor. Mentor menerima atau menolak rujukan, melihat konteks kader, menulis catatan, dan mencatat hasil. Kontak Mentor tidak ditampilkan kepada Kader di aplikasi; Fasilitator memberikannya. Admin membuat akun non-Kader, mengelola katalog 20 minat beserta kompetensinya, dan memantau dasbor dengan notifikasi dalam aplikasi.

**Indikator Keberhasilan:**
- Minimal 80% kader aktif memiliki rencana pengembangan yang disetujui dalam 14 hari setelah pendampingan aktif (BO-001).
- Minimal 90% permintaan koneksi per minat mendapatkan Fasilitator yang menerima dalam 7 hari kalender (BO-002).
- Minimal 70% pendampingan aktif memiliki sedikitnya dua catatan sesi per bulan (BO-003).
- Minimal 75% kader dengan asesmen awal dan akhir mengalami peningkatan minimal 1 poin pada skala 5 poin di sedikitnya satu kompetensi target minat (BO-004).
- 100% pendampingan aktif dan rujukan Mentor tercatat di platform, dengan 6 tinjauan dasbor bulanan diselesaikan per semester (BO-005).
- Minimal 80% rujukan Mentor mendapat respons dalam 3 hari kerja dan minimal 70% rujukan selesai dengan catatan hasil (BO-006).

**Target Rilis:** Peluncuran percontohan pada Minggu ke-10 setelah proyek dimulai (semester percontohan 26 minggu, target sekitar 150 kader); keputusan peluncuran penuh setelah Minggu ke-36. Tanggal pasti disesuaikan dengan kalender semester Uinsa.  
**Tujuan Bisnis yang Didukung:** BO-001, BO-002, BO-003, BO-004, BO-005, BO-006.

---

## 2. Tujuan & Bukan Tujuan

### Tujuan
- Pengunjung dapat memahami program melalui halaman informasi publik sebelum masuk atau mendaftar sebagai Kader.
- Kader dapat mendaftar sendiri, memilih 1–3 minat dari 20 pilihan, dan melihat rumpun setiap minat secara otomatis.
- Setiap minat yang dipilih terhubung ke Fasilitator yang sesuai tanpa harus mengejar orang secara manual; satu Fasilitator menangani maksimal 2 minat per kader.
- Setiap pendampingan menjadi proses yang terlihat dan berkelanjutan: rencana → sesi → refleksi → tinjauan, tanpa tenggat siklus yang kaku.
- Fasilitator dapat menjembatani kader ke Mentor melalui rujukan yang tercatat; Mentor dapat merespons dan mencatat hasilnya tanpa kontak Mentor terpampang kepada kader di aplikasi.
- Pengurus dan Admin memperoleh visibilitas terkini atas cakupan 4 rumpun dan 20 minat, beban Fasilitator, ketersediaan Mentor, akun dorman, serta hasil.
- Interaksi cukup sederhana untuk relawan dan dapat digunakan dari ponsel di sela perkuliahan.

### Bukan Tujuan (Di Luar Ruang Lingkup)
- Mengganti kurikulum formal kaderisasi IMM atau menjadi sistem penilaian akademik kampus.
- Percakapan internal, panggilan video, atau berbagi berkas; catatan boleh memuat tautan ke alat eksternal.
- Pembayaran atau pengelolaan keuangan.
- Aplikasi seluler khusus iOS/Android.
- SSO kampus atau integrasi SIAKAD.
- Penonaktifan akun otomatis; sistem hanya menandai dan memberi notifikasi kepada Admin.
- Notifikasi surel atau WhatsApp di versi awal (WhatsApp ditunda ke P2).
- Sinkronisasi kalender (ditunda ke P2).
- Profil publik, portofolio, lencana, atau direktori alumni.
- Rekomendasi berbasis AI.

---

## 3. Pengguna & Peran

| Peran | Deskripsi | Tujuan | Kendala | Konteks |
|---------|-----------|---------|---------|---------|
| Kader | Anggota aktif IMM Uinsa Surabaya yang mendaftar sendiri di platform | Mendaftar mandiri, memilih 1–3 minat, mendapat Fasilitator dan Mentor yang relevan, melihat kemajuan diri | Tidak punya titik awal yang jelas; bergantung pada kenalan pribadi; tidak tahu pakar mana yang perlu dihubungi | Mahasiswa yang mengutamakan ponsel; membuka aplikasi di sela perkuliahan dan kegiatan organisasi |
| Fasilitator | Anggota IMM berpengalaman atau alumni yang membina 1–2 minat | Membimbing kader binaan secara terarah, mencatat sesi dengan mudah, menjembatani kader ke Mentor yang tepat | Tidak punya daftar kader binaan yang terstruktur; tindak lanjut tersebar; rujukan terlupakan; beban tidak terlihat | Relawan dengan waktu terbatas; bertemu kader secara luring atau daring |
| Mentor | Pakar/ahli pada satu atau beberapa minat yang terdaftar sebagai pengguna platform | Menerima rujukan yang relevan dengan konteks jelas, memberi arahan, dan mencatat hasil tanpa beban administratif | Rujukan datang tanpa konteks; tidak ada catatan tindak lanjut; diminta hal di luar keahliannya | Relawan/pakar dengan waktu terbatas; mengakses platform dari ponsel atau komputer saat menerima rujukan |
| Admin Perkaderan | Operator Bidang Perkaderan yang mengelola program | Mengelola akun non-Kader, katalog 20 minat, cakupan Fasilitator dan Mentor, pengecualian pencocokan, akun dorman, dan laporan | Koordinasi manual lewat obrolan; tidak ada data cakupan atau kemajuan; pengecualian tidak terlihat | Komputer atau ponsel; meninjau platform setiap minggu dan sebelum pertemuan bulanan Pengurus |

---

## 4. Skenario & Alur Penggunaan Utama

### Skenario 0: Pengunjung membuka halaman informasi publik
- **Aktor:** Pengunjung publik (belum masuk)
- **Prakondisi:** Aplikasi tersedia.
- **Alur:**
  1. Pengunjung membuka `/`; sistem menampilkan halaman informasi publik tanpa meminta login.
  2. Halaman menampilkan identitas program (Platform Digital Perkaderan IMM Uinsa Surabaya), ringkasan tujuan dan manfaat, 4 rumpun dan 20 minat, alur pendampingan, berita terbaru dari situs resmi IMM Uinsa Surabaya, dan footer.
  3. Pengunjung menekan tombol "Masuk" untuk menuju `/masuk`, atau "Daftar sebagai Kader" untuk menuju `/daftar`.
  4. Jika pengunjung sudah memiliki sesi masuk lalu membuka `/`, sistem mengarahkannya ke dasbor sesuai peran (atau ganti kata sandi bila wajib).
- **Hasil yang Diharapkan:** Pengunjung memahami program dan dapat menuju halaman masuk atau pendaftaran melalui tombol yang jelas.
- **Kasus Khusus:** Pengguna sudah masuk diarahkan ke dasbor; akses langsung ke `/masuk` atau `/daftar` tetap berfungsi; halaman tidak memuat data pribadi, daftar akun, atau kontak Mentor; bila sumber berita gagal dimuat, halaman tetap tampil dan menampilkan tautan ke situs resmi IMM Uinsa Surabaya.

### Skenario 1: Kader mendaftar, memilih minat, dan terhubung dengan Fasilitator
- **Aktor:** Kader; Fasilitator dan Admin Perkaderan sebagai penangan pengecualian
- **Prakondisi:** Admin telah mengatur 4 rumpun dan 20 minat aktif sesuai katalog rekomendasi (Lampiran A), masing-masing dengan 3–5 kompetensi serta sedikitnya satu Mentor aktif, dan sedikitnya satu Fasilitator aktif yang membina minat tersebut.
- **Alur:**
  1. Kader membuka formulir pendaftaran mandiri dan mengisi biodata terlebih dahulu: nama lengkap, surel unik, kata sandi, NIM unik, nomor WhatsApp, dan angkatan. Setelah biodata valid, akun Kader langsung aktif tanpa persetujuan Admin.
  2. Kader memilih 1–3 minat aktif dari 20 pilihan; sistem menampilkan rumpun setiap minat (Entrepreneur, Politisi, Akademisi, atau Pengabdi Persyarikatan).
  3. Untuk setiap minat, kader menulis motivasi singkat dan sedikitnya satu tujuan pengembangan awal.
  4. Kader memilih Fasilitator yang memenuhi syarat atau membiarkan sistem merekomendasikan Fasilitator memenuhi syarat dengan beban aktif terendah. Satu Fasilitator tidak dapat dipilih untuk lebih dari 2 minat kader yang sama; jika kader memilih 3 minat, minat ketiga harus ditangani Fasilitator lain. Jika tidak ada Fasilitator yang memenuhi syarat, permintaan masuk ke antrean `belum_terhubung` milik Admin.
  5. Sistem membuat satu permintaan koneksi per minat dan menampilkan status, rumpun, serta langkah berikutnya.
  6. Fasilitator menerima atau menolak dengan alasan. Admin menugaskan Fasilitator untuk permintaan yang `belum_terhubung`, `ditolak`, atau `menunggu` terlalu lama.
  7. Saat diterima, sistem membuat pendampingan aktif untuk pasangan Kader–Fasilitator–Minat dan mengarahkan kader mengisi asesmen awal serta menyusun rencana pengembangan. Siklus pendampingan dimulai tanpa tanggal kedaluwarsa tetap.
- **Hasil yang Diharapkan:** Kader memiliki Fasilitator aktif untuk setiap minat yang dipilih (dengan maksimal 2 minat per Fasilitator) dan mengetahui langkah berikutnya.
- **Kasus Khusus:** Tidak ada Fasilitator memenuhi syarat; kapasitas penuh sebelum Fasilitator merespons; Fasilitator menolak; dua minat ditangani Fasilitator yang sama (tetap dua pendampingan terpisah); kader memilih 3 minat sehingga minat ketiga ditangani Fasilitator lain; permintaan ganda untuk minat yang sama saat siklus masih terbuka/aktif (ditolak); kader membatalkan permintaan sebelum diterima; setelah siklus selesai, kader dapat memulai siklus baru untuk minat yang sama.

### Skenario 2: Rencana pengembangan dan pendampingan berkelanjutan
- **Aktor:** Kader dan Fasilitator
- **Prakondisi:** Pendampingan berstatus `aktif`.
- **Alur:**
  1. Kader mengisi asesmen awal untuk kompetensi target minat (tenggat 7 hari).
  2. Kader dan Fasilitator menyusun rencana 1–3 tujuan, masing-masing dengan indikator keberhasilan dan tanggal target; Fasilitator menerbitkan rencana.
  3. Setelah setiap sesi, Fasilitator mencatat tanggal, moda (`luring` atau `daring`), topik, catatan pembahasan, tindak lanjut, dan tanggal sesi berikutnya (opsional).
  4. Kader membaca catatan dan menambahkan refleksi; Fasilitator memperbarui status tujuan menjadi tercapai atau tidak tercapai.
  5. Setelah rencana `aktif` dan asesmen awal terkirim, kapan pun kesiapan dinilai cukup, Fasilitator membuka tinjauan akhir siklus (tidak ada batas tanggal tetap); kader mengisi asesmen akhir (tenggat 14 hari), Fasilitator menambahkan komentar tinjauan lalu menutup tinjauan. Penutupan tinjauan menandai rencana dan pendampingan `selesai`. Siklus dapat berlangsung lintas semester. Setelah selesai, kader dapat memulai siklus baru untuk minat yang sama dengan asesmen awal baru.
- **Hasil yang Diharapkan:** Rencana terdokumentasi, riwayat sesi yang terlihat, dan skor kompetensi sebelum/sesudah yang dapat dibandingkan.
- **Kasus Khusus:** Rencana belum diterbitkan setelah 14 hari; tidak ada sesi lebih dari 30 hari; tanggal target tujuan lewat sementara tujuan masih terbuka; Fasilitator menyunting catatan sesi (suntingan ditandai); pendampingan diakhiri sebelum semua tujuan tercapai.

### Skenario 3: Fasilitator menjembatani kader kepada Mentor
- **Aktor:** Fasilitator; Mentor; Kader; Admin Perkaderan (pemantau)
- **Prakondisi:** Kader memiliki pendampingan aktif; terdapat Mentor aktif yang memiliki minat keahlian sesuai minat pendampingan; kader menyetujui datanya dibagikan kepada Mentor.
- **Alur:**
  1. Fasilitator membuat rujukan untuk pendampingan aktif: memilih Mentor aktif yang sesuai, menuliskan alasan/kebutuhan, menautkan tujuan pengembangan (opsional), dan mencentang persetujuan kader.
  2. Sistem mengirim rujukan berstatus `menunggu` ke Mentor. Mentor melihat konteks kader (nama, minat dan rumpun, motivasi, tujuan awal, tujuan terkait, alasan/kebutuhan, catatan Fasilitator) tanpa NIM dan nomor WhatsApp.
  3. Mentor menerima atau menolak dengan alasan. Jika diterima, status menjadi `diterima`; kontak Mentor tidak ditampilkan kepada kader di aplikasi. Admin dan Fasilitator dapat melihat kontak Mentor pada pilihan Mentor dan detail rujukan, lalu Fasilitator memberikan kontak tersebut kepada kader di luar platform.
  4. Kader dan Mentor berkomunikasi di luar platform. Mentor dapat menulis catatan pendampingan dan menandai rujukan `selesai` dengan catatan hasil; Fasilitator dapat membatalkan rujukan dengan alasan.
  5. Kader menambahkan refleksi hasil (opsional) dan melihat status serta catatan hasil tanpa kontak Mentor; Admin memantau status dan hasil rujukan di dasbor.
- **Hasil yang Diharapkan:** Kader memperoleh arahan dari Mentor yang relevan melalui Fasilitator, dan seluruh proses rujukan tercatat.
- **Kasus Khusus:** Mentor menolak atau tidak merespons lebih dari 3 hari kerja (Fasilitator dapat membatalkan dan merujuk ke Mentor lain; Admin melihat daftarnya); tidak ada Mentor aktif yang sesuai (Fasilitator tidak membuat rujukan, mencatat kebutuhan pada tindak lanjut, Admin melihat kekurangan Mentor); pendampingan ditutup (rujukan yang masih `menunggu` atau `diterima` otomatis dibatalkan dengan alasan sistem); kontak Mentor tidak pernah tampil di sisi Kader.

### Skenario 4: Admin menangani pengecualian dan memantau program
- **Aktor:** Admin Perkaderan
- **Prakondisi:** Admin sudah masuk.
- **Alur:**
  1. Dasbor menyoroti permintaan `belum_terhubung`, permintaan `menunggu` lebih dari 7 hari, pendampingan tanpa rencana setelah 14 hari, pendampingan tanpa sesi lebih dari 30 hari, rujukan Mentor `menunggu` lebih dari 3 hari kerja, akun dorman (tidak masuk 6 bulan), kekurangan Mentor per minat, dan Fasilitator yang mendekati kapasitas.
  2. Admin menugaskan atau mengalihkan Fasilitator yang memenuhi syarat dengan mencatat alasan.
  3. Admin meninjau beban Fasilitator terhadap kapasitas, memperbarui kapasitas atau cakupan (1–2 minat), serta mengelola data Mentor dan katalog 20 minat.
  4. Admin menindaklanjuti notifikasi akun dorman: menonaktifkan, membiarkan tetap aktif, atau mengaktifkan kembali; sistem tidak menonaktifkan otomatis dan seluruh data tetap tersimpan.
  5. Admin menyelesaikan tinjauan bulanan ringkasan indikator BO-001 sampai BO-006.
- **Hasil yang Diharapkan:** Tidak ada permintaan, pendampingan, rujukan, atau akun dorman yang terbengkalai tanpa keputusan, dan Pengurus menerima ringkasan bulanan berbasis bukti.
- **Kasus Khusus:** Tidak ada Fasilitator memenuhi syarat; Fasilitator penuh; Mentor yang masih memiliki rujukan `menunggu` atau `diterima` tidak dapat dinonaktifkan; Mentor terakhir untuk minat aktif tidak dapat dinonaktifkan sebelum ada pengganti atau minat dinonaktifkan; Fasilitator dengan pendampingan aktif tidak dapat dinonaktifkan sampai dialihkan atau selesai.

---

## 5. Kebutuhan Fungsional

### Wajib Dimiliki (P0) — Versi Awal (MVP) / Penghambat Peluncuran

#### PR-001: Pendaftaran Mandiri Kader & Pemilihan Minat
- **Deskripsi:** Kader mengisi biodata pada formulir pendaftaran mandiri; akun langsung aktif setelah biodata valid. Kader memilih 1–3 minat aktif dari 20 pilihan, lalu mengirim motivasi dan sedikitnya satu tujuan awal per minat. Sistem memetakan setiap minat ke rumpunnya dan mengarahkannya ke Fasilitator yang memenuhi syarat atau ke antrean Admin.
- **Memenuhi:** BR-002 (menggunakan katalog dari BR-001)
- **Cerita Pengguna:** Sebagai calon kader, saya ingin mendaftar sendiri dan memilih 1–3 minat yang ingin saya kembangkan, agar saya terhubung dengan Fasilitator yang relevan dan memiliki konteks yang berguna.
- **Kriteria Penerimaan:**
  - [ ] Kader wajib mengisi biodata terlebih dahulu pada formulir pendaftaran mandiri: nama lengkap, surel unik, kata sandi, NIM unik, nomor WhatsApp, dan angkatan; setelah biodata valid, akun Kader langsung aktif tanpa persetujuan Admin; surel atau NIM yang sudah terdaftar ditolak.
  - [ ] Kader wajib memilih sedikitnya 1 dan paling banyak 3 minat aktif dari 20 pilihan yang tersedia; minat ganda ditolak.
  - [ ] Setiap minat yang dipilih menampilkan rumpunnya; sistem memetakan minat secara otomatis ke Entrepreneur, Politisi, Akademisi, atau Pengabdi Persyarikatan.
  - [ ] Setiap minat yang dipilih wajib memiliki motivasi (maks. 300 karakter) dan sedikitnya satu tujuan awal (masing-masing maks. 200 karakter).
  - [ ] Jika kader memilih Fasilitator, hanya Fasilitator memenuhi syarat (aktif, membina minat tersebut, kapasitas tersedia, dan belum mendampingi kader yang sama pada 2 minat lain) yang dapat dipilih.
  - [ ] Jika kader tidak menyatakan preferensi, sistem mengirim permintaan kepada Fasilitator memenuhi syarat dengan jumlah pendampingan aktif paling sedikit tanpa melampaui batas 2 minat untuk kader yang sama; jika jumlahnya sama, dipilih secara deterministik (misalnya berdasarkan ID).
  - [ ] Jika kader memilih 3 minat dan tidak ada Fasilitator yang memenuhi syarat untuk minat ketiga, permintaan minat ketiga dibuat dengan status `belum_terhubung` dan muncul di antrean Admin.
  - [ ] Jika tidak ada Fasilitator memenuhi syarat, permintaan dibuat dengan status `belum_terhubung` dan muncul di antrean Admin.
  - [ ] Kader tidak dapat memiliki dua permintaan terbuka atau pendampingan aktif untuk minat yang sama; setelah siklus berstatus `selesai` atau `diakhiri`, kader dapat mengajukan permintaan baru untuk minat tersebut.
  - [ ] Permintaan `menunggu`, `belum_terhubung`, atau `ditolak` dapat dibatalkan oleh kader; pendampingan aktif hanya dapat diubah melalui Admin.
  - [ ] Setelah mengirim, kader melihat status setiap permintaan, rumpun minat, dan langkah berikutnya.

#### PR-002: Pencocokan & Koneksi Fasilitator
- **Deskripsi:** Fasilitator menanggapi permintaan kader; Admin menangani pengecualian, menugaskan Fasilitator secara manual, dan dapat mengalihkan pendampingan aktif.
- **Memenuhi:** BR-003
- **Cerita Pengguna:** Sebagai Fasilitator, saya ingin menerima atau menolak permintaan kader berdasarkan minat yang saya bina dan kapasitas saya, agar saya hanya mendampingi kader yang benar-benar dapat saya bantu.
- **Kriteria Penerimaan:**
  - [ ] Status permintaan koneksi dan pendampingan adalah `menunggu`, `belum_terhubung`, `ditolak`, `aktif`, `dibatalkan`, `selesai`, dan `diakhiri`.
  - [ ] Fasilitator melihat konteks permintaan (profil kader, minat dan rumpun, motivasi, tujuan awal, beban aktif saat ini) dan dapat menerima atau menolak.
  - [ ] Penolakan wajib menyertakan alasan; kader melihat alasannya dan dapat memilih Fasilitator lain yang memenuhi syarat, atau Admin menugaskan satu.
  - [ ] Kapasitas (jumlah maksimum pendampingan aktif) diberlakukan saat penerimaan dan penugasan Admin; Fasilitator yang penuh tidak dapat menerima atau ditugaskan.
  - [ ] Batas cakupan Fasilitator 1–2 minat dan batas maksimal 2 minat untuk kader yang sama diberlakukan saat penerimaan dan penugasan Admin.
  - [ ] Jika kapasitas penuh sebelum permintaan `menunggu` diterima, permintaan menjadi `belum_terhubung` dan masuk antrean Admin.
  - [ ] Penerimaan mengubah status menjadi `aktif`, membuat tepat satu pendampingan aktif untuk kader dan minat tersebut, dan menampilkannya di dasbor Kader dan Fasilitator.
  - [ ] Admin dapat menugaskan permintaan `menunggu`, `belum_terhubung`, atau `ditolak` kepada Fasilitator yang memenuhi syarat; Admin juga dapat mengalihkan pendampingan aktif ke Fasilitator lain yang memenuhi syarat dengan alasan wajib.
  - [ ] Admin dapat membatalkan permintaan `menunggu`, `belum_terhubung`, atau `ditolak` dengan alasan wajib (maks. 500 karakter); pembatalan tercatat di riwayat.
  - [ ] Pengalihan memindahkan akses ke Fasilitator baru, mencabut akses Fasilitator sebelumnya, mempertahankan seluruh riwayat rencana, sesi, dan rujukan, serta mencatat perubahan (aktor, waktu, alasan).
  - [ ] Detail pendampingan menampilkan Fasilitator saat ini dan riwayat penugasan.

#### PR-003: Rencana Pengembangan
- **Deskripsi:** Setiap pendampingan aktif memiliki satu rencana pengembangan berisi 1–3 tujuan dengan indikator keberhasilan dan tanggal target.
- **Memenuhi:** BR-004
- **Cerita Pengguna:** Sebagai kader dan Fasilitator, kami ingin memiliki rencana singkat yang disepakati, agar sesi pendampingan memiliki arah yang jelas dan kami dapat mengetahui apakah kemajuan terjadi.
- **Kriteria Penerimaan:**
  - [ ] Rencana `draf` kosong dibuat otomatis saat pendampingan menjadi aktif.
  - [ ] Selama berstatus `draf`, kader dan Fasilitator dapat menambah, menyunting, atau menghapus tujuan.
  - [ ] Tujuan wajib memiliki judul, indikator keberhasilan, dan tanggal target; satu rencana memuat 1–3 tujuan.
  - [ ] Hanya Fasilitator yang dapat menerbitkan rencana; penerbitan memerlukan 1–3 tujuan yang valid dan mengubah status menjadi `aktif`.
  - [ ] Tujuan yang sudah diterbitkan tidak dapat dihapus; judul dan indikator keberhasilan terkunci.
  - [ ] Fasilitator dapat mengubah tanggal target tujuan dengan alasan wajib, dan memindahkan status setiap tujuan dari `terbuka` menjadi `tercapai` atau `tidak_tercapai`; setiap perubahan mencatat aktor dan waktu.
  - [ ] Kader dan Fasilitator sama-sama melihat status rencana, tujuan, tanggal target, dan kemajuannya.
  - [ ] Rencana yang masih `draf` 14 hari setelah pendampingan aktif ditandai di dasbor Admin dan Fasilitator.
  - [ ] Rencana `aktif` otomatis berubah menjadi `selesai` saat Fasilitator menutup tinjauan akhir siklus; rencana menjadi hanya-baca.

#### PR-004: Sesi Pendampingan & Refleksi
- **Deskripsi:** Fasilitator mencatat sesi yang telah selesai; kader membaca catatan dan menambahkan refleksi. Kebaruan sesi menjadi bagian pemantauan keberlanjutan.
- **Memenuhi:** BR-005
- **Cerita Pengguna:** Sebagai Fasilitator, saya ingin mencatat sesi dalam waktu kurang dari dua menit dari ponsel, agar keberlanjutan pendampingan terdokumentasi tanpa pekerjaan administratif tambahan.
- **Kriteria Penerimaan:**
  - [ ] Hanya Fasilitator yang ditugaskan yang dapat membuat catatan sesi untuk pendampingan berstatus `aktif`.
  - [ ] Isian wajib: tanggal sesi (tidak di masa depan), moda (`luring` atau `daring`), topik, dan catatan pembahasan.
  - [ ] Isian opsional: tindak lanjut dan tanggal sesi berikutnya (harus di masa depan jika diisi).
  - [ ] Kader dapat melihat semua catatan sesi pendampingannya dan menambahkan satu refleksi per sesi (maks. 500 karakter); kader dapat menyunting refleksinya sendiri.
  - [ ] Fasilitator dapat menyunting catatan sesi; suntingan ditandai "disunting" beserta waktu; catatan tidak dapat dihapus.
  - [ ] Catatan sesi hanya terlihat oleh kader, Fasilitator saat ini, dan Admin.
  - [ ] "Tanggal sesi terakhir" adalah tanggal sesi terbaru; pendampingan aktif tanpa sesi lebih dari 30 hari, atau sama sekali belum ada sesi 30 hari setelah aktif, ditandai di dasbor.
  - [ ] Jumlah sesi per bulan dapat dihitung untuk pelaporan BO-003.

#### PR-005: Rujukan ke Mentor
- **Deskripsi:** Fasilitator menjembatani kader pada pendampingan aktif kepada Mentor aktif yang sesuai melalui rujukan. Mentor menerima atau menolak rujukan, melihat konteks kader, menulis catatan pendampingan, dan mencatat hasil. Kontak Mentor tidak ditampilkan kepada Kader di aplikasi; Fasilitator memberikannya.
- **Memenuhi:** BR-006
- **Cerita Pengguna:** Sebagai Fasilitator, saya ingin menjembatani kader dengan Mentor yang relevan melalui rujukan yang tercatat, sehingga kader mendapat arahan pakar tanpa kontak Mentor terpampang kepada kader di aplikasi. Sebagai Mentor, saya ingin melihat kebutuhan kader lalu menerima atau menolak rujukan dengan mudah.
- **Kriteria Penerimaan:**
  - [ ] Hanya Fasilitator yang ditugaskan yang dapat membuat rujukan untuk pendampingan berstatus `aktif`.
  - [ ] Fasilitator memilih Mentor aktif yang memiliki minat keahlian sesuai minat pendampingan; jika tidak ada Mentor aktif yang sesuai, Fasilitator tidak dapat membuat rujukan dan mencatat kebutuhan pada tindak lanjut sesi.
  - [ ] Isian wajib: Mentor, alasan/kebutuhan (maks. 500 karakter), dan centang persetujuan kader bahwa nama, minat dan rumpun, motivasi, serta tujuan pengembangannya boleh dibagikan kepada Mentor. Isian opsional: tujuan terkait dan catatan untuk Mentor (maks. 500 karakter).
  - [ ] Status rujukan adalah `menunggu`, `diterima`, `ditolak`, `dibatalkan`, dan `selesai`.
  - [ ] Mentor melihat rujukan `menunggu` beserta konteks kader (nama, minat dan rumpun, motivasi, tujuan awal, tujuan terkait, alasan/kebutuhan, catatan Fasilitator) tanpa NIM dan nomor WhatsApp.
  - [ ] Detail rujukan (tanpa kontak Mentor untuk Kader) hanya dapat diakses oleh Mentor yang dirujuk, kader terkait, Admin, dan Fasilitator yang ditugaskan saat ini; setelah pengalihan, Fasilitator baru dapat melihat riwayat rujukan sedangkan Fasilitator sebelumnya kehilangan akses.
  - [ ] Kontak Mentor (surel dan/atau nomor WhatsApp) ditampilkan kepada Admin dan Fasilitator (pada pilihan Mentor dan detail rujukan), serta kepada Mentor pada profilnya sendiri; kontak Mentor tidak pernah ditampilkan kepada Kader, termasuk di halaman rujukan, dasbor, notifikasi, atau ekspor untuk peran lain.
  - [ ] Mentor dapat menerima atau menolak rujukan `menunggu`; penolakan wajib menyertakan alasan (maks. 500 karakter).
  - [ ] Saat Mentor menerima, status menjadi `diterima`; sistem tidak menampilkan kontak Mentor kepada Kader. Fasilitator mendapatkan pemberitahuan untuk memberikan kontak Mentor kepada kader di luar platform.
  - [ ] Setelah `diterima`, Mentor dapat menulis catatan pendampingan (maks. 1000 karakter) dan menandai rujukan `selesai` dengan catatan hasil yang wajib diisi (maks. 1000 karakter).
  - [ ] Fasilitator dapat membatalkan rujukan `menunggu` atau `diterima` dengan alasan wajib (maks. 500 karakter); kader tidak dapat mengubah status rujukan.
  - [ ] Kader terkait dapat melihat status, nama Mentor, dan catatan hasil, serta menambahkan satu refleksi hasil (maks. 500 karakter); kontak Mentor tidak ditampilkan.
  - [ ] Kontak Mentor tidak ditampilkan kepada Kader pada status rujukan apa pun, termasuk `diterima` atau `selesai`.
  - [ ] Setiap perubahan status dan penambahan catatan mencatat aktor dan waktu; riwayat terlihat oleh Fasilitator saat ini, Mentor terkait, kader terkait, dan Admin.
  - [ ] Rujukan `menunggu` lebih dari 3 hari kerja ditandai di dasbor Admin dan Fasilitator dan memicu notifikasi dalam aplikasi (PR-009).
  - [ ] Menutup pendampingan (`selesai` atau `diakhiri`) otomatis membatalkan rujukan yang masih `menunggu` atau `diterima` dengan alasan sistem "pendampingan ditutup"; riwayat tetap tersimpan.
  - [ ] Data kontak Mentor tidak pernah muncul di dasbor, notifikasi, atau tampilan Kader mana pun.

#### PR-006: Asesmen Diri Kompetensi & Siklus Pendampingan
- **Deskripsi:** Setiap minat menetapkan 3–5 kompetensi target. Kader menilai keyakinan dirinya pada awal dan akhir siklus pendampingan; sistem membandingkan kedua asesmen. Satu siklus pendampingan tidak dibatasi tanggal tetap.
- **Memenuhi:** BR-007
- **Cerita Pengguna:** Sebagai kader, saya ingin menilai keyakinan diri sebelum dan sesudah pendampingan agar dapat melihat pertumbuhan saya; sebagai Pengurus, saya ingin data yang dapat dibandingkan untuk mengevaluasi program tanpa memaksa siklus selesai pada tanggal tertentu.
- **Kriteria Penerimaan:**
  - [ ] Setiap minat aktif memiliki 3–5 kompetensi yang ditetapkan Admin sebelum minat dapat dipilih.
  - [ ] Satu siklus pendampingan dimulai saat pendampingan berstatus `aktif` dan berakhir saat ditutup melalui tinjauan akhir siklus (`selesai`) atau diakhiri Admin (`diakhiri`); siklus tidak memiliki tanggal kedaluwarsa tetap dan dapat berlangsung lintas semester.
  - [ ] Setelah siklus berstatus `selesai` atau `diakhiri`, kader dapat memulai siklus baru untuk minat yang sama dengan asesmen awal baru.
  - [ ] Asesmen awal tersedia saat pendampingan aktif dan jatuh tempo dalam 7 hari; asesmen akhir tersedia saat Fasilitator membuka tinjauan akhir siklus dan jatuh tempo dalam 14 hari.
  - [ ] Kader menilai setiap kompetensi dengan skala bilangan bulat 1–5 (1 = pemula, 3 = mampu dengan arahan, 5 = percaya diri dan mampu membimbing orang lain) dan boleh menambahkan satu komentar per asesmen (maks. 500 karakter).
  - [ ] Hanya kader yang dapat mengirim asesmennya; Fasilitator dan Admin dapat melihat tetapi tidak dapat menyunting.
  - [ ] Asesmen yang sudah dikirim dapat disunting kader selama 7 hari, lalu terkunci.
  - [ ] Tinjauan akhir siklus hanya dapat dibuka Fasilitator setelah asesmen awal dikirim dan rencana pengembangan berstatus `aktif`; Fasilitator menambahkan satu komentar tinjauan (maks. 500 karakter) dan menutup tinjauan.
  - [ ] Menutup tinjauan akhir siklus menandai rencana dan pendampingan `selesai`; rencana, catatan sesi, rujukan, dan asesmen menjadi hanya-baca.
  - [ ] Admin dapat mengakhiri pendampingan aktif lebih awal dengan alasan wajib; status menjadi `diakhiri` dan semua catatan menjadi hanya-baca.
  - [ ] Pertumbuhan per kompetensi dihitung sebagai skor akhir dikurangi skor awal; selisih +1 atau lebih dihitung sebagai peningkatan.
  - [ ] Perbandingan awal/akhir terlihat oleh kader, Fasilitator saat ini, dan Admin; tidak pernah ditampilkan publik atau dijadikan nilai formal.
  - [ ] Asesmen awal atau akhir yang tidak dikirim sampai tenggat ditandai terlambat di dasbor.

#### PR-007: Data Induk, Katalog, & Manajemen Pengguna oleh Admin
- **Deskripsi:** Admin mengelola katalog 4 rumpun dan 20 minat beserta kompetensi, akun non-Kader, peran, cakupan dan kapasitas Fasilitator, profil Mentor, serta keputusan atas akun dorman.
- **Memenuhi:** BR-001, BR-003, BR-008
- **Cerita Pengguna:** Sebagai Admin, saya ingin mengelola katalog minat, akun, penugasan Fasilitator, dan data Mentor di satu tempat, agar pencocokan dan rujukan berjalan di atas data yang akurat.
- **Kriteria Penerimaan:**
  - [ ] Sistem menyediakan empat rumpun tetap: Entrepreneur, Politisi, Akademisi, dan Pengabdi Persyarikatan; setiap minat wajib dipetakan ke tepat satu rumpun.
  - [ ] Admin mengelola 20 minat dengan nama, deskripsi, rumpun, 3–5 kompetensi, dan status aktif/nonaktif; minat tidak dapat diaktifkan jika kompetensinya kurang dari 3 atau lebih dari 5, atau belum memiliki sedikitnya satu Mentor aktif yang mencakup minat tersebut.
  - [ ] Katalog rekomendasi 20 minat beserta rumpun, deskripsi, dan kompetensinya tercantum pada Lampiran A; Admin dapat menyunting katalog tersebut selama aturan aktivasi dan pencatatan audit terpenuhi.
  - [ ] Minat nonaktif disembunyikan dari pilihan baru; pendampingan yang sudah ada tidak terpengaruh.
  - [ ] Minat yang sudah dirujuk oleh permintaan atau pendampingan tidak dapat dihapus, hanya dinonaktifkan.
  - [ ] Admin membuat akun untuk peran Fasilitator, Mentor, dan Admin (nama, surel unik, peran, kata sandi sementara); pengguna wajib mengganti kata sandi sementara saat pertama kali masuk. Kader mendaftar sendiri melalui PR-001.
  - [ ] Kader wajib mengisi biodata terlebih dahulu pada formulir pendaftaran mandiri (lihat PR-001); setelah biodata valid, akun Kader langsung aktif tanpa persetujuan Admin dan muncul di daftar pengguna Admin.
  - [ ] Admin dapat melihat akun Kader yang mendaftar mandiri, mengubah peran, mengatur ulang kata sandi, serta menonaktifkan atau mengaktifkan kembali akun semua peran.
  - [ ] Akun nonaktif tidak dapat masuk dan dikecualikan dari pencocokan serta rujukan; riwayat tetap dapat dibaca Admin.
  - [ ] Akun Admin aktif terakhir tidak dapat dinonaktifkan atau diturunkan perannya.
  - [ ] Admin mengatur cakupan 1–2 minat untuk setiap Fasilitator dan kapasitas pendampingan aktif; kapasitas tidak boleh diatur di bawah jumlah pendampingan aktif saat ini.
  - [ ] Admin mengatur konfigurasi semester aktif (nama, tanggal mulai, tanggal selesai) yang menjadi periode bawaan dasbor; hanya satu semester dapat berstatus aktif pada satu waktu.
  - [ ] Admin mengelola profil Mentor: minat keahlian (sedikitnya satu minat aktif), jabatan/organisasi (opsional), biografi singkat (opsional, maks. 300 karakter), serta surel dan/atau nomor WhatsApp Mentor (wajib, sedikitnya satu).
  - [ ] Fasilitator dengan pendampingan aktif tidak dapat dinonaktifkan sebelum pendampingan dialihkan atau selesai.
  - [ ] Mentor dengan rujukan `menunggu` atau `diterima` tidak dapat dinonaktifkan sebelum rujukan selesai, ditolak, atau dibatalkan.
  - [ ] Mentor yang merupakan satu-satunya Mentor aktif untuk suatu minat aktif tidak dapat dinonaktifkan sebelum ada Mentor aktif pengganti atau minat tersebut dinonaktifkan.
  - [ ] Kader dengan pendampingan aktif atau permintaan terbuka tidak dapat dinonaktifkan sebelum pendampingan diakhiri atau permintaan dibatalkan.
  - [ ] Sistem menandai akun aktif yang tidak pernah masuk selama 6 bulan berturut-turut sebagai akun dorman dan mengirim notifikasi dalam aplikasi kepada Admin; sistem tidak menonaktifkan akun secara otomatis.
  - [ ] Admin memutuskan untuk menonaktifkan, membiarkan tetap aktif, atau mengaktifkan kembali akun dorman; tidak ada penghapusan data otomatis, dan seluruh data tetap tersimpan di basis data.
  - [ ] Setiap perubahan Admin atas peran, status akun, katalog, kompetensi, cakupan, kapasitas, profil Mentor, dan penugasan dicatat dalam catatan audit beserta aktor dan waktu.

#### PR-008: Dasbor Pemantauan
- **Deskripsi:** Dasbor sesuai peran menampilkan status kader, permintaan, pendampingan, rujukan Mentor, asesmen, dan akun dorman, beserta tampilan tinjauan bulanan untuk Admin.
- **Memenuhi:** BR-008
- **Cerita Pengguna:** Sebagai Admin, saya ingin melihat hambatan dan kemajuan secara sekilas, agar saya dapat bertindak sebelum kader berhenti di tengah proses dan melapor ke Pengurus dengan data yang kredibel.
- **Kriteria Penerimaan:**
  - [ ] Beranda Kader menampilkan status setiap pendampingan per minat beserta rumpunnya, langkah yang perlu dilakukan berikutnya (mis. mengisi asesmen awal, menambah refleksi, mengirim asesmen akhir), kemajuan rencana, dan status rujukan Mentor (tanpa kontak Mentor).
  - [ ] Beranda Fasilitator menampilkan permintaan yang menunggu respons dan kader aktif yang dikelompokkan berdasarkan rumpun dan minat, beban terhadap kapasitas, serta menyoroti rencana yang belum diterbitkan, asesmen awal atau akhir yang terlambat, pendampingan tanpa sesi lebih dari 30 hari, rujukan Mentor `menunggu` lebih dari 3 hari kerja, dan rujukan `diterima` yang sedang berjalan.
  - [ ] Beranda Mentor menampilkan rujukan `menunggu` yang perlu direspons, rujukan `diterima` yang sedang berjalan, serta riwayat rujukan `selesai`, `ditolak`, atau `dibatalkan` miliknya; setiap rujukan menaut ke detail konteks kader dan formulir catatan/hasil.
  - [ ] Dasbor Admin memakai periode bawaan semester berjalan dan dapat disaring berdasarkan periode, rumpun, minat, Fasilitator, dan Mentor.
  - [ ] Dasbor Admin menampilkan: kader aktif; permintaan berdasarkan status dan umur; permintaan `belum_terhubung`; permintaan `menunggu` lebih dari 7 hari; pendampingan aktif per rumpun/minat dan Fasilitator dibandingkan kapasitas; pendampingan aktif tanpa rencana diterbitkan setelah 14 hari; pendampingan aktif tanpa sesi lebih dari 30 hari; kelengkapan asesmen awal dan akhir; rujukan Mentor per status; rujukan `menunggu` lebih dari 3 hari kerja; jumlah Mentor aktif per minat; serta akun dorman yang menunggu keputusan Admin.
  - [ ] Dasbor Admin menampilkan indikator hasil di balik BO-001 sampai BO-006: persentase permintaan yang diterima dalam 7 hari, persentase pendampingan aktif dengan sedikitnya 2 catatan sesi per bulan, persentase kader terasesmen yang meningkat minimal 1 poin pada sedikitnya satu kompetensi, persentase rujukan yang direspons dalam 3 hari kerja, dan persentase rujukan yang selesai dengan catatan hasil.
  - [ ] Setiap metrik dan tanda menaut ke daftar rekaman terkait yang sudah tersaring agar Admin dapat segera bertindak.
  - [ ] Tampilan ringkasan bulanan hanya-baca menyajikan indikator BO-001 sampai BO-006 untuk periode terpilih.
  - [ ] Angka dasbor selalu sesuai dengan rekaman sumber pada saat kueri.
  - [ ] Akses dibatasi sesuai peran: Kader hanya melihat catatannya sendiri, Fasilitator hanya melihat kader yang ditugaskan kepadanya, Mentor hanya melihat rujukan yang ditujukan kepadanya beserta konteks kader terkait, dan Admin melihat seluruh catatan. Kontak Mentor tidak ditampilkan di dasbor.

#### PR-009: Notifikasi & Pengingat Dalam Aplikasi
- **Deskripsi:** Notifikasi dalam aplikasi memberi tahu pengguna tentang tindakan yang perlu ditindaklanjuti, peringatan Admin untuk langkah yang terlambat, dan penandaan akun dorman. Versi awal tidak mengirim surel atau WhatsApp.
- **Memenuhi:** BR-009
- **Cerita Pengguna:** Sebagai pengguna, saya ingin mendapat pemberitahuan di aplikasi ketika ada hal yang membutuhkan perhatian saya, agar permintaan, pendampingan, rujukan, dan keputusan akun tidak tertahan.
- **Kriteria Penerimaan:**
  - [ ] Notifikasi dalam aplikasi muncul untuk: Kader baru mendaftar (Admin); permintaan baru (Fasilitator); permintaan diterima atau ditolak (Kader); permintaan dibatalkan oleh Kader (Fasilitator) atau oleh Admin (Kader dan Fasilitator); penugasan atau pengalihan Admin (Kader dan Fasilitator); rencana diterbitkan (Kader); catatan sesi baru (Kader); rujukan baru (Mentor); rujukan diterima atau ditolak (Fasilitator dan Kader); rujukan selesai (Fasilitator dan Kader); rujukan dibatalkan (Fasilitator, Mentor, dan Kader); tinjauan akhir siklus dibuka (Kader); dan asesmen dikirim (Fasilitator).
  - [ ] Peringatan Admin dalam aplikasi muncul untuk: permintaan `menunggu` lebih dari 3 hari, permintaan `belum_terhubung` lebih dari 7 hari, rencana belum diterbitkan setelah 14 hari, pendampingan aktif tanpa sesi lebih dari 30 hari, rujukan Mentor `menunggu` lebih dari 3 hari kerja, dan akun aktif yang tidak masuk selama 6 bulan berturut-turut (akun dorman).
  - [ ] Notifikasi akun dorman dibuat satu kali saat akun melewati 6 bulan tanpa masuk dan tidak berulang sampai akun kembali masuk lalu kembali memenuhi syarat dorman; notifikasi ini tidak mengubah status akun.
  - [ ] Seluruh notifikasi pada versi awal hanya tampil di dalam aplikasi; tidak ada pengiriman surel atau WhatsApp.
  - [ ] Pengguna melihat jumlah belum dibaca, dapat menandai notifikasi sebagai sudah dibaca, dapat membuka rekaman terkait dari notifikasi, dan tidak menerima notifikasi ganda untuk peristiwa yang sama.
  - [ ] Notifikasi dan tautannya tidak pernah menampilkan kontak Mentor kepada Kader.

#### PR-012: Halaman Informasi Publik
- **Deskripsi:** Halaman informasi publik di `/` yang dapat diakses tanpa login untuk memperkenalkan program Platform Digital Perkaderan IMM Uinsa Surabaya sebelum pengunjung masuk atau mendaftar. Halaman menyediakan tombol yang jelas menuju halaman Masuk dan pendaftaran Kader.
- **Memenuhi:** BR-012
- **Cerita Pengguna:** Sebagai calon kader atau pengunjung, saya ingin melihat informasi lengkap tentang program, rumpun minat, dan alur pendampingan terlebih dahulu, agar saya memahami manfaatnya sebelum memutuskan masuk atau mendaftar.
- **Kriteria Penerimaan:**
  - [ ] Halaman informasi publik tersedia di `/` dan dapat diakses tanpa login; halaman hanya memanggil endpoint publik berita (`GET /api/berita`) untuk mengambil berita dari situs resmi IMM Uinsa Surabaya, tidak memanggil API terproteksi, dan tidak memuat data pribadi, daftar akun, statistik operasional, atau kontak Mentor.
  - [ ] Halaman memuat: identitas program, ringkasan tujuan/manfaat, 4 rumpun tetap dan 20 minat dari PRD Lampiran A, alur pendampingan (daftar → pilih minat → pendampingan → rujukan Mentor → asesmen/tinjauan), berita terbaru dari situs resmi IMM Uinsa Surabaya (judul, tanggal, ringkasan, gambar, tautan artikel asli), dan footer. Bagian peran pengguna dan FAQ tidak ditampilkan.
  - [ ] Bagian berita memiliki keadaan memuat, kosong, dan gagal muat; saat kosong atau gagal muat, pengunjung melihat pesan yang jelas dan tautan ke situs resmi IMM Uinsa Surabaya tanpa menghalangi tombol Masuk dan Daftar sebagai Kader.
  - [ ] Tombol/tautan "Masuk" mengarah ke `/masuk` dan "Daftar sebagai Kader" mengarah ke `/daftar`; kedua tombol terlihat jelas di bagian atas halaman dan dapat dijangkau dari ponsel.
  - [ ] Pengguna yang sudah memiliki sesi masuk dan membuka `/` diarahkan ke dasbor sesuai perannya (atau `/ganti-kata-sandi` bila wajib mengganti kata sandi).
  - [ ] Halaman menggunakan Bahasa Indonesia, responsif mulai lebar 360 px, memenuhi target aksesibilitas WCAG 2.1 AA, dan menempatkan logo putih IMM Uinsa hanya pada permukaan marun sesuai DESIGN.
  - [ ] Halaman informasi publik tidak mengubah perilaku autentikasi, pendaftaran, atau fitur aplikasi terautentikasi lainnya.

### Sebaiknya Dimiliki (P1) — Setelah Peluncuran

#### PR-010: Ekspor Laporan
- **Deskripsi:** Admin dapat mengekspor data operasional dan hasil sebagai berkas CSV UTF-8 untuk evaluasi semester dan pelaporan kepada Pengurus.
- **Memenuhi:** BR-010
- **Cerita Pengguna:** Sebagai Admin, saya ingin mengekspor rekaman yang sudah tersaring, agar saya dapat menganalisisnya dan melampirkan bukti pada laporan semester.
- **Kriteria Penerimaan:**
  - [ ] Kumpulan data yang dapat diekspor: akun dan kader, pendampingan, rencana dan tujuan, catatan sesi, rujukan Mentor, serta perbandingan asesmen.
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

### Keamanan & Privasi
- Pendaftaran mandiri Kader divalidasi (biodata wajib, surel dan NIM unik, kebijakan kata sandi kuat, pembatasan laju pendaftaran); autentikasi surel dan kata sandi dengan pencacahan kata sandi yang kuat (Argon2id atau bcrypt), masa berlaku sesi, pembatasan percobaan masuk, dan perlindungan terhadap kerentanan web umum (OWASP Top 10).
- Otorisasi diberlakukan di sisi server pada setiap permintaan: Kader → catatan sendiri; Fasilitator → kader yang ditugaskan; Mentor → rujukan yang ditujukan kepadanya; Admin → seluruh catatan.
- Seluruh lalu lintas melalui HTTPS (TLS 1.2+); data terenkripsi saat disimpan di penyedia layanan.
- Kumpulkan data pribadi seperlunya. Kontak Mentor dapat dilihat oleh Admin dan Fasilitator (pada pilihan Mentor dan detail rujukan), serta oleh Mentor pada profilnya sendiri; kontak Mentor tidak pernah ditampilkan kepada Kader di aplikasi.
- Tangani data pribadi sesuai UU PDP No. 27/2022 dan aturan kampus, terbitkan pemberitahuan privasi, dan sampaikan bahwa data disimpan di basis data tanpa penghapusan otomatis; akun dorman ditandai untuk keputusan Admin.
- Catatan audit untuk perubahan peran, status akun, katalog, kapasitas/cakupan, profil Mentor, penugasan/pengalihan, keputusan akun dorman, dan ekspor.

### Skalabilitas
- Dirancang untuk skala IMM Uinsa: kapasitas uji hingga 500 akun terdaftar, 150 kader aktif, 50 Fasilitator, 40 Mentor, 20 minat, dan 10.000 catatan sesi tanpa perancangan ulang.
- Indeks basis data pada peran/status pengguna, tanggal masuk terakhir, rumpun/minat, status/Fasilitator/minat pendampingan, tanggal sesi, status/Mentor rujukan, dan periode asesmen.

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
- **Status selalu terlihat:** status permintaan, rencana, asesmen, rujukan, dan siklus memakai label yang jelas, bukan hanya warna.
- **Ringan secara desain:** pencatatan sesi dan refleksi harus cukup cepat untuk dilakukan dari ponsel setelah pertemuan.
- **Dikelompokkan berdasarkan rumpun dan minat:** kader, Fasilitator, dan Admin melihat data dalam dua tingkat ini.
- **Privasi sesuai peran:** data pribadi dan kontak hanya muncul di tempat yang memang dibutuhkan peran tersebut; kontak Mentor tidak tampil untuk Kader.

### Layar & Alur
Peta layar tingkat tinggi (tata letak dan status rinci akan ditentukan dalam [DESIGN.md](./DESIGN.md) dan [FSD.md](./FSD.md)):
- Publik: halaman informasi publik (`/`) berisi ringkasan program, 4 rumpun dan 20 minat, alur pendampingan, berita terbaru dari situs resmi IMM Uinsa Surabaya, serta tombol Masuk dan Daftar sebagai Kader.
- Autentikasi: pendaftaran mandiri Kader, masuk, ganti kata sandi saat pertama masuk untuk akun buatan Admin, dan pengaturan ulang kata sandi melalui Admin.
- Kader: pemilihan 1–3 minat beserta rumpunnya, beranda berisi langkah berikutnya, detail pendampingan (rencana, sesi, rujukan, asesmen), pusat notifikasi.
- Fasilitator: beranda berisi permintaan dan kader binaan yang dikelompokkan per rumpun/minat, beban terhadap kapasitas, ruang kerja pendampingan, formulir rujukan Mentor, tinjauan akhir siklus.
- Mentor: beranda rujukan masuk, detail rujukan beserta konteks kader, catatan pendampingan dan hasil, pusat notifikasi.
- Admin: antrean pencocokan, pengguna dan akun dorman, katalog 4 rumpun dan 20 minat beserta kompetensi, cakupan dan kapasitas Fasilitator, profil dan minat keahlian Mentor, dasbor dan ringkasan bulanan, pusat notifikasi.

### Interaksi Utama
| Interaksi | Pemicu | Perilaku | Umpan Balik |
|-----------|--------|----------|-------------|
| Buka halaman informasi publik | Pengunjung membuka `/` | Menampilkan informasi program, 4 rumpun dan 20 minat, alur, berita terbaru dari situs resmi IMM Uinsa Surabaya, serta tombol Masuk dan Daftar | Halaman tampil tanpa login; berita dimuat dari endpoint publik dan memiliki keadaan memuat/kosong/gagal; bila gagal tampil tautan ke situs resmi; tombol mengarah ke `/masuk` atau `/daftar`; pengguna yang sudah masuk diarahkan ke dasbor |
| Daftar dan kirim pilihan minat | Kader mendaftar lalu mengirim 1–3 minat dan tujuan | Sistem memvalidasi data, memetakan rumpun, dan mengarahkan setiap minat ke Fasilitator atau antrean Admin | Akun aktif; konfirmasi dengan status, rumpun per minat, dan langkah berikutnya |
| Terima atau tolak permintaan | Fasilitator menanggapi permintaan | Terima membuat pendampingan aktif; tolak wajib beralasan | Status diperbarui di kedua dasbor; kader yang ditolak melihat pilihan berikutnya |
| Terbitkan rencana pengembangan | Fasilitator menerbitkan draf | Wajib 1–3 tujuan yang valid | Status rencana menjadi `aktif` dan teks tujuan terkunci |
| Catat sesi | Fasilitator menyimpan formulir sesi | Memvalidasi tanggal dan isian wajib | Sesi muncul di linimasa; tanda sesi terakhir hilang |
| Buat rujukan Mentor | Fasilitator menyimpan rujukan | Memilih Mentor aktif yang sesuai dan wajib mencentang persetujuan kader | Rujukan muncul di beranda Mentor; kontak Mentor tidak tampil untuk Kader |
| Terima atau tolak rujukan | Mentor menanggapi rujukan | Terima mengubah status menjadi `diterima` dan memberi tahu Fasilitator untuk menyerahkan kontak Mentor kepada kader; tolak wajib beralasan | Status rujukan diperbarui dan tercatat di riwayat |
| Pengalihan oleh Admin | Admin mengganti Fasilitator pendampingan aktif | Wajib Fasilitator baru yang memenuhi syarat dan alasan | Akses berpindah, riwayat dipertahankan, pihak terkait melihat perubahan |
| Tindak lanjut akun dorman | Sistem mendeteksi akun tidak masuk 6 bulan | Sistem memberi notifikasi dalam aplikasi kepada Admin; status akun tidak berubah otomatis | Admin memutuskan nonaktifkan, biarkan, atau aktifkan kembali; keputusan tercatat |

---

## 8. Peluncuran & Rilis

**Kriteria Peluncuran:**
- Semua kriteria penerimaan P0 lulus Uji Penerimaan Pengguna (UAT), termasuk pemeriksaan akses untuk keempat peran.
- Katalog rekomendasi pada Lampiran A telah ditinjau Bidang Perkaderan; empat rumpun dan 20 minat aktif terkonfigurasi, masing-masing dengan 3–5 kompetensi dan sedikitnya satu Mentor aktif.
- Fasilitator aktif dengan cakupan 1–2 minat dan kapasitas total yang memadai untuk target sekitar 150 kader; Admin telah dilatih tentang pencocokan, data induk, pengelolaan Mentor, keputusan akun dorman, dan tinjauan bulanan.
- Pemberitahuan privasi dan teks persetujuan kader untuk berbagi data kepada Mentor telah disetujui; aturan penyimpanan data tanpa penghapusan otomatis telah disosialisasikan.
- Pencadangan dan pemulihan telah diuji; metrik dasbor telah diverifikasi terhadap data percontohan yang disiapkan; notifikasi dalam aplikasi diuji.

**Rencana Peluncuran:**
- **Tahap 1 — Percontohan (satu semester, 26 minggu):** Peluncuran pada Minggu ke-10 dengan target sekitar 150 kader, 4 rumpun, 20 minat aktif, Fasilitator dengan cakupan dan kapasitas memadai, serta sedikitnya 1 Mentor aktif per minat. Kumpulkan data dasar, tinjau pada tengah percontohan (Minggu ke-23) dan akhir percontohan (Minggu ke-36) terhadap BO-001 sampai BO-006.
- **Tahap 2 — Peluncuran penuh:** Jika target tercapai atau terdapat rencana perbaikan yang kredibel, buka seluruh kapasitas Fasilitator dan Mentor yang disetujui untuk kader berikutnya dan aktifkan butir P1 (ekspor laporan).
- **Tahap 3 — Peningkatan:** Evaluasi butir P2 berdasarkan volume rujukan dan kebutuhan keterlibatan.

**Peristiwa Analitik:**

| Peristiwa | Pemicu | Properti | Tujuan |
|------------|--------|----------|--------|
| `minat_dikirim` | Kader mengirim pilihan minat | `id_minat`, `id_rumpun`, `punya_preferensi`, `status_permintaan` | Mengukur permintaan per minat/rumpun dan hasil pengarahan (BO-002) |
| `koneksi_diterima` | Fasilitator atau Admin mengaktifkan pendampingan | `id_minat`, `id_rumpun`, `jumlah_hari_sejak_permintaan`, `ditugaskan_oleh` | Mengukur kecepatan pencocokan dan tingkat pengecualian (BO-002) |
| `rencana_diterbitkan` | Fasilitator menerbitkan rencana pengembangan | `id_minat`, `id_rumpun`, `jumlah_hari_sejak_aktivasi`, `jumlah_tujuan` | Mengukur ketepatan waktu penyusunan rencana (BO-001) |
| `sesi_dicatat` | Fasilitator menyimpan catatan sesi | `id_pendampingan`, `jumlah_hari_sejak_sesi_sebelumnya` | Memantau keberlanjutan pendampingan (BO-003) |
| `rujukan_dibuat` | Fasilitator membuat rujukan Mentor | `id_minat`, `id_mentor`, `tertaut_tujuan` | Mengukur volume penjembatanan ke Mentor (BO-006) |
| `rujukan_direspons` | Mentor menerima atau menolak rujukan | `status_tujuan`, `jumlah_hari_sejak_rujukan` | Mengukur kecepatan respons Mentor (BO-006) |
| `rujukan_ditutup` | Rujukan menjadi `selesai` atau `dibatalkan` | `status_tujuan`, `id_minat` | Mengukur penyelesaian rujukan (BO-006) |
| `asesmen_dikirim` | Kader mengirim asesmen awal atau akhir | `jenis_asesmen`, `rata_rata_skor` (tanpa komentar) | Mengukur kelengkapan asesmen dan pertumbuhan (BO-004) |
| `dasbor_dibuka` | Admin membuka ringkasan bulanan | `periode` | Mengukur kebiasaan tinjauan bulanan (BO-005) |

> Peristiwa analitik hanya menyimpan ID dan agregat; nama, kontak, dan catatan bebas tidak disertakan.

---

## 9. Ketergantungan, Risiko & Pertanyaan Terbuka

### Ketergantungan

| Ketergantungan | Penanggung Jawab | Dampak jika Terlambat |
|----------------|------------------|------------------------|
| Persetujuan BRD/PRD dan lingkup percontohan | Pengurus IMM Uinsa Surabaya, Bidang Perkaderan | Pembangunan tertunda dan lingkup melenceng |
| Peninjauan dan persetujuan Bidang Perkaderan atas katalog 20 minat rekomendasi (Lampiran A) beserta 3–5 kompetensi per minat | Bidang Perkaderan | Katalog belum final untuk percontohan; pencocokan dan asesmen belum memiliki dasar yang disepakati |
| Daftar Fasilitator dengan cakupan 1–2 minat dan kapasitas pendampingan | Admin Perkaderan | Tidak ada sisi pasokan untuk pencocokan; percontohan tidak dapat diluncurkan |
| Daftar Mentor dengan minat keahlian, kontak, dan persetujuan; sedikitnya 1 Mentor aktif per minat | Bidang Perkaderan, Admin Perkaderan | Minat tidak dapat diaktifkan; rujukan Mentor tidak dapat berjalan |
| Server, domain melalui Cloudflare (CF), dan akses pemelihara | Pemohon / Pemelihara | Tidak ada lingkungan UAT atau peluncuran |
| Pemberitahuan privasi dan teks persetujuan kader serta kontak Mentor | Pengurus IMM Uinsa Surabaya | Peluncuran harus ditunda demi kepatuhan |
| Sumber dana dari proposal dan kepastian biaya server/domain | Pemohon / Pengurus IMM Uinsa Surabaya | Peluncuran dapat tertunda atau kapasitas server tidak memadai |
| Ketersediaan waktu Mentor selama percontohan | Mentor | Rujukan tidak menghasilkan dampak nyata bagi kader |

### Risiko

| Risiko | Kemungkinan | Dampak | Mitigasi |
|--------|-------------|--------|----------|
| Fasilitator kelebihan beban untuk 150 kader dengan 1–3 minat masing-masing | Sedang | Tinggi | Batas kapasitas pendampingan aktif, visibilitas beban, pengalihan oleh Admin, target pencocokan 7 hari, hitung kebutuhan Fasilitator sebelum peluncuran |
| Katalog 20 minat rekomendasi belum ditinjau atau disesuaikan Bidang Perkaderan | Sedang | Tinggi | Tinjau Lampiran A sebelum Minggu ke-9, sunting melalui Admin bila perlu, verifikasi Mentor aktif per minat |
| Kebutuhan Mentor tidak sebanding dengan 20 minat aktif | Sedang | Tinggi | Rekrut sedikitnya 1 Mentor aktif per minat sebelum minat diaktifkan, pantau kekurangan Mentor di dasbor, jadwalkan penambahan Mentor |
| Kader tidak menyelesaikan rencana atau asesmen | Sedang | Tinggi | Dorongan langkah berikutnya, tanda 14 hari, formulir ringan, orientasi melalui Pengurus |
| Fasilitator melewatkan pencatatan sesi | Sedang | Tinggi | Formulir catatan sesi ringkas, tanda tidak aktif 30 hari, notifikasi dalam aplikasi, tinjauan bulanan |
| Mentor lambat atau tidak merespons rujukan | Sedang | Sedang | Hanya Mentor aktif yang dapat dirujuk, tanda 3 hari kerja, pengingat dalam aplikasi, Fasilitator dapat membatalkan dan merujuk ke Mentor lain |
| Kontak Mentor atau data pribadi bocor | Rendah | Tinggi | Akses sesuai peran, kontak Mentor tidak ditampilkan kepada Kader, hanya Admin/Fasilitator/Mentor pemilik data, catatan audit, tanpa kontak di dasbor |
| Skor asesmen diri terlalu tinggi atau tidak konsisten | Sedang | Sedang | Anker 1–5 yang jelas, 3–5 kompetensi konkret per minat, komentar tinjauan Fasilitator, triangulasi dengan catatan sesi, bukan nilai formal |
| Akun dorman menumpuk tanpa keputusan | Sedang | Sedang | Tanda otomatis setelah 6 bulan tanpa masuk, notifikasi ke Admin, daftar keputusan di dasbor, data tetap tersimpan |
| Perluasan lingkup menunda peluncuran | Sedang | Sedang | Bekukan P0, tunda P1/P2, perubahan wajib disetujui Pemilik Produk |
| Ketergantungan pada satu pemelihara | Sedang | Sedang | Arsitektur sederhana, dokumentasi operasional di TSD, sedikitnya dua Admin dan satu pemelihara cadangan |

### Pertanyaan Terbuka
Tidak ada pertanyaan terbuka yang menghambat. Beberapa hal sengaja dikosongkan dan dicatat di [BRD](./BRD.md): tanggal mulai percontohan, nama pemelihara, dan kolom nama/tanda tangan persetujuan BRD.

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
- **Minat:** Salah satu dari 20 pilihan pengembangan yang dapat dipilih kader; setiap minat terpetakan ke tepat satu rumpun dan memiliki 3–5 kompetensi target.
- **Fasilitator:** Pendamping yang ditugaskan kepada kader untuk satu minat; membina 1–2 minat, mendampingi maksimal 2 minat per kader, dan menjembatani kader kepada Mentor.
- **Mentor:** Pakar/ahli pada satu atau beberapa minat yang memiliki akun platform, menerima rujukan, memberi arahan, dan mencatat hasil.
- **Admin Perkaderan:** Pengelola operasional platform dari Bidang Perkaderan.
- **Pendampingan:** Hubungan antara satu kader dan satu Fasilitator untuk satu minat.
- **Siklus Pendampingan:** Masa berlaku satu pendampingan, dari aktif hingga ditutup; tidak memiliki tanggal kedaluwarsa tetap dan dapat lintas semester.
- **Rencana Pengembangan:** 1–3 tujuan dengan indikator keberhasilan dan tanggal target untuk satu pendampingan.
- **Rujukan Mentor:** Pencatatan oleh Fasilitator untuk menjembatani kader kepada Mentor.
- **Asesmen Awal / Akhir:** Penilaian diri kader pada skala 1–5 untuk setiap kompetensi target minat di awal dan akhir siklus.
- **Belum Terhubung:** Status permintaan ketika tidak ada Fasilitator yang memenuhi syarat sehingga Admin harus bertindak.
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
