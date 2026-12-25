# Dokumen Spesifikasi Fungsional (FSD)

> **Proyek:** Platform Digital Perkaderan IMM Uinsa Surabaya  
> **Dokumen:** Dokumen Spesifikasi Fungsional (FSD)  
> **Versi:** 0.16 (Draf)  
> **Status:** Draf  
> **Pemilik:** Bidang Perkaderan, IMM Uinsa Surabaya (Pemilik Produk)  
> **Terakhir Diperbarui:** 25 Desember 2026  
> **Terkait:** [PRD](./PRD.md) v0.12, [BRD](./BRD.md) v0.10, [TSD](./TSD.md) v0.9, [DESIGN](./DESIGN.md) v0.30

---

## 1. Tujuan & Ruang Lingkup

Dokumen ini menetapkan perilaku tepat setiap fitur: pelaku, prakondisi, alur, aturan bisnis, validasi, keadaan antarmuka, efek samping, dan skenario uji yang dapat diverifikasi. FSD menjadi acuan implementasi dan pengujian; [PRD](./PRD.md) tetap menjadi acuan kebutuhan produk.

### Indeks Fitur

| ID FSD | Fitur | Kebutuhan PRD | Prioritas |
|--------|-------|---------------|-----------|
| FS-001 | Pendaftaran Mandiri Kader, Onboarding, & Pemilihan Minat | PR-001 | P0 |
| FS-002 | Pencocokan & Koneksi Fasilitator | PR-002 | P0 |
| FS-003 | Rencana Pengembangan: 3 Penugasan Kader | PR-003 | P0 |
| FS-004 | Sesi Pendampingan & Refleksi | PR-004 | P0 |
| FS-005 | Rujukan ke Mentor, Catatan Pertemuan, & Refleksi Kader | PR-005 | P0 |
| FS-006 | Asesmen Diri Kompetensi & Siklus Minat | PR-006 | P0 |
| FS-007 | Data Induk, Katalog, & Manajemen Pengguna | PR-007 | P0 |
| FS-008 | Dasbor Pemantauan | PR-008 | P0 |
| FS-009 | Notifikasi & Pengingat Dalam Aplikasi | PR-009 | P0 |
| FS-010 | Ekspor Laporan | PR-010 | P1 |
| FS-011 | Notifikasi WhatsApp & Sinkronisasi Kalender | PR-011 | P2 |
| FS-012 | Halaman Informasi Publik | PR-012 | P0 |
| FS-013 | Tes Minat & Rekomendasi Minat | PR-013 | P0 |

---

## 2. Aturan Global

### 2.1 Peran & Hak Akses

| Kapabilitas | Kader | Fasilitator | Mentor | Admin Perkaderan |
|-------------|-------|-------------|--------|-------------------|
| Mendaftar mandiri, melengkapi biodata, mengerjakan Tes Minat, memilih tepat 1 minat & satu Fasilitator | Ya | — | — | — |
| Mengerjakan & mengulang Tes Minat (sebelum onboarding dikirim) | Ya | — | — | — |
| Melihat hasil Tes Minat & rekomendasi minat | Ya (miliknya) | Ya (binaannya) | — | Ya |
| Melihat profil sendiri | Ya | Ya | Ya | Ya |
| Mengakses dasbor setelah onboarding selesai | Ya | Ya | Ya | Ya |
| Menerima/menolak permintaan pendampingan yang ditujukan | — | Ya | — | — |
| Menugaskan, mengalihkan, membatalkan, mengakhiri pendampingan | — | — | — | Ya |
| Memberi, menyunting, menghapus penugasan (saat `diberikan`) | — | Ya (binaannya) | — | — |
| Mengirim hasil penugasan | Ya (miliknya) | — | — | — |
| Meninjau penugasan (terima/revisi) | — | Ya (binaannya) | — | — |
| Mencatat & menyunting catatan sesi | — | Ya (binaannya) | — | — |
| Menulis refleksi sesi | Ya (miliknya) | — | — | — |
| Membuat & membatalkan rujukan Mentor | — | Ya (binaannya) | — | — |
| Menerima/menolak rujukan, menambah catatan pertemuan, menutup rujukan | — | — | Ya (rujukannya) | — |
| Menulis refleksi & rencana aksi Kader | Ya (miliknya) | — | — | — |
| Mengirim asesmen awal/akhir, memulai siklus minat baru | Ya (miliknya) | — | — | — |
| Membuka & menutup tinjauan akhir siklus | — | Ya (binaannya) | — | — |
| Mengakhiri pendampingan aktif lebih awal | — | — | — | Ya |
| Melihat kontak Mentor | Tidak | Ya | Ya (miliknya) | Ya |
| Melihat rujukan & seluruh catatan pertemuan Mentor | Ya (miliknya; tanpa kontak Mentor) | Ya (binaannya) | Ya (yang ditujukan) | Ya |
| Melihat penugasan Kader | Ya (miliknya) | Ya (binaannya) | — | Ya |
| Mengelola katalog, akun, peran, kapasitas dan cakupan rumpun Fasilitator, profil Mentor, semester | — | — | — | Ya |
| Memutuskan akun dorman (nonaktifkan/biarkan/aktifkan) | — | — | — | Ya |
| Melihat dasbor | Ya (miliknya) | Ya (binaannya) | Ya (rujukannya) | Ya (seluruhnya) |
| Menerima notifikasi | Ya (miliknya) | Ya (miliknya) | Ya (miliknya) | Ya (miliknya + peringatan Admin) |
| Mengekspor laporan | — | — | — | Ya |

> Halaman informasi publik (`/`) dapat diakses tanpa masuk oleh siapa pun. **Gerbang onboarding:** Kader yang belum menyelesaikan biodata, Tes Minat, pemilihan tepat 1 minat, dan pengiriman pilihan Fasilitator tidak dapat mengakses dasbor atau data Kader lain; frontend selalu mengarahkannya ke layar onboarding yang sesuai dan backend menolak akses data Kader dengan 403 `ONBOARDING_REQUIRED`. Setelah onboarding dikirim (meskipun permintaan masih `menunggu` atau `belum_terhubung`), gerbang terbuka. Kader yang sudah menyelesaikan onboarding sebelum fitur Tes Minat berlaku dikecualikan dari kewajiban tes retroaktif. Semua pembatasan lain wajib diperiksa di sisi server, bukan hanya disembunyikan di antarmuka.

### 2.2 Ruang Lingkup Data per Peran

- **Pengunjung publik:** hanya konten informasi publik statis; tidak ada data pribadi, data Kader, kontak Mentor, atau data operasional.
- **Kader:** profilnya sendiri, hasil dan riwayat percobaan Tes Minat serta rekomendasi minatnya, minat tunggal pilihannya, pendampingan miliknya, 3 penugasan, catatan sesi, refleksi sesi, siklus minat miliknya (rujukan Mentor tanpa kontak Mentor, seluruh catatan pertemuan Mentor, refleksi & rencana aksi, asesmen), dan notifikasinya sendiri.
- **Fasilitator:** pendampingan yang saat ini ditugaskan kepadanya beserta seluruh data Kader tersebut (profil, hasil Tes Minat/rekomendasi, minat, 3 penugasan, sesi, siklus minat, rujukan, catatan pertemuan, refleksi & rencana aksi, asesmen, kontak Mentor pada rujukan); setelah pengalihan, ia kehilangan akses ke pendampingan tersebut dan seluruh riwayatnya.
- **Mentor:** hanya rujukan yang ditujukan kepadanya beserta konteks Kader yang melekat pada rujukan (nama, minat dan rumpun, motivasi, tujuan awal, alasan/kebutuhan, catatan Fasilitator) dan catatan pertemuan yang ia tulis; tidak menerima NIM atau nomor WhatsApp Kader; dapat melihat kontak miliknya sendiri.
- **Admin Perkaderan:** seluruh data operasional dan laporan. Kata sandi sementara tidak pernah ditampilkan kembali setelah dibuat.

### 2.3 Konvensi Lintas Fitur

- **Waktu & tanggal:** disimpan dalam UTC, ditampilkan dalam WIB (Asia/Jakarta). Format tanggal `DD MMM YYYY` (contoh: `18 Des 2026`); waktu `DD MMM YYYY HH:mm WIB`. "Hari ini" mengacu pada tanggal WIB.
- **Identitas:** setiap entitas memakai ID internal (UUID). Semua relasi merujuk ID; tidak ada nomor urut yang dapat ditebak sebagai identitas.
- **Daftar & halaman:** bawaan 20 baris per halaman, maksimum 100; urutan bawaan terbaru lebih dulu untuk permintaan, penugasan, sesi, rujukan, catatan pertemuan, dan notifikasi. Katalog diurutkan berdasarkan urutan rumpun (Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan), lalu nama minat.
- **Konkurensi & transaksi:** penerimaan/penugasan/pengalihan/pengakhiran pendampingan, perubahan kapasitas, penetapan/peninjauan penugasan, pembuatan rujukan, penutupan rujukan, dan pembukaan/penutupan siklus dijalankan dalam transaksi dengan penguncian baris terkait dan pemeriksaan ulang status serta kapasitas. Jika status sudah berubah oleh aksi lain, server menolak dengan pesan "Data sudah berubah. Muat ulang halaman lalu coba lagi." (HTTP 409).
- **Idempotensi:** tombol aksi dinonaktifkan selama permintaan diproses; menandai notifikasi dibaca bersifat idempoten; pengiriman formulir yang sama dua kali tidak boleh membuat dua catatan (kecuali memang aksi baru yang sah, misalnya menambah catatan pertemuan baru dengan tanggal berbeda).
- **Status baku:**
  - Pendampingan (hubungan Kader–Fasilitator): `menunggu`, `belum_terhubung`, `ditolak`, `aktif`, `dibatalkan`, `diakhiri`.
  - Siklus minat: `aktif`, `selesai`, `diakhiri`.
  - Penugasan Kader: `diberikan`, `dikumpulkan`, `revisi`, `diterima`.
  - Rujukan Mentor: `menunggu`, `diterima`, `ditolak`, `dibatalkan`, `selesai`.
  - Akun: `aktif`, `nonaktif`.
  - Peran: `kader`, `fasilitator`, `mentor`, `admin`.
- **Struktur domain:** sebelum orientasi minat, Kader memiliki riwayat percobaan Tes Minat. Satu Pendampingan memiliki tepat 1 Kader Minat (minat tunggal yang dipilih), satu Rencana Pengembangan berisi maksimal/target 3 Penugasan, dan banyak Sesi Pendampingan. Minat Kader memiliki satu Siklus Minat aktif pada satu waktu; siklus memiliki Rujukan Mentor, Catatan Pertemuan Mentor, Refleksi & Rencana Aksi Kader, serta Asesmen Awal/Akhir. Siklus terminal dapat diganti siklus baru untuk minat yang sama tanpa mengulang 3 penugasan.

**Definisi perhitungan dan ambang**

| Istilah | Definisi |
|---------|----------|
| Kader terdaftar | Akun berperan Kader dengan status `aktif`. |
| Kader aktif (metrik) | Akun Kader `aktif` yang memiliki pendampingan berstatus `aktif`. |
| Kader siap rujukan | Kader yang memiliki tepat 3 penugasan pada pendampingannya dengan status `diterima`. Nilai bertahan setelah tercapai. |
| Hari kalender | Selisih hari kalender berdasarkan tanggal WIB. |
| Hari kerja | Senin–Jumat. Hari libur nasional belum dikecualikan pada MVP. |
| Permintaan `menunggu` > 3 hari | Pendampingan `menunggu` dengan hari ini − tanggal permintaan dibuat > 3 hari kalender. |
| Permintaan `belum_terhubung` > 7 hari | Pendampingan `belum_terhubung` dengan hari ini − tanggal permintaan dibuat > 7 hari kalender. |
| 3 penugasan belum lengkap > 14 hari | Pendampingan `aktif` dengan jumlah penugasan (semua status) < 3 dan hari ini − tanggal pendampingan aktif > 14 hari kalender. |
| Penugasan lewat tenggat | Penugasan berstatus selain `diterima` dengan hari ini > tenggat. |
| Tanpa sesi > 30 hari | Pendampingan `aktif` dengan acuan tanggal sesi terakhir (atau tanggal aktif jika belum ada sesi) dan hari ini − acuan > 30 hari kalender. |
| Rujukan `menunggu` > 3 hari kerja | Rujukan `menunggu` dengan selisih hari kerja antara tanggal rujukan dibuat dan hari ini > 3. |
| Asesmen awal terlambat | Siklus minat `aktif`, asesmen awal belum dikirim, dan hari ini − tanggal siklus aktif > 7 hari kalender. |
| Asesmen akhir terlambat | Tinjauan akhir siklus terbuka, asesmen akhir belum dikirim, dan hari ini − tanggal tinjauan dibuka > 14 hari kalender. |
| Rujukan selesai belum direfleksikan | Rujukan `selesai` pada siklus `aktif` yang belum memiliki refleksi dan rencana aksi Kader. |
| Akun dorman | Akun `aktif` yang tidak pernah masuk berhasil selama 6 bulan kalender berturut-turut; acuan waktu adalah waktu masuk terakhir yang berhasil, atau waktu pendaftaran jika belum pernah masuk. |
| Pertumbuhan kompetensi | Skor asesmen akhir − skor asesmen awal per kompetensi. Selisih ≥ +1 dihitung sebagai peningkatan. |

### 2.4 Validasi Umum

| Data | Aturan | Pesan kesalahan |
|------|--------|-----------------|
| Nama lengkap | Wajib saat melengkapi biodata/akun non-Kader, dipangkas spasi tepi, 3–100 karakter | "Nama lengkap wajib diisi (3–100 karakter)." |
| Username | Wajib saat mendaftar/akun non-Kader, 3–30 karakter (`a-z`, `0-9`, titik, garis bawah, tanda hubung), huruf kecil, unik | "Username harus 3–30 karakter dan hanya memuat huruf, angka, titik, garis bawah, atau tanda hubung." / "Username sudah digunakan." |
| Email | Wajib saat pelengkapan biodata Kader dan pembuatan akun non-Kader; format valid, huruf kecil, unik, maks. 254 karakter; tidak dipakai untuk login | "Format email tidak valid." / "Email sudah terdaftar." |
| Kata sandi | Wajib saat mendaftar/ganti sandi, 8–72 byte, memuat huruf dan angka | "Kata sandi harus 8–72 karakter dan memuat huruf serta angka." |
| Konfirmasi kata sandi | Wajib sama dengan kata sandi | "Konfirmasi kata sandi tidak sama." |
| NIM | Wajib, 5–30 karakter alfanumerik, unik | "NIM harus 5–30 karakter alfanumerik." / "NIM sudah terdaftar." |
| Nomor WhatsApp | Wajib, format Indonesia (`08…`, `628…`, atau `+628…`), dinormalisasi ke `628…`, 10–15 digit | "Nomor WhatsApp tidak valid. Gunakan format 08… atau 628…." |
| Angkatan | Wajib, 4 digit, 2000 sampai tahun berjalan + 1 | "Angkatan harus tahun 4 digit antara 2000 dan {tahun+1}." |
| Teks bebas | Dipangkas spasi tepi; panjang dihitung per karakter Unicode; batas mengikuti kolom | "Isian {nama kolom} maksimal {batas} karakter." |
| Tautan bukti | Opsional; URL `http://` atau `https://`, maks. 500 karakter | "Tautan bukti harus berupa URL http atau https yang valid (maks. 500 karakter)." |
| Referensi entitas | ID harus ada dan memenuhi syarat status/akses aksi | "Data yang dipilih tidak ditemukan atau tidak lagi memenuhi syarat." |

Kesalahan validasi ditampilkan di dekat kolom terkait dan diringkas di bagian atas formulir. Kesalahan server menampilkan pesan umum "Terjadi kesalahan. Coba lagi." tanpa membocorkan detail internal.

---

## 3. Spesifikasi Fitur

### FS-001: Pendaftaran Mandiri Kader, Onboarding, & Pemilihan Minat

- **Terkait:** PR-001, BR-002 (katalog dari BR-001; Lampiran A PRD)
- **Aktor:** Kader (utama), Admin (penerima notifikasi)
- **Prakondisi:** Aplikasi tersedia. Untuk tahap Tes Minat, bank soal aktif tersedia (seeder). Untuk tahap pemilihan minat/Fasilitator, tersedia sedikitnya satu minat `aktif`; setiap rumpun memiliki sedikitnya satu Fasilitator `aktif`; bila tidak ada, Kader tetap dapat menyimpan biodata dan sistem menampilkan keadaan kosong/antrean Admin.

#### Alur Utama
1. Kader membuka formulir pendaftaran dan membuat username unik serta kata sandi (dengan konfirmasi). Tidak ada biodata lain yang diminta saat mendaftar.
2. Sistem memvalidasi username dan kekuatan kata sandi, membuat akun Kader berstatus `aktif`, membuat sesi masuk, dan membuat notifikasi Admin "Kader baru mendaftar".
3. Kader diarahkan ke layar **Lengkapi Biodata**; dasbor belum dapat diakses. Kader mengisi nama lengkap, email, NIM, nomor WhatsApp, dan angkatan. Setelah berhasil, Kader diarahkan ke **Tes Minat** (FS-013).
4. Kader menyelesaikan Tes Minat; setelah dikirim, sistem menampilkan rekomendasi 3 minat teratas. Kader menekan "Lanjut pilih minat" dan masuk ke orientasi onboarding. (Tes Minat wajib; bila belum selesai, onboarding belum dapat dikirim.)
5. Kader memilih **tepat 1 minat aktif** dari 20 minat; seluruh minat aktif tetap dapat dipilih meskipun rekomendasi menampilkan 3 minat teratas. Minat menampilkan rumpun secara otomatis. Kader mengisi motivasi (maks. 300 karakter) dan 1–3 tujuan awal (masing-masing maks. 200 karakter) untuk minat tersebut.
6. Kader memilih **tepat satu Fasilitator** dari daftar Fasilitator `aktif` yang kapasitasnya tersedia dan cakupan rumpunnya mencakup rumpun minat yang dipilih, atau memilih "tanpa preferensi". Daftar hanya menampilkan Fasilitator yang memenuhi syarat cakupan rumpun dan menampilkan nama Fasilitator serta beban Kader aktif terhadap kapasitas.
7. Saat onboarding dikirim, sistem memeriksa ulang seluruh syarat dalam satu transaksi:
   - Kader memiliki hasil Tes Minat terakhir dan memilih tepat 1 minat aktif.
   - Bila Fasilitator dipilih dan masih memenuhi syarat (aktif, kapasitas Kader aktif tersedia, cakupan rumpun mencakup rumpun minat Kader): dibuat satu permintaan pendampingan berstatus `menunggu` untuk Kader tersebut.
   - Bila tanpa preferensi: sistem memilih Fasilitator aktif yang cakupan rumpunnya mencakup rumpun minat Kader dengan jumlah Kader aktif paling sedikit; bila sama, dipilih ID Fasilitator terkecil; bila tidak ada yang memenuhi syarat, status `belum_terhubung`.
   - Bila tidak ada Fasilitator memenuhi syarat: status `belum_terhubung` dan masuk antrean Admin.
8. Sistem menyimpan satu Kader Minat (minat beserta motivasi dan tujuan awal). Setelah onboarding dikirim, status onboarding Kader menjadi selesai dan dasbor Kader dapat diakses.
9. Sistem menampilkan halaman konfirmasi berisi minat, rumpun, rekomendasi Tes Minat, Fasilitator pilihan/otomatis, status permintaan, dan langkah berikutnya.

#### Alur Alternatif
- **A1 — Tanpa preferensi:** sistem memilih Fasilitator aktif yang cakupan rumpunnya mencakup rumpun minat Kader dengan beban Kader aktif terendah; Kader tidak perlu memilih.
- **A2 — Tidak ada Fasilitator memenuhi syarat:** permintaan dibuat `belum_terhubung`; Kader tetap dapat masuk dasbor dan melihat status.
- **A3 — Kader memilih minat di luar rekomendasi:** diperbolehkan selama minat aktif; rekomendasi hanya saran, bukan pembatasan pilihan.
- **A4 — Kader belum menyelesaikan onboarding:** akun tetap `aktif`; setiap upaya membuka dasbor atau data Kader lain diarahkan ke layar onboarding yang sesuai (biodata, Tes Minat, atau orientasi minat). Backend menolak akses data dengan 403 `ONBOARDING_REQUIRED`.
- **A5 — Kader tidak menemukan Fasilitator yang diinginkan setelah ditolak:** Kader memilih Fasilitator lain melalui FS-002; minat yang sudah tersimpan dipakai ulang.
- **A6 — Kader belum bisa memilih minat karena katalog belum aktif:** halaman onboarding menampilkan "Belum ada minat aktif. Silakan hubungi Admin Perkaderan."; biodata dan Tes Minat tetap tersimpan; onboarding belum selesai.
- **A7 — Kader belum menyelesaikan Tes Minat:** Kader tetap berada di alur Tes Minat; pengiriman onboarding ditolak 409 `BELUM_TES_MINAT` selama hasil tes belum ada.
- **A8 — Kader mencoba mengirim lebih dari satu minat:** ditolak validasi karena Kader hanya boleh memilih tepat 1 minat.

#### Alur Kesalahan / Pengecualian
- **E1 — Isian tidak valid:** tampilkan kesalahan per kolom; tidak ada akun/profil/permintaan yang dibuat.
- **E2 — Username sudah digunakan, atau email/NIM sudah terdaftar saat melengkapi biodata:** tolak dengan pesan kolom; akun/profil tidak dibuat.
- **E3 — Fasilitator pilihan tidak lagi memenuhi syarat (kapasitas penuh/nonaktif/cakupan rumpun tidak mencakup rumpun minat) saat onboarding dikirim:** tolak seluruh pengiriman dengan pesan "Fasilitator yang dipilih sudah tidak tersedia atau tidak mencakup rumpun minatmu. Pilih Fasilitator lain atau gunakan rekomendasi sistem."; Kader dapat mengubah pilihan tanpa kehilangan isian lain.
- **E4 — Gagal menyimpan karena gangguan server:** tidak ada akun/permintaan setengah jadi; tampilkan pesan umum dan izinkan mencoba lagi.
- **E5 — Kader sudah memiliki pendampingan berstatus `menunggu`, `belum_terhubung`, atau `aktif`:** pengiriman onboarding/permintaan baru ditolak dengan pesan "Kamu masih memiliki permintaan atau pendampingan yang berjalan."
- **E6 — Kader mengirim onboarding sebelum Tes Minat selesai:** ditolak 409 `BELUM_TES_MINAT` dengan pesan "Selesaikan Tes Minat terlebih dahulu."; Kader diarahkan ke layar Tes Minat.
- **E7 — Kader memilih 0 atau lebih dari 1 minat:** ditolak validasi dengan pesan "Pilih tepat 1 minat aktif."

