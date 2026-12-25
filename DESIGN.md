# Dokumen Desain (DESIGN)

> **Proyek:** Platform Digital Perkaderan IMM Uinsa Surabaya  
> **Dokumen:** Dokumen Desain (UI/UX)  
> **Versi:** 0.30 (Draf)  
> **Status:** Draf  
> **Pemilik:** Bidang Perkaderan, IMM Uinsa Surabaya (Pemilik Produk)  
> **Terakhir Diperbarui:** 25 Desember 2026  
> **Terkait:** [PRD](./PRD.md) v0.12, [BRD](./BRD.md) v0.10, [FSD](./FSD.md) v0.16, [TSD](./TSD.md) v0.9

---

## 1. Ringkasan & Tujuan Desain

**Gambaran:**  
Antarmuka frontend React + Vite + TypeScript yang mengutamakan ponsel untuk Kader, Fasilitator, Mentor, dan Admin Perkaderan. Desain menekankan satu langkah berikutnya yang jelas, status yang selalu terbaca, formulir ringan, dan pemisahan tegas antara apa yang boleh dilihat tiap peran—terutama kontak Mentor yang tidak pernah tampil untuk Kader.

**Kebutuhan yang Dicakup:** PR-001 sampai PR-013 (P0 dan P1); PR-011 belum dirancang.

**Tujuan Desain**
- Pengunjung dapat memahami program melalui halaman informasi publik sebelum masuk atau mendaftar sebagai Kader.
- Kader dapat mendaftar, melengkapi biodata, mengerjakan Tes Minat, melihat rekomendasi minat, memilih tepat 1 minat dan satu Fasilitator, lalu memahami status pendampingan, 3 penugasan, dan siklus minatnya tanpa bertanya ke Admin.
- Fasilitator dapat melihat beban Kader aktif terhadap kapasitas, hasil rekomendasi Tes Minat Kader binaan, meninjau 3 penugasan per Kader, mencatat sesi sesuai cakupan rumpunnya, dan membuat rujukan dari ponsel dengan cepat.
- Mentor melihat konteks kader yang cukup untuk membantu tanpa menerima data yang tidak perlu, serta dapat mencatat beberapa pertemuan sebelum menutup rujukan.
- Admin dapat melihat hambatan, menangani antrean, mengakhiri pendampingan aktif dengan alasan, dan melaporkan capaian dengan cepat.
- Semua teks, label status, dan pesan kesalahan menggunakan Bahasa Indonesia yang jelas.

**Batasan & Bukan Tujuan**
- Hanya mode terang pada MVP; mode gelap dipertimbangkan kemudian melalui token warna yang sama.
- Tidak ada aplikasi seluler khusus; antarmuka web responsif mulai lebar 360 px.
- Tidak ada unggah berkas (bukti penugasan berupa catatan dan tautan opsional), obrolan internal, panggilan video, atau pembayaran.
- Catatan pertemuan Mentor bukan ruang obrolan dan tidak memiliki catatan internal tersembunyi; seluruh catatan dapat dibaca Kader.
- Belum ada berkas desain terpisah (Figma); dokumen ini dan komponen React + Tailwind di `frontend/` menjadi acuan implementasi.
- Logo IMM Uinsa sudah tersedia (`frontend/public/images/logo-imm-uinsa.png`, 250×125 px, PNG transparan, wordmark putih) dan dipakai pada permukaan marun: header landing, panel masuk/daftar, sidebar desktop, dan bilah atas ponsel. Varian wordmark marun untuk latar putih, berkas resolusi tinggi/SVG, serta tanda crest untuk favicon masih diperlukan.

---

## 2. Prinsip Desain

- **Satu langkah berikutnya yang jelas:** setiap kartu dan halaman detail menonjolkan satu aksi utama; aksi sekunder tampil lebih tenang.
- **Ponsel dulu, satu tangan:** navigasi utama di bawah layar, tombol aksi utama mudah dijangkau, formulir dipecah per bagian dan tidak memaksa zoom.
- **Status selalu terbaca:** status memakai label teks + ikon/titik; warna hanya penguat, bukan satu-satunya pembeda.
- **Bahasa manusia, bukan kode:** pengguna melihat "Menunggu respons", bukan `menunggu`; pesan menjelaskan apa yang terjadi dan langkah berikutnya.
- **Data sensitif tidak dirender:** kontak Mentor tidak pernah dikirim ke halaman Kader (bukan sekadar disembunyikan dengan CSS).
- **Tidak mengagetkan:** aksi yang mengubah status atau mengunci data meminta konfirmasi; kesalahan validasi tampil di dekat kolom dan diringkas di atas formulir.

---

## 3. Pengguna & Konteks

| Peran | Kebutuhan Utama dari UI | Konteks Penggunaan | Implikasi Desain |
|-------|-------------------------|--------------------|------------------|
| Kader | Mendaftar cepat, melengkapi biodata, mengerjakan Tes Minat, memilih tepat 1 minat & satu Fasilitator, mengerjakan 3 penugasan, membaca catatan pertemuan Mentor, menulis refleksi/rencana aksi dan asesmen per siklus | Ponsel, di sela kuliah dan kegiatan; koneksi 4G | Navigasi bawah 4 item; kartu langkah berikutnya; formulir bertahap; rekomendasi minat tampil sebagai saran; tidak ada kontak Mentor di layar Kader |
| Fasilitator | Melihat permintaan baru, menerima/menolak, melihat rekomendasi Tes Minat Kader, mengelola 3 penugasan per Kader sesuai cakupan rumpunnya, mencatat sesi, membuat rujukan Mentor satu rumpun, membuka/menutup tinjauan siklus | Ponsel atau komputer, waktu terbatas sebagai relawan | Beranda berisi antrean & tanda prioritas; aksi cepat (Terima, Tambah penugasan, Catat sesi, Buat rujukan); progres penugasan "x/3" |
| Mentor | Melihat rujukan masuk dengan konteks kader, menerima/menolak, menulis beberapa catatan pertemuan & catatan hasil | Ponsel atau komputer saat menerima rujukan | Satu halaman rujukan berisi semua konteks yang diperlukan; formulir singkat; tanpa data NIM/WhatsApp Kader |
| Admin Perkaderan | Memantau dasbor, menangani antrean, mengelola akun/katalog/Mentor/kapasitas Fasilitator, mengakhiri pendampingan aktif, memutuskan akun dorman, mengekspor laporan | Komputer atau ponsel; peninjauan mingguan/bulanan | Sidebar di desktop; tabel menjadi kartu di ponsel; filter di lembar bawah; ringkasan bulanan hanya-baca |

---

## 4. Arsitektur Informasi & Alur Pengguna

### Peta Situs / Navigasi

- **Publik:** Halaman Informasi Publik (`/`); Masuk (`/masuk`); Daftar Kader (`/daftar`, khusus calon Kader). Pengguna yang sudah masuk dan membuka `/` diarahkan ke dasbor perannya.
- **Kader:** Tes Minat → Hasil Rekomendasi → Orientasi Minat → Beranda → Pendampingan (daftar & detail: Ringkasan, Penugasan, Sesi, Siklus Minat/Rujukan, Asesmen) → Notifikasi → Profil.
- **Fasilitator:** Beranda (permintaan + binaan sesuai cakupan rumpun) → Ruang Kerja Pendampingan → Notifikasi → Profil.
- **Mentor:** Beranda (rujukan menunggu, berjalan, riwayat) → Detail Rujukan → Notifikasi → Profil.
- **Admin Perkaderan:** Dasbor; Antrean Pencocokan; Pengguna & Akun Dorman; Katalog Minat & Kompetensi; Fasilitator, Mentor, & Semester; Ekspor Laporan; Notifikasi; Profil.

**Pola navigasi:**
- **Kerangka warna:** sidebar desktop, rel tablet, dan bilah atas ponsel berlatar `--color-primary` (marun) dengan teks/ikon putih serta logo putih IMM Uinsa; area konten dan kartu berlatar putih; bilah bawah ponsel berlatar putih dengan item aktif marun.
- **Ponsel (< 768 px):** bilah atas marun berisi judul halaman, lonceng notifikasi (dengan jumlah belum dibaca), dan menu profil. Bilah bawah putih 4 item:
  - Kader: Beranda, Pendampingan, Notifikasi, Profil.
  - Fasilitator: Beranda, Binaan, Notifikasi, Profil.
  - Mentor: Beranda, Rujukan, Notifikasi, Profil.
  - Admin: Beranda, Antrean, Notifikasi, Lainnya (laci berisi Pengguna, Katalog, Fasilitator & Mentor, Semester, Ekspor).
- **Tablet (768–1023 px):** rel kiri marun berisi ikon putih 72 px dengan tooltip/label singkat; konten utama.
- **Desktop (≥ 1024 px):** sidebar marun tetap 248 px dengan label lengkap dan logo IMM Uinsa di bagian atas (latar marun, logo putih); bilah atas 64 px; konten maksimum 1180 px.

### Alur Utama