#### Aturan Bisnis
- **FS001-R1:** Akun Kader langsung aktif setelah pendaftaran username dan password valid; tidak memerlukan persetujuan Admin. Biodata, Tes Minat, minat, dan pilihan Fasilitator wajib dikirim sebelum dasbor terbuka (gerbang onboarding).
- **FS001-R2:** Minat yang dapat dipilih hanya minat `aktif`; setiap minat terpetakan ke tepat satu rumpun; rumpun tidak dapat diubah Kader. Minat dan pilihan Fasilitator tidak dapat diubah sendiri oleh Kader setelah onboarding dikirim (kecuali memilih ulang Fasilitator setelah penolakan melalui FS-002).
- **FS001-R3:** Kader memilih **tepat 1 minat**; pilihan kosong atau lebih dari satu minat ditolak.
- **FS001-R4:** Minat yang dipilih wajib memiliki motivasi (maks. 300 karakter) dan 1–3 tujuan awal (masing-masing maks. 200 karakter).
- **FS001-R5:** Satu permintaan pendampingan per Kader (bukan per minat). Satu Kader hanya boleh memiliki satu pendampingan berstatus `menunggu`, `belum_terhubung`, atau `aktif`.
- **FS001-R6:** Fasilitator memenuhi syarat = akun `aktif` berperan Fasilitator, jumlah Kader dengan pendampingan `aktif` < kapasitas, dan cakupan rumpunnya memuat rumpun minat yang dipilih Kader. Cakupan rumpun Fasilitator diatur Admin dan berisi satu sampai empat rumpun; setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif.
- **FS001-R7:** Beban untuk rekomendasi otomatis = jumlah pendampingan berstatus `aktif` milik Fasilitator (jumlah Kader aktif). Kandidat rekomendasi hanya Fasilitator yang memenuhi syarat cakupan rumpun minat Kader.
- **FS001-R8:** Kapasitas dan cakupan rumpun diperiksa saat Kader mengirim onboarding, saat Fasilitator menerima, dan saat Admin menugaskan/mengalihkan; bila Kader memilih "tanpa preferensi" dan tidak ada Fasilitator yang memenuhi syarat kapasitas maupun cakupan, permintaan menjadi `belum_terhubung`.
- **FS001-R9:** Tes Minat adalah prasyarat pengiriman onboarding; hasil tes terakhir yang dipakai. Kader yang sudah menyelesaikan onboarding sebelum fitur Tes Minat berlaku tidak wajib mengikuti tes retroaktif.

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `username` | teks | Ya saat daftar | 3–30 karakter (`a-z`, `0-9`, titik, garis bawah, tanda hubung), huruf kecil, unik | "Username harus 3–30 karakter dan hanya memuat huruf, angka, titik, garis bawah, atau tanda hubung." / "Username sudah digunakan." |
| `kata_sandi` | rahasia | Ya saat daftar | 8–72 byte, huruf + angka | "Kata sandi harus 8–72 karakter dan memuat huruf serta angka." |
| `konfirmasi_kata_sandi` | rahasia | Ya saat daftar | Sama dengan `kata_sandi` | "Konfirmasi kata sandi tidak sama." |
| `nama_lengkap` | teks | Ya saat lengkapi biodata | 3–100 karakter | "Nama lengkap wajib diisi (3–100 karakter)." |
| `email` | teks | Ya saat lengkapi biodata | Format email, unik, maks. 254 | "Format email tidak valid." / "Email sudah terdaftar." |
| `nim` | teks | Ya saat lengkapi biodata | 5–30 alfanumerik, unik | "NIM harus 5–30 karakter alfanumerik." / "NIM sudah terdaftar." |
| `whatsapp` | teks | Ya saat lengkapi biodata | Format Indonesia, normalisasi `628…` | "Nomor WhatsApp tidak valid. Gunakan format 08… atau 628…." |
| `angkatan` | angka | Ya saat lengkapi biodata | 4 digit, 2000–tahun berjalan+1 | "Angkatan harus tahun 4 digit antara 2000 dan {tahun+1}." |
| `minat_id` | pilihan | Ya | Tepat 1 minat `aktif` | "Pilih tepat 1 minat aktif." |
| `motivasi` | teks | Ya | maks. 300 karakter | "Motivasi wajib diisi (maks. 300 karakter)." |
| `tujuan_awal[]` | teks | Ya | 1–3 tujuan, masing-masing maks. 200 karakter | "Isi 1–3 tujuan awal; setiap tujuan maks. 200 karakter." |
| `fasilitator_id` | pilihan | Tidak | Satu Fasilitator `aktif` yang memenuhi syarat (kapasitas tersedia dan cakupan rumpun mencakup rumpun minat Kader) atau kosong (tanpa preferensi) | "Fasilitator yang dipilih sudah tidak tersedia atau tidak mencakup rumpun minatmu. Pilih Fasilitator lain atau gunakan rekomendasi sistem." |

#### Keadaan Antarmuka
- **Memuat:** kerangka formulir dan katalog; tombol "Daftar…" dan "Simpan & lanjut" nonaktif saat mengirim.
- **Kosong:** belum ada minat aktif → "Belum ada minat aktif. Silakan hubungi Admin Perkaderan."; belum ada Fasilitator tersedia → daftar menampilkan "Belum ada Fasilitator tersedia. Pilih 'Tanpa preferensi' agar Admin menugaskan." atau "Belum ada Fasilitator tersedia untuk rumpun minat yang dipilih. Pilih 'Tanpa preferensi' agar Admin menugaskan."; belum ada Tes Minat → "Tes Minat belum tersedia. Hubungi Admin Perkaderan."; belum ada permintaan → "Kamu belum memilih minat."
- **Kesalahan:** pesan per kolom; pesan umum di atas formulir bila server gagal.
- **Berhasil:** "Pendaftaran berhasil. Akunmu sudah aktif." → setelah onboarding: "Onboarding selesai. Status permintaanmu: Menunggu respons" atau "Belum terhubung".
- **Hak akses:** formulir pendaftaran publik; layar onboarding hanya untuk Kader yang sudah masuk; dasbor dan menu lain terkunci sampai onboarding selesai.

#### Efek Samping
- Membuat akun Kader `aktif`, sesi masuk, dan notifikasi Admin "Kader baru mendaftar".
- Menyimpan tepat 1 Kader Minat; membuat satu Pendampingan (`menunggu` atau `belum_terhubung`).
- Membuat notifikasi dalam aplikasi untuk Fasilitator yang menerima permintaan `menunggu`.
- Tidak ada notifikasi untuk Kader saat permintaan dibuat selain tampilan konfirmasi.

#### Kriteria Penerimaan
- [ ] Pendaftaran cukup username dan password; akun langsung `aktif` tanpa persetujuan Admin; login menggunakan username.
- [ ] Kader tidak dapat membuka dasbor atau memilih minat sebelum biodata lengkap dan Tes Minat selesai; setelah onboarding dikirim, dasbor dapat diakses meski permintaan belum diterima.
- [ ] Kader memilih tepat 1 minat aktif dari 20 minat; rekomendasi Tes Minat tampil sebagai saran; rumpun tampil otomatis; motivasi dan 1–3 tujuan awal wajib untuk minat tersebut.
- [ ] Kader memilih tepat satu Fasilitator aktif dengan kapasitas tersedia dan cakupan rumpun yang mencakup rumpun minat Kader, atau tanpa preferensi.
- [ ] Onboarding membuat satu permintaan pendampingan per Kader, bukan satu per minat; status `menunggu`/`belum_terhubung` sesuai aturan.
- [ ] Pilihan Fasilitator yang tidak mencakup rumpun minat Kader tidak ditampilkan dan ditolak server; pilihan yang sudah dipilih direset bila Kader mengubah minat ke rumpun di luar cakupannya.
- [ ] Pengiriman onboarding tanpa hasil Tes Minat ditolak server; Kader diarahkan ke layar Tes Minat.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-001-01 | Katalog, bank soal Tes Minat, dan Fasilitator aktif tersedia; data pendaftaran valid | Kader mendaftar, mencoba membuka dasbor, melengkapi biodata, mengerjakan Tes Minat, memilih 1 minat + motivasi/tujuan, memilih 1 Fasilitator, lalu mengirim | Sebelum onboarding selesai dasbor ditolak; setelah dikirim 1 pendampingan `menunggu` terbentuk, 1 Kader Minat tersimpan, dasbor terbuka dengan status |
| TC-001-02 | Sudah ada akun dengan username, email, atau NIM tertentu | Pendaftar memakai username sama atau mengisi email/NIM yang sama saat biodata | Ditolak dengan pesan kolom; tidak ada akun/profil ganda |
| TC-001-03 | Kader lolos biodata dan Tes Minat | Mengirim 0 minat, 2 minat, atau motivasi/tujuan kosong | Ditolak dengan pesan validasi; tidak ada permintaan dibuat |
| TC-001-04 | Tidak ada Fasilitator memenuhi syarat | Kader mengirim onboarding tanpa preferensi | Permintaan `belum_terhubung` masuk antrean Admin; dasbor terbuka dengan status tersebut |
| TC-001-05 | Kader memilih 1 minat di luar rekomendasi dan 1 Fasilitator yang cakupannya sesuai | Mengirim onboarding | Diizinkan; hanya 1 permintaan pendampingan dan 1 Kader Minat tersimpan; rekomendasi tidak mengunci pilihan |
| TC-001-06 | Kader punya pendampingan `menunggu` atau `aktif` | Mencoba mengirim onboarding/permintaan baru | Ditolak; tidak ada pendampingan ganda |
| TC-001-07 | Fasilitator pilihan menjadi penuh saat onboarding dikirim | Kader mengirim dengan Fasilitator tersebut | Pengiriman ditolak dengan pesan Fasilitator tidak tersedia; Kader dapat memilih lain atau tanpa preferensi |
| TC-001-08 | Fasilitator A mencakup hanya `entrepreneur`; Fasilitator B mencakup `entrepreneur` dan `politisi` | Kader memilih minat dari rumpun `entrepreneur` lalu membuka pemilih Fasilitator; mengirim dengan Fasilitator yang tidak mencakup rumpun | Daftar hanya menampilkan Fasilitator yang mencakup rumpun minat; pengiriman dengan Fasilitator di luar cakupan ditolak 422 |
| TC-001-09 | Tidak ada Fasilitator yang mencakup rumpun `akademisi` | Kader memilih minat dari rumpun `akademisi` tanpa preferensi | Permintaan `belum_terhubung` masuk antrean Admin |
| TC-001-10 | Kader sudah lengkapi biodata tetapi belum menyelesaikan Tes Minat | Kader mencoba mengirim onboarding atau membuka orientasi minat | Ditolak/diarahkan ke Tes Minat; pengiriman onboarding tanpa tes ditolak 409 `BELUM_TES_MINAT` |
| TC-001-11 | Kader memilih minat kemudian mengganti minat ke rumpun di luar cakupan Fasilitator terpilih | Mengubah minat melalui katalog | Fasilitator terpilih direset; daftar Fasilitator difilter ulang sesuai rumpun minat baru |

---

### FS-002: Pencocokan & Koneksi Fasilitator

- **Terkait:** PR-002, BR-003
- **Aktor:** Fasilitator, Admin Perkaderan, Kader
- **Prakondisi:** Terdapat pendampingan berstatus `menunggu`, `belum_terhubung`, `ditolak`, atau `aktif`.

#### Alur Utama
1. **Fasilitator melihat permintaan:** daftar `menunggu` yang ditujukan kepadanya menampilkan profil singkat Kader, minat dan rumpun, motivasi, tujuan awal, hasil rekomendasi Tes Minat, serta beban Kader aktif terhadap kapasitas.
2. **Fasilitator menerima:** sistem memeriksa status `menunggu`, kepemilikan permintaan, kapasitas (`jumlah Kader dengan pendampingan aktif < kapasitas`), dan cakupan rumpun Fasilitator mencakup rumpun minat Kader. Jika lolos, status menjadi `aktif`, `active_at` diisi, **satu siklus minat `aktif` dibuat untuk minat Kader**, riwayat penugasan dicatat, dan notifikasi "Permintaan diterima" dikirim ke Kader. Rencana Pengembangan belum dibuat; Fasilitator diminta memberi 3 penugasan.
3. **Fasilitator menolak:** wajib mengisi alasan (5–500 karakter); status menjadi `ditolak`; notifikasi dikirim ke Kader. Kader dapat memilih Fasilitator lain melalui layar status.
4. **Kader memilih Fasilitator lain setelah ditolak:** Kader memilih Fasilitator aktif lain yang kapasitasnya tersedia dan cakupan rumpunnya mencakup rumpun minat tersimpan atau "tanpa preferensi"; sistem membuat permintaan pendampingan baru (minat yang sudah tersimpan dipakai ulang) berstatus `menunggu` atau `belum_terhubung`. Bila tidak ada, permintaan baru `belum_terhubung`.
5. **Admin menugaskan permintaan nonaktif:** pada `menunggu`, `belum_terhubung`, atau `ditolak`, Admin memilih Fasilitator aktif yang kapasitasnya tersedia dan cakupan rumpunnya mencakup rumpun minat Kader. Status langsung menjadi `aktif` (`active_at` diisi, `assigned_by = admin`), siklus minat untuk minat Kader dibuat, dan notifikasi dikirim ke Kader dan Fasilitator.
6. **Admin mengalihkan pendampingan aktif:** Admin memilih Fasilitator aktif lain yang kapasitasnya tersedia, cakupan rumpunnya sesuai, dan berbeda dari saat ini, serta mengisi alasan (5–500 karakter). Status tetap `aktif`; `fasilitator_id` pada pendampingan diperbarui; seluruh 3 penugasan, sesi, siklus minat, rujukan, catatan pertemuan, refleksi & rencana aksi, dan asesmen tetap; riwayat penugasan mencatat aktor, waktu, Fasilitator lama/baru, dan alasan. Akses Fasilitator lama dicabut; Fasilitator baru memperoleh akses.
7. **Kader membatalkan permintaan:** hanya untuk pendampingan `menunggu`, `belum_terhubung`, atau `ditolak`; status menjadi `dibatalkan`; bila sebelumnya `menunggu`, Fasilitator mendapat notifikasi.
8. **Admin membatalkan permintaan nonaktif:** untuk `menunggu`, `belum_terhubung`, atau `ditolak`; wajib alasan (5–500 karakter); status menjadi `dibatalkan`; notifikasi dikirim ke Kader dan Fasilitator (bila ada).
9. **Admin mengakhiri pendampingan aktif:** wajib alasan (5–500 karakter); status pendampingan menjadi `diakhiri`; seluruh siklus minat `aktif` menjadi `diakhiri`; rujukan `menunggu`/`diterima` pada siklus tersebut otomatis `dibatalkan` dengan alasan sistem "pendampingan diakhiri"; seluruh catatan (penugasan, sesi, siklus, rujukan, catatan pertemuan, refleksi, asesmen) menjadi hanya-baca; notifikasi dikirim ke Kader dan Fasilitator.

#### Alur Alternatif
- **A1 — Kapasitas penuh atau cakupan rumpun tidak sesuai saat Fasilitator menekan Terima:** status berubah menjadi `belum_terhubung`; permintaan masuk antrean Admin; Kader melihat status terbaru.
- **A2 — Admin menugaskan permintaan `ditolak`/`belum_terhubung`:** langsung `aktif`; siklus minat dibuat; 3 penugasan belum ada dan siap diisi Fasilitator baru.
- **A3 — Pengalihan pendampingan saat sudah ada 3 penugasan/sesi/rujukan:** seluruh riwayat tetap; Fasilitator baru melihat data yang sama; Fasilitator lama kehilangan akses.
- **A4 — Admin mengakhiri pendampingan saat ada penugasan belum selesai atau rujukan terbuka:** penugasan/sesi/siklus/rujukan terkunci; rujukan terbuka `dibatalkan`; Kader tidak dapat memulai siklus baru karena pendampingan sudah `diakhiri`.

#### Alur Kesalahan / Pengecualian
- **E1 — Aksi pada status yang sudah berubah:** HTTP 409, pesan "Data sudah berubah. Muat ulang halaman lalu coba lagi."
- **E2 — Penolakan tanpa alasan atau pembatalan/pengakhiran Admin tanpa alasan:** validasi kolom; status tidak berubah.
- **E3 — Fasilitator tidak memenuhi syarat (tidak aktif, kapasitas penuh, atau cakupan rumpun tidak mencakup rumpun minat Kader):** tolak aksi; tampilkan alasan yang sesuai.
- **E4 — Admin mengalihkan ke Fasilitator yang sama:** tolak dengan pesan "Pilih Fasilitator yang berbeda."
- **E5 — Kader mengakhiri pendampingan aktif:** ditolak; hanya Admin yang dapat mengakhiri (FS-006).
- **E6 — Kader memilih Fasilitator lain saat pendampingan masih `menunggu`/`belum_terhubung`/`aktif`:** Kader harus membatalkan permintaan lebih dulu (jika nonaktif) atau meminta Admin mengalihkan; sistem menolak permintaan ganda.

#### Aturan Bisnis
- **FS002-R1:** Hanya Fasilitator yang dituju yang dapat menerima/menolak permintaan `menunggu`.
- **FS002-R2:** Fasilitator memenuhi syarat = akun `aktif` berperan Fasilitator, jumlah Kader dengan pendampingan `aktif` < kapasitas, dan cakupan rumpunnya memuat rumpun minat Kader. Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif; Admin mengatur cakupan rumpun Fasilitator.
- **FS002-R3:** Penugasan Admin atas permintaan nonaktif langsung mengaktifkan pendampingan tanpa persetujuan Fasilitator, tetapi tetap wajib memenuhi syarat kapasitas dan cakupan rumpun Kader.
- **FS002-R4:** Pengalihan pendampingan aktif wajib alasan dan Fasilitator baru yang memenuhi syarat kapasitas dan cakupan rumpun Kader; riwayat 3 penugasan, sesi, siklus, rujukan, catatan pertemuan, refleksi, dan asesmen tidak boleh dihapus.
- **FS002-R5:** Pembatalan oleh Admin hanya untuk pendampingan nonaktif dan wajib alasan; pembatalan oleh Kader hanya untuk pendampingan miliknya yang nonaktif.
- **FS002-R6:** Setiap perubahan status dan penugasan mencatat aktor, waktu, status asal/tujuan, dan alasan bila ada.
- **FS002-R7:** Pendampingan `aktif` hanya dapat berakhir melalui pengakhiran oleh Admin (`diakhiri`); siklus minat ditutup melalui FS-006.
- **FS002-R8:** Saat pendampingan menjadi `aktif`, sistem membuat satu siklus minat `aktif` untuk minat Kader dan tidak membuat rencana tujuan; Kader `siap_rujukan` awal = false dan 3 penugasan belum ada.
- **FS002-R9:** Satu Kader hanya boleh memiliki satu pendampingan berstatus `menunggu`, `belum_terhubung`, atau `aktif` (indeks unik aktif); riwayat pendampingan terminal tetap tersimpan.
- **FS002-R10:** Pengakhiran pendampingan oleh Admin membuat seluruh siklus minat aktif menjadi `diakhiri`, membatalkan rujukan terbuka, dan mengunci seluruh catatan.

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `alasan_penolakan` | teks | Ya saat Fasilitator menolak | 5–500 karakter | "Alasan penolakan wajib diisi (5–500 karakter)." |
| `fasilitator_id` (penugasan/pengalihan) | pilihan | Ya | Fasilitator `aktif`, kapasitas tersedia, cakupan rumpun mencakup rumpun minat Kader, berbeda saat pengalihan | "Fasilitator tidak memenuhi syarat." / "Pilih Fasilitator yang berbeda." |
| `alasan_pengalihan` | teks | Ya saat pengalihan | 5–500 karakter | "Alasan pengalihan wajib diisi (5–500 karakter)." |
| `alasan_pembatalan_admin` | teks | Ya saat Admin membatalkan | 5–500 karakter | "Alasan pembatalan wajib diisi (5–500 karakter)." |
| `alasan_pengakhiran` | teks | Ya saat Admin mengakhiri pendampingan | 5–500 karakter | "Alasan pengakhiran wajib diisi (5–500 karakter)." |
| `catatan_admin` | teks | Tidak | maks. 500 karakter (opsional pada penugasan) | "Catatan maksimal 500 karakter." |
| `pilihan_fasilitator_baru` | pilihan | Ya saat Kader memilih ulang | Fasilitator `aktif` dengan kapasitas tersedia dan cakupan rumpun sesuai atau kosong (tanpa preferensi) | "Fasilitator tidak memenuhi syarat." |

#### Keadaan Antarmuka
- **Memuat:** daftar permintaan dengan skeleton; tombol aksi nonaktif saat diproses.
- **Kosong:** Fasilitator tanpa permintaan → "Belum ada permintaan baru."; Admin tanpa antrean → "Tidak ada permintaan yang menunggu tindakan."
- **Kesalahan:** pesan di halaman/dialog; isian alasan tidak hilang bila validasi gagal.
- **Berhasil:** status baru tampil konsisten di daftar dan detail; notifikasi konteks terkait muncul; setelah penerimaan, daftar siklus minat Kader muncul di ruang kerja Fasilitator.
- **Hak akses:** Kader hanya dapat membatalkan permintaannya yang nonaktif dan memilih ulang Fasilitator setelah penolakan; Fasilitator hanya melihat permintaan yang ditujukan; Admin melihat semua dan aksi pengalihan/pengakhiran hanya untuk Admin.

#### Efek Samping
- Saat pendampingan menjadi `aktif`: membuat satu siklus minat `aktif` untuk minat Kader; **tidak** membuat rencana `draf`; tidak mengubah 3 penugasan/siap_rujukan.
- Saat Admin mengakhiri: seluruh siklus `aktif` menjadi `diakhiri`; rujukan terbuka `dibatalkan`; semua catatan terkunci; notifikasi ke Kader dan Fasilitator.
- Notifikasi dalam aplikasi: permintaan baru (Fasilitator), diterima/ditolak (Kader), pembatalan oleh Kader (Fasilitator), pembatalan oleh Admin (Kader dan Fasilitator), penugasan/pengalihan Admin (Kader, Fasilitator baru, dan Fasilitator lama saat pengalihan), pengakhiran Admin (Kader dan Fasilitator).
- Menulis riwayat penugasan/status.

#### Kriteria Penerimaan
- [ ] Hanya permintaan `menunggu` yang dapat diterima/ditolak oleh Fasilitator yang dituju.
- [ ] Kapasitas Kader aktif dan cakupan rumpun ditegakkan saat penerimaan, penugasan Admin, dan pengalihan; tidak ada pembatasan jumlah minat karena Kader hanya memiliki 1 minat.
- [ ] Kapasitas penuh atau cakupan rumpun yang tidak sesuai saat penerimaan mengubah status menjadi `belum_terhubung`.
- [ ] Penolakan, pembatalan Admin, pengalihan, dan pengakhiran wajib beralasan.
- [ ] Penerimaan/penugasan membuat pendampingan `aktif` dan satu siklus minat untuk minat Kader.
- [ ] Pengalihan memindahkan akses dan mempertahankan seluruh riwayat; pengakhiran mengunci seluruh catatan dan siklus aktif.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-002-01 | Permintaan `menunggu` untuk Fasilitator dengan kapasitas tersedia; Kader memilih 1 minat | Fasilitator menekan Terima | Status pendampingan `aktif`; 1 siklus minat `aktif` dibuat; Kader menerima notifikasi; tidak ada rencana draf |
| TC-002-02 | Fasilitator memiliki kapasitas 1 Kader aktif dan 2 permintaan `menunggu` | Fasilitator menerima permintaan pertama lalu mencoba menerima yang kedua | Permintaan pertama `aktif`; permintaan kedua menjadi `belum_terhubung` dan masuk antrean Admin |
| TC-002-03 | Permintaan `menunggu` | Fasilitator menolak tanpa alasan, lalu menolak dengan alasan; Kader memilih Fasilitator lain | Tanpa alasan ditolak validasi; dengan alasan status `ditolak` dan Kader dapat membuat permintaan baru ke Fasilitator lain |
| TC-002-04 | Permintaan `belum_terhubung`; Fasilitator memenuhi syarat | Admin menugaskan Fasilitator | Status langsung `aktif`; siklus minat dibuat; Kader dan Fasilitator mendapat notifikasi |
| TC-002-05 | Pendampingan `aktif` dengan 3 penugasan, sesi, siklus, rujukan, dan catatan pertemuan | Admin mengalihkan ke Fasilitator baru dengan alasan | Status tetap `aktif`; seluruh riwayat utuh; Fasilitator lama mendapat 403 saat mengakses; riwayat penugasan tercatat |
| TC-002-06 | Permintaan `menunggu` | Admin membatalkan tanpa alasan, lalu dengan alasan | Tanpa alasan ditolak; dengan alasan status `dibatalkan` dan Kader/Fasilitator mendapat notifikasi |
| TC-002-07 | Permintaan `menunggu` | Fasilitator dan Admin memproses aksi bersamaan | Hanya satu aksi berhasil; aksi lain mendapat 409 "Data sudah berubah…" |
| TC-002-08 | Pendampingan `aktif` dengan siklus aktif dan 1 rujukan `diterima` | Admin mengakhiri tanpa alasan, lalu dengan alasan | Tanpa alasan ditolak; dengan alasan pendampingan `diakhiri`, siklus `diakhiri`, rujukan `dibatalkan`, semua catatan terkunci, Kader/Fasilitator mendapat notifikasi |
| TC-002-09 | Permintaan `menunggu` untuk Fasilitator yang cakupannya tidak mencakup rumpun minat Kader; Admin menugaskan/mengalihkan ke Fasilitator lain | Admin mencoba menugaskan/mengalihkan ke Fasilitator yang cakupannya tidak sesuai, lalu ke Fasilitator yang sesuai | Percobaan pertama ditolak 422; percobaan kedua berhasil; permintaan tanpa kandidat tetap di antrean Admin |

---

### FS-003: Rencana Pengembangan: 3 Penugasan Kader

- **Terkait:** PR-003, BR-004
- **Aktor:** Fasilitator, Kader, Admin (baca)
- **Prakondisi:** Pendampingan berstatus `aktif`.

#### Alur Utama
1. Fasilitator membuka Rencana Pengembangan Kader pada pendampingan; sistem menampilkan penghitung "x/3 penugasan" dan daftar penugasan.
2. Fasilitator menambah penugasan (maksimal 3): judul, instruksi, hasil yang diharapkan, dan tenggat. Status awal `diberikan`, metadata dibuat oleh Fasilitator; Kader menerima notifikasi "Penugasan baru".
3. Selama status `diberikan`, Fasilitator dapat menyunting atau menghapus penugasan (slot dapat diisi lagi); begitu Kader mengirim hasil, isi penugasan terkunci.
4. Kader membuka penugasan `diberikan`/`revisi`, mengisi `catatan_kader` dan opsional `tautan_bukti`, lalu mengirim; status menjadi `dikumpulkan`; Fasilitator menerima notifikasi. Kader dapat menyunting kiriman selama status `dikumpulkan` atau `revisi`.
5. Fasilitator meninjau kiriman `dikumpulkan`:
   - **Terima:** status `diterima`; kiriman dan penugasan terkunci; Kader menerima notifikasi.
   - **Minta revisi:** wajib `umpan_balik`; status `revisi`; Kader menerima notifikasi dan dapat mengirim ulang (status kembali `dikumpulkan`).
6. Setiap perubahan status, kiriman, dan umpan balik dicatat (aktor, waktu); riwayat terlihat oleh Kader, Fasilitator, dan Admin.
7. Setelah ketiga penugasan berstatus `diterima`, sistem menetapkan `siap_rujukan = true` untuk Kader. Status ini bertahan untuk siklus berikutnya dan membuka pembuatan rujukan Mentor pada FS-005.

#### Alur Alternatif
- **A1 — Kader mengubah kiriman saat status `dikumpulkan`:** perubahan tersimpan; status tetap `dikumpulkan`; Fasilitator melihat kiriman terbaru.
- **A2 — Fasilitator menghapus penugasan `diberikan`:** slot kembali tersedia (jumlah <3) dan penugasan hilang dari daftar Kader; tidak diperbolehkan setelah `dikumpulkan`/`revisi`/`diterima`.
- **A3 — Fasilitator mengalihkan pendampingan:** seluruh penugasan dan riwayat tetap; Fasilitator baru dapat meninjau; status `siap_rujukan` tetap.
- **A4 — Admin mengakhiri pendampingan:** penugasan yang belum selesai tidak dapat ditambah/diubah; seluruh penugasan menjadi hanya-baca.
- **A5 — Kader memulai siklus minat baru:** tidak ada penugasan baru yang dibuat; `siap_rujukan` tetap; penugasan lama tetap menjadi riwayat pendampingan.
- **A6 — Kader belum mengirim penugasan hingga lewat tenggat:** penugasan ditandai lewat tenggat di dasbor; Kader tetap dapat mengirim; tidak ada penalti status otomatis selain tanda.

#### Alur Kesalahan / Pengecualian
- **E1 — Menambah penugasan ke-4:** ditolak dengan pesan "Maksimal 3 penugasan per Kader."
- **E2 — Menyunting/menghapus penugasan yang sudah dikirim Kader:** aksi tidak tersedia dan ditolak server dengan pesan "Penugasan sudah dikirim Kader dan tidak dapat diubah."
- **E3 — Judul/instruksi/hasil/tenggat tidak valid:** pesan per kolom; tidak ada perubahan.
- **E4 — Kader mengirim tanpa catatan atau tautan tidak valid:** pesan per kolom; status tidak berubah.
- **E5 — Fasilitator meminta revisi tanpa umpan balik:** pesan "Umpan balik revisi wajib diisi (5–500 karakter)."
- **E6 — Aksi pada pendampingan yang bukan milik Fasilitator atau tidak `aktif`:** ditolak 403/409.
- **E7 — Kader mencoba membuat, menyunting, menghapus, atau menerima penugasannya sendiri:** ditolak 403.

#### Aturan Bisnis
- **FS003-R1:** Satu pendampingan memiliki maksimal dan target tepat 3 penugasan Kader; tidak ada status draf/terbit dan tidak ada relasi per minat.
- **FS003-R2:** Hanya Fasilitator saat ini yang dapat membuat, menyunting, atau menghapus penugasan; hanya saat status `diberikan`.
- **FS003-R3:** Penghapusan hanya saat `diberikan`; setelah Kader mengirim, konten penugasan terkunci selamanya. Tidak ada penghapusan setelah `dikumpulkan`.
- **FS003-R4:** Kader hanya dapat mengirim penugasan miliknya saat status `diberikan`/`revisi`/`dikumpulkan`; kiriman wajib catatan 10–1000 karakter dan tautan opsional http/https maks. 500.
- **FS003-R5:** Fasilitator hanya dapat meninjau status `dikumpulkan`: menerima menjadi `diterima` atau meminta revisi dengan umpan balik 5–500 karakter menjadi `revisi`.
- **FS003-R6:** Ketiga penugasan `diterima` ⇒ `siap_rujukan = true`; nilai bertahan setelah tercapai dan tidak direset oleh siklus baru atau pengalihan.
- **FS003-R7:** Penugasan tidak diulang saat Kader memulai siklus baru; 3 penugasan tetap milik pendampingan/Kader.
- **FS003-R8:** Penugasan lewat tenggat (hari ini > tenggat dan status ≠ `diterima`) dan pendampingan aktif dengan <3 penugasan setelah 14 hari ditandai di dasbor.
- **FS003-R9:** Semua perubahan penugasan dicatat aktor dan waktu; riwayat dapat dibaca Kader, Fasilitator saat ini, dan Admin.
- **FS003-R10:** Pengalihan Fasilitator tidak mengubah penugasan; pengakhiran pendampingan mengunci seluruh penugasan.

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `judul` | teks | Ya | 5–120 karakter | "Judul penugasan wajib diisi (5–120 karakter)." |
| `instruksi` | teks | Ya | 10–1000 karakter | "Instruksi wajib diisi (10–1000 karakter)." |
| `hasil_diharapkan` | teks | Ya | 5–300 karakter | "Hasil yang diharapkan wajib diisi (5–300 karakter)." |
| `tenggat` | tanggal | Ya | Tanggal valid; tidak sebelum hari ini saat dibuat/diubah | "Tenggat tidak boleh sebelum hari ini." |
| `catatan_kader` | teks | Ya saat kirim | 10–1000 karakter | "Catatan hasil wajib diisi (10–1000 karakter)." |
| `tautan_bukti` | teks | Tidak | URL `http://` atau `https://`, maks. 500 karakter | "Tautan bukti harus berupa URL http atau https yang valid (maks. 500 karakter)." |
| `umpan_balik` | teks | Ya saat meminta revisi | 5–500 karakter | "Umpan balik revisi wajib diisi (5–500 karakter)." |
| `status_penugasan` | pilihan | Otomatis | `diberikan`, `dikumpulkan`, `revisi`, `diterima` | "Status penugasan tidak valid." |

#### Keadaan Antarmuka
- **Memuat:** daftar penugasan dengan skeleton; tombol aksi nonaktif saat diproses.
- **Kosong:** Fasilitator → "Belum ada penugasan. Berikan 3 penugasan untuk Kader ini."; Kader → "Belum ada penugasan. Fasilitator akan memberikan 3 penugasan."
- **Kesalahan:** pesan per kolom; konflik 409 dengan tombol "Muat ulang".
- **Berhasil:** penghitung "x/3", status penugasan, umpan balik, dan status `siap_rujukan` tampil.
- **Hak akses:** Fasilitator saat ini dapat membuat/menilai/menyunting saat `diberikan`; Kader dapat mengirim/menyunting kiriman; Admin hanya-baca.

#### Efek Samping
- Notifikasi ke Kader saat penugasan diberikan, diminta revisi, atau diterima; notifikasi ke Fasilitator saat Kader mengirim atau mengirim ulang penugasan.
- Menetapkan `siap_rujukan = true` saat ketiga penugasan diterima.
- Mencatat riwayat perubahan status/kiriman; memicu tanda "3 penugasan belum lengkap" dan "penugasan lewat tenggat" di dasbor.

#### Kriteria Penerimaan
- [ ] Maksimal/target 3 penugasan per pendampingan Kader; penugasan ke-4 ditolak.
- [ ] Fasilitator dapat membuat/menyunting/menghapus hanya saat `diberikan`; setelah dikirim Kader, konten terkunci.
- [ ] Kader dapat mengirim catatan + tautan bukti dan menerima notifikasi; Fasilitator dapat menerima atau meminta revisi beralasan.
- [ ] Setelah 3 penugasan diterima, `siap_rujukan = true`; nilai bertahan untuk siklus berikutnya.
- [ ] Penugasan lewat tenggat dan ketidaklengkapan 3 penugasan setelah 14 hari ditandai di dasbor.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-003-01 | Pendampingan `aktif` | Fasilitator menambah 3 penugasan valid lalu mencoba menambah yang ke-4 | Tiga penugasan tersimpan; penugasan ke-4 ditolak; Kader menerima notifikasi tiap penugasan |
| TC-003-02 | Penugasan `diberikan`, lalu `dikumpulkan` | Fasilitator menyunting/menghapus saat `diberikan`; lalu mencoba menyunting setelah Kader mengirim | Saat `diberikan` berhasil; setelah dikirim aksi ditolak |
| TC-003-03 | Penugasan `diberikan` | Kader mengirim tanpa catatan, lalu dengan tautan tidak valid, lalu dengan data valid | Dua percobaan pertama ditolak; data valid membuat status `dikumpulkan` dan notifikasi Fasilitator |
| TC-003-04 | Penugasan `dikumpulkan` | Fasilitator minta revisi tanpa umpan balik, lalu dengan umpan balik; Kader mengirim ulang; Fasilitator menerima | Tanpa umpan balik ditolak; dengan umpan balik status `revisi`; kiriman ulang `dikumpulkan`; penerimaan `diterima` dan terkunci |
| TC-003-05 | Kader memiliki 2 penugasan diterima dan 1 dikumpulkan | Fasilitator menerima penugasan terakhir; Kader memulai siklus minat baru | `siap_rujukan = true`; rujukan Mentor terbuka; siklus baru tidak membuat penugasan baru |
| TC-003-06 | Penugasan lewat tenggat belum diterima; atau pendampingan aktif 15 hari dengan 2 penugasan | Dasbor dibuka | Penugasan lewat tenggat dan "3 penugasan belum lengkap" ditandai; tenggat lampau ditolak saat dibuat |
| TC-003-07 | Pendampingan `aktif` dengan penugasan dan riwayat | Admin mengalihkan Fasilitator lalu mengakhiri pendampingan | Pengalihan mempertahankan penugasan; pengakhiran mengunci seluruh penugasan |

---

### FS-004: Sesi Pendampingan & Refleksi

- **Terkait:** PR-004, BR-005
- **Aktor:** Fasilitator, Kader, Admin (baca)
- **Prakondisi:** Pendampingan berstatus `aktif`; Fasilitator saat ini adalah pengguna yang bertindak. Sesi berlaku untuk hubungan Kader–Fasilitator, bukan per minat.

#### Alur Utama
1. Fasilitator membuka "Catat sesi" pada pendampingan Kader binaannya dan mengisi tanggal sesi, moda (`luring`/`daring`), topik, catatan pembahasan, serta opsional tindak lanjut dan tanggal sesi berikutnya.
2. Sistem memvalidasi (tanggal tidak di masa depan; tanggal sesi berikutnya harus di masa depan bila diisi). Setelah tersimpan, catatan muncul di linimasa sesi (urut tanggal sesi terbaru) dan Kader menerima notifikasi "Catatan sesi baru".
3. Kader membuka catatan sesi dan dapat menambahkan satu refleksi (maks. 500 karakter) pada sesi tersebut; refleksi dapat disunting Kader.
4. Fasilitator dapat menyunting catatan sesi. Sistem menandai "disunting" beserta waktu suntingan terakhir. Catatan sesi tidak dapat dihapus.
5. Tanggal sesi terakhir dihitung dari tanggal sesi terbaru; bila tidak ada sesi, acuannya tanggal pendampingan aktif. Tanda "tanpa sesi >30 hari" muncul di dasbor Admin dan Fasilitator bila ambang terlewati.

#### Alur Alternatif
- **A1 — Kader menulis refleksi pada sesi yang sudah disunting Fasilitator:** refleksi tetap tampil dengan penanda suntingan.
- **A2 — Fasilitator menyunting tanggal sesi:** tanggal sesi terbaru dan tanda >30 hari dihitung ulang setelah simpan.
- **A3 — Pendampingan dialihkan ke Fasilitator baru:** Fasilitator baru dapat melihat seluruh catatan sesi; Fasilitator lama kehilangan akses.
- **A4 — Pendampingan diakhiri Admin:** seluruh catatan sesi menjadi hanya-baca.

#### Alur Kesalahan / Pengecualian
- **E1 — Tanggal sesi di masa depan:** "Tanggal sesi tidak boleh di masa depan."
- **E2 — Tanggal sesi berikutnya tidak di masa depan:** "Tanggal sesi berikutnya harus di masa depan."
- **E3 — Sesi dicatat untuk pendampingan yang tidak aktif atau bukan binaan:** ditolak 403/409.
- **E4 — Kader mencoba menghapus sesi, mencatat sesi, atau mengirim refleksi kedua:** aksi tidak tersedia dan ditolak server.
- **E5 — Fasilitator mencoba menghapus sesi:** aksi tidak tersedia dan ditolak server.

#### Aturan Bisnis
- **FS004-R1:** Hanya Fasilitator yang saat ini ditugaskan yang dapat membuat dan menyunting catatan sesi.
- **FS004-R2:** Tanggal sesi ≤ hari ini (WIB); tanggal sesi berikutnya > hari ini bila diisi.
- **FS004-R3:** Satu sesi memiliki maksimal satu refleksi Kader; refleksi hanya dapat dibuat/diedit oleh Kader terkait.
- **FS004-R4:** Catatan sesi tidak dapat dihapus; suntingan tidak menghapus nilai lama dari jejak audit perubahan.
- **FS004-R5:** Catatan sesi, refleksi, dan suntingan hanya dapat dilihat Kader terkait, Fasilitator saat ini, dan Admin.
- **FS004-R6:** Jumlah sesi per bulan dihitung berdasarkan `session_date` (tanggal WIB) per pendampingan untuk pelaporan BO-003.
- **FS004-R7:** Sesi tidak terikat pada siklus minat; siklus minat Kader memakai catatan sesi pendampingan yang sama.

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `tanggal_sesi` | tanggal | Ya | Tidak di masa depan | "Tanggal sesi tidak boleh di masa depan." |
| `moda` | pilihan | Ya | `luring` atau `daring` | "Moda sesi tidak valid." |
| `topik` | teks | Ya | 3–150 karakter | "Topik wajib diisi (3–150 karakter)." |
| `catatan_pembahasan` | teks | Ya | 10–3000 karakter | "Catatan pembahasan wajib diisi (10–3000 karakter)." |
| `tindak_lanjut` | teks | Tidak | maks. 1000 karakter | "Tindak lanjut maksimal 1000 karakter." |
| `tanggal_sesi_berikutnya` | tanggal | Tidak | Jika diisi, harus > hari ini | "Tanggal sesi berikutnya harus di masa depan." |
| `refleksi_kader` | teks | Tidak | maks. 500 karakter; satu per sesi | "Refleksi maksimal 500 karakter." |

#### Keadaan Antarmuka
- **Memuat:** linimasa sesi dengan skeleton; tombol simpan nonaktif saat memproses.
- **Kosong:** belum ada sesi → "Belum ada catatan sesi."; belum ada refleksi → "Belum ada refleksi."
- **Kesalahan:** pesan per kolom; data lain di formulir dipertahankan.
- **Berhasil:** catatan muncul di linimasa; tanda "disunting" tampil bila relevan; notifikasi terkirim.
- **Hak akses:** tombol Catat/Sunting sesi hanya untuk Fasilitator saat ini; tombol refleksi hanya untuk Kader; Admin hanya-baca.

#### Efek Samping
- Notifikasi "Catatan sesi baru" ke Kader setiap catatan sesi dibuat.
- Memperbarui tanggal sesi terakhir dan tanda "tanpa sesi >30 hari" di dasbor.
- Mencatat jejak audit suntingan sesi dan refleksi.

#### Kriteria Penerimaan
- [ ] Fasilitator saat ini dapat mencatat sesi dengan validasi tanggal dan kolom.
- [ ] Kader dapat membaca catatan dan menambahkan tepat satu refleksi per sesi.
- [ ] Fasilitator dapat menyunting catatan; suntingan ditandai; tidak ada penghapusan.
- [ ] Tanda "tanpa sesi >30 hari" dihitung dari tanggal sesi terakhir atau tanggal pendampingan aktif.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-004-01 | Pendampingan `aktif` tanpa sesi | Fasilitator menyimpan sesi valid | Sesi tersimpan dan tampil di linimasa; Kader mendapat notifikasi |
| TC-004-02 | Formulir sesi | Fasilitator mengisi tanggal besok atau mengosongkan topik/catatan | Validasi menolak dengan pesan kolom; tidak ada sesi tersimpan |
| TC-004-03 | Sesi tersimpan | Kader menambahkan refleksi, menyuntingnya, lalu mencoba menambah refleksi kedua | Refleksi pertama tersimpan dan dapat disunting; percobaan refleksi kedua ditolak |
| TC-004-04 | Sesi tersimpan | Fasilitator menyunting catatan; mencoba menghapus | Suntingan tersimpan dengan tanda "disunting" dan waktu; aksi hapus tidak tersedia/ditolak |
| TC-004-05 | Pendampingan `aktif`; sesi terakhir 31 hari lalu, atau belum ada sesi dan aktif 31 hari lalu | Dasbor Admin/Fasilitator dibuka | Pendampingan ditandai "tanpa sesi >30 hari" |

---

### FS-005: Rujukan ke Mentor, Catatan Pertemuan, & Refleksi Kader

- **Terkait:** PR-005, BR-006
- **Aktor:** Fasilitator, Mentor, Kader, Admin (baca)
- **Prakondisi:** Pendampingan `aktif`; siklus minat `aktif`; Kader `siap_rujukan = true`; setiap rumpun memiliki sedikitnya satu Mentor `aktif`; terdapat Mentor `aktif` yang memiliki minat keahlian di rumpun yang sama dengan minat siklus.

#### Alur Utama
1. Fasilitator membuka formulir rujukan pada siklus minat. Tombol "Buat rujukan" hanya aktif bila Kader `siap_rujukan`; daftar Mentor berisi Mentor `aktif` yang memiliki minat keahlian di rumpun yang sama dengan minat siklus. Mentor dengan minat keahlian persis minat siklus diurutkan lebih dulu dengan label "Minat sama", lalu Mentor satu rumpun lainnya dengan label "Satu rumpun". Daftar menampilkan nama, minat keahlian, organisasi/jabatan, dan kontak Mentor (hanya terlihat Admin/Fasilitator).
2. Fasilitator memilih Mentor, mengisi alasan/kebutuhan (5–500 karakter), opsional catatan untuk Mentor (maks. 500 karakter), dan mencentang persetujuan Kader bahwa nama, minat dan rumpun, motivasi, serta tujuan awal boleh dibagikan kepada Mentor.
3. Sistem membuat rujukan berstatus `menunggu` dan mengirim notifikasi ke Mentor. Sistem menolak bila sudah ada rujukan `menunggu`/`diterima` untuk Mentor dan siklus yang sama.
4. Mentor melihat rujukan `menunggu` beserta konteks Kader (nama, minat dan rumpun, motivasi, tujuan awal, alasan/kebutuhan, catatan Fasilitator) tanpa NIM dan nomor WhatsApp. Mentor dapat menerima atau menolak dengan alasan (5–500 karakter).
5. Jika Mentor menolak: status `ditolak`; notifikasi ke Fasilitator dan Kader; rujukan selesai.
6. Jika Mentor menerima: status `diterima`; notifikasi ke Fasilitator dan Kader. Sistem tidak pernah menampilkan kontak Mentor kepada Kader. Fasilitator melihat kontak Mentor dan memberikannya kepada Kader di luar platform.
7. Selama status `diterima`, Mentor dapat menambah beberapa **catatan pertemuan**: tanggal pertemuan (tidak di masa depan), catatan/arahan (5–1000 karakter), opsional tanggal pertemuan berikutnya (harus di masa depan). Mentor dapat menyunting catatan; catatan tidak dapat dihapus. Setiap catatan baru mengirim notifikasi ke Kader dan Fasilitator.
8. Mentor menandai rujukan `selesai` hanya jika sudah ada sedikitnya satu catatan pertemuan dan mengisi `catatan_hasil` wajib (5–1000 karakter). Status `selesai`; notifikasi "Rujukan selesai" dikirim ke Fasilitator dan Kader. Seluruh catatan pertemuan dan hasil menjadi hanya-baca.
9. Setelah rujukan `selesai`, Kader dapat mengirim satu **refleksi dan rencana aksi**: `isi` refleksi (5–500 karakter) dan `rencana_aksi` 1–3 langkah, masing-masing `tindakan` (5–200 karakter) dan `tenggat` (tanggal ≥ hari ini). Pengiriman memicu notifikasi ke Fasilitator; Kader dapat menyuntingnya selama siklus minat `aktif`.
10. Fasilitator dapat membatalkan rujukan `menunggu` atau `diterima` dengan alasan (5–500 karakter); status `dibatalkan`; notifikasi ke Fasilitator, Mentor, dan Kader. Kader tidak dapat mengubah status rujukan; catatan pertemuan yang sudah ada tetap dapat dibaca.
11. Kader, Fasilitator saat ini, dan Admin dapat membaca seluruh catatan pertemuan Mentor dan catatan hasil; tidak ada catatan internal yang disembunyikan dari Kader. Kontak Mentor tetap tidak dikirim ke Kader.

#### Alur Alternatif
- **A1 — Kader belum `siap_rujukan`:** tombol buat rujukan nonaktif dengan pesan "Selesaikan 3 penugasan terlebih dahulu."; backend menolak dengan 409 `BELUM_SIAP_RUJUKAN`.
- **A2 — Tidak ada Mentor aktif untuk rumpun minat siklus:** tombol buat rujukan nonaktif dengan pesan "Belum ada Mentor aktif untuk rumpun ini."; Fasilitator mencatat kebutuhan pada tindak lanjut sesi; Admin melihat kekurangan Mentor per rumpun di dasbor.
- **A3 — Fasilitator mencoba membuat rujukan kedua berstatus `menunggu`/`diterima` ke Mentor yang sama pada siklus yang sama:** ditolak dengan pesan "Masih ada rujukan aktif untuk Mentor ini pada siklus minat tersebut."
- **A4 — Rujukan pertama sudah `selesai`, lalu Fasilitator membuat rujukan tambahan ke Mentor lain pada siklus yang sama:** diizinkan bila siklus masih `aktif` dan Kader tetap `siap_rujukan`; satu rujukan aktif per Mentor per siklus.
- **A5 — Kader ingin mengubah refleksi/rencana aksi sebelum siklus ditutup:** dapat menyunting selama siklus `aktif`; setelah siklus `selesai`/`diakhiri` atau pendampingan `diakhiri` menjadi hanya-baca.
- **A6 — Mentor ingin menambah pertemuan lagi setelah sempat menutup:** rujukan yang sudah `selesai` tidak dapat dibuka kembali; Fasilitator dapat membuat rujukan baru ke Mentor yang sama bila siklus masih `aktif` (satu rujukan aktif per Mentor).
- **A7 — Pendampingan dialihkan:** Fasilitator baru dapat melihat seluruh riwayat rujukan, catatan pertemuan, refleksi, dan kontak Mentor; Fasilitator lama kehilangan akses. Kader tetap tidak melihat kontak Mentor.