0. **Pengunjung membuka halaman informasi publik:** `/` menampilkan identitas program, ringkasan manfaat, 4 rumpun dan 20 minat, alur pendampingan, berita terbaru dari situs resmi IMM Uinsa Surabaya → pengunjung menekan "Masuk" (`/masuk`) atau "Daftar sebagai Kader" (`/daftar`).
1. **Kader mendaftar dan menyelesaikan onboarding:** Daftar (username + password) → login → Lengkapi Biodata → **Tes Minat** (wajib, dapat diulang sebelum onboarding dikirim) → **Hasil Rekomendasi** (3 minat teratas sebagai saran) → Orientasi Minat (pilih tepat 1 minat, lihat rumpun otomatis, isi motivasi & 1–3 tujuan awal, pilih tepat satu Fasilitator aktif berkapasitas tersedia yang cakupan rumpunnya mencakup rumpun minat atau "Tanpa preferensi") → Konfirmasi status permintaan `menunggu`/`belum_terhubung`; dasbor terbuka setelah onboarding dikirim. Satu permintaan pendampingan per Kader.
2. **Fasilitator menerima dan memberi 3 penugasan:** Terima permintaan → pendampingan `aktif`, satu siklus minat `aktif` untuk minat Kader → beri tepat 3 penugasan (penghitung x/3) → Kader mengirim catatan + tautan bukti opsional → Fasilitator menerima atau meminta revisi → setelah ketiganya diterima, Kader `siap_rujukan`.
3. **Rujukan Mentor pada siklus minat:** Fasilitator membuat rujukan (centang persetujuan Kader) → status `menunggu` di sisi Mentor → Mentor menerima/menolak → bila diterima, Fasilitator memberikan kontak Mentor kepada Kader di luar aplikasi → Mentor menambah beberapa catatan pertemuan yang dapat dibaca Kader → Mentor menutup rujukan dengan catatan hasil setelah ada minimal satu catatan pertemuan → Kader menulis refleksi dan rencana aksi 1–3 langkah.
4. **Penutupan siklus & siklus baru:** Fasilitator membuka tinjauan akhir siklus setelah asesmen awal terkirim, Kader `siap_rujukan`, dan minimal satu rujukan `selesai` pada siklus itu telah direfleksikan → Kader mengisi asesmen akhir → Fasilitator menulis komentar dan menutup tinjauan → siklus `selesai`; Kader dapat memulai siklus baru untuk minat yang sama dengan asesmen awal baru tanpa mengulang 3 penugasan.
5. **Admin menangani pengecualian:** Dasbor menyoroti antrean dan tanda ambang → Admin menugaskan/mengalihkan/membatalkan permintaan → mengakhiri pendampingan aktif dengan alasan (pendampingan `diakhiri`, seluruh siklus aktif `diakhiri`, rujukan terbuka dibatalkan, catatan terkunci) → memutuskan akun dorman → meninjau ringkasan bulanan → mengekspor laporan bila perlu.

---

## 5. Layar & Tata Letak

### Catatan Tata Letak
- **Kisi:** ponsel 4 kolom (margin 16 px, gutter 16 px); tablet 8 kolom (margin 24 px, gutter 20 px); desktop 12 kolom (margin 32 px, gutter 24 px, konten maks. 1180 px).
- **Hierarki:** judul halaman → satu aksi utama (tombol primer) → konten utama; metadata dan aksi sekunder di bawah atau di menu "Lainnya".
- **Ritme spasi:** kelipatan 4 px; jarak antarseksi 24 px di ponsel, 32 px di desktop; jarak antarkartu 12–16 px.
- **Aksi di ponsel:** bilah aksi lengket di bawah untuk aksi utama formulir (mis. "Simpan catatan", "Simpan penugasan"); hindari dua tombol primer bersamaan.
- **Tabel Admin:** tabel di desktop; di ponsel berubah menjadi daftar kartu dengan 2–3 informasi kunci dan tombol "Lihat detail"; tidak memaksa gulir horizontal untuk alur utama.
- **Konten panjang:** tab untuk detail pendampingan; bagian yang dapat dilipat hanya untuk riwayat sekunder; pagination 20 baris.

### Daftar Layar