#### Alur Kesalahan / Pengecualian
- **E1 — Belum `siap_rujukan`:** 409 `BELUM_SIAP_RUJUKAN`, pesan "Selesaikan 3 penugasan terlebih dahulu."
- **E2 — Persetujuan Kader tidak dicentang:** "Persetujuan Kader wajib dicentang sebelum rujukan dibuat."
- **E3 — Mentor tidak lagi aktif atau tidak memiliki minat keahlian di rumpun siklus saat disimpan:** "Mentor tidak lagi memenuhi syarat."
- **E4 — Aksi pada rujukan yang sudah berstatus terminal:** 409 "Data sudah berubah. Muat ulang halaman lalu coba lagi."
- **E5 — Mentor menolak tanpa alasan atau Fasilitator membatalkan tanpa alasan:** ditolak validasi.
- **E6 — Mentor menandai `selesai` tanpa catatan hasil:** "Catatan hasil wajib diisi (5–1000 karakter)."
- **E7 — Mentor menandai `selesai` tanpa catatan pertemuan:** "Tambahkan minimal satu catatan pertemuan sebelum menutup rujukan."
- **E8 — Mentor menambah/menyunting catatan pertemuan saat rujukan bukan `diterima`:** 409; catatan tidak dapat dihapus.
- **E9 — Tanggal pertemuan di masa depan atau tanggal pertemuan berikutnya tidak di masa depan:** ditolak validasi.
- **E10 — Kader mengirim refleksi sebelum rujukan `selesai`:** 409 `REFERRAL_NOT_DONE`, pesan "Refleksi dapat diisi setelah rujukan selesai."
- **E11 — Rencana aksi kosong atau lebih dari 3 langkah, atau tenggat lampau:** "Isi 1–3 langkah rencana aksi; tenggat tidak boleh sebelum hari ini."
- **E12 — Mentor mencoba menerima/menolak rujukan milik Mentor lain:** ditolak 403.

#### Aturan Bisnis
- **FS005-R1:** Hanya Fasilitator saat ini pada pendampingan `aktif` yang dapat membuat/membatalkan rujukan untuk siklus minat `aktif`; Kader harus `siap_rujukan`.
- **FS005-R2:** Mentor yang dirujuk harus akun `aktif` berperan Mentor dan memiliki minat keahlian di rumpun yang sama dengan minat siklus. Cakupan rumpun Mentor diturunkan dari minat keahliannya; setiap rumpun wajib memiliki sedikitnya satu Mentor aktif. Mentor dengan minat keahlian persis minat siklus diprioritaskan pada daftar pilihan.
- **FS005-R3:** Rujukan wajib memiliki persetujuan Kader; data yang dibagikan ke Mentor terbatas pada nama, minat dan rumpun, motivasi, tujuan awal, alasan/kebutuhan, dan catatan Fasilitator; NIM dan nomor WhatsApp Kader tidak pernah dibagikan.
- **FS005-R4:** Kontak Mentor hanya terlihat oleh Admin dan Fasilitator saat ini (pada pilihan Mentor dan detail rujukan), serta Mentor pada profilnya sendiri; Kader tidak pernah melihat kontak Mentor di halaman, dasbor, notifikasi, atau ekspor untuk peran lain.
- **FS005-R5:** Transisi status rujukan: `menunggu` → `diterima`/`ditolak`/`dibatalkan`; `diterima` → `selesai`/`dibatalkan`; `selesai` dan `ditolak` terminal. Pembatalan dapat dilakukan Fasilitator saat ini kapan saja pada `menunggu`/`diterima` dengan alasan; penutupan otomatis oleh sistem saat siklus/pendampingan ditutup.
- **FS005-R6:** Selama `diterima`, Mentor dapat menambah dan menyunting catatan pertemuan (minimal 1, tanpa batas atas); catatan pertemuan terlihat oleh Mentor, Kader, Fasilitator saat ini, dan Admin; tidak ada catatan internal tersembunyi.
- **FS005-R7:** Menutup rujukan (`selesai`) mensyaratkan sedikitnya satu catatan pertemuan dan catatan hasil; setelah `selesai`, seluruh catatan pertemuan dan hasil terkunci.
- **FS005-R8:** Kader dapat membuat satu refleksi dan rencana aksi per rujukan `selesai` (1–3 langkah dengan tenggat); terlihat oleh Kader, Fasilitator saat ini, dan Admin; wajib terisi sebelum siklus minat dapat ditutup.
- **FS005-R9:** Rujukan `menunggu` >3 hari kerja ditandai di dasbor Admin/Fasilitator dan memicu notifikasi Admin (FS-009).
- **FS005-R10:** Menutup siklus minat (`selesai`) atau mengakhiri pendampingan (`diakhiri`) otomatis membatalkan rujukan `menunggu`/`diterima` pada siklus tersebut dengan alasan sistem; catatan yang sudah ada tetap tersimpan dan hanya-baca.
- **FS005-R11:** Keputusan `diterima`/`ditolak` hanya oleh Mentor yang dirujuk; pembatalan hanya oleh Fasilitator saat ini atau sistem; Kader tidak dapat mengubah status rujukan.
- **FS005-R12:** Setiap perubahan status, catatan pertemuan, catatan hasil, dan refleksi/rencana aksi mencatat aktor dan waktu; riwayat terlihat oleh pihak berwenang.

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `mentor_id` | pilihan | Ya | Mentor `aktif`, memiliki minat keahlian di rumpun yang sama dengan minat siklus (minat persis diprioritaskan), tidak ada rujukan aktif duplikat | "Mentor tidak lagi memenuhi syarat." / "Masih ada rujukan aktif untuk Mentor ini pada siklus minat tersebut." |
| `alasan_kebutuhan` | teks | Ya | 5–500 karakter | "Alasan/kebutuhan wajib diisi (5–500 karakter)." |
| `catatan_untuk_mentor` | teks | Tidak | maks. 500 karakter | "Catatan untuk Mentor maksimal 500 karakter." |
| `persetujuan_kader` | boolean | Ya | Harus `true` | "Persetujuan Kader wajib dicentang sebelum rujukan dibuat." |
| `alasan_penolakan` | teks | Ya saat Mentor menolak | 5–500 karakter | "Alasan penolakan wajib diisi (5–500 karakter)." |
| `alasan_pembatalan` | teks | Ya saat Fasilitator membatalkan | 5–500 karakter | "Alasan pembatalan wajib diisi (5–500 karakter)." |
| `tanggal_pertemuan` | tanggal | Ya saat menambah catatan pertemuan | Tidak di masa depan | "Tanggal pertemuan tidak boleh di masa depan." |
| `catatan_pertemuan` | teks | Ya saat menambah catatan pertemuan | 5–1000 karakter | "Catatan pertemuan wajib diisi (5–1000 karakter)." |
| `tanggal_pertemuan_berikutnya` | tanggal | Tidak | Jika diisi, harus > hari ini | "Tanggal pertemuan berikutnya harus di masa depan." |
| `catatan_hasil` | teks | Ya saat menutup rujukan | 5–1000 karakter | "Catatan hasil wajib diisi (5–1000 karakter)." |
| `refleksi_isi` | teks | Ya saat refleksi dikirim | 5–500 karakter | "Refleksi wajib diisi (5–500 karakter)." |
| `rencana_aksi` | daftar | Ya saat refleksi dikirim | 1–3 item; tiap item `tindakan` 5–200 karakter dan `tenggat` tanggal ≥ hari ini | "Isi 1–3 langkah rencana aksi; tenggat tidak boleh sebelum hari ini." |

#### Keadaan Antarmuka
- **Memuat:** daftar Mentor dan detail rujukan dengan skeleton; tombol aksi nonaktif saat memproses.
- **Kosong:** Kader belum siap rujukan → tombol nonaktif dengan pesan "Selesaikan 3 penugasan terlebih dahulu."; belum ada Mentor untuk rumpun siklus → pesan "Belum ada Mentor aktif untuk rumpun ini." dan panduan menghubungi Admin; belum ada rujukan → "Belum ada rujukan Mentor."; belum ada catatan pertemuan → "Belum ada catatan pertemuan."
- **Kesalahan:** pesan per kolom/dialog; isian tidak hilang bila validasi gagal.
- **Berhasil:** status terbaru tampil; catatan pertemuan muncul di linimasa; refleksi dan rencana aksi tersimpan; notifikasi konteks terkirim.
- **Hak akses & privasi:** Kader tidak pernah melihat kolom kontak Mentor (tidak dikirim backend); tombol buat/batal rujukan hanya untuk Fasilitator saat ini; tombol terima/tolak, tambah/sunting catatan pertemuan, dan tutup hanya untuk Mentor yang dirujuk; form refleksi/rencana aksi hanya untuk Kader; Admin hanya-baca.

#### Efek Samping
- Notifikasi dalam aplikasi: rujukan baru (Mentor); diterima/ditolak (Fasilitator dan Kader); catatan pertemuan baru (Kader dan Fasilitator); rujukan selesai (Fasilitator dan Kader); refleksi dan rencana aksi dikirim (Fasilitator); dibatalkan (Fasilitator, Mentor, Kader).
- Menulis riwayat status rujukan, catatan pertemuan, dan refleksi (aktor, waktu).
- Mencatat tanda rujukan `menunggu` >3 hari kerja dan tanda rujukan `selesai` belum direfleksikan.
- Pembatalan otomatis rujukan terbuka saat siklus/pendampingan ditutup.

#### Kriteria Penerimaan
- [ ] Rujukan hanya dapat dibuat oleh Fasilitator saat ini untuk siklus minat `aktif` dan Kader `siap_rujukan`; rujukan kedua ke Mentor yang sama saat masih aktif ditolak.
- [ ] Pilihan Mentor hanya memuat Mentor aktif satu rumpun dengan minat siklus; Mentor dengan minat keahlian persis ditampilkan lebih dulu dan diberi label "Minat sama"; Mentor beda rumpun ditolak server.
- [ ] Persetujuan Kader wajib; konteks yang dilihat Mentor tidak memuat NIM/WhatsApp Kader.
- [ ] Kontak Mentor terlihat oleh Admin dan Fasilitator, tidak pernah oleh Kader.
- [ ] Selama `diterima`, Mentor dapat menambah beberapa catatan pertemuan yang dapat dibaca Kader, Fasilitator, dan Admin; catatan tidak dapat dihapus.
- [ ] Rujukan hanya dapat ditutup dengan minimal satu catatan pertemuan dan catatan hasil; setelah itu catatan terkunci.
- [ ] Kader hanya dapat mengirim refleksi dan rencana aksi (1–3 langkah) setelah rujukan `selesai`; syarat penutupan siklus terpenuhi setelahnya.
- [ ] Rujukan `menunggu` >3 hari kerja ditandai dan memicu notifikasi Admin; rujukan terbuka otomatis dibatalkan saat siklus/pendampingan ditutup.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-005-01 | Pendampingan `aktif` dengan 2 penugasan diterima dan 1 belum; lalu ketiganya diterima | Fasilitator mencoba membuat rujukan sebelum dan sesudah 3 penugasan diterima | Sebelumnya ditolak 409 `BELUM_SIAP_RUJUKAN`; setelahnya formulir rujukan aktif |
| TC-005-02 | Kader `siap_rujukan`; siklus aktif; Mentor aktif satu rumpun | Fasilitator mengirim tanpa centang persetujuan, lalu dengan Mentor beda rumpun, lalu data valid dengan Mentor satu rumpun; mencoba rujukan kedua ke Mentor sama | Dua percobaan pertama ditolak; data valid membuat rujukan `menunggu` dan notifikasi Mentor; duplikat aktif ditolak; Mentor minat persis tampil sebelum Mentor satu rumpun lain |
| TC-005-03 | Rujukan `menunggu` | Mentor menolak tanpa alasan lalu dengan alasan; atau menerima rujukan | Penolakan tanpa alasan ditolak validasi; dengan alasan `ditolak` dan notifikasi Fasilitator/Kader; penerimaan `diterima` dan kontak terlihat Admin/Fasilitator, tidak Kader |
| TC-005-04 | Rujukan `diterima` | Mentor menambah 2 catatan pertemuan dengan tanggal berbeda dan menyunting salah satunya; Kader/Fasilitator/Admin membuka detail; Mentor mencoba menambah saat `selesai` | Kedua catatan tersimpan dan terbaca semua peran terkait; Kader tidak melihat kontak; suntingan tercatat; setelah `selesai` tidak dapat menambah |
| TC-005-05 | Rujukan `diterima` tanpa catatan pertemuan; lalu ada 1 catatan tetapi tanpa catatan hasil; lalu dengan catatan hasil | Mentor mencoba menandai `selesai` pada ketiga kondisi | Dua percobaan pertama ditolak dengan pesan yang sesuai; ketiga berhasil `selesai`, catatan terkunci, notifikasi terkirim |
| TC-005-06 | Rujukan belum `selesai`; lalu `selesai` | Kader mencoba mengirim refleksi sebelum selesai; setelah selesai mengirim refleksi + 3 langkah; mencoba 0 langkah/4 langkah/tenggat lampau; menyunting saat siklus aktif dan setelah siklus selesai | Sebelum selesai ditolak `REFERRAL_NOT_DONE`; refleksi valid tersimpan dan Fasilitator mendapat notifikasi; variasi tidak valid ditolak; suntingan saat aktif berhasil, setelah siklus selesai ditolak |
| TC-005-07 | Rujukan `menunggu` berumur 4 hari kerja; atau siklus memiliki rujukan A `selesai` dan rujukan B `diterima` | Admin membuka dasbor; Fasilitator menutup siklus | Rujukan A (menunggu) ditandai dan memicu notifikasi Admin; penutupan siklus membatalkan rujukan B dengan alasan sistem; catatan rujukan B tetap tersimpan |
| TC-005-08 | Siklus aktif tanpa Mentor aktif untuk rumpunnya | Fasilitator membuka formulir rujukan | Tombol nonaktif dengan pesan "Belum ada Mentor aktif untuk rumpun ini."; tidak ada rujukan dibuat |

---

### FS-006: Asesmen Diri Kompetensi & Siklus Minat

- **Terkait:** PR-006, BR-007
- **Aktor:** Kader, Fasilitator, Admin
- **Prakondisi:** Pendampingan `aktif`; siklus minat `aktif`. Asesmen awal tersedia sejak siklus aktif; asesmen akhir tersedia setelah tinjauan akhir siklus dibuka.

#### Alur Utama
1. Saat pendampingan menjadi `aktif`, sistem membuat satu siklus minat `aktif` untuk minat Kader; `active_at` siklus diisi. Kader mengisi asesmen awal siklus: menilai setiap kompetensi target minat dengan bilangan bulat 1–5 dan opsional komentar (maks. 500 karakter), lalu mengirim.
2. Asesmen awal dapat disunting Kader selama 7 hari kalender sejak pengiriman pertama (`submitted_at`), lalu terkunci. Tenggat pengiriman adalah 7 hari sejak `active_at` siklus; bila lewat dan belum dikirim, ditandai "asesmen awal terlambat".
3. Fasilitator dapat membuka tinjauan akhir siklus untuk siklus `aktif` hanya jika asesmen awal sudah dikirim, Kader `siap_rujukan`, dan sedikitnya satu rujukan Mentor pada siklus itu berstatus `selesai` yang refleksi serta rencana aksi Kader-nya sudah terisi. Saat dibuka, `review_opened_at` diisi, notifikasi dikirim ke Kader, dan asesmen akhir menjadi tersedia (tenggat 14 hari sejak `review_opened_at`).
4. Kader mengirim asesmen akhir dengan skala dan ketentuan sunting yang sama (sunting 7 hari sejak pengiriman, terkunci setelahnya). Bila lewat tenggat dan belum dikirim, ditandai "asesmen akhir terlambat".
5. Fasilitator mengisi komentar tinjauan (5–500 karakter) lalu menutup tinjauan. Bila asesmen akhir belum dikirim, sistem menampilkan peringatan konfirmasi "Asesmen akhir Kader belum dikirim. Menutup tinjauan akan membuat asesmen akhir tidak dapat diisi."; Fasilitator dapat membatalkan atau melanjutkan.
6. Menutup tinjauan menetapkan siklus minat `selesai`; mengunci rujukan, catatan pertemuan, refleksi/rencana aksi, dan asesmen pada siklus itu. Rujukan lain yang masih `menunggu`/`diterima` pada siklus tersebut otomatis `dibatalkan` dengan alasan sistem "siklus minat ditutup".
7. Sistem menampilkan perbandingan skor awal dan akhir per kompetensi kepada Kader, Fasilitator saat ini, dan Admin. Selisih ≥ +1 dihitung peningkatan.
8. Siklus tidak memiliki tanggal kedaluwarsa tetap. Setelah siklus `selesai` atau `diakhiri` dan pendampingan masih `aktif`, Kader dapat memulai siklus baru untuk minat yang sama (satu siklus aktif per minat), dengan asesmen awal baru; 3 penugasan dan `siap_rujukan` tidak diulang.

#### Alur Alternatif
- **A1 — Kader belum mengirim asesmen awal:** tombol buka tinjauan nonaktif dengan pesan "Asesmen awal Kader belum dikirim."
- **A2 — Kader belum `siap_rujukan`:** tombol buka tinjauan nonaktif dengan pesan "Kader belum menyelesaikan 3 penugasan."
- **A3 — Belum ada rujukan `selesai` yang refleksi dan rencana aksi Kader-nya terisi:** tombol buka tinjauan nonaktif dengan pesan "Selesaikan minimal satu rujukan Mentor dan refleksi Kader sebelum menutup siklus."
- **A4 — Admin mengakhiri pendampingan aktif lebih awal:** wajib alasan (5–500 karakter); pendampingan `diakhiri`, siklus minat aktif menjadi `diakhiri`, rujukan terbuka `dibatalkan`, seluruh catatan terkunci.
- **A5 — Fasilitator menutup tinjauan tanpa asesmen akhir:** diizinkan setelah konfirmasi; perbandingan pertumbuhan tidak tersedia untuk siklus itu dan asesmen akhir tidak dapat diisi setelahnya.
- **A6 — Kader memulai siklus baru:** tersedia tombol "Mulai siklus baru" pada minat yang siklusnya `selesai`/`diakhiri` selama pendampingan `aktif`; sistem membuat siklus `aktif` baru dengan `active_at` baru; Kader mengisi asesmen awal baru; tidak ada penugasan baru; Fasilitator mendapat notifikasi "Siklus minat baru dimulai".
- **A7 — Kader sudah memiliki siklus `aktif` untuk minat yang sama:** tombol mulai siklus baru tidak tersedia; permintaan mulai ditolak 409.
- **A8 — Kader tidak dapat mengakhiri/menutup siklus:** hanya Fasilitator (menutup) atau Admin (mengakhiri pendampingan).

#### Alur Kesalahan / Pengecualian
- **E1 — Skor tidak lengkap atau di luar 1–5:** "Nilai setiap kompetensi wajib diisi dengan angka 1–5."
- **E2 — Menyunting asesmen setelah 7 hari atau setelah terkunci:** aksi tidak tersedia dan ditolak server.
- **E3 — Membuka tinjauan saat syarat belum terpenuhi:** 409 `REVIEW_NOT_READY` dengan daftar syarat yang kurang.
- **E4 — Menutup tinjauan tanpa komentar:** "Komentar tinjauan wajib diisi (5–500 karakter)."
- **E5 — Mengakhiri pendampingan bukan oleh Admin atau tanpa alasan:** ditolak 403/validasi.
- **E6 — Mengakses perbandingan/siklus milik Kader lain:** ditolak 403.
- **E7 — Memulai siklus baru saat siklus lama masih aktif atau pendampingan tidak `aktif`:** 409 "Siklus minat untuk minat ini masih aktif." / "Pendampingan tidak aktif."

#### Aturan Bisnis
- **FS006-R1:** Setiap minat aktif memiliki 3–5 kompetensi; asesmen menilai seluruh kompetensi minat tersebut.
- **FS006-R2:** Pendampingan `aktif` dibuat bersamaan dengan satu siklus minat `aktif` untuk minat Kader. Satu Kader–minat hanya boleh memiliki satu siklus `aktif` pada satu waktu.
- **FS006-R3:** Siklus berakhir hanya melalui penutupan tinjauan (`selesai`, oleh Fasilitator) atau pengakhiran pendampingan oleh Admin (`diakhiri`); tidak ada kedaluwarsa otomatis.
- **FS006-R4:** `review_opened_at` hanya dapat diisi bila siklus `aktif`, asesmen awal terkirim, Kader `siap_rujukan`, dan minimal satu rujukan `selesai` pada siklus itu memiliki refleksi dan rencana aksi Kader terisi.
- **FS006-R5:** Penutupan tinjauan mensyaratkan komentar tinjauan terisi; asesmen akhir yang belum dikirim hanya menghasilkan konfirmasi, bukan blokir. Penutupan mengunci siklus dan membatalkan rujukan terbuka pada siklus itu.
- **FS006-R6:** Hanya Admin yang dapat mengakhiri pendampingan aktif lebih awal; alasan wajib; siklus `aktif` menjadi `diakhiri`, rujukan terbuka dibatalkan, seluruh catatan terkunci.
- **FS006-R7:** Nilai pertumbuhan = `skor_akhir − skor_awal` per kompetensi; peningkatan bila ≥ +1. Perbandingan hanya untuk Kader pemilik, Fasilitator saat ini, dan Admin; bukan nilai formal/publik.
- **FS006-R8:** Setelah siklus `selesai`/`diakhiri` dan pendampingan masih `aktif`, Kader dapat memulai siklus baru untuk minat yang sama; asesmen awal baru; 3 penugasan dan `siap_rujukan` tidak diulang; siklus baru `aktif` dengan `active_at` baru.
- **FS006-R9:** Asesmen awal/akhir yang belum dikirim melewati tenggat ditandai terlambat di dasbor; rujukan `selesai` tanpa refleksi Kader ditandai di dasbor Fasilitator/Admin.
- **FS006-R10:** Siklus baru tidak mengubah status pendampingan atau penugasan; seluruh riwayat siklus lama tersimpan.

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `skor[kompetensi_id]` | angka | Ya (semua) | Bilangan bulat 1–5 | "Nilai setiap kompetensi wajib diisi dengan angka 1–5." |
| `komentar_asesmen` | teks | Tidak | maks. 500 karakter | "Komentar asesmen maksimal 500 karakter." |
| `komentar_tinjauan` | teks | Ya saat menutup tinjauan | 5–500 karakter | "Komentar tinjauan wajib diisi (5–500 karakter)." |
| `alasan_pengakhiran` | teks | Ya saat Admin mengakhiri pendampingan | 5–500 karakter | "Alasan pengakhiran wajib diisi (5–500 karakter)." |

#### Keadaan Antarmuka
- **Memuat:** formulir asesmen dengan skeleton; tombol simpan nonaktif saat memproses.
- **Kosong:** asesmen belum tersedia → "Asesmen akan tersedia setelah…" sesuai kondisi (siklus aktif / tinjauan dibuka); belum ada siklus → "Belum ada siklus minat. Pilih minat terlebih dahulu."
- **Kesalahan:** pesan per kompetensi/form; konfirmasi penutupan tanpa asesmen akhir; tombol buka tinjauan menampilkan syarat yang kurang.
- **Berhasil:** status asesmen (`terkirim`, `terkunci`), status siklus (`aktif`/`selesai`/`diakhiri`), perbandingan awal/akhir setelah tinjauan ditutup, serta tombol "Mulai siklus baru" bila siklus terminal dan pendampingan aktif.
- **Hak akses:** Kader hanya mengisi asesmen/memulai siklus miliknya; Fasilitator membuka/menutup tinjauan binaannya; Admin melihat semua dan hanya Admin yang dapat mengakhiri pendampingan.