| ID Layar | Layar | Tujuan | Elemen Kunci | Status Tercakup |
|----------|-------|--------|--------------|-----------------|
| S-000 | Halaman Informasi Publik (Landing) | Memperkenalkan program sebelum pengunjung masuk atau mendaftar | Hero marun dengan logo putih IMM Uinsa, judul "Platform Digital Perkaderan IMM Uinsa Surabaya", ringkasan, tombol "Login" dan "Daftar sebagai Kader"; bagian tentang/manfaat; 4 rumpun tetap dan 20 minat (kartu/lencana rumpun); alur pendampingan 8 langkah (daftar → lengkapi biodata → tes minat → pilih satu minat dan Fasilitator → 3 penugasan → rujukan Mentor → refleksi → asesmen/tinjauan); berita terbaru dari situs resmi IMM Uinsa Surabaya dalam 4 kolom satu baris (gambar di atas, lalu tanggal, judul marun yang menjadi gelap saat hover, ringkasan dengan tautan "Lihat selengkapnya" ke artikel asli); footer | Default, memuat singkat, memuat berita, berita kosong/gagal muat (pesan + tautan situs resmi), pengguna sudah masuk (redirect ke dasbor/ganti sandi), responsif 360 px |
| S-001 | Login | Autentikasi semua peran | Username, password (tombol tampil/sembunyi), tombol "Login", tautan "Daftar sebagai Kader", teks bantuan "Akun Fasilitator/Mentor/Admin dibuat oleh Admin; lupa password hubungi Admin" | Memuat, kesalahan validasi, kesalahan kredensial, sukses (diarahkan ke lengkapi biodata/onboarding bila profil Kader belum lengkap, ke dasbor bila onboarding selesai, atau ke ganti password bila wajib) |
| S-002 | Daftar Kader | Kader membuat akun minimum untuk login | Username, password + konfirmasi; info "Cukup buat username dan password. Biodata lain diisi setelah masuk."; tombol "Daftar & buat akun" | Memuat, error per kolom, sukses → S-002A Lengkapi Biodata |
| S-002A | Lengkapi Biodata Kader | Kader melengkapi biodata setelah masuk | Nama lengkap, email, NIM, nomor WhatsApp, angkatan; prefill data bila sudah ada; tombol "Simpan biodata & mulai tes minat" atau "Simpan perubahan" | Memuat, validasi per kolom, sukses → S-002B atau kembali ke profil |
| S-002B | Tes Minat | Kader mengerjakan soal minat/kecenderungan sebelum memilih minat | Penjelasan singkat (tidak ada jawaban benar/salah, tanpa batas waktu); satu soal per kartu dengan opsi pilihan tunggal; progres "x/y soal terjawab"; tombol "Sebelumnya", "Berikutnya", dan "Kirim jawaban"; ringkasan jawaban sebelum kirim; bila hasil sudah ada dan onboarding belum dikirim, tombol "Ulangi tes" dengan konfirmasi | Memuat, kosong (bank soal belum tersedia → hubungi Admin), menjawab, belum lengkap (galat per soal), mengirim, sukses → S-002C, terkunci setelah onboarding dikirim |
| S-002C | Hasil Rekomendasi Minat | Menampilkan saran minat kepada Kader sebelum memilih minat | Judul "Rekomendasi Minat untukmu"; daftar 3 minat teratas dengan nama + lencana rumpun (tanpa persentase/alasan); catatan "Ini hanya saran. Kamu tetap dapat memilih minat lain."; tombol primer "Lanjut pilih minat" → S-003; tombol sekunder "Ulangi tes" (bila onboarding belum dikirim) | Memuat, belum ada hasil, kosong (tidak ada minat aktif), error, hasil ulang menggantikan tampilan |
| S-003 | Orientasi Minat | Kader memilih tepat 1 minat, mengisi konteks, dan memilih satu Fasilitator | Daftar 20 minat dikelompokkan 4 rumpun; pemilih tunggal (bukan penghitung x/3); lencana "Direkomendasikan" pada 3 minat hasil Tes Minat; setelah memilih minat, panel motivasi + 1–3 tujuan awal untuk minat tersebut; pemilih tepat satu Fasilitator aktif yang cakupan rumpunnya mencakup rumpun minat Kader, menampilkan nama dan beban Kader aktif/kapasitas, atau "Tanpa preferensi"; info "Satu Fasilitator mendampingi minatmu. Pilihan hanya Fasilitator yang cakupan rumpunnya mencakup rumpun minat yang dipilih." | Memuat, kosong (belum ada minat aktif), belum ada Fasilitator tersedia untuk rumpun minat yang dipilih (arahkan ke "Tanpa preferensi"), belum tes (diarahkan ke S-002B), validasi, konflik pilihan Fasilitator, sukses (daftar status `menunggu`/`belum_terhubung`) |
| S-004 | Beranda Kader | Menunjukkan langkah berikutnya | Kartu siklus minat tunggal: nama minat + lencana rumpun, status siklus (`aktif`/`selesai`/`diakhiri`), status rujukan (tanpa kontak Mentor), langkah berikutnya (melengkapi onboarding/tes minat, asesmen awal, kerjakan/kirim penugasan, kirim ulang revisi, isi refleksi & rencana aksi setelah rujukan selesai, asesmen akhir, mulai siklus baru), progres 3 penugasan "x/3 diterima" dan lencana "Siap rujukan"; ajakan melanjutkan onboarding bila belum selesai | Memuat, kosong, sebagian (belum pilih minat/tes), selesai siklus, tombol "Mulai siklus baru" |
| S-005 | Pendampingan Kader | Daftar & detail satu pendampingan Kader–Fasilitator | Tab Ringkasan, Penugasan, Sesi, Siklus Minat/Rujukan, Asesmen; header nama Fasilitator + status pendampingan; kartu minat & siklus minatnya; linimasa sesi; tautan rujukan; status terkunci bila pendampingan `diakhiri` | Memuat, kosong, siklus selesai/diakhiri (hanya-baca + tombol "Mulai siklus baru" bila pendampingan masih aktif), error muat |
| S-006 | Asesmen Diri | Kader mengisi asesmen awal/akhir per siklus minat | Penjelasan skala 1–5 dengan jangkar (1 pemula, 3 mampu dengan arahan, 5 percaya diri & mampu membimbing); kontrol 1–5 per kompetensi minat; komentar opsional (penghitung karakter); info tenggat 7/14 hari & status terkunci; asesmen akhir hanya tersedia setelah tinjauan akhir siklus dibuka; perbandingan awal–akhir setelah tinjauan ditutup | Memuat, belum tersedia, terlambat, terkirim (bisa disunting 7 hari), terkunci, perbandingan tersedia |
| S-007 | Beranda Fasilitator | Antrean permintaan & kader binaan sesuai cakupan rumpun | Kartu beban "x/kapasitas" Kader aktif; daftar permintaan `menunggu` dengan tombol Terima/Tolak; daftar binaan (tidak dikelompokkan per rumpun/minat; tiap kartu menampilkan minat/rumpun); progres "x/3 diterima"; lencana tanda: 3 penugasan belum lengkap >14 hari, penugasan lewat tenggat, penugasan dikumpulkan menunggu tinjauan, asesmen awal/akhir terlambat, tanpa sesi >30 hari, rujukan menunggu >3 hari kerja, rujukan selesai belum direfleksikan | Memuat, kosong, error aksi, konflik 409, sukses aksi |
| S-008 | Ruang Kerja Pendampingan | Fasilitator mengelola satu pendampingan Kader | Header kader + minat/rumpun + status pendampingan + profil singkat; ringkasan hasil Tes Minat (3 rekomendasi minat) untuk Fasilitator; tombol cepat Tambah penugasan, Catat sesi, Buat rujukan; tab Ringkasan, Penugasan, Sesi, Siklus Minat/Rujukan, Asesmen; penghitung "x/3 penugasan" dan penanda "Siap rujukan"; tombol "Buka tinjauan akhir siklus" (nonaktif dengan syarat yang kurang) | Memuat, aktif, terkunci, tinjauan terbuka, siklus selesai/diakhiri |
| S-009 | Rencana Pengembangan: 3 Penugasan Kader | Fasilitator memberi & meninjau; Kader mengirim hasil | Penghitung "x/3 penugasan"; Fasilitator: judul, instruksi, hasil diharapkan, tenggat, sunting/hapus hanya saat `diberikan`; Kader: catatan hasil + tautan bukti opsional (tanpa unggah berkas), kirim/sunting ulang saat `revisi`; tombol Terima atau Minta revisi dengan umpan balik; riwayat perubahan; penanda "Siap rujukan" setelah ketiga penugasan diterima | Memuat, kosong, validasi, konfirmasi hapus, terkunci setelah dikirim/diterima, konflik 409, siap_rujukan |
| S-010 | Formulir Catatan Sesi | Mencatat/menyunting sesi dan refleksi | Tanggal sesi, moda (Luring/Daring) sebagai pilihan tersegmen, topik, catatan pembahasan, tindak lanjut, tanggal sesi berikutnya (opsional); penanda "Disunting"; area refleksi Kader di halaman detail sesi; melekat pada pendampingan (lintas minat) | Memuat, validasi, sukses, tersunting, terkunci, error |
| S-011 | Rujukan Mentor — Fasilitator & Kader | Membuat (setelah siap_rujukan) dan melihat rujukan per siklus minat | Form Fasilitator: pilih Mentor satu rumpun (minat persis ditampilkan lebih dulu dengan label "Minat sama", Mentor satu rumpun dengan label "Satu rumpun"; menampilkan nama, rumpun, minat keahlian, kontak hanya untuk Fasilitator/Admin), alasan/kebutuhan, catatan untuk Mentor (opsional), centang persetujuan Kader; tombol nonaktif dengan pesan "Selesaikan 3 penugasan terlebih dahulu." bila belum `siap_rujukan`; daftar rujukan per siklus; detail dengan stepper status dan **semua catatan pertemuan Mentor** + catatan hasil; aksi batal untuk Fasilitator. Tampilan Kader: status, nama Mentor, seluruh catatan pertemuan, catatan hasil, form **refleksi & rencana aksi 1–3 langkah** setelah rujukan `selesai`; **tanpa kolom kontak Mentor** | Memuat, kosong, belum siap rujukan, belum ada Mentor aktif untuk rumpun ini, validasi, konfirmasi batal, status terminal, error |
| S-012 | Beranda & Detail Rujukan — Mentor | Mentor merespons dan menindaklanjuti rujukan | Daftar rujukan menunggu/berjalan/riwayat; detail konteks kader (nama, minat & rumpun, motivasi, tujuan awal, alasan, catatan Fasilitator) tanpa NIM/WA; tombol Terima/Tolak dengan alasan; setelah diterima: linimasa **beberapa catatan pertemuan** (tanggal, catatan, tanggal berikutnya opsional; sunting tanpa hapus) dan tombol "Tandai selesai" + catatan hasil (hanya aktif bila minimal 1 catatan pertemuan) | Memuat, kosong, validasi, sukses, riwayat, tanpa catatan pertemuan saat menutup, error |
| S-013 | Dasbor Admin | Memantau program | Pemilih semester + filter (rumpun, minat, Fasilitator, Mentor); kartu indikator BO-001–BO-006; daftar prioritas (permintaan menunggu >3 hari/belum terhubung >7 hari, 3 penugasan belum lengkap >14 hari, penugasan lewat tenggat, penugasan dikumpulkan, sesi >30 hari, asesmen terlambat, rujukan >3 hari kerja, rujukan selesai belum direfleksikan, akun dorman); tabel per rumpun/minat/Fasilitator; **tabel cakupan rumpun Mentor aktif** dan **Mentor ahli per minat**; ringkasan bulanan hanya-baca | Memuat, semester belum diatur, kosong, angka "—", error parsial |
| S-014 | Antrean Pencocokan | Admin menangani permintaan & pendampingan | Daftar permintaan pendampingan per Kader dengan status dan umur; filter status/rumpun/minat; panel detail minat/rumpun, hasil Tes Minat/rekomendasi, & kapasitas Fasilitator; pemilih Fasilitator memenuhi syarat (kapasitas Kader aktif tersedia dan cakupan rumpunnya mencakup rumpun minat Kader); aksi Tugaskan, Alihkan, Batalkan, Akhiri pendampingan (dialog alasan) | Memuat, kosong, validasi, konflik 409, sukses |
| S-015 | Pengguna & Akun Dorman | Admin mengelola akun, peran, dan keputusan dorman | Tabel/kartu pengguna (nama, username, email, peran, status, terakhir masuk); filter peran/status; tombol Buat akun (non-Kader, dengan username, nama, email, peran), Reset password, Nonaktifkan/Aktifkan; seksi "Akun dorman" dengan tombol "Nonaktifkan", "Biarkan aktif", "Aktifkan kembali"; dialog menampilkan password sementara sekali | Memuat, kosong, validasi, dialog password sementara, daftar penghalang, konfirmasi, sukses |
| S-016 | Katalog Minat & Kompetensi | Mengelola 4 rumpun, 20 minat, kompetensi | Daftar minat per rumpun; lencana Aktif/Nonaktif; form nama, deskripsi, rumpun, 3–5 kompetensi; indikator syarat aktif (Mentor aktif pada rumpun); konfirmasi nonaktifkan; tanpa aksi hapus untuk minat yang sudah dirujuk | Memuat, kosong, validasi, sukses, nonaktif |
| S-017 | Fasilitator, Mentor, & Semester | Mengelola data pendukung | Tab/section Fasilitator (kapasitas Kader aktif 1–999 dan cakupan rumpun sedikitnya satu; ringkasan cakupan rumpun), Mentor (minat keahlian berlabel rumpun, ringkasan cakupan rumpun turunan, kontak, organisasi, biografi, status), Semester (nama, tanggal mulai/selesai, aktifkan) | Memuat, validasi batas, konfirmasi, sukses, error |
| S-018 | Pusat Notifikasi | Semua notifikasi dalam aplikasi | Daftar notifikasi terbaru dengan ikon jenis, penanda belum dibaca, judul, waktu relatif, tautan ke rekaman; tombol "Tandai semua sudah dibaca"; pagination | Memuat, kosong, error muat, sukses tandai dibaca |
| S-019 | Profil & Ganti Password | Profil pengguna dan keamanan | Kartu identitas (nama, username, peran, email, minat/rumpun untuk Kader, kapasitas/beban dan cakupan rumpun untuk Fasilitator, minat keahlian dan cakupan rumpun untuk Mentor; tombol "Ubah biodata" untuk Kader); form ganti password (password saat ini, baru, konfirmasi); info "Reset password melalui Admin" | Wajib ganti password (tanpa navigasi lain), validasi, sukses, error |
| S-020 | Ekspor Laporan | Mengunduh CSV (P1) | Pilihan dataset (akun, pendampingan, penugasan, sesi, rujukan, pertemuan, asesmen), semester, rumpun, minat, Fasilitator, Mentor; tombol "Unduh CSV"; info khusus Admin | Memuat, validasi, kosong (unduh hanya judul kolom), sukses, error |