#### Efek Samping
- Notifikasi: tinjauan akhir siklus dibuka (Kader); asesmen dikirim (Fasilitator) untuk asesmen awal dan akhir; siklus minat baru dimulai (Fasilitator).
- Saat pendampingan menjadi `aktif` (FS-002): membuat siklus minat aktif untuk minat Kader.
- Pada penutupan tinjauan: siklus `selesai`; kunci rujukan, catatan pertemuan, refleksi/rencana aksi, dan asesmen siklus; rujukan terbuka lain pada siklus otomatis `dibatalkan`.
- Pada pengakhiran Admin: pendampingan `diakhiri`; siklus `aktif` menjadi `diakhiri`; seluruh catatan terkunci; rujukan terbuka dibatalkan.
- Pada siklus baru: membuat siklus `aktif` baru dan `active_at` baru; tidak mengubah penugasan/siap_rujukan.

#### Kriteria Penerimaan
- [ ] Asesmen awal/akhir tervalidasi 1–5, dapat disunting 7 hari sejak pengiriman, lalu terkunci.
- [ ] Tinjauan hanya dapat dibuka bila siklus `aktif`, asesmen awal terkirim, Kader `siap_rujukan`, dan ada rujukan `selesai` dengan refleksi serta rencana aksi Kader.
- [ ] Penutupan tinjauan menandai siklus `selesai` dan mengunci rujukan, catatan pertemuan, refleksi, serta asesmen pada siklus itu; rujukan terbuka dibatalkan.
- [ ] Pertumbuhan dihitung dengan benar dan hanya terlihat oleh pihak berwenang.
- [ ] Siklus tidak kedaluwarsa otomatis; siklus baru dapat dimulai untuk minat yang sama tanpa mengulang 3 penugasan.
- [ ] Pengakhiran pendampingan oleh Admin wajib alasan, mengakhiri siklus aktif, dan mengunci semua catatan.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-006-01 | Siklus `aktif`; kompetensi minat 4 | Kader mengirim asesmen awal; menyunting pada hari ke-7; mencoba menyunting pada hari ke-8 | Pengiriman berhasil; suntingan dalam 7 hari berhasil; setelah lewat 7 hari aksi sunting ditolak/terkunci |
| TC-006-02 | Siklus `aktif` 8 hari; asesmen awal belum dikirim | Dasbor Admin/Fasilitator dibuka | Siklus ditandai "asesmen awal terlambat" |
| TC-006-03 | Berbagai kondisi: asesmen awal belum ada; Kader belum siap rujukan; rujukan selesai belum direfleksikan; lalu semua syarat lengkap | Fasilitator mencoba membuka tinjauan akhir siklus pada tiap kondisi | Kondisi belum lengkap ditolak 409 dengan pesan syarat; saat syarat lengkap tinjauan terbuka dan Kader mendapat notifikasi |
| TC-006-04 | Tinjauan terbuka | Fasilitator menutup tanpa komentar; lalu menutup dengan komentar saat asesmen akhir belum dikirim; lalu Kader mengisi asesmen akhir | Tanpa komentar ditolak; dengan komentar muncul konfirmasi dan dapat ditutup; bila Kader mengirim asesmen akhir sebelum ditutup, perbandingan tersedia |
| TC-006-05 | Siklus `aktif` memiliki rujukan A `selesai` dan rujukan B `diterima` | Fasilitator menutup tinjauan akhir siklus | Siklus `selesai`; rujukan B otomatis `dibatalkan` dengan alasan sistem; seluruh catatan siklus terkunci; catatan rujukan B tetap ada |
| TC-006-06 | Asesmen awal dan akhir terkirim, mis. 2→4 pada satu kompetensi | Tinjauan ditutup; Kader/Fasilitator/Admin membuka perbandingan | Pertumbuhan +2 tampil; pengguna tidak berwenang mendapat 403 |
| TC-006-07 | Siklus `selesai`; pendampingan `aktif` | Kader menekan "Mulai siklus baru" untuk minat yang sama; mencoba memulai lagi saat siklus baru aktif | Siklus baru `aktif` dibuat dengan asesmen awal baru; tidak ada penugasan baru; percobaan kedua ditolak karena siklus masih aktif |
| TC-006-08 | Pendampingan `aktif` dengan siklus aktif | Admin mengakhiri tanpa alasan, lalu dengan alasan; Kader mencoba mengakhiri | Tanpa alasan ditolak; dengan alasan pendampingan dan siklus `diakhiri`, catatan terkunci, rujukan terbuka dibatalkan; Kader ditolak 403 |

---

### FS-007: Data Induk, Katalog, & Manajemen Pengguna

- **Terkait:** PR-007, BR-001, BR-003, BR-008
- **Aktor:** Admin Perkaderan
- **Prakondisi:** Admin masuk dengan akun berperan Admin yang `aktif`.

#### Alur Utama

**A. Katalog rumpun dan minat**
1. Sistem menyediakan empat rumpun tetap: Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan. Katalog awal 20 minat mengikuti PRD Lampiran A.
2. Admin dapat membuat, menyunting, mengaktifkan, dan menonaktifkan minat: nama, deskripsi, rumpun, 3–5 kompetensi, dan status. Minat tidak dapat diaktifkan jika kompetensi <3 atau >5, atau rumpunnya belum memiliki Mentor `aktif`. Perubahan rumpun minat ditolak jika membuat rumpun lama kehilangan seluruh Mentor aktifnya.
3. Minat `nonaktif` hilang dari pilihan baru; siklus/rujukan yang sudah ada tidak berubah. Minat yang sudah pernah dirujuk tidak dapat dihapus, hanya dinonaktifkan.

**B. Akun & peran**
4. Admin membuat akun untuk peran Fasilitator, Mentor, atau Admin: nama, username unik, email unik, peran. Sistem membuat kata sandi sementara acak 12 karakter, menampilkannya satu kali kepada Admin untuk dibagikan, dan mewajibkan pengguna menggantinya saat masuk pertama (`must_change_password = true`). Login memakai username.
5. Kader mendaftar sendiri (FS-001); Admin hanya dapat melihat, mengubah peran (bila tidak ada data aktif yang bergantung), mengatur ulang kata sandi, serta menonaktifkan/mengaktifkan kembali.
6. Reset kata sandi oleh Admin menghasilkan kata sandi sementara baru, mencabut semua sesi aktif, dan mewajibkan ganti kata sandi saat masuk berikutnya.
7. Akun `nonaktif` tidak dapat masuk dan dikecualikan dari pencocokan/rujukan; riwayat tetap dapat dibaca Admin. Akun Admin `aktif` terakhir tidak dapat dinonaktifkan atau diturunkan perannya. Perubahan peran juga ditolak bila akun memiliki data aktif yang bergantung pada peran saat ini.

**C. Fasilitator**
8. Admin mengatur kapasitas Kader aktif untuk setiap Fasilitator (bilangan bulat 1–999), yaitu jumlah maksimum Kader dengan pendampingan `aktif`. Kapasitas tidak boleh diatur di bawah jumlah Kader aktif saat ini. Admin juga mengatur cakupan rumpun Fasilitator (sedikitnya satu dari 4 rumpun, boleh lebih dari satu). Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif.
9. Fasilitator dengan pendampingan `aktif` tidak dapat dinonaktifkan sebelum pendampingan dialihkan atau diakhiri. Fasilitator yang satu-satunya Fasilitator aktif untuk suatu rumpun tidak dapat dinonaktifkan, diubah perannya, atau dilepas cakupan rumpunnya sebelum ada Fasilitator pengganti.

**D. Mentor**
10. Admin mengelola profil Mentor: minat keahlian (sedikitnya satu minat `aktif`), jabatan/organisasi (opsional, maks. 150), biografi singkat (opsional, maks. 300), serta surel dan/atau nomor WhatsApp (sedikitnya satu, masing-masing valid). Cakupan rumpun Mentor diturunkan dari minat keahliannya; setiap rumpun wajib memiliki sedikitnya satu Mentor aktif.
11. Mentor tidak dapat dinonaktifkan bila memiliki rujukan `menunggu`/`diterima`, atau bila ia satu-satunya Mentor `aktif` untuk suatu rumpun dan belum ada pengganti. Menghapus minat keahlian dari profil Mentor juga ditolak bila membuat suatu rumpun tidak memiliki Mentor aktif.

**E. Akun dorman**
12. Pemeriksaan harian menandai akun `aktif` yang tidak masuk berhasil selama 6 bulan kalender berturut-turut sebagai akun dorman dan mengirim satu notifikasi dalam aplikasi kepada Admin. Status akun tidak berubah otomatis.
13. Admin memutuskan menonaktifkan, membiarkan tetap aktif, atau mengaktifkan kembali. Tidak ada penghapusan data otomatis; seluruh data tetap di basis data dan dapat dibaca Admin.

**F. Semester aktif**
14. Admin mengatur konfigurasi semester: nama, tanggal mulai, tanggal selesai. Tanggal mulai ≤ tanggal selesai. Menetapkan satu semester sebagai aktif otomatis menonaktifkan semester aktif sebelumnya.

#### Alur Alternatif
- **A1 — Admin mengaktifkan minat tanpa Mentor di rumpunnya:** tombol aktifkan gagal dengan pesan "Tambahkan sedikitnya satu Mentor aktif yang mencakup rumpun {rumpun}."
- **A2 — Admin menghapus minat yang sudah dirujuk:** aksi hapus tidak tersedia; hanya nonaktifkan.
- **A3 — Admin mencoba mengatur kapasitas Fasilitator di bawah jumlah Kader aktif:** validasi menolak dengan nilai saat ini sebagai acuan.
- **A4 — Admin ingin menonaktifkan akun yang masih memiliki data aktif:** sistem menampilkan daftar data penghalang dan menolak; Admin harus menyelesaikan/mengalihkan/membatalkan lebih dulu.
- **A5 — Admin mengganti semester aktif:** semester sebelumnya menjadi tidak aktif; filter periode lama tetap dapat dipilih.
- **A6 — Admin mencoba melepas cakupan rumpun dari Fasilitator atau Mentor terakhir di rumpun itu:** perubahan ditolak; Admin harus menambah atau mengaktifkan Fasilitator/Mentor pengganti terlebih dahulu.
- **A7 — Admin ingin menambah, mengubah, atau mengurangi soal Tes Minat:** menu/endpoint bank soal belum tersedia pada MVP; bank soal berasal dari seeder (FS-013) dan pengelolaan oleh Admin direncanakan setelah percontohan. Perubahan katalog minat yang menonaktifkan minat tetap membuat minat tersebut tidak muncul dalam rekomendasi.

#### Alur Kesalahan / Pengecualian
- **E1 — Username atau email sudah dipakai akun lain:** "Username sudah digunakan." / "Email sudah terdaftar."; akun tidak dibuat.
- **E2 — Mengubah peran/menonaktifkan Admin aktif terakhir:** "Admin aktif terakhir tidak dapat dinonaktifkan atau diubah perannya."
- **E3 — Mengaktifkan minat tanpa Mentor aktif di rumpunnya atau dengan kompetensi tidak valid:** pesan validasi "Tambahkan sedikitnya satu Mentor aktif yang mencakup rumpun {rumpun}."; status tetap `nonaktif`.
- **E4 — Menonaktifkan Mentor terakhir untuk rumpun aktif atau mencabut minat keahlian terakhirnya di rumpun itu:** "Mentor ini satu-satunya Mentor aktif untuk rumpun {rumpun}. Tambahkan Mentor pengganti atau ubah minat keahliannya."
- **E5 — Konfigurasi semester tidak valid:** "Tanggal mulai tidak boleh setelah tanggal selesai."
- **E6 — Aksi gagal di tengah transaksi:** seluruh perubahan dibatalkan; tidak ada status setengah jadi.
- **E7 — Kapasitas Fasilitator di bawah jumlah Kader aktif:** "Kapasitas tidak boleh kurang dari jumlah Kader aktif ({n})."

#### Aturan Bisnis
- **FS007-R1:** 4 rumpun tetap; setiap minat tepat satu rumpun. Katalog aktif percontohan berjumlah 20 minat.
- **FS007-R2:** Minat aktif ⇔ memiliki 3–5 kompetensi dan rumpunnya memiliki ≥1 Mentor aktif. Aturan ini dicek saat aktivasi, saat memindahkan minat ke rumpun lain, saat mencabut minat keahlian Mentor, dan saat menonaktifkan Mentor.
- **FS007-R3:** Akun non-Kader dibuat Admin dengan kata sandi sementara; Kader mendaftar mandiri; ganti kata sandi wajib saat masuk pertama bagi akun dengan kata sandi sementara.
- **FS007-R4:** Kapasitas Fasilitator 1–999 dan ≥ jumlah Kader dengan pendampingan `aktif`; kapasitas dihitung per Kader. Cakupan rumpun Fasilitator berisi satu sampai empat rumpun dan diatur Admin; setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif. Cakupan rumpun Mentor diturunkan dari minat keahliannya dan setiap rumpun wajib memiliki sedikitnya satu Mentor aktif.
- **FS007-R5:** Kunci penghalang penonaktifan/perubahan peran: Admin terakhir; Fasilitator dengan pendampingan `aktif` atau satu-satunya Fasilitator aktif suatu rumpun; Mentor dengan rujukan `menunggu`/`diterima` atau satu-satunya Mentor aktif suatu rumpun; Kader dengan permintaan terbuka/pendampingan `aktif`; akun dengan data aktif yang bergantung pada peran. Pelepasan cakupan rumpun dari Fasilitator atau Mentor juga ditolak selama masih ada pendampingan `aktif` Kader atau rujukan `menunggu`/`diterima` pada rumpun tersebut. Pemindahan rumpun minat ditolak bila Fasilitator pendamping Kader aktif atau Mentor rujukan aktif tidak mencakup rumpun tujuan. Semua operasi yang memeriksa atau mengubah cakupan rumpun diserialkan agar perubahan Admin bersamaan tidak membuat rumpun kosong.
- **FS007-R6:** Akun dorman hanya ditandai dan diberi notifikasi; keputusan nonaktif/aktif ada di Admin; data tidak dihapus otomatis.
- **FS007-R7:** Semua perubahan Admin (peran, status akun, katalog, kompetensi, kapasitas, profil Mentor, penugasan, semester, keputusan dorman) dicatat di catatan audit: aktor, waktu, entitas, aksi, nilai sebelum/sesudah yang relevan (tanpa kata sandi).
- **FS007-R8:** Bank soal Tes Minat pada MVP diisi melalui seeder; Admin belum memiliki menu tambah/ubah/hapus soal. Struktur data soal, opsi, dan bobot disiapkan agar pengelolaan oleh Admin dapat ditambahkan kemudian tanpa mengubah riwayat hasil tes Kader.

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `nama_minat` | teks | Ya | 3–100 karakter, unik | "Nama minat wajib diisi (3–100 karakter) dan belum digunakan." |
| `deskripsi_minat` | teks | Ya | 10–500 karakter | "Deskripsi minat wajib diisi (10–500 karakter)." |
| `rumpun` | pilihan | Ya | Salah satu dari 4 rumpun tetap | "Pilih salah satu rumpun yang tersedia." |
| `kompetensi[]` | daftar teks | Ya | 3–5 item, masing-masing 3–120 karakter | "Minat harus memiliki 3–5 kompetensi." |
| `nama_akun` / `username` / `email` / `peran` | teks/pilihan | Ya saat buat akun | Nama 3–100; username 3–30 unik; email valid & unik; peran Fasilitator/Mentor/Admin | "Username sudah digunakan." / "Email sudah terdaftar." / "Peran tidak valid." |
| `kapasitas_fasilitator` | angka | Ya | Bilangan bulat 1–999, ≥ jumlah Kader aktif (pendampingan aktif) | "Kapasitas tidak boleh kurang dari jumlah Kader aktif ({n})." |
| `rumpun` (Fasilitator) | daftar pilihan | Ya | 1–4 rumpun unik dari 4 rumpun tetap; tidak boleh membuat rumpun tanpa Fasilitator aktif | "Pilih sedikitnya satu rumpun cakupan." / "Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif. Belum tercakup: {rumpun}." |
| `minat_keahlian[]` | pilihan | Ya | ≥1 minat `aktif`; cakupan rumpun diturunkan dari minat ini; tidak boleh membuat rumpun tanpa Mentor aktif | "Pilih sedikitnya satu minat keahlian." / "Mentor ini satu-satunya Mentor aktif untuk rumpun {rumpun}. Tambahkan Mentor pengganti atau ubah minat keahliannya." |
| `jabatan_organisasi` | teks | Tidak | maks. 150 karakter | "Jabatan/organisasi maksimal 150 karakter." |
| `biografi` | teks | Tidak | maks. 300 karakter | "Biografi maksimal 300 karakter." |
| `surel_mentor` / `whatsapp_mentor` | teks | Sedikitnya salah satu | Format valid; email maks. 254; WA format Indonesia | "Isi sedikitnya satu kontak Mentor yang valid." |
| `nama_semester` | teks | Ya | 3–50 karakter, unik | "Nama semester wajib diisi (3–50 karakter)." |
| `tanggal_mulai` / `tanggal_selesai` | tanggal | Ya | Valid; mulai ≤ selesai | "Tanggal mulai tidak boleh setelah tanggal selesai." |
| `alasan_keputusan_dorman` | teks | Tidak | maks. 500 karakter (opsional, untuk catatan Admin) | "Catatan maksimal 500 karakter." |

#### Keadaan Antarmuka
- **Memuat:** tabel katalog/pengguna dengan skeleton; aksi nonaktif saat diproses.
- **Kosong:** belum ada data → pesan dan tombol tambah (mis. "Belum ada minat. Tambahkan minat pertama.").
- **Kesalahan:** pesan per kolom/dialog; data penghalang penonaktifan ditampilkan.
- **Berhasil:** status baru tampil; kata sandi sementara ditampilkan satu kali dalam kotak salin dengan peringatan "Tampilkan sekali; bagikan secara aman."
- **Hak akses:** seluruh menu hanya untuk Admin; kata sandi sementara tidak pernah ditampilkan lagi setelah dialog ditutup; pengaturan Fasilitator menampilkan kapasitas dan cakupan rumpun; pengaturan Mentor menampilkan minat keahlian berlabel rumpun dan ringkasan cakupan rumpun.

#### Efek Samping
- Notifikasi ke Admin untuk Kader baru mendaftar (dari FS-001) dan akun dorman (FS-009).
- Pembuatan/pencabutan sesi saat reset kata sandi atau penonaktifan akun.
- Catatan audit untuk setiap perubahan Admin.
- Perubahan katalog memengaruhi pilihan pada FS-001 dan rekomendasi Tes Minat (hanya minat aktif yang dapat dipilih dan direkomendasikan).

#### Kriteria Penerimaan
- [ ] Empat rumpun tetap tersedia dan katalog 20 minat dapat dikelola Admin.
- [ ] Aktivasi minat mensyaratkan 3–5 kompetensi dan ≥1 Mentor aktif di rumpunnya; penghapusan hanya untuk minat yang belum dirujuk.
- [ ] Akun non-Kader dibuat Admin dengan kata sandi sementara wajib ganti; Kader mendaftar mandiri.
- [ ] Admin mengatur kapasitas Fasilitator per Kader aktif dan cakupan rumpunnya; setiap rumpun memiliki sedikitnya satu Fasilitator aktif dan satu Mentor aktif; semua kunci penghalang penonaktifan/pengalihan peran diberlakukan.
- [ ] Akun dorman ditandai dan diberi notifikasi sekali; Admin memutuskan; data tidak dihapus otomatis.
- [ ] Kata sandi sementara dan hash tidak pernah tercatat di audit atau ditampilkan ulang.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-007-01 | Minat `nonaktif` dengan 2 kompetensi atau tanpa Mentor aktif | Admin mencoba mengaktifkan; lalu melengkapi 3–5 kompetensi dan menambah Mentor aktif lalu mengaktifkan lagi | Percobaan pertama ditolak; setelah syarat lengkap aktivasi berhasil |
| TC-007-02 | Minat aktif yang sudah dipakai siklus minat | Admin menonaktifkan minat | Minat hilang dari pilihan baru; siklus lama tetap utuh; tidak ada aksi hapus yang tersedia |
| TC-007-03 | Admin membuat akun Fasilitator/Mentor/Admin dengan username, nama, dan email | Akun dibuat lalu pengguna login dengan username dan kata sandi sementara | Kata sandi sementara tampil sekali; pengguna wajib mengganti kata sandi sebelum mengakses halaman lain |
| TC-007-04 | Hanya satu Admin aktif; atau akun Fasilitator dengan pendampingan aktif | Admin mencoba menonaktifkan/menurunkan peran | Ditolak dengan pesan yang sesuai; data penghalang ditampilkan |
| TC-007-05 | Fasilitator punya 3 Kader dengan pendampingan aktif | Admin mencoba mengatur kapasitas 2; lalu mengatur kapasitas 3; mengubah cakupan rumpun | Kapasitas 2 ditolak; kapasitas 3 berhasil; perubahan cakupan berhasil bila tidak membuat rumpun tanpa Fasilitator aktif dan gagal bila membuatnya |
| TC-007-06 | Mentor satu-satunya untuk suatu rumpun aktif; atau Mentor punya rujukan `menunggu` | Admin mencoba menonaktifkan Mentor, mencabut minat keahlian terakhirnya di rumpun itu, atau memindahkan minat ke rumpun lain | Ditolak dengan pesan validasi; Mentor tetap aktif dengan keahlian utuh dan rumpun tetap tercakup |
| TC-007-09 | Fasilitator satu-satunya yang mencakup rumpun `politisi` | Admin mencoba menonaktifkan, mengubah peran, atau melepas cakupan `politisi` | Ditolak dengan pesan bahwa rumpun belum tercakup; setelah ada Fasilitator pengganti, perubahan berhasil |
| TC-007-07 | Akun aktif terakhir masuk 6 bulan + 1 hari lalu | Pemeriksaan harian berjalan; Admin membuka dasbor dan memutuskan menonaktifkan | Akun ditandai dorman; notifikasi Admin dibuat sekali; tidak ada perubahan status otomatis; setelah dinonaktifkan seluruh data tetap ada dan Admin dapat mengaktifkannya kembali |
| TC-007-08 | Semester A aktif | Admin mencoba menyimpan semester dengan tanggal mulai > selesai; lalu mengaktifkan semester B yang valid | Tanggal tidak valid ditolak; semester B aktif dan semester A otomatis nonaktif |

---

### FS-008: Dasbor Pemantauan

- **Terkait:** PR-008, BR-008
- **Aktor:** Kader, Fasilitator, Mentor, Admin Perkaderan
- **Prakondisi:** Pengguna masuk dengan peran masing-masing; Kader sudah menyelesaikan onboarding.

#### Alur Utama
1. **Dasbor Kader:** menampilkan langkah berikutnya sesuai kondisi: melengkapi onboarding (bila belum, termasuk Tes Minat), mengerjakan/mengirim penugasan, mengirim ulang revisi, mengisi asesmen awal, membaca catatan pertemuan Mentor dan menulis refleksi/rencana aksi, mengisi asesmen akhir, atau memulai siklus baru. Siklus minat tampil sebagai kartu berisi minat + lencana rumpun + status siklus + status rujukan (tanpa kontak Mentor) + status refleksi/asesmen; rekomendasi Tes Minat ditampilkan selama onboarding belum selesai.
2. **Dasbor Fasilitator:** menampilkan permintaan pendampingan `menunggu` yang perlu ditanggapi, lalu daftar Kader binaan. Setiap Kader menampilkan minat/rumpun, hasil rekomendasi Tes Minat, beban Fasilitator (jumlah Kader aktif / kapasitas), progres 3 penugasan (`x/3 diterima`), dan tanda: 3 penugasan belum lengkap >14 hari, penugasan lewat tenggat, penugasan `dikumpulkan` menunggu tinjauan, asesmen awal/akhir terlambat, tanpa sesi >30 hari, rujukan `menunggu` >3 hari kerja, rujukan `selesai` belum direfleksikan Kader.
3. **Dasbor Mentor:** menampilkan rujukan `menunggu` yang perlu direspons, rujukan `diterima` berjalan (dengan jumlah catatan pertemuan dan tombol tambah catatan/tutup), serta riwayat rujukan `selesai`/`ditolak`/`dibatalkan` miliknya; setiap item menaut ke detail rujukan.
4. **Dasbor Admin:** memakai semester aktif sebagai periode bawaan; dapat disaring berdasarkan periode (semester), rumpun, minat, Fasilitator, dan Mentor. Menampilkan kartu dan daftar:
   - Kader terdaftar dan Kader aktif (metrik);
   - permintaan pendampingan per status dan umur; `belum_terhubung`; `menunggu` >7 hari;
   - pendampingan `aktif` per Fasilitator dibandingkan kapasitas Kader;
   - sebaran siklus minat per rumpun/minat;
   - pendampingan `aktif` dengan penugasan <3 setelah 14 hari;
   - penugasan lewat tenggat yang belum `diterima`; penugasan `dikumpulkan`;
   - pendampingan `aktif` tanpa sesi >30 hari;
   - kelengkapan asesmen awal dan akhir per siklus;
   - rujukan Mentor per status; rujukan `menunggu` >3 hari kerja; rujukan `selesai` belum direfleksikan;
   - cakupan rumpun Mentor aktif dan peringatan rumpun tanpa Mentor;
   - jumlah Mentor ahli per minat;
   - akun dorman yang menunggu keputusan Admin;
   - indikator BO-001–BO-006 dan tautan ke daftar sumbernya.
5. **Ringkasan bulanan:** tampilan hanya-baca untuk periode terpilih yang menyajikan indikator BO-001–BO-006 beserta jumlah absolut dan persentase. Setiap angka menaut ke daftar rekaman tersaring yang membentuk angka tersebut.

#### Alur Alternatif
- **A1 — Semester aktif belum dikonfigurasi:** dasbor Admin menampilkan keadaan kosong "Semester aktif belum diatur" dengan tautan ke pengaturan semester (FS-007); statistik periode tidak ditampilkan sampai semester diatur.
- **A2 — Tidak ada data pada saringan:** setiap kartu/daftar menampilkan pesan kosong yang sesuai; persentase tanpa penyebut ditampilkan "—" (bukan 0% atau pembagian nol).
- **A3 — Mentor tanpa kontak di dasbor:** dasbor tidak pernah memuat kolom kontak Mentor, baik untuk Admin, Fasilitator, maupun Mentor sendiri.
- **A4 — Kader belum onboarding:** dasbor Kader tidak ditampilkan; diarahkan ke layar onboarding yang sesuai (biodata, Tes Minat, atau orientasi minat).

#### Alur Kesalahan / Pengecualian
- **E1 — Pengguna mencoba membuka dasbor peran lain:** ditolak 403 dan diarahkan ke dasbor perannya.
- **E2 — Data gagal dimuat:** pesan "Gagal memuat data. Coba lagi." dengan tombol muat ulang; tidak menampilkan angka lama sebagai angka baru.
- **E3 — Tautan daftar dari metrik tidak menemukan rekaman:** tampilkan daftar kosong, bukan kesalahan server 500.

#### Aturan Bisnis & Rumus Indikator
- **FS008-R1:** Cakupan data mengikuti Bagian 2.2; Admin melihat semua; peran lain hanya data dalam lingkupnya.
- **FS008-R2:** "Kader aktif (metrik)" = akun Kader `aktif` dengan ≥1 pendampingan `aktif`; "Kader terdaftar" = seluruh akun Kader `aktif`.
- **FS008-R3 — 3 penugasan ditetapkan ≤14 hari (BO-001):** pembilang = pendampingan yang menjadi `aktif` dalam periode dan memiliki 3 penugasan yang ketiga dibuat paling lambat 14 hari kalender setelah `active_at`; penyebut = seluruh pendampingan yang menjadi `aktif` dalam periode; tampilkan "—" bila penyebut 0.
- **FS008-R4 — Permintaan diterima ≤7 hari (BO-002):** pembilang = pendampingan yang dibuat dalam periode dan mencapai `aktif` dengan `active_at − created_at ≤ 7 hari kalender`; penyebut = seluruh pendampingan yang dibuat dalam periode; tampilkan "—" bila penyebut 0.
- **FS008-R5 — Pendampingan dengan ≥2 sesi per bulan (BO-003):** pembilang = pendampingan yang `aktif` pada bulan kalender terpilih dan memiliki ≥2 catatan sesi bertanggal di bulan itu; penyebut = pendampingan yang berstatus `aktif` pada bulan itu (aktif paling lambat akhir bulan dan belum berakhir sebelum awal bulan); tampilkan "—" bila penyebut 0.
- **FS008-R6 — Kader meningkat (BO-004):** pembilang = Kader unik yang memiliki ≥1 siklus minat `selesai` dalam periode dengan asesmen awal dan akhir lengkap serta selisih ≥ +1 pada ≥1 kompetensi; penyebut = Kader unik yang memiliki ≥1 siklus minat `selesai` dalam periode dengan asesmen awal dan akhir lengkap; tampilkan "—" bila penyebut 0.
- **FS008-R7 — Rujukan direspons ≤3 hari kerja (BO-006):** pembilang = rujukan yang dibuat dalam periode dan mencapai `diterima`/`ditolak` dalam ≤3 hari kerja sejak dibuat; penyebut = seluruh rujukan yang dibuat dalam periode; tampilkan "—" bila penyebut 0.
- **FS008-R8 — Rujukan selesai dengan catatan hasil (BO-006):** pembilang = rujukan yang dibuat dalam periode, berstatus `selesai`, dan catatan hasil terisi; penyebut = seluruh rujukan yang dibuat dalam periode; tampilkan "—" bila penyebut 0.
- **FS008-R9:** Semua tanda ambang mengikuti definisi Bagian 2.3 (7 hari, 14 hari, 30 hari, 3 hari kerja, 6 bulan, lewat tenggat). Ambang dihitung saat kueri, bukan disimpan sebagai status.
- **FS008-R10:** Angka dasbor dan ringkasan bulanan harus sama dengan jumlah rekaman pada daftar sumber yang ditautkan.
- **FS008-R11:** Kontak Mentor tidak pernah ditampilkan di dasbor, metrik, atau tautan daftar mana pun.
- **FS008-R12:** Hasil Tes Minat dan rekomendasi minat hanya ditampilkan kepada Kader, Fasilitator saat ini, dan Admin; Mentor tidak dapat melihatnya.

#### Keadaan Antarmuka
- **Memuat:** kerangka kartu dan tabel; filter nonaktif selama memuat.
- **Kosong:** pesan kosong per bagian; keadaan khusus "Semester aktif belum diatur" untuk Admin; "Belum ada pendampingan" untuk Kader/Fasilitator; "Belum ada permintaan baru" untuk Fasilitator.
- **Kesalahan:** komponen yang gagal menampilkan pesan dan tombol coba lagi tanpa merusak bagian lain.
- **Berhasil:** indikator, kartu, dan daftar konsisten setelah filter berubah.
- **Hak akses:** setiap peran hanya melihat dasbornya; pecahan tautan mengarah ke daftar yang sudah tersaring sesuai peran.

#### Efek Samping
- Membuka ringkasan bulanan Admin (aksi "buka dasbor/ringkasan") dapat menghasilkan peristiwa analitik `dasbor_dibuka` dengan properti `periode`.
- Tidak ada perubahan data lain.

#### Kriteria Penerimaan
- [ ] Empat dasbor peran tersedia dengan cakupan data dan tanda yang ditetapkan.
- [ ] Filter periode/rumpun/minat/Fasilitator/Mentor bekerja dan memengaruhi semua metrik serta daftar terkait.
- [ ] Semua ambang dan rumus indikator dihitung sesuai Bagian 2.3 dan FS008-R3–R8.
- [ ] Setiap kartu/angka menaut ke daftar tersaring yang jumlahnya sama.
- [ ] Kontak Mentor tidak muncul di dasbor mana pun.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-008-01 | Data milik Kader A, Kader B, dan Mentor | Masing-masing peran membuka dasbor dan mencoba membuka dasbor peran lain | Setiap peran hanya melihat data dalam lingkupnya; percobaan lintas peran mendapat 403; tidak ada kontak Mentor di dasbor |
| TC-008-02 | Data tersebar di beberapa rumpun/minat/Fasilitator/Mentor | Admin mengubah filter rumpun, minat, Fasilitator, Mentor, dan periode | Kartu, daftar, dan tautan sumber berubah sesuai saringan |
| TC-008-03 | Data uji: permintaan 4/8 hari, pendampingan aktif 15 hari dengan 2 penugasan, penugasan lewat tenggat, sesi terakhir 31 hari, rujukan 4 hari kerja, akun 6 bulan | Dasbor dibuka | Tanda dan daftar yang sesuai muncul tepat pada rekaman yang memenuhi ambang: permintaan menunggu/belum terhubung, 3 penugasan belum lengkap, penugasan lewat tenggat, tanpa sesi, rujukan menunggu, akun dorman |
| TC-008-04 | Semester aktif dengan data uji untuk 6 Kader, 4 siklus, 3 rujukan, 2 sesi per Kader | Admin membuka ringkasan bulanan | Indikator BO-001–BO-006 tampil dan nilainya sama dengan hitungan manual dari rekaman sumber; penyebut nol tampil "—" |
| TC-008-05 | Dasbor Admin dengan metrik berangka >0 | Admin mengklik angka metrik "permintaan diterima ≤7 hari" dan "Kader meningkat" | Daftar tersaring terbuka dan jumlah barisnya sama dengan angka metrik |
| TC-008-06 | Pendampingan aktif dengan penugasan `dikumpulkan`; rujukan `selesai` tanpa refleksi | Fasilitator/Admin membuka dasbor | Kader ditandai "menunggu tinjauan penugasan" dan rujukan ditandai "belum direfleksikan Kader" |
| TC-008-07 | Mentor aktif dengan keahlian di rumpun `entrepreneur`; tidak ada Mentor aktif untuk rumpun lain | Admin membuka dasbor | Tabel cakupan rumpun Mentor aktif menampilkan `entrepreneur` Tercakup dan rumpun lain "Belum ada Mentor"; tabel Mentor ahli per minat menampilkan jumlah per minat |

---

### FS-009: Notifikasi & Pengingat Dalam Aplikasi

- **Terkait:** PR-009, BR-009
- **Aktor:** Kader, Fasilitator, Mentor, Admin; Sistem (pembuat notifikasi)
- **Prakondisi:** Peristiwa pemicu terjadi atau ambang terlewati.

#### Alur Utama
1. **Notifikasi peristiwa:** saat peristiwa terjadi, sistem membuat notifikasi dalam aplikasi untuk penerima yang ditentukan dan menambah jumlah belum dibaca penerima.

| Peristiwa | Penerima |
|-----------|----------|
| Kader baru mendaftar | Admin |
| Permintaan pendampingan baru (`menunggu`) | Fasilitator yang dituju |
| Permintaan diterima/ditolak | Kader |
| Permintaan dibatalkan oleh Kader | Fasilitator yang dituju (bila ada) |
| Permintaan dibatalkan oleh Admin | Kader dan Fasilitator yang dituju (bila ada) |
| Penugasan Admin atas permintaan nonaktif | Kader dan Fasilitator baru |
| Pengalihan pendampingan aktif | Kader, Fasilitator baru, dan Fasilitator lama |
| Pengakhiran pendampingan oleh Admin | Kader dan Fasilitator saat ini |
| Penugasan diberikan/diminta revisi/diterima | Kader |
| Penugasan dikumpulkan/dikirim ulang oleh Kader | Fasilitator saat ini |
| Catatan sesi baru | Kader |
| Rujukan Mentor baru | Mentor yang dirujuk |
| Rujukan diterima/ditolak | Fasilitator dan Kader |
| Catatan pertemuan Mentor baru | Kader dan Fasilitator |
| Rujukan selesai | Fasilitator dan Kader |
| Refleksi dan rencana aksi Kader dikirim | Fasilitator saat ini |
| Rujukan dibatalkan (oleh Fasilitator atau sistem) | Fasilitator, Mentor, dan Kader |
| Tinjauan akhir siklus dibuka | Kader |
| Asesmen dikirim (awal/akhir) | Fasilitator saat ini |
| Siklus minat baru dimulai oleh Kader | Fasilitator saat ini |

2. **Peringatan ambang Admin:** proses pemeriksaan berjalan harian pukul 00.15 WIB dan sekali lagi saat Admin membuka dasbor; kunci deduplikasi mencegah notifikasi ganda. Pemeriksaan membuat notifikasi Admin satu kali untuk setiap item yang melewati ambang: permintaan `menunggu` >3 hari kalender; `belum_terhubung` >7 hari kalender; 3 penugasan belum lengkap ditetapkan >14 hari sejak pendampingan aktif; penugasan lewat tenggat yang belum `diterima`; pendampingan `aktif` tanpa sesi >30 hari; rujukan `menunggu` >3 hari kerja; akun dorman (tidak masuk 6 bulan kalender).
3. **Notifikasi dorman:** dibuat satu kali saat akun melewati ambang 6 bulan tanpa masuk; tidak berulang sampai akun masuk kembali lalu kembali memenuhi syarat dorman. Notifikasi ini tidak mengubah status akun.
4. **Membaca notifikasi:** pengguna membuka pusat notifikasi (urut terbaru), melihat jumlah belum dibaca, membuka notifikasi (otomatis ditandai sudah dibaca), atau menekan "Tandai semua sudah dibaca". Tautan notifikasi mengarah ke rekaman terkait.

#### Alur Alternatif
- **A1 — Ambang terlewati tetapi kondisi hilang sebelum notifikasi dibaca (mis. permintaan sudah diterima atau penugasan sudah diterima):** notifikasi ambang tetap tersimpan sebagai riwayat dan tautannya menampilkan status terkini; tidak dibuat notifikasi baru untuk kondisi yang sama. Dasbor tetap menghitung kondisi secara waktu nyata.
- **A2 — Pengguna tidak membuka aplikasi:** notifikasi tetap tersimpan; tidak ada email/WhatsApp yang dikirim pada MVP.
- **A3 — Notifikasi ganda karena proses berjalan ulang:** deduplikasi mencegah duplikat.
- **A4 — Beberapa catatan pertemuan ditambahkan berurutan:** setiap catatan baru menghasilkan satu notifikasi (peristiwa berbeda karena entitas catatan berbeda); Kader dapat membaca semua catatan.

#### Alur Kesalahan / Pengecualian
- **E1 — Gagal membuat notifikasi dalam transaksi yang sama:** aksi utama tetap berhasil; notifikasi non-kritis dibuat setelah commit dengan mekanisme coba lagi; bila gagal total, aksi utama tidak dibatalkan tetapi dicatat di log.
- **E2 — Membuka notifikasi yang rekamannya sudah tidak tersedia/di luar akses:** tampilkan "Data terkait tidak lagi tersedia atau tidak dapat diakses."; notifikasi tetap dapat ditandai dibaca.
- **E3 — Pengguna menandai notifikasi milik orang lain:** ditolak 403.

#### Aturan Bisnis
- **FS009-R1:** Semua notifikasi versi awal hanya di dalam aplikasi; tidak ada pengiriman email atau WhatsApp.
- **FS009-R2:** Penerima ditentukan sesuai tabel peristiwa; notifikasi tidak boleh dikirim ke pengguna di luar daftar tersebut.
- **FS009-R3:** Kunci deduplikasi = `pengguna + jenis + entitas + periode/kondisi`. Satu peristiwa tidak boleh menghasilkan dua notifikasi untuk penerima yang sama.
- **FS009-R4:** Notifikasi ambang Admin dibuat sekali selama kondisi berlanjut. Kondisi yang berulang setelah pulih (mis. sesi baru dicatat lalu 30 hari tanpa sesi lagi, penugasan baru ditetapkan lewat tenggat, atau akun masuk lalu kembali dorman) dapat memicu notifikasi baru.
- **FS009-R5:** Notifikasi untuk Kader tidak pernah memuat kontak Mentor atau tautan yang membuka kontak Mentor; catatan pertemuan Mentor dapat ditautkan dan dibaca oleh Kader.
- **FS009-R6:** Menandai satu notifikasi atau semua notifikasi sebagai dibaca bersifat idempoten; jumlah belum dibaca = jumlah notifikasi belum dibaca milik pengguna.
- **FS009-R7:** Notifikasi tidak mengubah status akun atau data lain; hanya merekam peristiwa/peringatan.

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `penerima_id` | referensi | Ya | Pengguna aktif yang berhak | — (kesalahan internal) |
| `jenis` | pilihan | Ya | Salah satu jenis peristiwa/ambang yang terdaftar | — |
| `judul` | teks | Ya | maks. 120 karakter, tanpa data terlarang | — |
| `pesan` | teks | Ya | maks. 300 karakter, tanpa kontak Mentor untuk Kader | — |
| `entitas_tautan` | referensi | Ya | Jenis + ID rekaman terkait | — |
| `kunci_deduplikasi` | teks | Ya | Unik per pengguna | — |

#### Keadaan Antarmuka
- **Memuat:** daftar notifikasi dengan skeleton.
- **Kosong:** "Belum ada notifikasi."
- **Kesalahan:** pesan gagal memuat dengan tombol coba lagi; aksi tandai dibaca yang gagal tidak mengubah tampilan jumlah.
- **Berhasil:** jumlah belum dibaca berkurang setelah dibaca; item tampil sebagai sudah dibaca.
- **Hak akses:** pengguna hanya melihat dan mengubah notifikasinya sendiri; tautan mengikuti otorisasi peran (Kader tidak pernah dapat membuka kontak Mentor).

#### Efek Samping
- Menulis rekaman notifikasi; jumlah belum dibaca berubah.
- Peristiwa analitik tidak membuat notifikasi.

#### Kriteria Penerimaan
- [ ] Notifikasi peristiwa dibuat untuk penerima yang tepat sesuai tabel.
- [ ] Peringatan ambang Admin dibuat sekali selama kondisi berlanjut; akun dorman tidak berulang sampai siklus dorman baru.
- [ ] Tidak ada notifikasi ganda; menandai dibaca idempoten.
- [ ] Tidak ada notifikasi Kader yang memuat kontak Mentor.
- [ ] Tidak ada pengiriman email/WhatsApp pada versi awal.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-009-01 | Kader mengirim onboarding ke Fasilitator | Permintaan dibuat lalu Fasilitator menerimanya | Fasilitator menerima notifikasi permintaan baru; Kader menerima notifikasi diterima; tidak ada penerima lain |
| TC-009-02 | Pendampingan `aktif` | Fasilitator memberi penugasan; Kader mengirim; Fasilitator minta revisi; Kader mengirim ulang; Fasilitator menerima | Penerima notifikasi sesuai: Kader (diberikan/revisi/diterima), Fasilitator (dikumpulkan); tidak ada notifikasi ganda |
| TC-009-03 | Pendampingan `aktif`; rujukan `menunggu`; lalu `diterima` | Kader membatalkan permintaan; Mentor menambah catatan pertemuan; Kader mengirim refleksi; Mentor menutup rujukan | Fasilitator menerima notifikasi pembatalan; Kader dan Fasilitator menerima notifikasi catatan pertemuan; Fasilitator menerima notifikasi refleksi; Fasilitator dan Kader menerima notifikasi rujukan selesai |
| TC-009-04 | Data yang melewati ambang: permintaan 4 hari, unmatched 8 hari, pendampingan 15 hari dengan 2 penugasan, penugasan lewat tenggat, sesi 31 hari, rujukan 4 hari kerja, akun 6 bulan | Pemeriksaan harian berjalan dua kali | Setiap ambang menghasilkan satu notifikasi Admin untuk item terkait; pemeriksaan kedua tidak menggandakan |
| TC-009-05 | Notifikasi ambang sudah dibuat; kondisi masih berlanjut; lalu kondisi pulih dan terulang | Pemeriksaan berikutnya berjalan | Tidak ada notifikasi ganda saat kondisi berlanjut; setelah kondisi pulih lalu terulang, notifikasi baru dapat dibuat |
| TC-009-06 | Pengguna punya 3 notifikasi belum dibaca | Pengguna membuka satu notifikasi, lalu menekan tandai semua dibaca dua kali | Jumlah belum dibaca berkurang 1 lalu 0; aksi berulang tidak mengubah apa pun |
| TC-009-07 | Rujukan Mentor untuk Kader dengan catatan pertemuan | Semua notifikasi untuk Kader diperiksa (isi, tautan, properti) | Tidak ada kontak Mentor atau tautan yang membuka kontak Mentor; tautan catatan pertemuan dapat dibuka Kader |

---

### FS-010: Ekspor Laporan (P1)

- **Terkait:** PR-010, BR-010
- **Aktor:** Admin Perkaderan
- **Prakondisi:** Admin masuk; filter periode/rumpun/minat/Fasilitator/Mentor dapat diterapkan.

#### Alur Utama
1. Admin memilih kumpulan data: akun & Kader, pendampingan, penugasan Kader, catatan sesi, rujukan Mentor, catatan pertemuan Mentor, atau perbandingan asesmen, serta filter yang diinginkan.
2. Sistem membuat berkas CSV UTF-8 (pemisah koma, baris pertama berisi judul kolom, kutipan sesuai standar CSV) dan mengunduhnya. Nama berkas: `ekspor_{kumpulan_data}_{YYYYMMDD-HHmm}.csv` (WIB).
3. Setiap ekspor dicatat di catatan audit: aktor, waktu, kumpulan data, filter.

#### Alur Alternatif
- **A1 — Tidak ada rekaman sesuai filter:** sistem tetap mengunduh berkas berisi judul kolom saja (0 baris) dan menampilkan pesan "Tidak ada data untuk filter ini."
- **A2 — Jumlah baris besar:** ekspor tetap diproses hingga batas aman; bila melewati batas, tampilkan pesan untuk mempersempit filter.

#### Alur Kesalahan / Pengecualian
- **E1 — Non-Admin memanggil endpoint ekspor:** ditolak 403.
- **E2 — Parameter filter tidak valid:** "Filter tidak valid."; tidak ada ekspor/audit.
- **E3 — Ekspor gagal di tengah proses:** tampilkan kesalahan; berkas parsial tidak disimpan sebagai ekspor sukses.

#### Aturan Bisnis
- **FS010-R1:** Hanya Admin yang dapat mengekspor; ekspor mengikuti filter yang sedang diterapkan.
- **FS010-R2:** Berkas tidak pernah memuat nilai cacah kata sandi, kata sandi sementara, atau token sesi.
- **FS010-R3:** Kontak Mentor hanya disertakan pada kumpulan data rujukan Mentor untuk Admin; tidak pernah muncul pada ekspor yang dapat diakses peran lain.
- **FS010-R4:** Kumpulan data dan kolom minimum: akun/Kader (identitas, peran, status, tanggal daftar, terakhir masuk); pendampingan (Kader, Fasilitator, status, tanggal aktif, minat); penugasan Kader (Kader, pendampingan, judul, status, tenggat, catatan Kader, tautan bukti, umpan balik); catatan sesi (pendampingan, tanggal, moda, topik, tindak lanjut); rujukan Mentor (Kader, minat, siklus, Mentor, status, kontak Mentor, catatan hasil); catatan pertemuan Mentor (rujukan, Kader, Mentor, tanggal pertemuan, catatan, tanggal berikutnya); perbandingan asesmen (Kader, minat, siklus, kompetensi, skor awal, skor akhir, selisih).

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `kumpulan_data` | pilihan | Ya | Salah satu dataset FS010-R4 | "Kumpulan data tidak valid." |
| `periode_mulai` / `periode_selesai` | tanggal | Tidak | Bila diisi, mulai ≤ selesai | "Rentang periode tidak valid." |
| `rumpun` / `minat` / `fasilitator` / `mentor` | pilihan | Tidak | ID valid dan konsisten (minat dalam rumpun bila keduanya diisi) | "Filter tidak valid." |