### Catatan Tata Letak Tambahan
- **S-000 Halaman Informasi Publik:** latar halaman dan hero memakai motif geometris khatam (bintang delapan) tipis sebagai identitas keislaman/kemahasiswaan IMM dengan kontras rendah agar teks tetap terbaca; panel di atasnya (Cakupan program, kartu, banner CTA) memakai latar solid agar motif tidak tembus. Setiap bagian utama (hero, Tentang, Minat, Alur, Berita, serta CTA dan footer) mengisi satu layar penuh `100svh` dengan scroll snap (`mandatory` pada desktop yang memadai, `proximity` pada viewport kecil/pendek; nonaktif saat `prefers-reduced-motion: reduce`). Header melekat di atas (sticky) saat halaman digulir dan navigasi bagian pada ponsel membungkus tanpa scroll horizontal; tautan navigasi menandai bagian aktif saat digulir dan menggulir halus bila pengguna tidak memilih kurangi gerak. Panel Cakupan program memakai animasi count-up GSAP saat halaman dimuat (langsung menampilkan nilai akhir pada `prefers-reduced-motion: reduce`), skeleton Berita memakai `animate-pulse` yang dinonaktifkan saat kurangi gerak, dan footer memiliki watermark logo IMM tipis 4% di kanan bawah. Hero berlatar marun `--color-primary` dengan logo putih IMM Uinsa (jangan di latar putih), judul, ringkasan, dan dua tombol CTA "Login" (sekunder) dan "Daftar sebagai Kader" (primer) yang terlihat di layar pertama; urutan bagian setelah hero: Tentang/Manfaat → 4 Rumpun & 20 Minat → Alur Pendampingan → Berita → FAQ → Footer. Bagian Katalog Minat memakai tab rumpun dengan indikator pill geser dan status jumlah minat; tampilan Semua memakai grid 4 kolom di desktop dengan deskripsi ringkas satu baris, memilih satu rumpun menampilkan deskripsi lengkap, dan mengklik item minat membuka dialog detail berisi kompetensi target. Bagian Alur Pendampingan memiliki garis vertikal progres yang terisi mengikuti scroll. Bagian Berita berlatar `--color-bg-milk` (putih susu) dan menampilkan 4 kartu berita dalam 4 kolom satu baris di desktop (2 kolom di tablet, 1 kolom di ponsel); setiap kartu menampilkan gambar 16:9 di bagian atas bila tersedia, lalu tanggal, judul berwarna marun yang berubah menjadi warna teks utama saat hover, dan ringkasan yang diakhiri teks "Lihat selengkapnya" tanpa garis bawah yang menaut ke artikel asli di situs resmi pada tab baru. Bagian FAQ menampilkan 4 pertanyaan produk dalam accordion sebelum blok CTA/footer. Keadaan memuat, kosong, dan gagal muat ditampilkan di dalam bagian Berita tanpa menggeser tombol CTA; saat kosong/gagal sediakan tautan ke situs resmi. Footer multi-kolom berlatar marun memuat identitas program, tautan jelajah bagian, akses Kader (Daftar/Login), dan kanal resmi (alamat Jl. Pabrik Kulit III/25 Surabaya, Jawa Timur 60237; Instagram dengan logo Instagram resmi; email `imm.uinsa@gmail.com`; saluran WhatsApp) dengan ikon, serta baris hak cipta. Tombol panah kembali ke atas melayang di kanan bawah dan muncul setelah halaman digulir ke bawah. Navigasi publik minimal berisi tautan jangkar bagian dan tombol Login/Daftar; tanpa data pribadi atau kontak Mentor. Di ponsel tombol CTA tersusun vertikal/penuh dan tetap mudah dijangkau satu tangan.
- **S-003 Orientasi Minat:** setiap kartu minat menampilkan nama rumpun sebagai lencana; pemilih minat bersifat tunggal (memilih satu minat menggantikan pilihan sebelumnya; tidak ada penghitung x/3 atau keadaan "Maksimal 3 minat"). Tiga minat hasil rekomendasi Tes Minat diberi lencana "Direkomendasikan" dan info bahwa rekomendasi hanya saran; seluruh 20 minat aktif tetap dapat dipilih. Setelah satu minat dipilih, panel motivasi + 1–3 tujuan awal tampil untuk minat tersebut. Pemilih Fasilitator hanya menampilkan Fasilitator aktif yang kapasitasnya tersedia dan cakupan rumpunnya mencakup rumpun minat terpilih, dengan nama dan beban "x/kapasitas", atau opsi "Tanpa preferensi".
- **S-002B Tes Minat / S-002C Hasil Rekomendasi:** satu soal pilihan tunggal per kartu dengan progres "x/y soal terjawab"; tombol "Sebelumnya"/"Berikutnya", dan "Kirim jawaban" setelah semua soal terjawab; tidak ada batas waktu dan tidak ada jawaban benar/salah yang ditampilkan. Ringkasan jawaban ditampilkan sebelum kirim. Setelah terkirim, S-002C menampilkan 3 minat teratas dengan nama + lencana rumpun tanpa persentase/alasan, catatan "Ini hanya saran...", tombol "Lanjut pilih minat" dan "Ulangi tes" (konfirmasi hasil terakhir menggantikan tampilan). Bila bank soal kosong, tampil pesan "Tes Minat belum tersedia. Hubungi Admin Perkaderan."
- **S-001 Login / S-002 Daftar Kader / S-002A Lengkapi Biodata:** panel marun memakai motif khatam; logo, label, judul, dan kartu formulir dianimasikan masuk dengan GSAP saat halaman dibuka, sementara scroll halus memakai Lenis global. Animasi dilewati saat `prefers-reduced-motion: reduce`. Login memakai username; setelah login Kader diarahkan berurutan: Lengkapi Biodata bila biodata belum lengkap → Tes Minat bila biodata sudah lengkap tetapi belum ada hasil tes → Orientasi Minat bila minat/Fasilitator belum dipilih → dasbor bila onboarding selesai. Pendaftaran hanya meminta username, password, dan konfirmasi password; biodata lain diisi pada layar Lengkapi Biodata setelah masuk sebelum Tes Minat.
- **S-005/S-008 Detail Pendampingan:** tab utama tidak berpindah halaman; konten dimuat di tempat dengan indikator memuat. Saat pendampingan `diakhiri`, semua kontrol penyuntingan hilang dan diganti banner "Pendampingan telah diakhiri. Data hanya dapat dibaca." Siklus minat `selesai`/`diakhiri` ditampilkan hanya-baca; Kader melihat tombol "Mulai siklus baru" pada siklus minat selama pendampingan `aktif`.
- **S-011 Rujukan:** untuk Kader, blok kontak Mentor tidak dikirim backend dalam JSON (Resource hanya memuat status, nama Mentor, seluruh catatan pertemuan, catatan hasil, dan refleksi/rencana aksi miliknya); bukan sekadar `display:none` di React. Fasilitator saat ini dan Admin melihat kontak Mentor pada daftar Mentor dan detail rujukan; Mentor melihat kontaknya sendiri. Tombol "Buat rujukan" nonaktif sampai Kader `siap_rujukan` dan siklus minat `aktif`; seluruh catatan pertemuan tampil terbuka tanpa catatan internal.
- **Penugasan & catatan pertemuan:** daftar 3 penugasan menampilkan penghitung "x/3", status, tenggat, dan umpan balik; catatan pertemuan Mentor tampil sebagai linimasa multi-item yang dapat dibaca Kader tanpa kolom internal; refleksi dan rencana aksi diedit sebagai daftar 1–3 langkah dengan tombol tambah/hapus langkah.
- **Dialog alasan:** penolakan, pembatalan, pengalihan, pengakhiran, dan permintaan revisi memakai dialog/lembar bawah dengan kolom alasan/umpan balik wajib (5–500 karakter) dan penghitung karakter; tombol konfirmasi berlabel spesifik ("Tolak permintaan", "Minta revisi", "Batalkan rujukan", "Akhiri pendampingan", dst.).
- **Tanda peringatan:** tampil sebagai banner tipis di atas konten atau lencana pada kartu daftar, selalu dengan teks (mis. "3 penugasan belum lengkap", "Penugasan lewat tenggat", "Tanpa sesi 32 hari").

---

## 6. Sistem Desain

### Token Warna

| Token | Nilai | Penggunaan |
|-------|-------|------------|
| `--color-bg` | `#FBF7F7` | Latar halaman (putih hangat) |
| `--color-bg-milk` | `#FDFBF5` | Latar bagian Berita di halaman informasi publik (putih susu) |
| `--color-surface` | `#FFFFFF` | Kartu, formulir, panel |
| `--color-surface-muted` | `#F4EEEE` | Latar bagian sekunder, kepala tabel |
| `--color-text` | `#23181A` | Teks utama |
| `--color-text-muted` | `#6B5B5E` | Teks sekunder, metadata (kontras ≥ 4,5:1 pada permukaan putih) |
| `--color-border` | `#E6D9DB` | Garis pemisah, tepi kolom |
| `--color-primary` | `#7A1F2B` | Tombol primer, tautan aktif, penanda utama (merah marun) |
| `--color-primary-hover` | `#5E1620` | Hover/tekanan tombol primer |
| `--color-primary-soft` | `#F9E9EC` | Latar lencana/pilihan terpilih |
| `--color-on-primary` | `#FFFFFF` | Teks dan ikon di atas warna primer (kontras 10,2:1) |
| `--color-accent` | `#A63A4A` | Aksen sekunder (marun muda) untuk tautan sekunder dan garis sorotan; kontras 6,3:1 pada putih |
| `--color-danger` | `#B42318` | Kesalahan, aksi berisiko, status ditolak/dibatalkan |
| `--color-danger-soft` | `#FEE4E2` | Latar pesan kesalahan |
| `--color-warning` | `#8A4B12` | Peringatan, status menunggu, terlambat |
| `--color-warning-soft` | `#FDF1E3` | Latar peringatan |
| `--color-success` | `#2F6F5E` | Sukses, status aktif/selesai/tercapai (warna semantik, bukan warna merek) |
| `--color-success-soft` | `#E8F3EF` | Latar keberhasilan |
| `--color-info` | `#175CD3` | Informasi, status diterima/terkirim (warna semantik) |
| `--color-info-soft` | `#EFF8FF` | Latar informasi |
| `--color-focus` | `#9F1239` | Cincin fokus 2 px dengan celah putih 2 px; terlihat di latar terang maupun tombol marun |

> **Arah warna:** merah marun (`#7A1F2B`) dan putih menjadi warna utama merek: kerangka aplikasi (sidebar, rel tablet, bilah atas ponsel, panel masuk) berlatar marun dengan teks/logo putih; tombol primer, tautan, dan navigasi aktif memakai marun di atas putih; konten memakai kartu putih. Warna semantik (sukses/peringatan/info/bahaya) dipakai terbatas hanya untuk status dan umpan balik, bukan sebagai warna merek.