#### Keadaan Antarmuka
- **Memuat:** tombol ekspor nonaktif dengan label "Menyiapkan berkas…".
- **Kosong:** tidak ada data → pesan dan unduhan hanya judul kolom.
- **Kesalahan:** pesan validasi atau kesalahan unduhan.
- **Berhasil:** unduhan dimulai; pesan "Ekspor selesai."
- **Hak akses:** menu dan endpoint hanya untuk Admin.

#### Efek Samping
- Catatan audit ekspor.
- Tidak mengubah data operasional.

#### Kriteria Penerimaan
- [ ] Ekspor CSV UTF-8 dengan judul kolom dan baris sesuai filter tersedia untuk tujuh kumpulan data.
- [ ] Data kosong menghasilkan berkas hanya judul kolom (0 baris).
- [ ] Tidak ada hash/kata sandi sementara; kontak Mentor hanya pada dataset rujukan untuk Admin.
- [ ] Hanya Admin yang dapat mengekspor dan setiap ekspor tercatat di audit.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-010-01 | Data uji pada dua semester dan beberapa rumpun | Admin mengekspor pendampingan dengan filter semester aktif dan rumpun tertentu | CSV terunduh dengan judul kolom benar; hanya baris yang cocok yang muncul |
| TC-010-02 | Tidak ada rekaman untuk kombinasi filter | Admin mengekspor | Berkas hanya judul kolom terunduh; pesan "Tidak ada data untuk filter ini." tampil |
| TC-010-03 | Pengguna non-Admin memanggil endpoint ekspor; berkas diperiksa | Permintaan ekspor dilakukan; isi seluruh dataset diperiksa | Non-Admin mendapat 403; tidak ada hash/kata sandi sementara di berkas; kontak Mentor hanya ada di ekspor rujukan Admin |
| TC-010-04 | Ekspor berhasil | Admin membuka catatan audit | Tercatat aktor, waktu, dataset, dan filter |

---

### FS-011: Notifikasi WhatsApp & Sinkronisasi Kalender (P2)

- **Terkait:** PR-011, BR-011
- **Aktor:** Kader, Fasilitator, Mentor (penerima), Admin (pengelola)
- **Status:** Belum dijadwalkan; tidak termasuk UAT MVP.
- **Deskripsi:** Menyalurkan pengingat tindakan melalui WhatsApp dan menambahkan tanggal sesi berikutnya ke kalender pengguna.
- **Rencana spesifikasi saat diaktifkan:**
  1. Pengingat WhatsApp memakai template pesan yang tidak memuat kontak Mentor untuk Kader dan hanya dikirim untuk tindakan yang disetujui pengguna.
  2. Tautan kalender (mis. undangan kalender) dibuat dari tanggal sesi berikutnya yang dicatat Fasilitator dan hanya dapat diakses pihak berwenang.
  3. Semua persetujuan, biaya, dan penyedia layanan ditetapkan sebelum spesifikasi rinci dan skenario uji dibuat.
- **Prakondisi bisnis:** PR-010 dan FS-009 telah berjalan dan dievaluasi; tersedia penyedia WhatsApp yang disetujui serta keputusan anggaran.

---

### FS-012: Halaman Informasi Publik

- **Terkait:** PR-012, BR-012
- **Aktor:** Pengunjung publik (belum masuk); pengguna yang sudah masuk sebagai pengecualian pengalihan
- **Prakondisi:** Aplikasi tersedia. Halaman tidak memerlukan sesi untuk tampil; data berita diambil dari endpoint publik `GET /api/berita` yang membaca feed situs resmi IMM Uinsa Surabaya dan di-cache 15 menit di backend. Konten lain statis di frontend.

#### Alur Utama
1. Pengunjung membuka `/`; sistem menampilkan halaman informasi publik tanpa meminta login.
2. Halaman menampilkan bagian: hero (identitas program, ringkasan, tombol "Masuk" dan "Daftar sebagai Kader"), tentang/manfaat, 4 rumpun tetap dan 20 minat dari PRD Lampiran A, alur pendampingan (daftar → lengkapi biodata → tes minat → pilih satu minat dan Fasilitator → 3 penugasan → rujukan Mentor → refleksi → asesmen/tinjauan), berita terbaru dari situs resmi IMM Uinsa Surabaya, FAQ singkat, dan footer.
3. Frontend memanggil `GET /api/berita?limit=4`; backend mengambil feed resmi `https://www.immuinsasby.com/feeds/posts/default?alt=json`, memetakan maksimal 4 berita (judul, tautan, tanggal, ringkasan, gambar), lalu mengembalikannya. Bila sumber gagal, backend merespons 200 dengan `data: []` dan `meta.tersedia: false`.
4. Bagian Berita menampilkan hingga 4 berita dalam grid 4 kolom satu baris di desktop (2 kolom di tablet, 1 kolom di ponsel); setiap kartu memuat gambar di bagian atas bila tersedia, lalu tanggal, judul, dan ringkasan di bawahnya, diakhiri teks "Lihat selengkapnya" yang menaut ke artikel asli. Judul berwarna marun dan berubah menjadi warna teks utama saat hover. Tautan eksternal memakai `target="_blank"` dan `rel="noopener noreferrer"`.
5. Setiap bagian utama (hero, tentang, minat, alur, berita, serta CTA dan footer) mengisi satu layar penuh (`100svh`) dan memakai scroll snap. Header melekat di atas (sticky) saat halaman digulir. Navigasi bagian menandai bagian yang sedang dibaca (`aria-current="location"`) dan tautan jangkar menggulir halus bila pengguna tidak memilih kurangi gerak. Pengunjung dapat membaca seluruh bagian pada ponsel maupun desktop; navigasi bagian pada ponsel membungkus tanpa scroll horizontal dan menggunakan tautan jangkar yang dapat diakses papan ketik.
6. Pada bagian Katalog Minat, pengunjung dapat menyaring minat per rumpun melalui tab "Semua" dan 4 tab rumpun (`role="tablist"`, `aria-selected`, keyboard panah/Home/End) dengan indikator pill geser; status jumlah minat diumumkan dengan `role="status"`. Tampilan "Semua" memakai grid 4 kolom di desktop dengan deskripsi ringkas satu baris; memilih satu rumpun menampilkan deskripsi lengkap. Mengklik item minat membuka dialog detail kompetensi target yang dapat ditutup dengan Esc, tombol tutup, atau klik latar.
7. Pada bagian Alur Pendampingan, garis progres vertikal terisi mengikuti posisi scroll bagian. Pada bagian FAQ, pengunjung dapat membuka satu jawaban accordion pada satu waktu; tautan FAQ tersedia di navigasi dan footer.
8. Pengunjung menekan "Masuk" → diarahkan ke `/masuk`; menekan "Daftar sebagai Kader" → diarahkan ke `/daftar`.
9. Jika pengunjung sudah memiliki sesi masuk dan membuka `/`, sistem mengarahkan ke `/dasbor` (atau `/ganti-kata-sandi` bila `must_change_password = true`).

#### Alur Alternatif
- **A1 — Pengguna sudah masuk:** membuka `/` langsung diarahkan ke dasbor perannya; tidak ditampilkan tombol Masuk/Daftar sebagai aksi utama.
- **A2 — Pengunjung membuka langsung `/masuk` atau `/daftar`:** halaman autentikasi tetap berfungsi seperti biasa tanpa harus melewati `/`.
- **A3 — Katalog belum diaktifkan Admin:** halaman tetap menampilkan 4 rumpun dan 20 minat dari konten statis PRD Lampiran A; tidak bergantung pada data katalog aktif.
- **A4 — JavaScript gagal dimuat:** halaman menampilkan pesan kesalahan umum dengan tombol muat ulang; tidak ada data sensitif yang tampil.
- **A5 — Sumber berita tidak dapat dihubungi atau mengembalikan galat:** halaman tetap tampil lengkap; bagian Berita menampilkan pesan "Berita terbaru belum dapat dimuat dari situs IMM Uinsa Surabaya." beserta tautan ke situs resmi; tombol Masuk dan Daftar tetap berfungsi.
- **A6 — Feed berita kosong:** bagian Berita menampilkan pesan "Belum ada berita terbaru yang dapat ditampilkan." beserta tautan ke situs resmi.

#### Alur Kesalahan / Pengecualian
- **E1 — Halaman gagal dimuat:** tampilkan pesan "Gagal memuat halaman. Coba lagi." dengan tombol muat ulang.
- **E2 — Tautan CTA tidak mengarah ke rute yang benar:** dianggap cacat implementasi; rute wajib `/masuk` dan `/daftar`.
- **E3 — Permintaan berita gagal di jaringan frontend:** bagian Berita menampilkan pesan gagal muat beserta tautan ke situs resmi; bagian lain halaman tidak terpengaruh.

#### Aturan Bisnis
- **FS012-R1:** `/` wajib dapat diakses tanpa autentikasi. Satu-satunya panggilan API halaman adalah `GET /api/berita` (publik, tanpa sesi) untuk berita; halaman tidak memanggil API terproteksi.
- **FS012-R2:** Konten wajib mencakup identitas program, ringkasan tujuan/manfaat, 4 rumpun tetap dan 20 minat (PRD Lampiran A), alur pendampingan, berita terbaru dari situs resmi IMM Uinsa Surabaya, FAQ singkat berbentuk accordion, serta tombol Masuk dan Daftar sebagai Kader. Bagian peran pengguna tidak ditampilkan.
- **FS012-R3:** Tombol "Masuk" mengarah ke `/masuk`; tombol "Daftar sebagai Kader" mengarah ke `/daftar`; keduanya tampil di bagian atas halaman (hero/header) dan memiliki target sentuh minimal 44×44 px.
- **FS012-R4:** Pengguna dengan sesi aktif yang membuka `/` diarahkan ke `/dasbor` atau `/ganti-kata-sandi` bila wajib mengganti sandi.
- **FS012-R5:** Halaman tidak memuat data pribadi, daftar akun, statistik operasional, catatan internal, atau kontak Mentor; tidak ada efek samping perubahan data.
- **FS012-R6:** Halaman menggunakan Bahasa Indonesia, responsif mulai 360 px, memenuhi WCAG 2.1 AA (navigasi papan ketik, fokus terlihat, kontras, teks status tidak bergantung warna), serta menempatkan logo putih IMM Uinsa hanya pada permukaan marun; pada latar putih memakai wordmark teks.
- **FS012-R7:** Sumber berita adalah feed resmi `https://www.immuinsasby.com/`; backend hanya membaca feed (tanpa menulis data), membatasi `limit` 1–6 (bawaan 3), membersihkan HTML dari ringkasan, dan menyimpan cache 15 menit per limit. Kegagalan sumber tidak boleh menggagalkan halaman.
- **FS012-R8:** Katalog minat memakai tab rumpun (Semua dan 4 rumpun) dengan pola ARIA `tablist`/`tab`/`tabpanel`, `aria-selected`, navigasi papan ketik (panah, Home, End), dan indikator pill geser. Bawaan Semua menampilkan 20 minat dalam grid 4 kolom di desktop dengan deskripsi ringkas satu baris; status jumlah minat diumumkan dengan `role="status"`, dan navigasi bagian menandai bagian aktif dengan `aria-current="location"`. Mengklik item minat membuka dialog detail berisi deskripsi dan kompetensi target dari PRD Lampiran A; dialog dapat ditutup dengan Esc, tombol tutup, atau klik latar, memerangkap fokus, dan mengembalikan fokus ke pemicu. Halaman tidak mengarang contoh peran/output di luar dokumen.
- **FS012-R9:** Setiap bagian utama halaman informasi publik mengisi satu layar penuh (`100svh`) dan memiliki titik scroll snap. Pada desktop dengan tinggi layar memadai, scroll memakai snap `mandatory`; pada viewport kecil atau pendek yang kontennya lebih tinggi dari layar, snap memakai `proximity` agar seluruh konten tetap dapat dijangkau. Preferensi `prefers-reduced-motion: reduce` menonaktifkan snap dan gulir halus.
- **FS012-R10:** Bagian Alur Pendampingan memiliki garis vertikal progres yang terisi mengikuti posisi scroll bagian (`ScrollTrigger` dengan `scrub`); garis tampil penuh saat pengguna memilih kurangi gerak. Bagian FAQ menampilkan 4 pertanyaan produk yang jawabannya bersumber dari PRD/FSD dan memakai accordion tombol dengan `aria-expanded`/`aria-controls`; hanya satu jawaban terbuka pada satu waktu. Navigasi dan footer menyertakan tautan `#faq`.

#### Isian & Validasi
Tidak ada isian formulir. Tautan/aksi:

| Elemen | Tujuan | Aturan |
|--------|--------|--------|
| Tombol `Masuk` | `/masuk` | Tautan/aksi utama sekunder; dapat diakses papan ketik; label teks jelas |
| Tombol `Daftar sebagai Kader` | `/daftar` | Tautan/aksi utama; dapat diakses papan ketik; label teks jelas |
| Tautan jangkar bagian | `#tentang`, `#minat`, `#alur`, `#berita`, `#faq` | Hanya navigasi dalam halaman; tidak memicu permintaan data tambahan; menandai bagian aktif saat digulir |
| Tab saring rumpun | Menyaring katalog minat di halaman | Pola ARIA tab; panah/Home/End memindahkan fokus; target sentuh minimal 44 px; tidak memicu permintaan API |
| Item minat | Membuka dialog detail kompetensi | Tombol dengan `aria-haspopup="dialog"`; target sentuh minimal 44 px; dialog memakai `role="dialog"` dan `aria-modal="true"` |
| Tombol FAQ | Membuka/menutup jawaban | `aria-expanded`, `aria-controls`, target sentuh minimal 44 px; satu jawaban terbuka pada satu waktu |
| Tautan berita | Artikel asli di `https://www.immuinsasby.com/` | Tautan eksternal; `target="_blank"`, `rel="noopener noreferrer"` |
| Tombol panah kembali ke atas | `#atas` | Melayang di kanan bawah, muncul setelah halaman digulir ke bawah, tersembunyi saat di atas halaman; `aria-label="Kembali ke atas"` |
| Tautan situs resmi | `https://www.immuinsasby.com/` | Tautan eksternal; tersedia pada bagian Berita, keadaan gagal/kosong, dan footer |

#### Keadaan Antarmuka
- **Memuat:** hero, tentang, katalog minat, dan alur statis tampil segera; bagian Berita menampilkan status memuat "Memuat berita terbaru dari situs IMM Uinsa Surabaya..." tanpa spinner layar penuh.
- **Default:** seluruh bagian tampil lengkap; berita terbaru tampil; tombol Masuk dan Daftar terlihat di hero.
- **Kosong:** bagian Berita menampilkan pesan belum ada berita beserta tautan ke situs resmi.
- **Kesalahan:** bagian Berita menampilkan pesan gagal muat beserta tautan ke situs resmi; halaman tetap tampil. Untuk kegagalan aset/halaman, tampilkan pesan umum + tombol muat ulang.
- **Pengguna sudah masuk:** halaman tidak ditampilkan; dialihkan ke dasbor/ganti sandi.
- **Hak akses:** publik; tidak ada data terautentikasi yang ditampilkan.

#### Efek Samping
- Tidak mengubah data operasional, akun, atau notifikasi.
- Menambah endpoint publik `GET /api/berita` yang hanya membaca feed situs resmi dan tidak menulis data.

#### Kriteria Penerimaan
- [ ] `/` dapat dibuka tanpa login dan tidak menampilkan data pribadi, daftar akun, statistik operasional, atau kontak Mentor.
- [ ] Konten wajib (identitas, ringkasan, 4 rumpun & 20 minat, alur, berita terbaru, FAQ) tampil lengkap; bagian peran pengguna tidak ditampilkan.
- [ ] Tab rumpun, dialog detail kompetensi minat, garis progres alur, dan accordion FAQ berfungsi dengan papan ketik serta pembaca layar.
- [ ] Bagian Berita memiliki keadaan memuat, kosong, dan gagal muat; tautan berita mengarah ke artikel asli di situs resmi dan membuka tab baru dengan aman.
- [ ] Tombol Masuk dan Daftar sebagai Kader terlihat jelas dan mengarah ke `/masuk` dan `/daftar`.
- [ ] Pengguna yang sudah masuk dan membuka `/` diarahkan ke dasbor/ganti sandi.
- [ ] Tampilan responsif 360 px dan navigasi papan ketik berfungsi.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-012-01 | Pengunjung belum masuk | Membuka `/` | Halaman informasi publik tampil lengkap; tombol Masuk dan Daftar terlihat; berita terbaru tampil atau keadaan kosong/gagal dengan tautan situs resmi; tidak ada data pribadi/kontak Mentor |
| TC-012-02 | Halaman informasi publik terbuka | Menekan tombol Masuk lalu kembali dan menekan tombol Daftar sebagai Kader | Diarahkan ke `/masuk`; setelah kembali, tombol Daftar mengarah ke `/daftar` |
| TC-012-03 | Pengguna sudah masuk dengan `must_change_password = false`; lalu dengan `true` | Membuka `/` | Diarahkan ke `/dasbor`; pada kondisi wajib ganti sandi diarahkan ke `/ganti-kata-sandi` |
| TC-012-04 | Halaman informasi publik terbuka pada lebar 360 px | Menelusuri halaman dengan papan ketik dan pembaca layar | Semua bagian terbaca, urutan fokus logis, tombol dapat dijangkau, kontras dan label memenuhi WCAG 2.1 AA |
| TC-012-05 | Sumber berita mengembalikan feed valid | Membuka `/` | Maksimal 4 berita tampil dengan judul, tanggal, ringkasan, dan tautan artikel asli; tautan eksternal memakai `target="_blank"` dan `rel="noopener noreferrer"`; bagian peran tidak tampil; FAQ tampil sebagai accordion |
| TC-012-06 | Sumber berita gagal atau mengembalikan feed kosong | Membuka `/` | Halaman tetap tampil; bagian Berita menampilkan pesan yang sesuai beserta tautan ke situs resmi; tombol Masuk dan Daftar tetap berfungsi |
| TC-012-07 | Katalog Minat terbuka | Memilih tab rumpun dengan klik dan papan ketik, lalu mengklik salah satu minat | Pill aktif berpindah mengikuti tab; kartu berubah sesuai rumpun; dialog menampilkan deskripsi dan kompetensi target; Esc menutup dan mengembalikan fokus |
| TC-012-08 | Halaman informasi publik terbuka | Mengklik pertanyaan FAQ | Jawaban yang dipilih terbuka, jawaban lain menutup, `aria-expanded` berubah sesuai keadaan |

---

### FS-013: Tes Minat & Rekomendasi Minat

- **Terkait:** PR-013, BR-013
- **Aktor:** Kader (utama), Fasilitator & Admin (melihat hasil), Sistem (penghitung)
- **Prakondisi:** Kader sudah masuk dan biodata lengkap; Kader belum mengirim onboarding (belum memiliki pendampingan `menunggu`/`belum_terhubung`/`aktif`); bank soal aktif tersedia dari seeder. Kader yang sudah menyelesaikan onboarding sebelum fitur berlaku dikecualikan dari kewajiban tes.

#### Alur Utama
1. Setelah biodata berhasil disimpan, frontend mengarahkan Kader ke layar **Tes Minat**. Backend `GET /api/tes-minat` mengembalikan daftar soal aktif berurutan beserta opsi jawabannya tanpa bobot.
2. Kader menjawab setiap soal dengan memilih satu opsi; progres "x/y soal terjawab" tampil; Kader dapat kembali ke soal sebelumnya dan mengubah jawaban sebelum mengirim.
3. Kader meninjau jawaban lalu menekan "Kirim jawaban". Backend memvalidasi semua soal aktif terjawab dengan opsi valid milik masing-masing soal.
4. Backend menghitung skor tiap minat aktif dari jumlah bobot opsi yang dipilih, mengurutkan skor menurun, dan memilih 3 minat teratas. Bila skor sama, urutan katalog (urutan rumpun lalu nama minat) dipakai; bila minat aktif dengan skor positif kurang dari 3, rekomendasi dilengkapi minat aktif lain sesuai urutan katalog.
5. Backend menyimpan percobaan pada `tes_minat_hasil` (jawaban, skor, 3 rekomendasi, waktu) dan mengembalikan 3 rekomendasi (id, nama, rumpun) tanpa skor atau bobot.
6. Layar Hasil Rekomendasi menampilkan 3 minat teratas sebagai saran; Kader menekan "Lanjut pilih minat" untuk masuk ke Orientasi Minat (FS-001). Rekomendasi tampil sebagai penanda pada kartu minat, tetapi seluruh 20 minat aktif tetap dapat dipilih.
7. Kader dapat menekan "Ulangi tes" sebelum onboarding dikirim. Konfirmasi menjelaskan bahwa hasil terakhir yang dipakai; percobaan baru disimpan dan riwayat percobaan lama tetap ada.
8. Setelah onboarding dikirim (`kader_minat` dan `pendampingan` terbentuk), tes terkunci: `POST /api/tes-minat` ditolak 409 `TES_MINAT_TERKUNCI`; hasil terakhir tetap dapat dilihat Kader, Fasilitator saat ini, dan Admin. Mentor tidak dapat melihatnya.
9. Pengiriman onboarding mensyaratkan hasil tes terakhir; bila belum ada, backend menolak 409 `BELUM_TES_MINAT` dan frontend mengarahkan ke Tes Minat.

#### Alur Alternatif
- **A1 — Kader memilih minat di luar rekomendasi:** diperbolehkan; rekomendasi bukan pembatasan pilihan.
- **A2 — Kader mengulang tes sebelum onboarding:** hasil terakhir menggantikan rekomendasi untuk tampilan dan keputusan; riwayat percobaan tetap tersimpan.
- **A3 — Bank soal aktif kosong:** layar menampilkan "Tes Minat belum tersedia. Hubungi Admin Perkaderan."; pengiriman onboarding ditolak.
- **A4 — Katalog tidak memiliki minat aktif:** Tes Minat tidak dapat ditampilkan sebagai jalur onboarding; Kader melihat "Belum ada minat aktif. Silakan hubungi Admin Perkaderan."
- **A5 — Kader sudah onboarding sebelum fitur berlaku:** tetap dapat memakai platform tanpa tes; tidak ada hasil tes retroaktif.
- **A6 — Minat yang direkomendasikan menjadi nonaktif setelah hasil tersimpan:** tampilan rekomendasi menyembunyikan minat nonaktif; Kader dapat mengulang tes atau memilih minat aktif lain.
- **A7 — Admin atau Fasilitator melihat hasil:** pada detail Kader/pendampingan ditampilkan 3 rekomendasi dan minat yang dipilih; Mentor tidak memiliki akses.
- **A8 — Kader mencoba mengirim tes sebelum biodata lengkap:** ditolak 403 `ONBOARDING_REQUIRED`; Kader diarahkan ke Lengkapi Biodata.

#### Alur Kesalahan / Pengecualian
- **E1 — Tidak semua soal aktif dijawab:** 422 "Jawab semua soal Tes Minat sebelum mengirim."; tidak ada hasil disimpan.
- **E2 — Opsi tidak valid, bukan milik soal, atau duplikat:** 422; tidak ada hasil disimpan.
- **E3 — Tes dikirim setelah onboarding selesai:** 409 `TES_MINAT_TERKUNCI` dengan pesan "Tes Minat tidak dapat diubah setelah onboarding dikirim."
- **E4 — Onboarding dikirim tanpa hasil tes:** 409 `BELUM_TES_MINAT` dengan pesan "Selesaikan Tes Minat terlebih dahulu."
- **E5 — Non-Kader mengakses Tes Minat:** ditolak 403.
- **E6 — Kader mencoba melihat hasil tes Kader lain:** ditolak 403.
- **E7 — Mentor mencoba membuka hasil tes Kader:** ditolak 403.
- **E8 — Bank soal aktif kosong:** tidak ada soal yang dapat ditampilkan; pesan "Tes Minat belum tersedia. Hubungi Admin Perkaderan."; pengiriman onboarding ditolak.