**Warna rumpun** (selalu disertai label teks; tidak pernah menjadi satu-satunya pembeda):

| Rumpun | Latar | Teks | Tepi |
|--------|-------|------|------|
| Entrepreneur | `#FEF0C7` | `#93370D` | `#FEC84B` |
| Politisi | `#EFF8FF` | `#1849A9` | `#B2DDFF` |
| Akademisi | `#F4F3FF` | `#5925DC` | `#D9D6FE` |
| Pengabdi Persyarikatan | `#FFF1F2` | `#9F1239` | `#FECDD3` |

- **Tema:** hanya terang pada MVP. Token disiapkan agar mode gelap/kontras tinggi dapat ditambahkan kemudian tanpa mengubah komponen.
- **Aturan kontras:** teks normal ≥ 4,5:1; teks besar (≥ 18,66 px tebal atau ≥ 24 px) ≥ 3:1; tepi komponen interaktif dan ikon status ≥ 3:1. Kombinasi utama telah dicek pada latar putih: teks utama 17,3:1; teks sekunder 6,4:1; marun utama 10,2:1; aksen marun muda 6,3:1; bahaya 6,6:1; peringatan 6,8:1; informasi 6,0:1; sukses 5,9:1. Teks di atas `--color-primary` memakai `--color-on-primary` (putih).

### Tipografi

| Gaya | Font | Ukuran / Tinggi Baris (ponsel → desktop) | Berat | Penggunaan |
|------|------|------------------------------------------|-------|------------|
| Display | IBM Plex Sans | 28/34 → 36/44 px | 700 | Judul halaman utama, angka metrik besar |
| H1 | IBM Plex Sans | 24/32 → 30/38 px | 700 | Judul layar |
| H2 | IBM Plex Sans | 20/28 → 24/32 px | 600 | Judul bagian/kartu |
| H3 | IBM Plex Sans | 16/24 px | 600 | Subbagian, label kelompok |
| Body | IBM Plex Sans | 16/24 px | 400 | Teks utama, isian formulir |
| Body kecil | IBM Plex Sans | 14/20 px | 400 | Metadata, bantuan, sel tabel |
| Caption | IBM Plex Sans | 12/16 px | 500 | Penanda kecil, waktu relatif; tidak untuk informasi penting |
| Tombol | IBM Plex Sans | 16/24 px | 600 | Label tombol dan aksi |

- Font dimuat mandiri (self-hosted) format WOFF2 subset latin dengan `font-display: swap` dan preload untuk berat yang dipakai; fallback `system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`.
- Panjang baris teks utama 45–75 karakter; paragraf formulir maksimal 65 karakter per baris.

### Spasi, Radius & Elevasi

- **Skala spasi:** 4, 8, 12, 16, 24, 32, 48, 64 px. Spasi antarkelompok formulir 16 px; antarseksi 24–32 px.
- **Radius:** `sm` 8 px (kolom, lencana kecil), `md` 12 px (tombol, kartu kecil), `lg` 16 px (kartu besar, dialog), `full` 999 px (lencana pil, avatar).
- **Tepi:** 1 px `--color-border`; fokus 2 px `--color-focus` + offset 2 px.
- **Elevasi:** `sm` `0 1px 2px rgba(23,35,29,0.06)` untuk kartu; `md` `0 4px 12px rgba(23,35,29,0.10)` untuk dropdown/lembar bawah; `lg` `0 12px 32px rgba(23,35,29,0.18)` untuk dialog. Tidak memakai bayangan pada tombol.
- **Ikon:** set ikon garis Lucide (lisensi ISC) disematkan sebagai SVG inline; ukuran 20 px (dalam tombol/kolom) dan 24 px (navigasi/header); tebal garis 1,75 px; ikon tanpa label selalu memiliki `aria-label` atau teks pendamping.

---

## 7. Komponen

| Komponen | Tujuan | Varian | Status | Catatan |
|----------|--------|--------|--------|---------|
| Tombol | Memicu aksi | Primer, Sekunder, Hantu, Bahaya, Tautan | Default, hover, aktif, fokus, nonaktif, memuat | Tinggi minimum 44 px; label kata kerja; saat memuat menampilkan spinner + teks proses dan mencegah klik ganda |
| Kolom Isian | Menerima teks/angka/tanggal | Teks, Surel, Kata Sandi (tampil/sembunyi), Angka/Tanggal, Area Teks, Pilihan, Combobox | Default, fokus, terisi, galat, nonaktif, terkunci | Label selalu terlihat; teks bantuan opsional; pesan galat di bawah kolom; penghitung karakter untuk area teks |
| Pemilih Minat | Memilih tepat 1 minat | Kartu pilihan tunggal per minat dalam kelompok rumpun | Default, direkomendasikan (lencana dari Tes Minat), dipilih, galat | Memilih minat menggantikan pilihan sebelumnya; tidak ada penghitung x/3; memilih minat menampilkan panel motivasi/tujuan awal; pengelompokan rumpun selalu terlihat; cakupan rumpun Fasilitator diatur Admin, bukan dipilih per minat |
| Alur Tes Minat | Menampilkan soal, progres, dan hasil rekomendasi | Kartu soal pilihan tunggal, ringkasan jawaban, kartu rekomendasi minat | Memuat, kosong (bank soal belum tersedia), menjawab, belum lengkap, mengirim, hasil, terkunci | Progres "x/y soal terjawab"; semua soal wajib; tanpa batas waktu; hasil 3 minat tanpa skor/persentase/alasan; tombol "Lanjut pilih minat" dan "Ulangi tes" (bila belum onboarding) |
| Lencana Status & Rumpun | Menunjukkan status/rumpun | Status, Rumpun | Default | Selalu teks + titik/ikon; tidak mengandalkan warna; label mengikuti peta status |
| Kartu | Mengelompokkan informasi | Kartu permintaan, kartu pendampingan, kartu metrik, kartu langkah berikutnya | Default, bisa diklik, ditandai | Aksi utama di bagian bawah kartu; area klik tidak tumpang tindih dengan tombol sekunder |
| Kartu Penugasan Kader | Menampilkan status penugasan & tenggat | Ringkas (daftar), lengkap (detail) | Diberikan, dikumpulkan, revisi, diterima, lewat tenggat | Penghitung "x/3"; tenggat lewat ditandai teks + ikon; aksi Kader/Fasilitator mengikuti status |
| Linimasa Catatan Pertemuan | Menampilkan beberapa catatan pertemuan Mentor | Varian baca (Kader/Fasilitator/Admin), varian kelola (Mentor saat rujukan diterima) | Kosong, terisi, tersunting, terkunci | Urut tanggal pertemuan; seluruh catatan terlihat oleh Kader, Fasilitator, dan Admin; tanpa catatan internal; tidak ada tombol hapus |
| Tab | Memisahkan Ringkasan, Penugasan, Sesi, Siklus Minat/Rujukan, dan Asesmen pada detail pendampingan | Garis bawah (desktop), dapat digulir horizontal (ponsel) | Default, aktif, fokus, nonaktif | Peran ARIA `tablist`/`tab`/`tabpanel`; tab terkunci tetap terlihat |
| Dialog & Lembar Bawah | Konfirmasi/aksi beralasan | Dialog tengah (tablet/desktop), lembar bawah (ponsel) | Default, memuat, galat | Perangkap fokus, Esc menutup (kecuali saat memproses), fokus kembali ke pemicu; judul dan tombol spesifik |
| Panel/Laci Filter | Menyaring daftar/dasbor | Lembar bawah (ponsel), panel samping (desktop) | Default, diterapkan | Tombol "Terapkan" dan "Atur ulang"; ringkasan filter aktif tampil di atas daftar |
| Tabel Data | Menampilkan daftar Admin | Tabel (desktop), kartu daftar (ponsel) | Default, kosong, memuat, galat | Kepala tabel `th scope="col"`; baris dapat diklik ke detail; aksi baris jelas; pagination 20 |
| Stepper Status | Menunjukkan alur rujukan | Horizontal (desktop), vertikal (ponsel) | Menunggu, diterima, selesai, ditolak, dibatalkan | Setiap langkah memiliki label teks dan status; langkah gagal/dibatalkan memakai ikon berbeda |
| Pusat Notifikasi & Lonceng | Memberi tahu tindakan | Lonceng dengan jumlah belum dibaca; daftar notifikasi | Kosong, belum dibaca, sudah dibaca, memuat | Pemeriksaan berkala 60 detik; tidak menampilkan toast untuk notifikasi baru; jumlah diumumkan dengan sopan ke pembaca layar |
| Toast | Umpan balik singkat | Sukses, galat, info | Muncul, hilang | `aria-live="polite"`, hilang otomatis 4 detik; kesalahan formulir tidak hanya lewat toast |
| Keadaan Kosong | Menjelaskan ketiadaan data | Umum, ajakan aksi | — | Ikon garis, satu kalimat, satu tombol aksi bila relevan |
| Pagination | Navigasi daftar | Sebelumnya/berikutnya + nomor halaman | Default, nonaktif | Mempertahankan filter di URL |
| Banner Peringatan | Menyoroti kondisi penting | Info, peringatan, bahaya, terkunci | — | Ikon + judul singkat + teks; tidak menutupi aksi utama |

- **Kepemilikan komponen:** komponen dibuat sebagai komponen React + Tailwind yang dapat dipakai ulang di `frontend/src/components`; tidak perlu Storybook pada MVP.
- **Aturan penggunaan ulang:** utamakan komponen yang ada; varian baru harus memiliki alasan dan tidak menggandakan gaya tombol/lencana.

---

## 8. Interaksi & Gerak