#### Aturan Bisnis
- **FS013-R1:** Tes Minat wajib bagi Kader baru sebelum memilih minat dan mengirim onboarding; prasyaratnya biodata lengkap; backend menolak onboarding tanpa hasil tes dengan 409 `BELUM_TES_MINAT`.
- **FS013-R2:** Bank soal awal 20 soal pilihan ganda, masing-masing 4 opsi, disediakan melalui seeder; setiap opsi memiliki bobot ke satu atau beberapa minat. Soal dan opsi memiliki status aktif/nonaktif. Pengelolaan bank soal oleh Admin direncanakan setelah percontohan.
- **FS013-R3:** Penilaian dilakukan server-side; bobot tidak pernah dikirim ke frontend. Setiap opsi hanya boleh memiliki satu bobot per minat; seluruh minat aktif wajib tercakup dalam bank soal.
- **FS013-R4:** Rekomendasi = 3 minat aktif teratas berdasarkan total bobot; tie-break memakai urutan katalog (rumpun lalu nama minat); bila minat aktif dengan skor positif kurang dari 3, rekomendasi dilengkapi minat aktif lain sesuai urutan katalog. Tampilan hanya memuat nama dan rumpun tanpa persentase atau alasan.
- **FS013-R5:** Rekomendasi bersifat saran, bukan kewajiban; Kader tetap memilih tepat 1 minat aktif (FS-001) dan boleh memilih minat di luar rekomendasi.
- **FS013-R6:** Tes dapat diulang sebelum onboarding dikirim; setiap percobaan disimpan; hasil terakhir yang dipakai; setelah onboarding dikirim tes terkunci. Tidak ada batas waktu pengerjaan.
- **FS013-R7:** Hasil Tes Minat dan rekomendasi dapat dilihat Kader pemilik, Fasilitator saat ini, dan Admin; Mentor tidak dapat melihatnya. Bobot soal tidak pernah disertakan pada respons API mana pun.
- **FS013-R8:** Kader yang sudah menyelesaikan onboarding sebelum fitur Tes Minat berlaku tidak diwajibkan mengikuti tes.
- **FS013-R9:** Setiap percobaan dicatat (aktor, waktu) dan peristiwa analitik `tes_minat_selesai` dicatat tanpa teks jawaban atau data pribadi.

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `jawaban[soal_id]` | pilihan | Ya (semua soal aktif) | UUID opsi valid milik soal tersebut; tepat satu opsi per soal | "Jawab semua soal Tes Minat sebelum mengirim." |

#### Keadaan Antarmuka
- **Memuat:** kerangka soal dan opsi dengan skeleton; tombol "Kirim jawaban" nonaktif saat memproses.
- **Kosong:** bank soal belum tersedia → "Tes Minat belum tersedia. Hubungi Admin Perkaderan."; belum ada minat aktif → "Belum ada minat aktif. Silakan hubungi Admin Perkaderan."
- **Kesalahan:** pesan validasi di dekat soal atau ringkasan di atas; jawaban yang sudah dipilih tidak hilang saat gagal.
- **Berhasil:** halaman hasil menampilkan 3 minat teratas beserta rumpun; tombol "Lanjut pilih minat" dan "Ulangi tes" (bila belum onboarding).
- **Hak akses:** Tes Minat hanya untuk Kader yang sudah masuk dengan biodata lengkap; hasil hanya untuk Kader pemilik, Fasilitator saat ini, dan Admin; Mentor tidak dapat membuka hasil.

#### Efek Samping
- Menyimpan baris `tes_minat_hasil` (jawaban, skor, 3 rekomendasi) setiap pengiriman.
- Mencatat peristiwa analitik `tes_minat_selesai` (`id_rekomendasi_utama`, `jumlah_soal`, `percobaan_ke`).
- Tidak membuat notifikasi baru untuk Kader, Fasilitator, Mentor, atau Admin.
- Hasil terakhir muncul di layar Orientasi Minat (S-003) dan detail Kader/pendampingan untuk Fasilitator/Admin.

#### Kriteria Penerimaan
- [ ] Kader wajib menyelesaikan Tes Minat sebelum dapat memilih minat atau mengirim onboarding; backend menolak onboarding tanpa hasil tes.
- [ ] Bank soal awal 20 soal pilihan ganda dari seeder dapat dikerjakan; semua soal aktif wajib dijawab; tidak ada batas waktu.
- [ ] Skor dihitung di backend dari bobot opsi; bobot tidak pernah dikirim ke frontend; 3 rekomendasi minat aktif teratas ditampilkan tanpa skor/persentase/alasan.
- [ ] Rekomendasi bersifat saran; Kader tetap dapat memilih minat aktif mana pun; tes dapat diulang sebelum onboarding dikirim dan hasil terakhir dipakai.
- [ ] Setelah onboarding dikirim, tes terkunci; Kader tetap dapat melihat hasilnya.
- [ ] Hasil dapat dilihat Kader, Fasilitator saat ini, dan Admin; Mentor tidak dapat melihatnya.
- [ ] Bila bank soal atau minat aktif belum tersedia, pesan yang sesuai tampil dan onboarding tidak dapat dikirim.
- [ ] Kader yang sudah menyelesaikan onboarding sebelum fitur berlaku tidak wajib mengikuti tes retroaktif.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-013-01 | Kader sudah lengkapi biodata; bank soal 20 soal aktif | Kader menjawab semua 20 soal, meninjau, lalu mengirim | Hasil tersimpan; layar menampilkan 3 minat teratas beserta rumpun tanpa skor/persentase/alasan; tombol lanjut ke Orientasi Minat tersedia |
| TC-013-02 | Formulir Tes Minat | Mengirim dengan 1 soal belum dijawab, lalu dengan opsi bukan milik soal | Kedua percobaan ditolak 422; tidak ada hasil tersimpan; jawaban lain tidak hilang |
| TC-013-03 | Bank soal dengan dua minat berskor sama pada posisi ke-3 | Kader mengirim jawaban yang menghasilkan skor sama | Rekomendasi memilih minat berdasarkan urutan katalog sebagai tie-break; hanya minat aktif yang direkomendasikan |
| TC-013-04 | Kader sudah punya hasil tes; belum onboarding | Menekan "Ulangi tes", menjawab ulang, mengirim; lalu mengirim onboarding dan mencoba mengulang tes | Percobaan baru tersimpan dan hasil terakhir yang dipakai; setelah onboarding dikirim, `POST /api/tes-minat` ditolak 409 `TES_MINAT_TERKUNCI` |
| TC-013-05 | Kader punya hasil tes dengan rekomendasi A, B, C | Kader memilih minat D di luar rekomendasi | Diperbolehkan; rekomendasi tetap tampil sebagai saran; onboarding dapat dikirim dengan minat D |
| TC-013-06 | Kader memiliki hasil tes | Kader, Fasilitator saat ini, Admin, dan Mentor pemilik rujukan mencoba melihat hasil tes | Kader, Fasilitator, dan Admin dapat melihat 3 rekomendasi; Mentor mendapat 403/tidak ada akses |
| TC-013-07 | Bank soal tidak memiliki soal aktif; atau tidak ada minat aktif | Kader membuka Tes Minat | Pesan "Tes Minat belum tersedia. Hubungi Admin Perkaderan." atau "Belum ada minat aktif. Silakan hubungi Admin Perkaderan."; onboarding tidak dapat dikirim |
| TC-013-08 | Kader sudah menyelesaikan onboarding sebelum fitur Tes Minat dirilis | Kader membuka dasbor dan detail pendampingan | Kader tetap dapat mengakses fitur tanpa diminta tes; tidak ada hasil tes yang dibuat retroaktif |

---

## 4. Transisi Status

| Entitas | Dari | Ke | Pemicu | Peran / Sistem |
|---------|------|----|--------|----------------|
| Pendampingan | (baru) | `menunggu` | Onboarding dikirim dengan Fasilitator dipilih/direkomendasikan memenuhi syarat | Kader / Sistem |
| Pendampingan | (baru) | `belum_terhubung` | Tidak ada Fasilitator memenuhi syarat (kapasitas atau cakupan rumpun) atau tanpa preferensi tanpa kandidat | Sistem |
| Pendampingan | `menunggu` | `aktif` | Fasilitator menerima | Fasilitator |
| Pendampingan | `menunggu` | `ditolak` | Fasilitator menolak dengan alasan | Fasilitator |
| Pendampingan | `menunggu` | `belum_terhubung` | Kapasitas penuh atau cakupan rumpun tidak sesuai saat penerimaan | Sistem |
| Pendampingan | `menunggu`, `belum_terhubung`, `ditolak` | `aktif` | Penugasan Admin | Admin |
| Pendampingan | `menunggu`, `belum_terhubung`, `ditolak` | `dibatalkan` | Pembatalan oleh Kader atau Admin beralasan | Kader / Admin |
| Pendampingan | `aktif` | `aktif` | Pengalihan Fasilitator dengan alasan | Admin |
| Pendampingan | `aktif` | `diakhiri` | Pengakhiran lebih awal dengan alasan | Admin |
| Siklus Minat | (baru) | `aktif` | Pendampingan menjadi `aktif` (satu siklus untuk minat Kader) | Sistem |
| Siklus Minat | `aktif` | `selesai` | Menutup tinjauan akhir siklus | Fasilitator |
| Siklus Minat | `aktif` | `diakhiri` | Admin mengakhiri pendampingan aktif | Admin |
| Siklus Minat | `selesai`/`diakhiri` | (baru) `aktif` | Kader memulai siklus baru untuk minat yang sama selama pendampingan `aktif` | Kader / Sistem |
| Penugasan | (baru) | `diberikan` | Fasilitator membuat penugasan (maks. 3) | Fasilitator |
| Penugasan | `diberikan` | `dikumpulkan` | Kader mengirim catatan + tautan | Kader |
| Penugasan | `dikumpulkan` | `diterima` | Fasilitator menerima | Fasilitator |
| Penugasan | `dikumpulkan` | `revisi` | Fasilitator meminta revisi dengan umpan balik | Fasilitator |
| Penugasan | `revisi` | `dikumpulkan` | Kader mengirim ulang | Kader |
| Rujukan Mentor | (baru) | `menunggu` | Fasilitator membuat rujukan (Kader `siap_rujukan`) | Fasilitator |
| Rujukan Mentor | `menunggu` | `diterima` | Mentor menerima | Mentor |
| Rujukan Mentor | `menunggu` | `ditolak` | Mentor menolak dengan alasan | Mentor |
| Rujukan Mentor | `menunggu`, `diterima` | `dibatalkan` | Fasilitator membatalkan beralasan atau sistem menutup siklus/pendampingan | Fasilitator / Sistem |
| Rujukan Mentor | `diterima` | `selesai` | Mentor menutup dengan minimal satu catatan pertemuan dan catatan hasil | Mentor |
| Akun | `aktif` | `nonaktif` | Keputusan Admin (termasuk akun dorman) | Admin |
| Akun | `nonaktif` | `aktif` | Admin mengaktifkan kembali | Admin |
| Asesmen | tersedia → terkirim → terkunci | — | Kader mengirim; 7 hari setelah pengiriman atau penutupan siklus | Kader / Sistem |

> Selain transisi di atas: penugasan boleh disunting/dihapus Fasilitator hanya selama status `diberikan`; catatan pertemuan Mentor hanya boleh ditambah/disunting selama rujukan `diterima`; refleksi dan rencana aksi Kader hanya boleh diisi/diedit selama rujukan `selesai` dan siklus `aktif`. Tidak ada transisi otomatis yang mengubah status akun, mengakhiri pendampingan karena waktu, atau mengaktifkan/menonaktifkan minat tanpa aksi Admin.

---

## 5. Matriks Ketertelusuran

| Kebutuhan PRD | Fitur FSD | Skenario Uji |
|---------------|-----------|--------------|
| PR-001 | FS-001, FS-013 | TC-001-01 s.d. TC-001-11, TC-013-01 s.d. TC-013-08 |
| PR-002 | FS-002 | TC-002-01 s.d. TC-002-09 |
| PR-003 | FS-003 | TC-003-01 s.d. TC-003-07 |
| PR-004 | FS-004 | TC-004-01 s.d. TC-004-05 |
| PR-005 | FS-005 | TC-005-01 s.d. TC-005-08 |
| PR-006 | FS-006 | TC-006-01 s.d. TC-006-08 |
| PR-007 | FS-007 | TC-007-01 s.d. TC-007-08 |
| PR-008 | FS-008 | TC-008-01 s.d. TC-008-06 |
| PR-009 | FS-009 | TC-009-01 s.d. TC-009-07 |
| PR-010 | FS-010 | TC-010-01 s.d. TC-010-04 |
| PR-011 | FS-011 | Belum dijadwalkan (P2) |
| PR-012 | FS-012 | TC-012-01 s.d. TC-012-08 |
| PR-013 | FS-013 | TC-013-01 s.d. TC-013-08 |

---

## 6. Asumsi & Pertanyaan Terbuka

### Asumsi
- Hari kerja untuk ambang rujukan adalah Senin–Jumat; hari libur nasional belum dikecualikan pada MVP.
- "Hari ini" dan tanggal sesi mengikuti WIB.
- Akun Kader langsung aktif setelah pendaftaran username dan password; onboarding (biodata, Tes Minat, tepat 1 minat, satu Fasilitator) wajib selesai sebelum dasbor; tidak ada verifikasi email pada MVP.
- Tes Minat adalah tes minat/kecenderungan (bukan ujian benar-salah); bank soal awal 20 soal pilihan ganda dan bobot per opsi disediakan seeder; Kader dapat mengulang tes sebelum onboarding dikirim dan hasil terakhir yang dipakai; rekomendasi 3 minat teratas bersifat saran tanpa persentase/alasan; hasil dapat dilihat Kader, Fasilitator saat ini, dan Admin, tidak untuk Mentor; pengelolaan bank soal oleh Admin direncanakan setelah percontohan.
- Kader menjadi fokus pada satu bidang: Kader memilih tepat 1 minat; Fasilitator memiliki cakupan rumpun (satu atau beberapa rumpun, diatur Admin) yang harus mencakup rumpun minat Kader; setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif; kapasitasnya dihitung per Kader aktif.
- Tepat 3 penugasan per Kader, sekali seumur pendampingan; tidak diulang saat siklus baru; bukti berupa catatan dan tautan tanpa unggah berkas.
- Kader `siap_rujukan` setelah 3 penugasan diterima dan status bertahan untuk siklus berikutnya.
- Catatan pertemuan Mentor dapat lebih dari satu dan seluruhnya dapat dibaca Kader, Fasilitator, dan Admin; tidak ada catatan internal.
- Cakupan rumpun Mentor diturunkan dari minat keahliannya; setiap rumpun wajib memiliki sedikitnya satu Mentor aktif; Fasilitator dapat merujuk ke Mentor satu rumpun dengan prioritas minat keahlian persis.
- Refleksi Kader dan rencana aksi 1–3 langkah wajib terisi pada rujukan `selesai` sebelum siklus dapat ditutup.
- Siklus minat baru dapat dimulai Kader selama pendampingan `aktif` dan tidak membuat penugasan baru.
- Notifikasi hanya dalam aplikasi; kegagalan pengiriman notifikasi tidak membatalkan aksi bisnis utama.
- Semester aktif dikonfigurasi Admin sebelum percontohan; tanpa semester aktif, statistik periode dasbor Admin tampil kosong.
- Katalog awal 20 minat mengikuti PRD Lampiran A dan dapat disunting Admin.
- Implementasi kode saat ini sudah menerapkan gerbang onboarding, model pendampingan Kader–Fasilitator dengan cakupan rumpun, dan siklus minat; aturan Tes Minat wajib dan pemilihan tepat 1 minat pada dokumen ini belum diterapkan dan menjadi acuan penyesuaian berikutnya.

### Pertanyaan Terbuka
Tidak ada pertanyaan terbuka yang menghambat implementasi MVP. Keputusan bisnis Opsi B dan aturan turunannya sudah ditetapkan. Kolom yang sengaja kosong (tanggal mulai percontohan, nama pemelihara, persetujuan BRD) tetap mengikuti [BRD](./BRD.md).

---

## Lampiran

### Glosarium
- **Pendampingan:** Hubungan kerja satu Kader dengan satu Fasilitator; memiliki status permintaan/aktif/diakhiri, 3 penugasan, dan sesi.
- **Cakupan Rumpun:** Untuk Fasilitator, daftar rumpun yang disimpan pada `facilitator_profiles.rumpun` dan diatur Admin; untuk Mentor, daftar rumpun yang diturunkan dari minat keahliannya pada `mentor_minat`. Menjadi syarat pencocokan Kader–Fasilitator dan Fasilitator–Mentor; setiap rumpun wajib memiliki sedikitnya satu Fasilitator dan satu Mentor aktif.
- **Tes Minat:** Tes minat/kecenderungan wajib sebelum Kader memilih minat; berisi soal pilihan ganda berbobot yang menghasilkan rekomendasi minat sebagai saran.
- **Rekomendasi Minat:** Tiga minat teratas hasil perhitungan jawaban Tes Minat yang ditampilkan kepada Kader tanpa persentase/alasan; bukan pembatasan pilihan.
- **Siklus Minat:** Siklus pengembangan untuk minat tunggal Kader di bawah pendampingan; berisi rujukan Mentor, catatan pertemuan, refleksi & rencana aksi, asesmen, serta status `aktif`/`selesai`/`diakhiri`.
- **Fasilitator saat ini:** Fasilitator yang tercatat pada `pendampingan.fasilitator_id`; setelah pengalihan, hanya Fasilitator baru yang berhak.
- **Penugasan Kader:** Tugas dari Fasilitator (maksimal/target 3 per Kader) dengan status `diberikan`/`dikumpulkan`/`revisi`/`diterima`.
- **Siap Rujukan:** Status Kader setelah ketiga penugasan diterima; membuka pembuatan rujukan Mentor dan bertahan untuk siklus berikutnya.
- **Rujukan Mentor:** Pencatatan oleh Fasilitator untuk menjembatani Kader kepada Mentor pada satu siklus minat.
- **Catatan Pertemuan Mentor:** Catatan per pertemuan yang ditambahkan Mentor selama rujukan `diterima`; dapat dibaca Kader, Fasilitator, dan Admin.
- **Refleksi & Rencana Aksi:** Tulisan Kader setelah rujukan selesai, berisi refleksi dan 1–3 langkah tindak lanjut; wajib sebelum siklus ditutup.
- **Tinjauan akhir siklus:** Proses penutupan siklus minat: asesmen akhir dan komentar Fasilitator, lalu penutupan siklus.
- **Akun dorman:** Akun `aktif` tanpa masuk berhasil selama 6 bulan kalender berturut-turut.
- **Kader aktif (metrik):** Akun Kader `aktif` dengan ≥1 pendampingan `aktif`.

### Referensi
- [Dokumen Kebutuhan Produk (PRD)](./PRD.md) v0.12
- [Dokumen Kebutuhan Bisnis (BRD)](./BRD.md) v0.10
- [Dokumen Spesifikasi Teknis (TSD)](./TSD.md) v0.9
- [Dokumen Desain (DESIGN)](./DESIGN.md) v0.30

### Riwayat Perubahan
| Tanggal | Versi | Perubahan | Penulis |
|---------|-------|-----------|---------|
| 18 Des 2026 | 0.1 | Draf awal FSD: aturan global, 11 fitur (FS-001–FS-011), transisi status, matriks ketertelusuran, dan skenario uji | Pemilik Produk |
| 18 Des 2026 | 0.2 | Menambahkan FS-012 Halaman Informasi Publik (PR-012) beserta aturan bisnis, keadaan antarmuka, dan skenario uji TC-012; memperbarui hak akses publik dan matriks ketertelusuran | Pemilik Produk |
| 18 Des 2026 | 0.3 | Mengganti bagian peran pengguna dan FAQ pada FS-012 dengan berita terbaru dari situs resmi IMM Uinsa Surabaya melalui `GET /api/berita`; memperbarui alur, aturan bisnis, keadaan antarmuka, kriteria penerimaan, dan TC-012 | Pemilik Produk |
| 18 Des 2026 | 0.4 | Menyesuaikan jumlah berita terbaru di halaman informasi publik menjadi 4 (satu berita utama dan hingga tiga berita ringkas) melalui `limit=4`; memperbarui FS-012 dan TC-012-05 | Pemilik Produk |
| 18 Des 2026 | 0.5 | Mengubah tata letak Berita menjadi grid 4 kolom satu baris di desktop (2 kolom tablet, 1 kolom ponsel) dengan gambar di bawah ringkasan; memperbarui alur FS-012 | Pemilik Produk |
| 18 Des 2026 | 0.6 | Membalik urutan kartu Berita menjadi gambar di bagian atas, lalu tanggal, judul, dan ringkasan di bawahnya; memperbarui alur FS-012 | Pemilik Produk |
| 18 Des 2026 | 0.7 | Menambahkan teks tautan "Lihat selengkapnya" pada ringkasan berita dan mengatur warna judul berita marun saat diam serta warna teks utama saat hover; memperbarui alur FS-012 | Pemilik Produk |
| 18 Des 2026 | 0.8 | Menjadikan header halaman informasi publik sticky dan navigasi bagian ponsel membungkus tanpa scroll horizontal; memperbarui alur FS-012 | Pemilik Produk |
| 18 Des 2026 | 0.9 | Menambahkan saringan katalog minat per rumpun, penanda bagian aktif pada navigasi, dan gulir halus yang menghormati preferensi kurangi gerak; memperbarui FS-012 | Pemilik Produk |
| 18 Des 2026 | 0.10 | Menjadikan setiap bagian utama halaman informasi publik setinggi satu layar penuh dengan scroll snap dan menyesuaikan kepadatan Katalog Minat; memperbarui FS-012 | Pemilik Produk |
| 18 Des 2026 | 0.11 | Menghapus teks tambahan pembaca layar pada tautan eksternal dan menambahkan tombol panah kembali ke atas yang muncul setelah halaman digulir; memperbarui FS-012 | Pemilik Produk |
| 18 Des 2026 | 0.12 | Menambahkan tab rumpun dengan indikator geser, dialog detail kompetensi minat, garis progres alur, dan accordion FAQ; memperbarui FS-012 | Pemilik Produk |
| 20 Des 2026 | 0.13 | Mengubah autentikasi menjadi login username; pendaftaran Kader hanya username/password dan biodata dilengkapi setelah masuk; memperbarui FS-001, FS-007, validasi umum, dan skenario uji | Pemilik Produk |
| 20 Des 2026 | 0.14 | Opsi B: gerbang onboarding; satu Fasilitator per Kader tanpa cakupan minat; Rencana Pengembangan menjadi 3 penugasan Kader (FS-003); pendampingan & siklus minat dipisah; rujukan Mentor mensyaratkan 3 penugasan diterima, catatan pertemuan berulang terlihat Kader, refleksi & rencana aksi; syarat penutupan siklus; pembaruan FS-001–FS-010, transisi, matriks, asumsi, glosarium, dan skenario uji | Pemilik Produk |
| 23 Des 2026 | 0.15 | Cakupan rumpun Fasilitator (satu atau beberapa rumpun, diatur Admin, setiap rumpun memiliki sedikitnya satu Fasilitator aktif); pencocokan Mentor per rumpun dengan prioritas minat keahlian persis dan kewajiban setiap rumpun memiliki sedikitnya satu Mentor aktif; penjagaan Admin untuk pelepasan cakupan, penonaktifan, perubahan peran, dan perpindahan rumpun minat; pembaruan FS-001, FS-002, FS-005, FS-007, FS-008, asumsi, glosarium, dan skenario uji | Pemilik Produk |
| 25 Des 2026 | 0.16 | Menambahkan FS-013 Tes Minat & Rekomendasi Minat (tes minat/kecenderungan wajib sebelum memilih minat, bank soal awal 20 soal dari seeder, penilaian bobot di backend, 3 rekomendasi minat sebagai saran, boleh diulang sebelum onboarding, hasil untuk Kader/Fasilitator/Admin, pengelolaan bank soal Admin sebagai rencana berikutnya); mengubah pemilihan minat menjadi tepat 1 minat; memperbarui FS-001, FS-002, FS-004, FS-006, FS-007, FS-008, FS-010, FS-012, transisi, ketertelusuran, asumsi, dan glosarium | Pemilik Produk |