| Interaksi | Pemicu | Perilaku | Umpan Balik | Durasi / Easing |
|-----------|--------|----------|-------------|-----------------|
| Kirim formulir | Pengguna menekan tombol simpan/kirim | Tombol nonaktif + spinner; cegah pengiriman ganda; validasi server | Sukses: toast + pindah/tutup; gagal: ringkasan galat di atas + fokus ke kolom pertama yang salah | Spinner langsung; transisi 150 ms `ease-out` |
| Validasi kolom | Blur pada kolom format, submit pada semua kolom | Galat format tampil setelah blur; aturan bisnis setelah submit | Teks galat di bawah kolom + `aria-invalid` | 0–150 ms |
| Buka/tutup dialog | Tekan tombol aksi atau Esc | Perangkap fokus; kunci gulir latar; fokus kembali ke pemicu | Lapisan latar redup; dialog/lembar bawah muncul | 200 ms `ease-out`; 0 ms bila pengguna memilih kurangi gerak |
| Pindah tab detail pendampingan | Klik/ketuk tab | Muat konten tab di tempat | Indikator memuat halus pada panel; tab aktif bergaris bawah | 150 ms |
| Terapkan filter | Tekan "Terapkan" di panel/lembar filter | Muat ulang daftar/dasbor dengan skeleton | Ringkasan chip filter muncul; jumlah hasil diperbarui | 150 ms |
| Notifikasi baru | Pemeriksaan berkala 60 detik | Perbarui angka belum dibaca tanpa mengubah tata letak | Angka berubah; tidak ada bunyi/getar wajib | Segera |
| Toast | Aksi selesai/gagal ringan | Tampil 4 detik lalu hilang; dapat ditutup | `aria-live="polite"` | 200 ms masuk, 150 ms keluar |
| Muat halaman/komponen | Navigasi atau aksi | Skeleton untuk konten yang > 300 ms; tombol memuat langsung | Kerangka bentuk sesuai konten | 200 ms |

- **Umpan balik pemuatan:** skeleton untuk kartu/daftar/dasbor; spinner pada tombol untuk aksi; tidak memakai spinner layar penuh untuk aksi cepat.
- **Transisi halaman:** tanpa animasi slide yang berat; tautan biasa dengan indikator memuat di bilah atas.
- **Kurangi gerak:** hormati `prefers-reduced-motion: reduce`—nonaktifkan transformasi/transisi dekoratif, pertahankan perubahan status instan.
- **Ponsel:** gunakan atribut `inputmode`/`type` yang tepat (surel, telepon, angka); hindari gestur khusus sebagai satu-satunya cara.

---

## 9. Konten & Gaya Bahasa

- **Suara & nada:** jelas, ramah, sopan, dan langsung. Gunakan "Anda" secara konsisten; hindari istilah teknis seperti `payload`, `endpoint`, `submit`, kode status mentah, atau "user".
- **Label & aksi:** diawali kata kerja: "Mulai tes minat", "Kirim jawaban", "Ulangi tes", "Lanjut pilih minat", "Pilih minat", "Simpan catatan", "Tambah penugasan", "Kirim penugasan", "Buat rujukan", "Tandai selesai", "Unduh CSV".
- **Peta label status (wajib konsisten di UI):**

| Status internal | Label UI | Gaya lencana |
|-----------------|----------|--------------|
| `menunggu` (permintaan/rujukan) | "Menunggu respons" | Peringatan (ikon jam) |
| `belum_terhubung` | "Belum terhubung" | Netral–peringatan (ikon tautan putus) |
| `diberikan` | "Diberikan" | Netral (ikon daftar) |
| `dikumpulkan` | "Dikumpulkan" | Info (ikon kirim) |
| `revisi` | "Perlu revisi" | Peringatan (ikon pensil) |
| `diterima` (penugasan/rujukan) | "Diterima" | Sukses (ikon centang) |
| `ditolak` | "Ditolak" | Bahaya (ikon silang) |
| `aktif` (pendampingan/siklus/akun) | "Aktif" | Sukses (ikon titik/centang) |
| `dibatalkan` | "Dibatalkan" | Netral (ikon silang) |
| `selesai` (siklus/rujukan) | "Selesai" | Sukses (ikon centang) |
| `diakhiri` (pendampingan/siklus) | "Diakhiri" | Netral (ikon bendera) |
| `nonaktif` (akun/minat) | "Nonaktif" | Netral (ikon garis miring) |
| `siap_rujukan` (penanda, bukan status) | "Siap rujukan" | Sukses (ikon centang) |

- **Pesan kesalahan:** sebutkan apa yang terjadi + cara memperbaiki. Contoh:
  - "Pilih tepat 1 minat."
  - "Jawab semua soal Tes Minat sebelum mengirim."
  - "Selesaikan Tes Minat terlebih dahulu."
  - "Fasilitator yang dipilih sudah tidak tersedia. Pilih Fasilitator lain atau gunakan rekomendasi sistem."
  - "Maksimal 3 penugasan per Kader."
  - "Selesaikan 3 penugasan terlebih dahulu."
  - "Tambahkan minimal satu catatan pertemuan sebelum menutup rujukan."
  - "Data sudah berubah. Muat ulang halaman lalu coba lagi."
  - "Asesmen akhir belum dikirim. Menutup tinjauan akan membuat asesmen akhir tidak dapat diisi." (dialog konfirmasi)
- **Keadaan kosong:** satu kalimat + satu aksi. Contoh: "Belum ada permintaan baru. Permintaan Kader akan muncul di sini."; "Belum ada penugasan. Fasilitator akan memberikan 3 penugasan."; "Belum ada catatan pertemuan."; "Belum ada rujukan Mentor."; "Belum ada soal Tes Minat aktif. Hubungi Admin Perkaderan."; "Belum ada minat aktif. Hubungi Admin Perkaderan."; "Semester aktif belum diatur." (tombol "Atur semester" untuk Admin).
- **Penghitung karakter:** tampil untuk area teks (motivasi 300, tujuan awal 200, judul penugasan 120, instruksi/catatan Kader/catatan pertemuan/catatan hasil 1000, hasil diharapkan 300, catatan pembahasan sesi 3000, tautan bukti/umpan balik/alasan/refleksi 500, tindakan rencana aksi 200); peringatan saat mencapai batas.
- **Format tanggal & angka:** `18 Des 2026`, waktu `14:30 WIB`; di ponsel gunakan waktu relatif ("2 jam lalu") dengan tanggal lengkap di tooltip/teks sekunder; angka ribuan `1.000`; persentase satu desimal bila perlu.
- **Lokalisasi:** Bahasa Indonesia saja; arah kiri-ke-kanan; tidak ada konten berbahasa Inggris yang terlihat pengguna (kecuali nama merek seperti WhatsApp/Cloudflare bila disebut).

---

## 10. Aksesibilitas

- **Target standar:** WCAG 2.1 AA.
- **Papan ketik:** semua kontrol dapat dijangkau dengan Tab dalam urutan logis; tautan "Lewati ke konten utama" di awal halaman; dialog/lembar bawah memerangkap fokus dan dapat ditutup dengan Esc saat tidak sedang memproses; tidak ada perangkap fokus.
- **Fokus:** cincin fokus 2 px `--color-focus` dengan celah putih 2 px, terlihat di latar terang maupun tombol marun; jangan menghapus `outline` tanpa pengganti.
- **Pembaca layar:** landmark `header`, `nav`, `main`; setiap kolom formulir memiliki `<label>` yang terhubung; galat dihubungkan dengan `aria-describedby`; ringkasan galat memakai `role="alert"`; toast memakai `aria-live="polite"`; tombol ikon saja memiliki `aria-label`; tab mengikuti pola ARIA; dialog memakai `role="dialog"` + `aria-modal="true"`; judul halaman deskriptif.
- **Tidak bergantung warna:** status/lencana selalu memuat teks dan ikon; tanda peringatan memuat kalimat; tautan dibedakan dengan garis bawah.
- **Target sentuh:** minimal 44×44 px dengan jarak minimal 8 px antartarget; bilah bawah menghormati `env(safe-area-inset-bottom)`.
- **Formulir:** penanda wajib berupa teks; atribut `autocomplete` yang tepat (`name`, `email`, `tel`, `current-password`, `new-password`); `inputmode` sesuai; pesan galat tidak hanya berwarna merah; nilai tidak hilang saat validasi gagal.
- **Gerak:** hormati `prefers-reduced-motion`; tidak ada kilatan/animasi berulang.
- **Kontras & zoom:** teks 4,5:1; komponen 3:1; tata letak tetap dapat digunakan pada zoom 200% (reflow tanpa gulir horizontal untuk alur utama).
- **Pengujian:** navigasi papan ketik saja, NVDA/TalkBack/VoiceOver, pemeriksaan kontras, Lighthouse aksesibilitas, uji 360 px dan 200% zoom.

---

## 11. Responsif & Platform

| Breakpoint | Lebar | Tata Letak | Catatan |
|------------|-------|------------|---------|
| Ponsel | 360–767 px | 1 kolom; bilah atas + bilah bawah 4 item; sidebar tersembunyi; tombol aksi lengket di bawah | Margin 16 px; dialog menjadi lembar bawah; tabel Admin menjadi kartu; filter di lembar bawah |
| Tablet | 768–1023 px | Rel kiri ikon 72 px; konten 1–2 kolom; bilah atas | Margin 24 px; dialog tengah; dua kartu bersisian bila relevan |
| Desktop | ≥ 1024 px | Sidebar 248 px; bilah atas 64 px; konten maks. 1180 px; 12 kolom | Margin 32 px; tabel data penuh; filter sebaris; dialog tengah |

- **Platform:** web modern; Chrome/Edge/Firefox/Safari dua versi terbaru; Android 10+ dan iOS 15+; lebar minimum 360 px; tidak ada mode luring.
- **Prioritas konten saat ruang menyempit:** langkah berikutnya/aksi utama selalu tampil lebih dulu; metadata sekunder (tanggal dibuat, ID) masuk ke detail atau teks kecil; tombol sekunder masuk menu "Lainnya".
- **Perbedaan platform:** tidak ada gestur khusus platform; tombol kembali peramban mempertahankan filter di URL; keyboard fisik didukung di tablet/desktop.
- **Kinerja visual:** gambar dekoratif minimal; tidak ada foto berat; ikon SVG inline; font lokal subset; skeleton mencegah pergeseran tata letak.

---

## 12. Aset & Serah Terima

- **Sumber desain:** dokumen ini beserta komponen React + Tailwind di `frontend/src/components`; belum ada berkas Figma. Bila nanti dibuat prototipe, tautannya ditambahkan di bagian ini.
- **Ekspor token:** token warna, spasi, radius, dan tipografi ditulis sebagai variabel CSS di `resources/css/app.css` dan tema Tailwind; nama token sama dengan tabel Bagian 6.
- **Aset merek (logo IMM Uinsa):** berkas yang diberikan adalah `frontend/public/images/logo-imm-uinsa.png` — PNG RGBA 250×125 px (rasio 2:1), sekitar 67% area transparan, wordmark putih, crest berwarna hijau/kuning/merah, profil ICC Google tertanam. Di Vite, berkas ini disajikan di URL `/images/logo-imm-uinsa.png`.
  - **Penempatan:** hanya di permukaan marun (`--color-primary` `#7A1F2B` atau lebih gelap): sidebar desktop, panel masuk, bilah atas ponsel/landing, dan halaman galat. Ukuran tampilan saat ini: header landing 72–80 px lebar (36–40 px tinggi), panel masuk/daftar 96 px lebar (48 px tinggi), sidebar desktop 112 px lebar (56 px tinggi), bilah atas ponsel 64 px lebar (32 px tinggi). **Jangan menempatkan logo ini di latar putih** karena wordmark putih transparan akan hilang; untuk latar putih gunakan varian marun atau wordmark teks "Platform Digital Perkaderan IMM Uinsa Surabaya" dengan warna teks/marun.
  - **Rasio & ruang kosong:** jangan regangkan; pertahankan rasio 2:1; ruang kosong di sekeliling logo minimal 0,5× tinggi logo. Di latar marun tidak perlu kotak putih di belakang logo.
  - **Warna crest:** biarkan warna resmi crest apa adanya (hijau/kuning/merah) dan jangan diubah menjadi marun tanpa izin; karena ukurannya kecil, crest tidak mendominasi palet. Untuk tampilan dua warna yang ketat, minta versi monokrom resmi IMM Uinsa.
  - **Aset lanjutan yang diperlukan sebelum rilis:** (1) varian wordmark marun untuk latar putih, (2) berkas SVG atau PNG resolusi tinggi minimal 750×375 px agar tajam di layar Retina (berkas 250×125 px saat ini hanya cukup untuk tampilan ±83 px pada kerapatan 3×), (3) crest-only/monogram persegi untuk favicon (32×32, 180×180, 512×512) dan rel ikon tablet, (4) hapus metadata ICC/APP1 yang tidak perlu sebelum dipublikasikan.
  - **Wordmark teks:** "Platform Digital Perkaderan IMM Uinsa Surabaya" dipakai sebagai pengganti sementara di latar putih sampai varian marun tersedia. Tidak memakai aset berlisensi tidak jelas.
- **Ikon:** Lucide (ISC) sebagai SVG inline; tanpa CDN eksternal.
- **Motif latar:** geometri khatam (bintang delapan) sebagai tekstur latar tipis pada halaman informasi publik; dipilih karena tradisi geometri Islam relevan dengan identitas IMM Uinsa Surabaya, bukan pola grid teknis. Opacity 7% marun pada latar terang dan 9% putih pada latar marun.
- **Font:** IBM Plex Sans (lisensi SIL Open Font License) di-host sendiri sebagai satu berkas variable font `frontend/public/fonts/ibm-plex-sans-latin-variable.woff2`, subset latin, rentang bobot 100–700, `font-display: swap`. Dipilih karena karakter humanis-institusional yang cocok untuk organisasi kemahasiswaan dan keterbacaan tinggi pada formulir, tabel, serta dasbor, bukan font default AI.
- **Gambar/ilustrasi:** tidak wajib; keadaan kosong memakai ikon garis dan teks. Pola geometris halus boleh dipakai di halaman masuk sebagai latar dekoratif dengan kontras rendah dan tanpa mengganggu teks.
- **Peninjauan & persetujuan:** Pemilik Produk/Bidang Perkaderan meninjau layar saat implementasi; umpan balik dicatat di pelacak masalah; kesesuaian akhir dicek terhadap daftar aksesibilitas dan FSD.

---

## 13. Keputusan & Pertanyaan Kunci

### Keputusan Desain

| ID | Keputusan | Alternatif yang Dipertimbangkan | Alasan |
|----|-----------|----------------------------------|--------|
| DD-001 | Palet utama merah marun (`#7A1F2B`) + putih dengan aksen marun muda; warna semantik terbatas untuk status; hanya mode terang pada MVP | Hijau–emas; biru–abu netral; mode gelap | Sesuai arahan Pemilik Produk; tombol putih di atas marun memiliki kontras 10,2:1; mode terang menyederhanakan cakupan |
| DD-002 | Bilah bawah 4 item di ponsel; sidebar di desktop | Menu hamburger di semua ukuran | Navigasi utama terjangkau satu tangan; Admin memakai "Lainnya" untuk menu sekunder |
| DD-003 | Lencana rumpun berwarna + label teks di setiap kartu minat | Warna saja; tanpa pengelompokan | Rumpun berbeda mudah dipindai tanpa mengorbankan aksesibilitas warna |
| DD-004 | Kontak Mentor tidak pernah dirender untuk Kader; hanya Fasilitator/Admin yang melihat | Menyembunyikan dengan CSS; menampilkan setelah rujukan diterima | Menegakkan aturan privasi di server dan UI; mengurangi risiko kebocoran |
| DD-005 | Formulir panjang dipecah per bagian/kartu; Tes Minat ditampilkan satu soal per kartu dan orientasi minat menampilkan panel motivasi/tujuan setelah satu minat dipilih | Satu formulir panjang | Mengurangi beban kognitif di ponsel; Kader dapat menjawab tes dan memilih minat tanpa kewalahan |
| DD-006 | Label status selalu teks + ikon; peta label baku di Bagian 9 | Hanya warna/label kode internal | Konsisten dan dapat dipahami pembaca layar |
| DD-007 | Tabel Admin berubah menjadi kartu di ponsel | Gulir horizontal | Alur utama Admin tetap dapat dipakai di ponsel tanpa menggeser tabel lebar |
| DD-008 | Dokumen ini + komponen React/Tailwind di `frontend/` sebagai sumber desain; tanpa Figma dulu | Menunggu berkas Figma | Hemat waktu dan biaya; token dan komponen langsung dipakai saat implementasi frontend |
| DD-009 | Logo putih IMM Uinsa hanya ditempatkan di permukaan marun; kerangka aplikasi (sidebar, rel tablet, bilah atas, panel masuk) dibuat marun | Menempatkan logo putih di latar putih; membuat ulang crest | Wordmark putih transparan tidak terbaca di latar putih; latar marun membuat logo resmi terbaca sekaligus memperkuat palet marun–putih |
| DD-010 | Tiga penugasan ditampilkan sebagai daftar progresif "x/3" dengan status dan tenggat; rujukan menampilkan linimasa semua catatan pertemuan Mentor; refleksi & rencana aksi berupa 1–3 langkah | Formulir rencana tujuan bebas; catatan pertemuan tunggal/tersembunyi; refleksi satu kolom | Membuat progres Kader dan Fasilitator terukur; seluruh catatan pertemuan memang hak baca Kader; rencana aksi terarah |
| DD-011 | Tes Minat wajib sebelum Orientasi Minat: satu soal per kartu dengan progres, hasil berupa 3 rekomendasi minat (nama + rumpun) tanpa skor/persentase/alasan, lalu pemilihan tepat 1 minat dengan lencana "Direkomendasikan" | Menampilkan skor/persentase tes; rekomendasi mengunci pilihan minat; kuis benar-salah berskor; memilih 1–3 minat | Rekomendasi mudah dipahami dan tidak menyesatkan; Kader tetap memiliki pilihan; fokus pengembangan pada satu bidang memudahkan Kader dan Fasilitator |

### Pertanyaan Terbuka
- [ ] Menyediakan varian logo marun untuk latar putih (atau crest-only) dan berkas SVG/resolusi tinggi; sampai tersedia, logo putih hanya dipakai di permukaan marun dan latar putih memakai wordmark teks. — Penanggung jawab: Pengurus IMM Uinsa Surabaya / Pemohon, sebelum implementasi UI

---

## 14. Ketertelusuran

| Kebutuhan PRD | Bagian / Layar / Keputusan Desain | Referensi FSD |
|---------------|-----------------------------------|---------------|
| PR-001 | S-002, S-002A, S-002B, S-002C, S-003, DD-002, DD-005, DD-011 | FS-001, FS-013 |
| PR-002 | S-007, S-008, S-014, komponen dialog alasan & lencana status | FS-002 |
| PR-003 | S-005, S-008, S-009, DD-005, DD-010 | FS-003 |
| PR-004 | S-005, S-008, S-010 | FS-004 |
| PR-005 | S-005, S-011, S-012, DD-004, DD-006, DD-010 | FS-005 |
| PR-006 | S-004, S-006, S-008 | FS-006 |
| PR-007 | S-015, S-016, S-017, komponen tabel/kartu Admin | FS-007 |
| PR-008 | S-004, S-007, S-013, S-018, DD-007 | FS-008 |
| PR-009 | S-018, komponen lonceng notifikasi, toast, DD-006 | FS-009 |
| PR-010 | S-020 | FS-010 |
| PR-011 | Belum dirancang pada MVP | FS-011 |
| PR-012 | S-000, DD-009, komponen tombol & lencana rumpun | FS-012 |
| PR-013 | S-002B, S-002C, S-003, komponen tes minat & pemilih minat, DD-005, DD-011 | FS-013 |

---

## Lampiran

### Referensi
- [Dokumen Kebutuhan Produk (PRD)](./PRD.md) v0.12
- [Dokumen Kebutuhan Bisnis (BRD)](./BRD.md) v0.10
- [Dokumen Spesifikasi Fungsional (FSD)](./FSD.md) v0.16
- [Dokumen Spesifikasi Teknis (TSD)](./TSD.md) v0.9

### Glosarium
- **Token desain:** nilai warna/spasi/tipografi yang dipakai ulang di seluruh antarmuka, ditulis sebagai variabel CSS/tema.
- **Lembar bawah:** panel yang muncul dari bawah layar ponsel untuk dialog, filter, atau aksi.
- **Skeleton:** kerangka muat yang mengikuti bentuk konten akhir.
- **Cincin fokus:** garis penanda fokus papan ketik pada elemen interaktif.
- **Lencana:** label kecil berbentuk pil untuk status atau rumpun.

### Riwayat Perubahan
| Tanggal | Versi | Perubahan | Penulis |
|---------|-------|-----------|---------|
| 18 Des 2026 | 0.1 | Draf awal desain: prinsip, arsitektur informasi, 20 layar, token warna/tipografi, komponen, interaksi, konten, aksesibilitas, responsif, keputusan, ketertelusuran | Pemilik Produk |
| 18 Des 2026 | 0.2 | Palet utama diubah menjadi merah marun (#7A1F2B) dan putih; token accent/fokus/peringatan/sukses disesuaikan; lencana rumpun Pengabdi Persyarikatan dan keputusan desain DD-001 diperbarui | Pemilik Produk |
| 18 Des 2026 | 0.3 | Logo IMM Uinsa ditetapkan sebagai aset acuan; aturan penempatan logo putih di permukaan marun, kebutuhan varian marun/SVG/favicon, kerangka aplikasi marun, dan DD-009 ditambahkan | Pemilik Produk |
| 18 Des 2026 | 0.4 | Penyesuaian ke arsitektur frontend terpisah (React + Vite + TypeScript): komponen di `frontend/src/components`, kontak Mentor tidak dikirim API untuk Kader, istilah Blade/Livewire dihapus | Pemilik Produk |
| 18 Des 2026 | 0.5 | Menambahkan S-000 Halaman Informasi Publik (landing) dengan hero marun, logo putih, 4 rumpun & 20 minat, alur, peran, FAQ, tombol Masuk dan Daftar sebagai Kader; memperbarui peta situs, alur utama, dan ketertelusuran PR-012/FS-012 | Pemilik Produk |
| 18 Des 2026 | 0.6 | Mengganti bagian peran pengguna dan FAQ pada S-000 dengan bagian Berita terbaru dari situs resmi IMM Uinsa Surabaya beserta keadaan memuat, kosong, dan gagal muat; memperbarui alur utama dan catatan tata letak | Pemilik Produk |
| 18 Des 2026 | 0.7 | Menyesuaikan bagian Berita S-000 menjadi 4 berita (satu utama dan hingga tiga ringkas); memperbarui tabel layar dan catatan tata letak | Pemilik Produk |
| 18 Des 2026 | 0.8 | Mengubah tata letak Berita S-000 menjadi 4 kolom satu baris di desktop dengan gambar di bawah ringkasan; memperbarui tabel layar dan catatan tata letak | Pemilik Produk |
| 18 Des 2026 | 0.9 | Membalik urutan kartu Berita S-000 menjadi gambar di bagian atas, lalu tanggal, judul, dan ringkasan di bawahnya; memperbarui tabel layar dan catatan tata letak | Pemilik Produk |
| 18 Des 2026 | 0.10 | Menambahkan token `--color-bg-milk` (putih susu) untuk latar bagian Berita dan menghilangkan garis bawah pada tautan berita; memperbarui catatan tata letak S-000 | Pemilik Produk |
| 18 Des 2026 | 0.11 | Menambahkan teks "Lihat selengkapnya" pada ringkasan berita dan mengatur judul berita marun saat diam serta warna teks utama saat hover; memperbarui tabel layar dan catatan tata letak S-000 | Pemilik Produk |
| 18 Des 2026 | 0.12 | Menjadikan header S-000 sticky dan navigasi ponsel membungkus tanpa scroll horizontal; memperjelas lokasi aset logo di `frontend/public/images/logo-imm-uinsa.png` | Pemilik Produk |
| 18 Des 2026 | 0.13 | Mengganti tipografi dari Plus Jakarta Sans ke IBM Plex Sans yang di-host sendiri sebagai variable font subset latin; memperbarui tabel tipografi dan catatan font | Pemilik Produk |
| 18 Des 2026 | 0.14 | Menambahkan interaksi saringan rumpun pada Katalog Minat, penanda bagian aktif pada navigasi, dan gulir halus yang menghormati preferensi kurangi gerak; memperbarui catatan tata letak S-000 | Pemilik Produk |
| 18 Des 2026 | 0.15 | Menjadikan setiap bagian utama S-000 setinggi satu layar penuh dengan scroll snap dan memadatkan Katalog Minat agar muat satu layar di desktop; memperbarui catatan tata letak S-000 | Pemilik Produk |
| 18 Des 2026 | 0.16 | Menerapkan logo IMM Uinsa pada header landing, panel masuk/daftar, sidebar desktop, dan bilah atas ponsel | Pemilik Produk |
| 18 Des 2026 | 0.17 | Menambahkan motif latar geometris khatam tipis pada halaman informasi publik (latar terang dan blok marun) sebagai identitas IMM; memperbarui catatan tata letak dan aset | Pemilik Produk |
| 18 Des 2026 | 0.18 | Membuat panel Cakupan program dan banner CTA berlatar solid agar motif latar tidak tembus ke dalam kartu; memperbarui catatan tata letak S-000 | Pemilik Produk |
| 18 Des 2026 | 0.19 | Mengecilkan ukuran tampilan logo IMM Uinsa di header landing, panel masuk/daftar, sidebar desktop, dan bilah atas ponsel | Pemilik Produk |
| 18 Des 2026 | 0.20 | Mengubah footer landing menjadi multi-kolom berisi identitas program, tautan jelajah, akses Kader, kanal resmi, catatan privasi, dan baris hak cipta/kembali ke atas | Pemilik Produk |
| 18 Des 2026 | 0.21 | Menambahkan alamat, email, tautan Instagram, dan saluran WhatsApp resmi dengan ikon pada kolom Informasi & Kanal Resmi footer | Pemilik Produk |
| 18 Des 2026 | 0.22 | Menghapus tautan situs resmi dan catatan privasi dari footer, menghapus teks pembaca layar pada tautan eksternal, serta mengganti tautan "Kembali ke atas" menjadi tombol panah melayang yang muncul setelah scroll | Pemilik Produk |
| 18 Des 2026 | 0.23 | Mengganti nama aplikasi menjadi "Platform Digital Perkaderan IMM Uinsa Surabaya", menjadikan footer berlatar marun, dan memakai logo Instagram resmi pada tautan Instagram | Pemilik Produk |
| 18 Des 2026 | 0.24 | Menambahkan tab rumpun dengan pill geser, dialog detail kompetensi minat, garis progres alur, dan accordion FAQ pada S-000; memperbarui catatan tata letak | Pemilik Produk |
| 18 Des 2026 | 0.25 | Menambahkan count-up angka Cakupan program, `animate-pulse` pada skeleton berita, dan watermark logo IMM tipis di footer | Pemilik Produk |
| 18 Des 2026 | 0.26 | Menerapkan motif khatam dan animasi masuk GSAP pada halaman Login dan Daftar Kader dengan dukungan Lenis global | Pemilik Produk |
| 20 Des 2026 | 0.27 | Mengubah S-001 login memakai username, S-002 daftar hanya username/password, menambah S-002A Lengkapi Biodata, serta memperbarui S-015/S-019 untuk username | Pemilik Produk |
| 20 Des 2026 | 0.28 | Opsi B: onboarding dengan satu Fasilitator per Kader tanpa cakupan minat; Rencana Pengembangan menjadi 3 penugasan Kader (S-009); detail pendampingan Kader-level; rujukan per siklus minat dengan beberapa catatan pertemuan, refleksi & rencana aksi; syarat buka/tutup tinjauan dan siklus baru tanpa mengulang penugasan; pembaruan label status, teks bantuan, dasbor, komponen, keputusan desain, ketertelusuran, glosarium, dan riwayat | Pemilik Produk |
| 23 Des 2026 | 0.29 | Menambahkan cakupan rumpun Fasilitator di S-003, S-014, S-017, S-019; mengubah pilihan Mentor di S-011 menjadi satu rumpun dengan prioritas minat sama; menambahkan ringkasan cakupan rumpun Mentor di S-013 dan S-017; menyesuaikan katalog dan teks bantuan | Pemilik Produk |
| 25 Des 2026 | 0.30 | Menambahkan layar S-002B Tes Minat dan S-002C Hasil Rekomendasi Minat (satu soal per kartu, progres, 3 rekomendasi tanpa skor/persentase, ulangi tes sebelum onboarding); mengubah S-003 menjadi pemilih tepat 1 minat dengan lencana rekomendasi; memperbarui alur onboarding, S-000/S-004/S-005/S-007/S-008/S-014, komponen tes minat & pemilih minat, teks bantuan, DD-005/DD-011, ketertelusuran, dan riwayat | Pemilik Produk |
