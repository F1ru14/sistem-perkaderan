# Dokumen Spesifikasi Fungsional (FSD)

> **Proyek:** Platform Digital Perkaderan IMM Uinsa Surabaya  
> **Dokumen:** Dokumen Spesifikasi Fungsional (FSD)  
> **Versi:** 0.11 (Draf)  
> **Status:** Draf  
> **Pemilik:** Bidang Perkaderan, IMM Uinsa Surabaya (Pemilik Produk)  
> **Terakhir Diperbarui:** 18 Desember 2026  
> **Terkait:** [PRD](./PRD.md) v0.7, [BRD](./BRD.md) v0.6, [TSD](./TSD.md) v0.5, [DESIGN](./DESIGN.md) v0.23

---

## 1. Tujuan & Ruang Lingkup

Dokumen ini menetapkan perilaku tepat setiap fitur: pelaku, prakondisi, alur, aturan bisnis, validasi, keadaan antarmuka, efek samping, dan skenario uji yang dapat diverifikasi. FSD menjadi acuan implementasi dan pengujian; [PRD](./PRD.md) tetap menjadi acuan kebutuhan produk.

### Indeks Fitur

| ID FSD | Fitur | Kebutuhan PRD | Prioritas |
|--------|-------|---------------|-----------|
| FS-001 | Pendaftaran Mandiri Kader & Pemilihan Minat | PR-001 | P0 |
| FS-002 | Pencocokan & Koneksi Fasilitator | PR-002 | P0 |
| FS-003 | Rencana Pengembangan | PR-003 | P0 |
| FS-004 | Sesi Pendampingan & Refleksi | PR-004 | P0 |
| FS-005 | Rujukan ke Mentor | PR-005 | P0 |
| FS-006 | Asesmen Diri Kompetensi & Siklus Pendampingan | PR-006 | P0 |
| FS-007 | Data Induk, Katalog, & Manajemen Pengguna | PR-007 | P0 |
| FS-008 | Dasbor Pemantauan | PR-008 | P0 |
| FS-009 | Notifikasi & Pengingat Dalam Aplikasi | PR-009 | P0 |
| FS-010 | Ekspor Laporan | PR-010 | P1 |
| FS-011 | Notifikasi WhatsApp & Sinkronisasi Kalender | PR-011 | P2 |
| FS-012 | Halaman Informasi Publik | PR-012 | P0 |

---

## 2. Aturan Global

### 2.1 Peran & Hak Akses

| Kapabilitas | Kader | Fasilitator | Mentor | Admin Perkaderan |
|-------------|-------|-------------|--------|-------------------|
| Mendaftar mandiri & mengisi biodata | Ya | — | — | — |
| Melihat profil sendiri | Ya | Ya | Ya | Ya |
| Mengajukan permintaan pendampingan (1–3 minat) | Ya | — | — | — |
| Membatalkan permintaan nonaktif miliknya | Ya | — | — | — |
| Menerima/menolak permintaan yang ditujukan | — | Ya | — | — |
| Menugaskan, mengalihkan, membatalkan permintaan | — | — | — | Ya |
| Menyunting draf rencana pengembangan | Ya (miliknya) | Ya (binaannya) | — | — |
| Menerbitkan rencana & mengubah status tujuan | — | Ya (binaannya) | — | — |
| Mencatat & menyunting catatan sesi | — | Ya (binaannya) | — | — |
| Menulis refleksi sesi | Ya (miliknya) | — | — | — |
| Mengirim asesmen awal/akhir | Ya (miliknya) | — | — | — |
| Membuka & menutup tinjauan akhir siklus | — | Ya (binaannya) | — | — |
| Mengakhiri pendampingan lebih awal | — | — | — | Ya |
| Membuat & membatalkan rujukan Mentor | — | Ya (binaannya) | — | — |
| Menerima/menolak rujukan, menulis catatan & hasil | — | — | Ya (rujukannya) | — |
| Melihat kontak Mentor | Tidak | Ya | Ya (miliknya) | Ya |
| Melihat rujukan | Ya (miliknya; tanpa kontak Mentor) | Ya (binaannya) | Ya (yang ditujukan) | Ya |
| Mengelola katalog, akun, peran, cakupan, kapasitas, semester | — | — | — | Ya |
| Memutuskan akun dorman (nonaktifkan/biarkan/aktifkan) | — | — | — | Ya |
| Melihat dasbor | Ya (miliknya) | Ya (binaannya) | Ya (rujukannya) | Ya (seluruhnya) |
| Menerima notifikasi | Ya (miliknya) | Ya (miliknya) | Ya (miliknya) | Ya (miliknya + peringatan Admin) |
| Mengekspor laporan | — | — | — | Ya |

> Halaman informasi publik (`/`) dapat diakses tanpa masuk oleh siapa pun, termasuk pengunjung yang belum memiliki akun. Semua pembatasan fitur lain di atas wajib diperiksa di sisi server, bukan hanya disembunyikan di antarmuka.

### 2.2 Ruang Lingkup Data per Peran

- **Pengunjung publik:** hanya konten informasi publik statis; tidak ada data pribadi, data kader, kontak Mentor, atau data operasional.
- **Kader:** hanya profilnya sendiri, permintaan dan pendampingannya, rencana, catatan sesi, refleksi, asesmen, rujukan yang ditujukan kepadanya (tanpa kontak Mentor), dan notifikasinya sendiri.
- **Fasilitator:** permintaan yang ditujukan kepadanya dan pendampingan yang saat ini ditugaskan kepadanya; setelah pengalihan, ia kehilangan akses ke pendampingan tersebut dan seluruh riwayatnya.
- **Mentor:** hanya rujukan yang ditujukan kepadanya beserta konteks kader yang melekat pada rujukan; tidak menerima NIM atau nomor WhatsApp kader; dapat melihat kontak miliknya sendiri.
- **Admin Perkaderan:** seluruh data operasional dan laporan. Kata sandi sementara tidak pernah ditampilkan kembali setelah dibuat.

### 2.3 Konvensi Lintas Fitur

- **Waktu & tanggal:** disimpan dalam UTC, ditampilkan dalam WIB (Asia/Jakarta). Format tanggal `DD MMM YYYY` (contoh: `18 Des 2026`); waktu `DD MMM YYYY HH:mm WIB`. "Hari ini" mengacu pada tanggal WIB.
- **Identitas:** setiap entitas memakai ID internal (UUID). Semua relasi merujuk ID; tidak ada nomor urut yang dapat ditebak sebagai identitas.
- **Daftar & halaman:** bawaan 20 baris per halaman, maksimum 100; urutan bawaan terbaru lebih dulu untuk permintaan, sesi, rujukan, dan notifikasi. Katalog diurutkan berdasarkan urutan rumpun (Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan), lalu nama minat.
- **Konkurensi & transaksi:** penerimaan/penugasan/pengalihan, perubahan kapasitas, dan penutupan siklus dijalankan dalam transaksi dengan penguncian baris terkait dan pemeriksaan ulang status, kapasitas, cakupan, dan batas 2 minat. Jika status sudah berubah oleh aksi lain, server menolak dengan pesan "Data sudah berubah. Muat ulang halaman lalu coba lagi." (HTTP 409).
- **Idempotensi:** tombol aksi dinonaktifkan selama permintaan diproses; menandai notifikasi dibaca bersifat idempoten; pengiriman formulir yang sama dua kali tidak boleh membuat dua catatan (kecuali memang aksi baru yang sah).
- **Status baku:**
  - Pendampingan/permintaan: `menunggu`, `belum_terhubung`, `ditolak`, `aktif`, `dibatalkan`, `selesai`, `diakhiri`.
  - Rencana: `draf`, `aktif`, `selesai`.
  - Tujuan rencana: `terbuka`, `tercapai`, `tidak_tercapai`.
  - Rujukan Mentor: `menunggu`, `diterima`, `ditolak`, `dibatalkan`, `selesai`.
  - Akun: `aktif`, `nonaktif`.
  - Peran: `kader`, `fasilitator`, `mentor`, `admin`.

**Definisi perhitungan dan ambang**

| Istilah | Definisi |
|---------|----------|
| Kader terdaftar | Akun berperan Kader dengan status `aktif`. |
| Kader aktif (metrik) | Akun Kader `aktif` yang memiliki sedikitnya satu pendampingan berstatus `aktif`. |
| Hari kalender | Selisih hari kalender berdasarkan tanggal WIB. |
| Hari kerja | Senin–Jumat. Hari libur nasional belum dikecualikan pada MVP. |
| Permintaan `menunggu` > 3 hari | Permintaan berstatus `menunggu` dengan hari ini − tanggal permintaan dibuat > 3 hari kalender. |
| Permintaan `belum_terhubung` > 7 hari | Permintaan berstatus `belum_terhubung` dengan hari ini − tanggal permintaan dibuat > 7 hari kalender. |
| Rencana draf > 14 hari | Pendampingan `aktif` dengan rencana `draf` dan hari ini − tanggal pendampingan aktif > 14 hari kalender. |
| Tanpa sesi > 30 hari | Pendampingan `aktif` dengan acuan tanggal sesi terakhir (atau tanggal aktif jika belum ada sesi) dan hari ini − acuan > 30 hari kalender. |
| Rujukan `menunggu` > 3 hari kerja | Rujukan `menunggu` dengan selisih hari kerja antara tanggal rujukan dibuat dan hari ini > 3. |
| Asesmen awal terlambat | Pendampingan `aktif`, asesmen awal belum dikirim, dan hari ini − tanggal aktif > 7 hari kalender. |
| Asesmen akhir terlambat | Tinjauan akhir siklus terbuka, asesmen akhir belum dikirim, dan hari ini − tanggal tinjauan dibuka > 14 hari kalender. |
| Akun dorman | Akun `aktif` yang tidak pernah masuk berhasil selama 6 bulan kalender berturut-turut; acuan waktu adalah waktu masuk terakhir yang berhasil, atau waktu pendaftaran jika belum pernah masuk. |
| Pertumbuhan kompetensi | Skor asesmen akhir − skor asesmen awal per kompetensi. Selisih ≥ +1 dihitung sebagai peningkatan. |

### 2.4 Validasi Umum

| Data | Aturan | Pesan kesalahan |
|------|--------|-----------------|
| Nama lengkap | Wajib, dipangkas spasi tepi, 3–100 karakter | "Nama lengkap wajib diisi (3–100 karakter)." |
| Surel | Wajib, format surel valid, huruf kecil, unik tanpa membedakan huruf besar/kecil, maks. 254 karakter | "Format surel tidak valid." / "Surel sudah terdaftar." |
| Kata sandi | Wajib saat mendaftar/ganti sandi, 8–72 byte, memuat huruf dan angka | "Kata sandi harus 8–72 karakter dan memuat huruf serta angka." |
| Konfirmasi kata sandi | Wajib sama dengan kata sandi | "Konfirmasi kata sandi tidak sama." |
| NIM | Wajib, 5–30 karakter alfanumerik, unik | "NIM harus 5–30 karakter alfanumerik." / "NIM sudah terdaftar." |
| Nomor WhatsApp | Wajib, format Indonesia (`08…`, `628…`, atau `+628…`), dinormalisasi ke `628…`, 10–15 digit | "Nomor WhatsApp tidak valid. Gunakan format 08… atau 628…." |
| Angkatan | Wajib, 4 digit, 2000 sampai tahun berjalan + 1 | "Angkatan harus tahun 4 digit antara 2000 dan {tahun+1}." |
| Teks bebas | Dipangkas spasi tepi; panjang dihitung per karakter Unicode; batas mengikuti kolom | "Isian {nama kolom} maksimal {batas} karakter." |
| Referensi entitas | ID harus ada dan memenuhi syarat status/akses aksi | "Data yang dipilih tidak ditemukan atau tidak lagi memenuhi syarat." |

Kesalahan validasi ditampilkan di dekat kolom terkait dan diringkas di bagian atas formulir. Kesalahan server menampilkan pesan umum "Terjadi kesalahan. Coba lagi." tanpa membocorkan detail internal.

---

## 3. Spesifikasi Fitur

### FS-001: Pendaftaran Mandiri Kader & Pemilihan Minat

- **Terkait:** PR-001, BR-002 (katalog dari BR-001; Lampiran A PRD)
- **Aktor:** Kader (utama), Admin (penerima notifikasi)
- **Prakondisi:** Aplikasi tersedia. Untuk tahap pemilihan minat, tersedia sedikitnya satu minat `aktif`; jika belum ada, akun tetap dapat dibuat dan halaman pemilihan menampilkan keadaan kosong.

#### Alur Utama
1. Kader membuka formulir pendaftaran dan mengisi biodata: nama lengkap, surel, kata sandi, konfirmasi kata sandi, NIM, nomor WhatsApp, dan angkatan.
2. Sistem memvalidasi seluruh isian dan keunikan surel serta NIM, membuat akun Kader berstatus `aktif`, lalu langsung membuat sesi masuk. Sistem membuat notifikasi dalam aplikasi untuk Admin "Kader baru mendaftar".
3. Kader diarahkan ke orientasi pemilihan minat. Hanya minat `aktif` yang ditampilkan (katalog Lampiran A atau hasil suntingan Admin), dikelompokkan berdasarkan empat rumpun. Setiap minat menampilkan nama rumpunnya secara otomatis.
4. Kader memilih 1–3 minat (boleh lintas rumpun). Untuk setiap minat, kader mengisi motivasi (maks. 300 karakter) dan 1–3 tujuan awal (masing-masing maks. 200 karakter).
5. Untuk setiap minat, kader memilih Fasilitator dari daftar Fasilitator memenuhi syarat (aktif, membina minat tersebut, kapasitas tersedia, dan belum menangani 2 minat lain kader yang sama), atau memilih "tanpa preferensi".
6. Saat dikirim, sistem memeriksa ulang seluruh syarat dalam satu transaksi:
   - Bila Fasilitator dipilih dan masih memenuhi syarat: dibuat pendampingan berstatus `menunggu` untuk Fasilitator tersebut.
   - Bila tanpa preferensi: sistem memilih Fasilitator memenuhi syarat dengan jumlah pendampingan `aktif` paling sedikit; bila sama, dipilih ID Fasilitator terkecil. Bila tidak ada yang memenuhi syarat, status `belum_terhubung`.
   - Bila kader memilih 3 minat dan Fasilitator yang sama sudah dipakai untuk 2 minat lain, pilihan untuk minat ketiga wajib Fasilitator berbeda; bila tidak ada, status `belum_terhubung`.
7. Sistem menampilkan halaman konfirmasi berisi daftar minat, rumpun, status permintaan, dan langkah berikutnya.

#### Alur Alternatif
- **A1 — Tanpa preferensi:** sistem memilih Fasilitator beban terendah; kader tidak perlu memilih.
- **A2 — Tidak ada Fasilitator memenuhi syarat:** permintaan tetap dibuat dengan status `belum_terhubung` dan masuk antrean Admin.
- **A3 — Kader memilih 3 minat:** dua minat pertama boleh memakai Fasilitator yang sama; minat ketiga otomatis dibatasi ke Fasilitator lain yang memenuhi syarat.
- **A4 — Kader belum memilih minat setelah mendaftar:** akun tetap `aktif`; dasbor Kader menampilkan keadaan kosong "Kamu belum memilih minat" dengan tombol menuju pemilihan minat.
- **A5 — Kader menarik atau membatalkan permintaan:** diatur di FS-002; setelah `dibatalkan`/`ditolak`/`selesai`/`diakhiri`, kader dapat membuat permintaan baru untuk minat yang sama (siklus baru).

#### Alur Kesalahan / Pengecualian
- **E1 — Isian tidak valid:** tampilkan kesalahan per kolom; tidak ada akun atau permintaan yang dibuat.
- **E2 — Surel atau NIM sudah terdaftar:** tolak dengan pesan kolom; tidak membuat akun.
- **E3 — Fasilitator pilihan tidak lagi memenuhi syarat saat dikirim:** tolak seluruh pengiriman dengan pesan "Fasilitator yang dipilih sudah tidak tersedia. Pilih Fasilitator lain atau gunakan rekomendasi sistem."; kader dapat mengubah pilihan tanpa kehilangan isian lain.
- **E4 — Gagal menyimpan karena gangguan server:** tidak ada akun/permintaan setengah jadi; tampilkan pesan umum dan izinkan mencoba lagi.
- **E5 — Kombinasi permintaan sudah ada:** bila kader sudah memiliki pendampingan berstatus `menunggu`, `belum_terhubung`, atau `aktif` untuk minat yang sama, permintaan baru untuk minat itu ditolak dengan pesan "Minat ini masih memiliki permintaan atau pendampingan yang berjalan."

#### Aturan Bisnis
- **FS001-R1:** Akun Kader langsung aktif setelah biodata valid; tidak memerlukan persetujuan Admin.
- **FS001-R2:** Minat yang dapat dipilih hanya minat `aktif`; setiap minat terpetakan ke tepat satu rumpun dan rumpun tidak dapat diubah kader.
- **FS001-R3:** 1–3 minat per pengajuan; minat duplikat ditolak.
- **FS001-R4:** Setiap minat wajib memiliki motivasi (maks. 300 karakter) dan 1–3 tujuan awal (masing-masing maks. 200 karakter).
- **FS001-R5:** Satu akun Kader hanya boleh memiliki satu pendampingan berstatus `menunggu`, `belum_terhubung`, atau `aktif` per minat. Status `ditolak`, `dibatalkan`, `selesai`, dan `diakhiri` tidak menghalangi pengajuan baru.
- **FS001-R6:** Satu Fasilitator hanya boleh membina 1–2 minat dan hanya boleh menangani maksimal 2 minat untuk kader yang sama; batas 2 minat per kader dihitung dari pendampingan berstatus `menunggu` atau `aktif` dengan Fasilitator yang sama.
- **FS001-R7:** Beban untuk rekomendasi otomatis = jumlah pendampingan berstatus `aktif` milik Fasilitator (lintas minat dan kader).
- **FS001-R8:** Kapasitas diperiksa saat penerimaan/penugasan; kapasitas tidak memblokir pengajuan permintaan.

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `nama_lengkap` | teks | Ya | 3–100 karakter | "Nama lengkap wajib diisi (3–100 karakter)." |
| `surel` | teks | Ya | Format surel, unik, maks. 254 | "Format surel tidak valid." / "Surel sudah terdaftar." |
| `kata_sandi` | rahasia | Ya | 8–72 byte, huruf + angka | "Kata sandi harus 8–72 karakter dan memuat huruf serta angka." |
| `konfirmasi_kata_sandi` | rahasia | Ya | Sama dengan `kata_sandi` | "Konfirmasi kata sandi tidak sama." |
| `nim` | teks | Ya | 5–30 alfanumerik, unik | "NIM harus 5–30 karakter alfanumerik." / "NIM sudah terdaftar." |
| `whatsapp` | teks | Ya | Format Indonesia, normalisasi `628…` | "Nomor WhatsApp tidak valid. Gunakan format 08… atau 628…." |
| `angkatan` | angka | Ya | 4 digit, 2000–tahun berjalan+1 | "Angkatan harus tahun 4 digit antara 2000 dan {tahun+1}." |
| `minat_ids` | pilihan | Ya | 1–3, semuanya `aktif`, unik | "Pilih 1–3 minat aktif tanpa duplikat." |
| `motivasi[minat]` | teks | Ya | maks. 300 karakter | "Motivasi untuk {minat} wajib diisi (maks. 300 karakter)." |
| `tujuan_awal[minat][]` | teks | Ya | 1–3 tujuan per minat, masing-masing maks. 200 karakter | "Isi 1–3 tujuan awal untuk {minat}; setiap tujuan maks. 200 karakter." |
| `fasilitator_pilihan[minat]` | pilihan | Tidak | ID Fasilitator memenuhi syarat atau kosong (tanpa preferensi) | "Fasilitator yang dipilih sudah tidak tersedia. Pilih Fasilitator lain atau gunakan rekomendasi sistem." |

#### Keadaan Antarmuka
- **Memuat:** kerangka formulir dan katalog; tombol "Mendaftar…" nonaktif saat mengirim.
- **Kosong:** belum ada minat aktif → "Belum ada minat aktif. Silakan hubungi Admin Perkaderan."; belum ada permintaan → "Kamu belum memilih minat."
- **Kesalahan:** pesan per kolom; pesan umum di atas formulir bila server gagal.
- **Berhasil:** "Pendaftaran berhasil. Akunmu sudah aktif." lalu daftar status permintaan per minat.
- **Hak akses:** formulir pendaftaran dapat diakses publik; pemilihan minat hanya untuk pengguna berperan Kader yang sudah masuk.

#### Efek Samping
- Membuat akun Kader `aktif`, sesi masuk, dan notifikasi Admin "Kader baru mendaftar".
- Membuat 0–3 catatan pendampingan berstatus `belum_terhubung` atau `menunggu`; membuat notifikasi dalam aplikasi untuk setiap Fasilitator yang menerima permintaan `menunggu`.
- Tidak ada notifikasi untuk Kader saat permintaan dibuat selain tampilan konfirmasi.

#### Kriteria Penerimaan
- [ ] Biodata wajib tervalidasi sebelum akun dibuat; akun langsung `aktif` tanpa persetujuan Admin.
- [ ] Minat yang dapat dipilih hanya minat aktif; 1–3 minat; duplikat ditolak.
- [ ] Rumpun setiap minat tampil otomatis dan konsisten dengan master data.
- [ ] Permintaan `menunggu`/`belum_terhubung` terbentuk sesuai aturan pemilihan Fasilitator.
- [ ] Batas 2 minat per Fasilitator untuk kader yang sama tidak dapat dilanggar.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-001-01 | Katalog aktif tersedia; data pendaftaran valid | Kader mengirim pendaftaran lalu memilih 2 minat dan mengisi motivasi/tujuan | Akun `aktif` dibuat; 2 pendampingan terbentuk; status dan rumpun tampil di konfirmasi |
| TC-001-02 | Sudah ada akun dengan surel atau NIM tertentu | Pendaftar memakai surel/NIM yang sama | Pendaftaran ditolak dengan pesan kolom; tidak ada akun/permintaan baru |
| TC-001-03 | Kader terdaftar | Kader mengirim 0 minat, 4 minat, atau minat duplikat | Pengiriman ditolak dengan pesan validasi; tidak ada permintaan dibuat |
| TC-001-04 | Semua Fasilitator untuk minat tidak memenuhi syarat | Kader mengirim minat tanpa preferensi | Permintaan berstatus `belum_terhubung` dan muncul di antrean Admin |
| TC-001-05 | Kader memilih 3 minat; satu Fasilitator tersedia untuk semuanya | Kader mencoba memilih Fasilitator yang sama untuk ketiga minat | Pilihan ketiga ditolak/dibatasi; kader harus memilih Fasilitator lain atau status `belum_terhubung` untuk minat ketiga |
| TC-001-06 | Kader punya pendampingan `aktif` untuk minat A, lalu siklus selesai | Kader mengajukan permintaan baru untuk minat A saat aktif dan setelah selesai | Saat aktif ditolak; setelah `selesai`/`diakhiri` diizinkan |

---

### FS-002: Pencocokan & Koneksi Fasilitator

- **Terkait:** PR-002, BR-003
- **Aktor:** Fasilitator, Admin Perkaderan, Kader
- **Prakondisi:** Terdapat pendampingan berstatus `menunggu`, `belum_terhubung`, `ditolak`, atau `aktif`.

#### Alur Utama
1. **Fasilitator melihat permintaan:** daftar `menunggu` yang ditujukan kepadanya menampilkan profil singkat kader, minat dan rumpun, motivasi, tujuan awal, serta beban aktif terhadap kapasitas.
2. **Fasilitator menerima:** sistem memeriksa status `menunggu`, kepemilikan permintaan, kapasitas (`jumlah pendampingan aktif < kapasitas`), cakupan minat, dan batas maksimal 2 minat kader yang sama (menghitung pendampingan `menunggu`/`aktif` lain dengan Fasilitator ini). Jika lolos, status menjadi `aktif`, `active_at` diisi, rencana `draf` kosong dibuat, dan notifikasi "Permintaan diterima" dikirim ke Kader.
3. **Fasilitator menolak:** wajib mengisi alasan (5–500 karakter); status menjadi `ditolak`; notifikasi dikirim ke Kader. Kader dapat mengajukan permintaan baru ke Fasilitator lain atau meminta Admin menugaskan.
4. **Admin menugaskan permintaan nonaktif:** pada `menunggu`, `belum_terhubung`, atau `ditolak`, Admin memilih Fasilitator memenuhi syarat. Status langsung menjadi `aktif` (`active_at` diisi, `assigned_by = admin`), rencana `draf` dibuat, dan notifikasi dikirim ke Kader dan Fasilitator.
5. **Admin mengalihkan pendampingan aktif:** Admin memilih Fasilitator baru yang memenuhi syarat dan berbeda dari saat ini, serta mengisi alasan (5–500 karakter). Status tetap `aktif`; `facilitator_id` diperbarui; riwayat penugasan mencatat aktor, waktu, Fasilitator lama/baru, dan alasan. Akses Fasilitator lama dicabut.
6. **Kader membatalkan permintaan:** hanya untuk `menunggu`, `belum_terhubung`, atau `ditolak`; status menjadi `dibatalkan`; bila sebelumnya `menunggu`, Fasilitator mendapat notifikasi.
7. **Admin membatalkan permintaan nonaktif:** untuk `menunggu`, `belum_terhubung`, atau `ditolak`; wajib alasan (5–500 karakter); status menjadi `dibatalkan`; notifikasi dikirim ke Kader dan Fasilitator (bila ada).

#### Alur Alternatif
- **A1 — Kapasitas penuh saat Fasilitator menekan Terima:** status berubah menjadi `belum_terhubung`; permintaan masuk antrean Admin; Kader melihat status terbaru.
- **A2 — Batas 2 minat untuk kader yang sama terlampaui saat Terima:** server menolak dengan pesan kesalahan 409 dan tidak mengubah status; Kader/Admin dapat mengalihkan.
- **A3 — Permintaan `ditolak` lalu Kader memilih Fasilitator lain:** Kader membuat permintaan baru (rekaman baru); rekaman `ditolak` tetap sebagai riwayat.
- **A4 — Admin mengalihkan pendampingan saat ada rujukan `menunggu`/`diterima`:** rujukan dan riwayat tetap; Fasilitator baru memperoleh akses ke riwayat dan kontak Mentor; Fasilitator lama kehilangan akses.

#### Alur Kesalahan / Pengecualian
- **E1 — Aksi pada status yang sudah berubah (mis. sudah ditolak/kedaluwarsa):** HTTP 409, pesan "Data sudah berubah. Muat ulang halaman lalu coba lagi."
- **E2 — Penolakan tanpa alasan:** validasi kolom; status tidak berubah.
- **E3 — Fasilitator tidak memenuhi syarat (tidak aktif, tidak membina minat, kapasitas penuh, atau batas 2 minat):** tolak aksi; tampilkan alasan yang sesuai.
- **E4 — Admin mengalihkan ke Fasilitator yang sama:** tolak dengan pesan "Pilih Fasilitator yang berbeda."
- **E5 — Kader membatalkan pendampingan `aktif`:** ditolak; hanya Admin yang dapat mengakhiri pendampingan aktif (FS-006).

#### Aturan Bisnis
- **FS002-R1:** Hanya Fasilitator yang dituju yang dapat menerima/menolak permintaan `menunggu`.
- **FS002-R2:** Syarat Fasilitator memenuhi syarat: akun `aktif` berperan Fasilitator; cakupan mencakup minat; jumlah pendampingan `aktif` < kapasitas; jumlah pendampingan `menunggu`/`aktif` dengan kader yang sama < 2 (di luar rekaman yang sedang diproses).
- **FS002-R3:** Penugasan Admin atas permintaan nonaktif langsung mengaktifkan pendampingan tanpa persetujuan Fasilitator, tetapi tetap wajib memenuhi syarat kapasitas, cakupan, dan batas 2 minat.
- **FS002-R4:** Pengalihan pendampingan aktif wajib alasan dan Fasilitator baru yang memenuhi syarat; riwayat tidak boleh dihapus.
- **FS002-R5:** Pembatalan oleh Admin hanya untuk status nonaktif dan wajib alasan; pembatalan oleh Kader hanya untuk permintaan miliknya yang nonaktif.
- **FS002-R6:** Setiap perubahan status dan penugasan mencatat aktor, waktu, status asal/tujuan, dan alasan bila ada.
- **FS002-R7:** Pendampingan `aktif` hanya dapat berakhir melalui penutupan tinjauan akhir siklus (`selesai`) atau pengakhiran oleh Admin (`diakhiri`).

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `alasan_penolakan` | teks | Ya saat menolak | 5–500 karakter | "Alasan penolakan wajib diisi (5–500 karakter)." |
| `fasilitator_id` (penugasan/pengalihan) | pilihan | Ya | Fasilitator `aktif`, memenuhi syarat (FS002-R2), berbeda saat pengalihan | "Fasilitator tidak memenuhi syarat." / "Pilih Fasilitator yang berbeda." |
| `alasan_pengalihan` | teks | Ya saat pengalihan | 5–500 karakter | "Alasan pengalihan wajib diisi (5–500 karakter)." |
| `alasan_pembatalan_admin` | teks | Ya saat Admin membatalkan | 5–500 karakter | "Alasan pembatalan wajib diisi (5–500 karakter)." |
| `catatan_admin` | teks | Tidak | maks. 500 karakter (opsional pada penugasan) | "Catatan maksimal 500 karakter." |

#### Keadaan Antarmuka
- **Memuat:** daftar permintaan dengan skeleton; tombol aksi nonaktif saat diproses.
- **Kosong:** Fasilitator tanpa permintaan → "Belum ada permintaan baru."; Admin tanpa antrean → "Tidak ada permintaan yang menunggu tindakan."
- **Kesalahan:** pesan di halaman/dialog; isian alasan tidak hilang bila validasi gagal.
- **Berhasil:** status baru tampil konsisten di daftar dan detail; notifikasi konteks terkait muncul.
- **Hak akses:** Kader hanya dapat membatalkan permintaannya yang nonaktif; Fasilitator hanya melihat permintaan yang ditujukan; Admin melihat semua dan aksi pengalihan hanya untuk Admin.

#### Efek Samping
- Membuat rencana `draf` kosong saat pendampingan menjadi `aktif`.
- Notifikasi dalam aplikasi: permintaan baru (Fasilitator), diterima/ditolak (Kader), pembatalan oleh Kader (Fasilitator), pembatalan oleh Admin (Kader dan Fasilitator), penugasan/pengalihan Admin (Kader, Fasilitator baru, dan Fasilitator lama saat pengalihan).
- Menulis riwayat penugasan/status.

#### Kriteria Penerimaan
- [ ] Hanya permintaan `menunggu` yang dapat diterima/ditolak oleh Fasilitator yang dituju.
- [ ] Kapasitas, cakupan, dan batas 2 minat ditegakkan saat penerimaan dan penugasan Admin.
- [ ] Kapasitas penuh saat penerimaan mengubah status menjadi `belum_terhubung`.
- [ ] Penolakan dan pembatalan oleh Admin wajib beralasan; Admin dapat mengalihkan pendampingan aktif dengan alasan.
- [ ] Pengalihan memindahkan akses dan mempertahankan seluruh riwayat.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-002-01 | Permintaan `menunggu` untuk Fasilitator dengan kapasitas tersedia | Fasilitator menekan Terima | Status menjadi `aktif`; rencana `draf` dibuat; Kader menerima notifikasi |
| TC-002-02 | Fasilitator tinggal memiliki 1 slot kapasitas; dua permintaan `menunggu` | Fasilitator menerima permintaan pertama lalu mencoba menerima yang kedua | Permintaan pertama `aktif`; permintaan kedua menjadi `belum_terhubung` dan masuk antrean Admin |
| TC-002-03 | Permintaan `menunggu` | Fasilitator menolak tanpa alasan, lalu menolak dengan alasan | Tanpa alasan ditolak validasi; dengan alasan status `ditolak` dan Kader mendapat notifikasi |
| TC-002-04 | Permintaan `belum_terhubung`; Fasilitator memenuhi syarat | Admin menugaskan Fasilitator | Status langsung `aktif`; rencana `draf` dibuat; Kader dan Fasilitator mendapat notifikasi |
| TC-002-05 | Pendampingan `aktif` dengan riwayat sesi dan rujukan | Admin mengalihkan ke Fasilitator baru dengan alasan | Status tetap `aktif`; riwayat utuh; Fasilitator lama mendapat 403 saat mengakses; riwayat penugasan tercatat |
| TC-002-06 | Permintaan `menunggu` | Admin membatalkan tanpa alasan, lalu dengan alasan | Tanpa alasan ditolak; dengan alasan status `dibatalkan` dan Kader/Fasilitator mendapat notifikasi |
| TC-002-07 | Permintaan `menunggu` | Fasilitator dan Admin memproses aksi bersamaan | Hanya satu aksi berhasil; aksi lain mendapat 409 "Data sudah berubah…" |

---

### FS-003: Rencana Pengembangan

- **Terkait:** PR-003, BR-004
- **Aktor:** Kader, Fasilitator
- **Prakondisi:** Pendampingan berstatus `aktif` dan memiliki rencana `draf`.

#### Alur Utama
1. Saat pendampingan menjadi `aktif`, sistem membuat rencana `draf` tanpa tujuan.
2. Kader dan Fasilitator dapat menambah, menyunting, atau menghapus tujuan selama rencana `draf`. Setiap tujuan berisi judul, indikator keberhasilan, dan tanggal target.
3. Fasilitator menekan "Terbitkan rencana". Sistem memvalidasi 1–3 tujuan, semua kolom wajib terisi, dan tanggal target tidak sebelum hari ini. Jika valid, status rencana menjadi `aktif`, `published_at` diisi, dan Kader menerima notifikasi.
4. Setelah `aktif`, judul dan indikator keberhasilan terkunci; tujuan tidak dapat dihapus. Fasilitator dapat mengubah tanggal target tujuan `terbuka` dengan alasan wajib (5–500 karakter) dan tanggal baru tidak sebelum hari ini.
5. Fasilitator dapat memindahkan status tujuan di antara `terbuka`, `tercapai`, dan `tidak_tercapai` selama rencana `aktif`; setiap perubahan mencatat aktor dan waktu.
6. Saat Fasilitator menutup tinjauan akhir siklus (FS-006), rencana `aktif` otomatis menjadi `selesai` dan hanya-baca.

#### Alur Alternatif
- **A1 — Kader menyunting draf saat Fasilitator juga menyunting:** perubahan yang lebih dulu disimpan berhasil; perubahan kedua yang berbasis data lama mendapat 409 dan harus memuat ulang.
- **A2 — Tujuan belum lengkap:** tombol terbitkan menampilkan daftar kolom yang kurang; tidak ada perubahan status.
- **A3 — Pendampingan diakhiri Admin sebelum rencana diterbitkan:** rencana `draf` tetap tersimpan tetapi seluruhnya hanya-baca karena pendampingan `diakhiri`.

#### Alur Kesalahan / Pengecualian
- **E1 — Menerbitkan dengan 0 atau >3 tujuan:** "Rencana harus memiliki 1–3 tujuan."
- **E2 — Tanggal target sebelum hari ini saat diterbitkan/diubah:** "Tanggal target tidak boleh sebelum hari ini."
- **E3 — Mengubah judul/indikator atau menghapus tujuan setelah rencana `aktif`:** aksi tidak tersedia dan ditolak server.
- **E4 — Mengubah tanggal target tanpa alasan:** "Alasan perubahan tanggal wajib diisi (5–500 karakter)."
- **E5 — Aksi saat pendampingan tidak `aktif`:** 409; rencana hanya-baca.

#### Aturan Bisnis
- **FS003-R1:** Satu pendampingan memiliki tepat satu rencana; rencana dibuat otomatis saat pendampingan `aktif`.
- **FS003-R2:** Rencana `draf` dapat disunting Kader dan Fasilitator; hanya Fasilitator yang dapat menerbitkan.
- **FS003-R3:** Penerbitan mensyaratkan 1–3 tujuan valid dan tanggal target ≥ hari ini.
- **FS003-R4:** Setelah terbit, judul dan indikator terkunci; tanggal target hanya dapat diubah Fasilitator dengan alasan.
- **FS003-R5:** Status tujuan dapat diubah selama rencana `aktif`; semua perubahan dicatat. Setelah rencana `selesai` atau pendampingan `diakhiri`, semua terkunci.
- **FS003-R6:** Rencana `draf` yang berumur >14 hari sejak pendampingan aktif ditandai "rencana belum diterbitkan" di dasbor Admin dan Fasilitator.

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `judul_tujuan` | teks | Ya | 5–120 karakter | "Judul tujuan wajib diisi (5–120 karakter)." |
| `indikator_keberhasilan` | teks | Ya | 5–300 karakter | "Indikator keberhasilan wajib diisi (5–300 karakter)." |
| `tanggal_target` | tanggal | Ya | Format tanggal valid; ≥ hari ini saat diterbitkan/diubah | "Tanggal target tidak boleh sebelum hari ini." |
| `alasan_perubahan` | teks | Ya saat mengubah tanggal target | 5–500 karakter | "Alasan perubahan tanggal wajib diisi (5–500 karakter)." |
| `status_tujuan` | pilihan | Ya | `terbuka`, `tercapai`, `tidak_tercapai` | "Status tujuan tidak valid." |

#### Keadaan Antarmuka
- **Memuat:** daftar tujuan dan tombol aksi nonaktif saat memproses.
- **Kosong:** rencana `draf` tanpa tujuan → "Belum ada tujuan. Tambahkan 1–3 tujuan pengembangan."
- **Kesalahan:** pesan per kolom; konflik 409 dengan tombol "Muat ulang".
- **Berhasil:** label status rencana (`draf`/`aktif`/`selesai`) dan tujuan yang terkunci setelah terbit.
- **Hak akses:** Kader dan Fasilitator dapat menyunting `draf`; hanya Fasilitator yang melihat tombol Terbitkan dan kontrol perubahan setelah terbit; Kader hanya-baca setelah terbit.

#### Efek Samping
- Membuat rencana `draf` saat pendampingan `aktif`.
- Notifikasi ke Kader saat rencana diterbitkan.
- Mencatat riwayat perubahan tanggal dan status tujuan; memicu tanda dasbor "rencana belum diterbitkan" setelah 14 hari.

#### Kriteria Penerimaan
- [ ] Rencana `draf` dibuat otomatis dan dapat disunting kedua pihak.
- [ ] Hanya Fasilitator yang dapat menerbitkan, dengan syarat 1–3 tujuan valid.
- [ ] Judul, indikator, dan penghapusan terkunci setelah terbit.
- [ ] Perubahan tanggal mensyaratkan alasan dan tercatat.
- [ ] Rencana otomatis `selesai` saat tinjauan akhir siklus ditutup.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-003-01 | Pendampingan `aktif` dengan rencana `draf` berisi 2 tujuan valid | Fasilitator menerbitkan rencana | Status rencana menjadi `aktif`; Kader menerima notifikasi; kolom terkunci |
| TC-003-02 | Rencana `draf` | Fasilitator mencoba menerbitkan dengan 0 tujuan, 4 tujuan, kolom kosong, atau tanggal lampau | Semua kasus ditolak dengan pesan validasi; status tetap `draf` |
| TC-003-03 | Rencana `aktif` | Fasilitator/Kader mencoba menghapus tujuan atau mengubah judul/indikator | Aksi tidak tersedia dan ditolak server |
| TC-003-04 | Rencana `aktif` dengan tujuan `terbuka` | Fasilitator mengubah tanggal target tanpa alasan, lalu dengan alasan | Tanpa alasan ditolak; dengan alasan tersimpan dan tercatat |
| TC-003-05 | Pendampingan `aktif` dengan rencana `draf` berumur 15 hari | Admin/Fasilitator membuka dasbor; lalu Fasilitator menutup tinjauan akhir | Rencana muncul sebagai "rencana belum diterbitkan"; rencana otomatis `selesai` saat tinjauan ditutup |

---

### FS-004: Sesi Pendampingan & Refleksi

- **Terkait:** PR-004, BR-005
- **Aktor:** Fasilitator, Kader, Admin (baca)
- **Prakondisi:** Pendampingan berstatus `aktif`; Fasilitator saat ini adalah pengguna yang bertindak.

#### Alur Utama
1. Fasilitator membuka "Catat sesi" pada pendampingan binaannya dan mengisi tanggal sesi, moda (`luring`/`daring`), topik, catatan pembahasan, serta opsional tindak lanjut dan tanggal sesi berikutnya.
2. Sistem memvalidasi (tanggal tidak di masa depan; tanggal sesi berikutnya harus di masa depan bila diisi). Setelah tersimpan, catatan muncul di linimasa sesi (urut tanggal sesi terbaru) dan Kader menerima notifikasi "Catatan sesi baru".
3. Kader membuka catatan sesi dan dapat menambahkan satu refleksi (maks. 500 karakter) pada sesi tersebut; refleksi dapat disunting Kader.
4. Fasilitator dapat menyunting catatan sesi. Sistem menandai "disunting" beserta waktu suntingan terakhir. Catatan sesi tidak dapat dihapus.
5. Tanggal sesi terakhir dihitung dari tanggal sesi terbaru; bila tidak ada sesi, acuannya tanggal pendampingan aktif. Tanda "tanpa sesi >30 hari" muncul di dasbor Admin dan Fasilitator bila ambang terlewati.

#### Alur Alternatif
- **A1 — Kader menulis refleksi pada sesi yang sudah disunting Fasilitator:** refleksi tetap tampil dengan penanda suntingan.
- **A2 — Fasilitator menyunting tanggal sesi:** tanggal sesi terbaru dan tanda >30 hari dihitung ulang setelah simpan.
- **A3 — Pendampingan dialihkan ke Fasilitator baru:** Fasilitator baru dapat melihat seluruh catatan sesi; Fasilitator lama kehilangan akses.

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
- **FS004-R6:** Jumlah sesi per bulan dihitung berdasarkan `session_date` (tanggal WIB) untuk pelaporan BO-003.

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
- [ ] Tanda "tanpa sesi >30 hari" dihitung dari tanggal sesi terakhir atau tanggal aktif.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-004-01 | Pendampingan `aktif` tanpa sesi | Fasilitator menyimpan sesi valid | Sesi tersimpan dan tampil di linimasa; Kader mendapat notifikasi |
| TC-004-02 | Formulir sesi | Fasilitator mengisi tanggal besok atau mengosongkan topik/catatan | Validasi menolak dengan pesan kolom; tidak ada sesi tersimpan |
| TC-004-03 | Sesi tersimpan | Kader menambahkan refleksi, menyuntingnya, lalu mencoba menambah refleksi kedua | Refleksi pertama tersimpan dan dapat disunting; percobaan refleksi kedua ditolak |
| TC-004-04 | Sesi tersimpan | Fasilitator menyunting catatan; mencoba menghapus | Suntingan tersimpan dengan tanda "disunting" dan waktu; aksi hapus tidak tersedia/ditolak |
| TC-004-05 | Pendampingan `aktif`; sesi terakhir 31 hari lalu, atau belum ada sesi dan aktif 31 hari lalu | Dasbor Admin/Fasilitator dibuka | Pendampingan ditandai "tanpa sesi >30 hari" |

---

### FS-005: Rujukan ke Mentor

- **Terkait:** PR-005, BR-006
- **Aktor:** Fasilitator, Mentor, Kader, Admin (baca)
- **Prakondisi:** Pendampingan `aktif`; terdapat Mentor `aktif` yang minat keahliannya mencakup minat pendampingan.

#### Alur Utama
1. Fasilitator membuka formulir rujukan pada pendampingan binaannya. Daftar Mentor yang dapat dipilih hanya Mentor `aktif` yang mencakup minat pendampingan; daftar menampilkan nama, minat keahlian, organisasi/jabatan, dan kontak Mentor (hanya terlihat oleh Admin/Fasilitator).
2. Fasilitator memilih Mentor, mengisi alasan/kebutuhan (5–500 karakter), opsional menautkan salah satu tujuan pendampingan, opsional menulis catatan untuk Mentor (maks. 500 karakter), dan mencentang persetujuan kader bahwa nama, minat dan rumpun, motivasi, serta tujuan pengembangan boleh dibagikan kepada Mentor.
3. Sistem membuat rujukan berstatus `menunggu` dan mengirim notifikasi ke Mentor. Sistem menolak bila sudah ada rujukan `menunggu`/`diterima` untuk Mentor dan pendampingan yang sama.
4. Mentor melihat rujukan `menunggu` beserta konteks kader (nama, minat dan rumpun, motivasi, tujuan awal, tujuan terkait, alasan/kebutuhan, catatan Fasilitator) tanpa NIM dan nomor WhatsApp. Mentor dapat menerima atau menolak dengan alasan (5–500 karakter).
5. Jika Mentor menolak: status `ditolak`; notifikasi ke Fasilitator dan Kader; rujukan selesai.
6. Jika Mentor menerima: status `diterima`; notifikasi ke Fasilitator dan Kader. Sistem tidak pernah menampilkan kontak Mentor kepada Kader. Fasilitator melihat kontak Mentor dan memberikan kontak tersebut kepada Kader di luar platform.
7. Setelah `diterima`, Mentor dapat menulis catatan pendampingan (maks. 1000 karakter) dan menandai rujukan `selesai` dengan catatan hasil wajib (5–1000 karakter). Notifikasi "rujukan selesai" dikirim ke Fasilitator dan Kader.
8. Fasilitator dapat membatalkan rujukan `menunggu` atau `diterima` dengan alasan (5–500 karakter); status `dibatalkan`; notifikasi ke Fasilitator, Mentor, dan Kader (sesuai PR-009).
9. Kader dapat melihat status, nama Mentor, catatan hasil, dan menambahkan satu refleksi hasil (maks. 500 karakter). Kader tidak melihat kontak Mentor maupun catatan pendampingan internal Mentor.

#### Alur Alternatif
- **A1 — Tidak ada Mentor aktif yang mencakup minat:** tombol buat rujukan nonaktif dengan pesan "Belum ada Mentor aktif untuk minat ini."; Fasilitator mencatat kebutuhan pada tindak lanjut sesi; kondisi ini juga terlihat di dasbor Admin.
- **A2 — Fasilitator mencoba membuat rujukan kedua berstatus `menunggu`/`diterima` ke Mentor yang sama:** ditolak dengan pesan "Masih ada rujukan aktif untuk Mentor ini pada pendampingan tersebut."
- **A3 — Fasilitator mencoba membuat rujukan untuk pendampingan nonaktif atau bukan binaannya:** ditolak 403/409.
- **A4 — Pendampingan dialihkan:** Fasilitator baru dapat melihat riwayat rujukan dan kontak Mentor; Fasilitator lama kehilangan akses. Kader tetap tidak melihat kontak Mentor.

#### Alur Kesalahan / Pengecualian
- **E1 — Persetujuan kader tidak dicentang:** "Persetujuan kader wajib dicentang sebelum rujukan dibuat."
- **E2 — Mentor tidak lagi aktif/tidak mencakup minat saat disimpan:** tolak dengan pesan "Mentor tidak lagi memenuhi syarat."
- **E3 — Aksi pada rujukan yang sudah berstatus terminal:** 409 "Data sudah berubah. Muat ulang halaman lalu coba lagi."
- **E4 — Mentor menolak tanpa alasan atau Fasilitator membatalkan tanpa alasan:** ditolak validasi.
- **E5 — Mentor menandai `selesai` tanpa catatan hasil:** "Catatan hasil wajib diisi (5–1000 karakter)."
- **E6 — Mentor mencoba menerima/menolak rujukan milik Mentor lain:** ditolak 403.

#### Aturan Bisnis
- **FS005-R1:** Hanya Fasilitator saat ini pada pendampingan `aktif` yang dapat membuat/membatalkan rujukan.
- **FS005-R2:** Mentor yang dirujuk harus akun `aktif` berperan Mentor dan mencakup minat pendampingan.
- **FS005-R3:** Rujukan wajib memiliki persetujuan kader; data yang dibagikan ke Mentor terbatas pada nama, minat dan rumpun, motivasi, tujuan, alasan/kebutuhan, dan catatan Fasilitator; NIM dan nomor WhatsApp Kader tidak pernah dibagikan.
- **FS005-R4:** Kontak Mentor hanya terlihat oleh Admin dan Fasilitator (pada pilihan Mentor, detail rujukan, dan ekspor Admin); Mentor melihat kontaknya sendiri; Kader tidak pernah melihat kontak Mentor di halaman, dasbor, notifikasi, atau ekspor.
- **FS005-R5:** Transisi status: `menunggu` → `diterima`/`ditolak`/`dibatalkan`; `diterima` → `selesai`/`dibatalkan`; `menunggu`/`diterima` → `dibatalkan` (oleh Fasilitator atau sistem saat pendampingan ditutup). Status terminal tidak dapat diubah.
- **FS005-R6:** Kader hanya melihat status, nama Mentor, catatan hasil, dan refleksi hasilnya sendiri; catatan pendampingan internal Mentor hanya untuk Mentor, Fasilitator saat ini, dan Admin.
- **FS005-R7:** Rujukan `menunggu` >3 hari kerja ditandai di dasbor Admin/Fasilitator dan memicu notifikasi Admin (FS-009).
- **FS005-R8:** Menutup pendampingan (`selesai`/`diakhiri`) otomatis mengubah rujukan `menunggu`/`diterima` menjadi `dibatalkan` dengan alasan sistem "pendampingan ditutup"; riwayat tetap tersimpan.
- **FS005-R9:** Keputusan `diterima`/`ditolak` hanya oleh Mentor yang dirujuk; pembatalan hanya oleh Fasilitator saat ini atau sistem; Kader tidak dapat mengubah status.

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `mentor_id` | pilihan | Ya | Mentor `aktif`, keahlian mencakup minat, tidak ada rujukan aktif duplikat | "Mentor tidak lagi memenuhi syarat." / "Masih ada rujukan aktif untuk Mentor ini pada pendampingan tersebut." |
| `alasan_kebutuhan` | teks | Ya | 5–500 karakter | "Alasan/kebutuhan wajib diisi (5–500 karakter)." |
| `tujuan_terkait` | pilihan | Tidak | Tujuan milik pendampingan yang sama | "Tujuan terkait tidak ditemukan pada pendampingan ini." |
| `catatan_untuk_mentor` | teks | Tidak | maks. 500 karakter | "Catatan untuk Mentor maksimal 500 karakter." |
| `persetujuan_kader` | boolean | Ya | Harus `true` | "Persetujuan kader wajib dicentang sebelum rujukan dibuat." |
| `alasan_penolakan` | teks | Ya saat Mentor menolak | 5–500 karakter | "Alasan penolakan wajib diisi (5–500 karakter)." |
| `alasan_pembatalan` | teks | Ya saat Fasilitator membatalkan | 5–500 karakter | "Alasan pembatalan wajib diisi (5–500 karakter)." |
| `catatan_pendampingan` | teks | Tidak | maks. 1000 karakter; dapat disunting selama `diterima` | "Catatan pendampingan maksimal 1000 karakter." |
| `catatan_hasil` | teks | Ya saat menandai `selesai` | 5–1000 karakter | "Catatan hasil wajib diisi (5–1000 karakter)." |
| `refleksi_hasil_kader` | teks | Tidak | maks. 500 karakter; satu per rujukan | "Refleksi hasil maksimal 500 karakter." |

#### Keadaan Antarmuka
- **Memuat:** daftar Mentor dan detail rujukan dengan skeleton; tombol aksi nonaktif saat memproses.
- **Kosong:** belum ada Mentor memenuhi syarat → pesan dan panduan menghubungi Admin; belum ada rujukan → "Belum ada rujukan Mentor."
- **Kesalahan:** pesan per kolom/dialog; isian tidak hilang bila validasi gagal.
- **Berhasil:** status terbaru tampil; notifikasi konteks terkirim.
- **Hak akses & privasi:** Kader tidak pernah melihat kolom kontak Mentor (disembunyikan di server, bukan sekadar tidak dirender); tombol buat/batal rujukan hanya untuk Fasilitator saat ini; tombol terima/tolak/selesai hanya untuk Mentor yang dirujuk.

#### Efek Samping
- Notifikasi dalam aplikasi: rujukan baru (Mentor); diterima/ditolak (Fasilitator dan Kader); selesai (Fasilitator dan Kader); dibatalkan (Fasilitator, Mentor, Kader).
- Menulis riwayat status rujukan (aktor, waktu).
- Mencatat tanda rujukan `menunggu` >3 hari kerja.
- Pembatalan otomatis rujukan terbuka saat pendampingan ditutup.

#### Kriteria Penerimaan
- [ ] Hanya Fasilitator saat ini yang dapat membuat rujukan untuk pendampingan `aktif` dengan Mentor aktif yang sesuai.
- [ ] Persetujuan kader wajib; konteks yang dilihat Mentor tidak memuat NIM/WhatsApp kader.
- [ ] Kontak Mentor terlihat oleh Admin dan Fasilitator, tidak pernah oleh Kader.
- [ ] Status rujukan mengikuti transisi yang ditetapkan; penolakan/pembatalan wajib alasan; penyelesaian wajib catatan hasil.
- [ ] Rujukan terbuka otomatis dibatalkan saat pendampingan ditutup.
- [ ] Rujukan `menunggu` >3 hari kerja ditandai dan memicu notifikasi Admin.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-005-01 | Pendampingan `aktif`; Mentor aktif mencakup minat | Fasilitator membuat rujukan valid | Rujukan `menunggu` dibuat; Mentor dapat notifikasi; Kader tidak dapat melihat kontak Mentor |
| TC-005-02 | Formulir rujukan | Fasilitator tidak mencentang persetujuan kader; atau memilih Mentor yang tidak mencakup minat | Kedua kasus ditolak dengan pesan validasi |
| TC-005-03 | Rujukan `menunggu` | Mentor menerima rujukan | Status `diterima`; Fasilitator dan Kader dapat notifikasi; kontak Mentor terlihat bagi Admin/Fasilitator, tidak bagi Kader |
| TC-005-04 | Rujukan `menunggu`/`diterima` | Mentor menolak tanpa alasan; Fasilitator membatalkan tanpa alasan; lalu mengulang dengan alasan | Tanpa alasan ditolak; dengan alasan status berubah dan tercatat |
| TC-005-05 | Rujukan `diterima` | Mentor mencoba menyelesaikan tanpa catatan hasil, lalu mengisi catatan hasil; Kader membuka detail | Tanpa catatan ditolak; setelah diisi status `selesai`; Kader melihat status/nama/hasil tanpa kontak |
| TC-005-06 | Dua rujukan `menunggu` ke Mentor yang sama untuk pendampingan yang sama; atau rujukan `menunggu` berumur 4 hari kerja | Fasilitator mencoba membuat rujukan kedua; Admin membuka dasbor | Rujukan kedua ditolak; rujukan berumur >3 hari kerja ditandai dan memicu notifikasi Admin |
| TC-005-07 | Rujukan `menunggu` atau `diterima` pada pendampingan `aktif` | Fasilitator menutup tinjauan akhir siklus atau Admin mengakhiri pendampingan | Rujukan otomatis `dibatalkan` dengan alasan "pendampingan ditutup"; riwayat tetap ada |

---

### FS-006: Asesmen Diri Kompetensi & Siklus Pendampingan

- **Terkait:** PR-006, BR-007
- **Aktor:** Kader, Fasilitator, Admin
- **Prakondisi:** Pendampingan `aktif`. Asesmen awal tersedia sejak `active_at`; asesmen akhir tersedia setelah tinjauan akhir siklus dibuka.

#### Alur Utama
1. Kader membuka asesmen awal dan menilai setiap kompetensi target minat dengan bilangan bulat 1–5, serta opsional komentar (maks. 500 karakter), lalu mengirim.
2. Asesmen awal dapat disunting Kader selama 7 hari kalender sejak pengiriman pertama (`submitted_at`), lalu terkunci. Tenggat pengiriman adalah 7 hari sejak `active_at`; bila lewat dan belum dikirim, ditandai "asesmen awal terlambat".
3. Setelah asesmen awal dikirim dan rencana pengembangan berstatus `aktif`, Fasilitator dapat membuka tinjauan akhir siklus. Saat dibuka, `review_opened_at` diisi, notifikasi dikirim ke Kader, dan asesmen akhir menjadi tersedia (tenggat 14 hari sejak `review_opened_at`).
4. Kader mengirim asesmen akhir dengan skala dan ketentuan sunting yang sama (sunting 7 hari sejak pengiriman, terkunci setelahnya). Bila lewat tenggat dan belum dikirim, ditandai "asesmen akhir terlambat".
5. Fasilitator mengisi komentar tinjauan (5–500 karakter) lalu menutup tinjauan. Bila asesmen akhir belum dikirim, sistem menampilkan peringatan konfirmasi "Asesmen akhir kader belum dikirim. Menutup tinjauan akan membuat asesmen akhir tidak dapat diisi."; Fasilitator dapat membatalkan atau melanjutkan.
6. Menutup tinjauan menetapkan pendampingan `selesai`, rencana `aktif` → `selesai`, dan mengunci rencana, catatan sesi, rujukan, serta asesmen. Rujukan terbuka dibatalkan otomatis (FS-005).
7. Sistem menampilkan perbandingan skor awal dan akhir per kompetensi kepada Kader, Fasilitator saat ini, dan Admin. Selisih ≥ +1 dihitung peningkatan.
8. Siklus tidak memiliki tanggal kedaluwarsa tetap. Setelah pendampingan `selesai` atau `diakhiri`, Kader dapat mengajukan permintaan baru untuk minat yang sama sebagai siklus baru dengan asesmen awal baru.

#### Alur Alternatif
- **A1 — Kader belum mengirim asesmen awal:** tombol buka tinjauan nonaktif dengan pesan "Asesmen awal kader belum dikirim." dan "Rencana pengembangan belum diterbitkan." sesuai kondisi.
- **A2 — Admin mengakhiri pendampingan aktif lebih awal:** wajib alasan (5–500 karakter); status menjadi `diakhiri`; rencana, sesi, rujukan terbuka, dan asesmen dikunci; rujukan terbuka otomatis `dibatalkan`.
- **A3 — Fasilitator menutup tinjauan tanpa asesmen akhir:** diizinkan setelah konfirmasi; perbandingan pertumbuhan tidak tersedia untuk siklus itu dan asesmen akhir tidak dapat diisi setelahnya.
- **A4 — Kader mengakhiri?** Kader tidak dapat menutup/mengakhiri pendampingan; hanya Admin (FS-006-R5).

#### Alur Kesalahan / Pengecualian
- **E1 — Skor tidak lengkap atau di luar 1–5:** "Nilai setiap kompetensi wajib diisi dengan angka 1–5."
- **E2 — Menyunting asesmen setelah 7 hari atau setelah terkunci:** aksi tidak tersedia dan ditolak server.
- **E3 — Membuka tinjauan saat syarat belum terpenuhi:** 409 dengan pesan syarat yang kurang.
- **E4 — Menutup tinjauan tanpa komentar:** "Komentar tinjauan wajib diisi (5–500 karakter)."
- **E5 — Mengakhiri pendampingan bukan oleh Admin atau tanpa alasan:** ditolak 403/validasi.
- **E6 — Mengakses perbandingan milik kader lain:** ditolak 403.

#### Aturan Bisnis
- **FS006-R1:** Setiap minat aktif memiliki 3–5 kompetensi; asesmen menilai seluruh kompetensi minat tersebut.
- **FS006-R2:** Satu siklus berakhir hanya melalui penutupan tinjauan (`selesai`, oleh Fasilitator) atau pengakhiran Admin (`diakhiri`); tidak ada kedaluwarsa otomatis.
- **FS006-R3:** `review_opened_at` hanya dapat diisi bila `active_at` ada, asesmen awal berstatus terkirim, dan rencana `aktif`.
- **FS006-R4:** Penutupan tinjauan mensyaratkan komentar tinjauan terisi; asesmen akhir yang belum dikirim hanya menghasilkan konfirmasi, bukan blokir.
- **FS006-R5:** Hanya Admin yang dapat mengakhiri pendampingan aktif lebih awal; alasan wajib; riwayat tetap utuh.
- **FS006-R6:** Nilai pertumbuhan = `skor_akhir − skor_awal` per kompetensi; peningkatan bila ≥ +1. Perbandingan hanya untuk Kader pemilik, Fasilitator saat ini, dan Admin; bukan nilai formal/publik.
- **FS006-R7:** Setelah pendampingan `selesai`/`diakhiri`, seluruh catatan terkait hanya-baca; siklus baru hanya dibuat dengan permintaan baru (rekaman baru).
- **FS006-R8:** Asesmen awal/akhir yang belum dikirim melewati tenggat masing-masing ditandai terlambat di dasbor (FS-008).

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `skor[kompetensi_id]` | angka | Ya (semua) | Bilangan bulat 1–5 | "Nilai setiap kompetensi wajib diisi dengan angka 1–5." |
| `komentar_asesmen` | teks | Tidak | maks. 500 karakter | "Komentar asesmen maksimal 500 karakter." |
| `komentar_tinjauan` | teks | Ya saat menutup tinjauan | 5–500 karakter | "Komentar tinjauan wajib diisi (5–500 karakter)." |
| `alasan_pengakhiran` | teks | Ya saat Admin mengakhiri | 5–500 karakter | "Alasan pengakhiran wajib diisi (5–500 karakter)." |

#### Keadaan Antarmuka
- **Memuat:** formulir asesmen dengan skeleton; tombol simpan nonaktif saat memproses.
- **Kosong:** asesmen belum tersedia → "Asesmen akan tersedia setelah…" sesuai kondisi (pendampingan aktif / tinjauan dibuka).
- **Kesalahan:** pesan per kompetensi/form; konfirmasi penutupan tanpa asesmen akhir.
- **Berhasil:** status asesmen (`terkirim`, `terkunci`) dan perbandingan awal/akhir setelah tinjauan ditutup.
- **Hak akses:** Kader hanya mengisi asesmen miliknya; Fasilitator membuka/menutup tinjauan dan melihat perbandingan binaannya; Admin melihat semua dan hanya Admin yang dapat mengakhiri pendampingan.

#### Efek Samping
- Notifikasi: tinjauan akhir siklus dibuka (Kader); asesmen dikirim (Fasilitator) untuk asesmen awal dan akhir.
- Pada penutupan tinjauan: pendampingan `selesai`, rencana `selesai`, kunci semua catatan; rujukan terbuka otomatis `dibatalkan`.
- Pada pengakhiran Admin: pendampingan `diakhiri`, kunci semua catatan; rujukan terbuka otomatis `dibatalkan`.

#### Kriteria Penerimaan
- [ ] Asesmen awal/akhir tervalidasi 1–5, dapat disunting 7 hari sejak pengiriman, lalu terkunci.
- [ ] Tinjauan hanya dapat dibuka bila asesmen awal terkirim dan rencana `aktif`.
- [ ] Penutupan tinjauan mengubah pendampingan dan rencana menjadi `selesai` serta mengunci semua catatan.
- [ ] Pertumbuhan dihitung dengan benar dan hanya terlihat oleh pihak berwenang.
- [ ] Siklus tidak kedaluwarsa otomatis; siklus baru dapat dimulai setelah siklus lama berakhir.
- [ ] Pengakhiran oleh Admin wajib alasan dan mengunci semua catatan.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-006-01 | Pendampingan `aktif`; kompetensi minat 4 | Kader mengirim asesmen awal; menyunting pada hari ke-7; mencoba menyunting pada hari ke-8 | Pengiriman berhasil; suntingan dalam 7 hari berhasil; setelah lewat 7 hari aksi sunting ditolak/terkunci |
| TC-006-02 | Pendampingan `aktif` 8 hari; asesmen awal belum dikirim | Dasbor Admin/Fasilitator dibuka | Pendampingan ditandai "asesmen awal terlambat" |
| TC-006-03 | Berbagai kondisi: asesmen awal belum ada, atau rencana masih `draf` | Fasilitator mencoba membuka tinjauan akhir siklus | Ditolak dengan pesan syarat yang kurang |
| TC-006-04 | Rencana `aktif`, asesmen awal terkirim, tinjauan terbuka | Fasilitator menutup tanpa komentar; lalu menutup dengan komentar saat asesmen akhir belum dikirim | Tanpa komentar ditolak; dengan komentar muncul konfirmasi dan dapat ditutup |
| TC-006-05 | Rujukan `menunggu`/`diterima` ada pada pendampingan | Fasilitator menutup tinjauan akhir siklus | Pendampingan dan rencana menjadi `selesai`; semua catatan terkunci; rujukan terbuka menjadi `dibatalkan` |
| TC-006-06 | Asesmen awal dan akhir terkirim, mis. 2→4 pada satu kompetensi | Tinjauan ditutup; Kader/Fasilitator/Admin membuka perbandingan | Pertumbuhan +2 tampil; pengguna tidak berwenang mendapat 403 |
| TC-006-07 | Pendampingan `aktif` | Admin mengakhiri tanpa alasan, lalu dengan alasan; Kader mencoba mengakhiri | Tanpa alasan ditolak; dengan alasan status `diakhiri` dan catatan terkunci; Kader ditolak 403 |

---

### FS-007: Data Induk, Katalog, & Manajemen Pengguna

- **Terkait:** PR-007, BR-001, BR-003, BR-008
- **Aktor:** Admin Perkaderan
- **Prakondisi:** Admin masuk dengan akun berperan Admin yang `aktif`.

#### Alur Utama

**A. Katalog rumpun dan minat**
1. Sistem menyediakan empat rumpun tetap: Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan. Katalog awal 20 minat mengikuti PRD Lampiran A.
2. Admin dapat membuat, menyunting, mengaktifkan, dan menonaktifkan minat: nama, deskripsi, rumpun, 3–5 kompetensi, dan status. Minat tidak dapat diaktifkan jika kompetensi <3 atau >5, atau belum ada Mentor `aktif` yang mencakup minat tersebut.
3. Minat `nonaktif` hilang dari pilihan baru; permintaan/pendampingan yang sudah ada tidak berubah. Minat yang sudah pernah dirujuk tidak dapat dihapus, hanya dinonaktifkan.

**B. Akun & peran**
4. Admin membuat akun untuk peran Fasilitator, Mentor, atau Admin: nama, surel unik, peran. Sistem membuat kata sandi sementara acak 12 karakter, menampilkannya satu kali kepada Admin untuk dibagikan, dan mewajibkan pengguna menggantinya saat masuk pertama (`must_change_password = true`).
5. Kader mendaftar sendiri (FS-001); Admin hanya dapat melihat, mengubah peran (bila tidak ada data aktif yang bergantung), mengatur ulang kata sandi, serta menonaktifkan/mengaktifkan kembali.
6. Reset kata sandi oleh Admin menghasilkan kata sandi sementara baru, mencabut semua sesi aktif, dan mewajibkan ganti kata sandi saat masuk berikutnya.
7. Akun `nonaktif` tidak dapat masuk dan dikecualikan dari pencocokan/rujukan; riwayat tetap dapat dibaca Admin. Akun Admin `aktif` terakhir tidak dapat dinonaktifkan atau diturunkan perannya. Perubahan peran juga ditolak bila akun memiliki data aktif yang bergantung pada peran saat ini.

**C. Fasilitator**
8. Admin mengatur cakupan 1–2 minat aktif dan kapasitas pendampingan aktif (bilangan bulat 1–999). Kapasitas tidak boleh di bawah jumlah pendampingan `aktif` saat ini. Minat tidak dapat dihapus dari cakupan bila masih ada permintaan `menunggu` atau pendampingan `aktif` pada minat tersebut untuk Fasilitator itu.
9. Fasilitator dengan pendampingan `aktif` tidak dapat dinonaktifkan sebelum dialihkan atau selesai.

**D. Mentor**
10. Admin mengelola profil Mentor: minat keahlian (sedikitnya satu minat `aktif`), jabatan/organisasi (opsional, maks. 150), biografi singkat (opsional, maks. 300), serta surel dan/atau nomor WhatsApp (sedikitnya satu, masing-masing valid).
11. Mentor tidak dapat dinonaktifkan bila memiliki rujukan `menunggu`/`diterima`, atau bila ia satu-satunya Mentor `aktif` untuk suatu minat `aktif` dan belum ada pengganti/minat dinonaktifkan. Menghapus minat keahlian dari profil Mentor juga ditolak bila melanggar syarat tersebut.

**E. Akun dorman**
12. Pemeriksaan harian menandai akun `aktif` yang tidak masuk berhasil selama 6 bulan kalender berturut-turut sebagai akun dorman dan mengirim satu notifikasi dalam aplikasi kepada Admin. Status akun tidak berubah otomatis.
13. Admin memutuskan menonaktifkan, membiarkan tetap aktif, atau mengaktifkan kembali. Tidak ada penghapusan data otomatis; seluruh data tetap di basis data dan dapat dibaca Admin.

**F. Semester aktif**
14. Admin mengatur konfigurasi semester: nama, tanggal mulai, tanggal selesai. Tanggal mulai ≤ tanggal selesai. Menetapkan satu semester sebagai aktif otomatis menonaktifkan semester aktif sebelumnya.

#### Alur Alternatif
- **A1 — Admin mengaktifkan minat tanpa Mentor:** tombol aktifkan gagal dengan pesan "Tambahkan sedikitnya satu Mentor aktif yang mencakup minat ini."
- **A2 — Admin menghapus minat yang sudah dirujuk:** aksi hapus tidak tersedia; hanya nonaktifkan.
- **A3 — Admin mencoba mengubah cakupan/kapasitas yang melanggar batas:** validasi menolak dengan nilai saat ini sebagai acuan.
- **A4 — Admin ingin menonaktifkan akun yang masih memiliki data aktif:** sistem menampilkan daftar data penghalang dan menolak; Admin harus menyelesaikan/mengalihkan/membatalkan lebih dulu.
- **A5 — Admin mengganti semester aktif:** semester sebelumnya menjadi tidak aktif; filter periode lama tetap dapat dipilih.

#### Alur Kesalahan / Pengecualian
- **E1 — Surel sudah dipakai akun lain:** "Surel sudah terdaftar."; akun tidak dibuat.
- **E2 — Mengubah peran/menonaktifkan Admin aktif terakhir:** "Admin aktif terakhir tidak dapat dinonaktifkan atau diubah perannya."
- **E3 — Mengaktifkan minat tanpa Mentor aktif atau dengan kompetensi tidak valid:** pesan validasi; status tetap `nonaktif`.
- **E4 — Menonaktifkan Mentor terakhir untuk minat aktif:** "Mentor ini satu-satunya Mentor aktif untuk minat {minat}. Tambahkan Mentor pengganti atau nonaktifkan minatnya."
- **E5 — Konfigurasi semester tidak valid:** "Tanggal mulai tidak boleh setelah tanggal selesai."
- **E6 — Aksi gagal di tengah transaksi:** seluruh perubahan dibatalkan; tidak ada status setengah jadi.

#### Aturan Bisnis
- **FS007-R1:** 4 rumpun tetap; setiap minat tepat satu rumpun. Katalog aktif percontohan berjumlah 20 minat.
- **FS007-R2:** Minat aktif ⇔ memiliki 3–5 kompetensi dan ≥1 Mentor aktif yang mencakupnya. Aturan ini dicek saat aktivasi, saat mencabut minat keahlian Mentor, dan saat menonaktifkan Mentor.
- **FS007-R3:** Akun non-Kader dibuat Admin dengan kata sandi sementara; Kader mendaftar mandiri; ganti kata sandi wajib saat masuk pertama bagi akun dengan kata sandi sementara.
- **FS007-R4:** Batas cakupan Fasilitator 1–2 minat; kapasitas ≥ jumlah pendampingan aktif; batas 2 minat per kader per Fasilitator ditegakkan di FS-001/FS-002.
- **FS007-R5:** Kunci penghalang penonaktifan/ perubahan peran: Admin terakhir; Fasilitator dengan pendampingan `aktif`; Mentor dengan rujukan `menunggu`/`diterima` atau sebagai satu-satunya Mentor aktif; Kader dengan permintaan terbuka/pendampingan `aktif`; akun dengan data aktif yang bergantung pada peran.
- **FS007-R6:** Akun dorman hanya ditandai dan diberi notifikasi; keputusan nonaktif/aktif ada di Admin; data tidak dihapus otomatis.
- **FS007-R7:** Semua perubahan Admin (peran, status akun, katalog, kompetensi, cakupan, kapasitas, profil Mentor, penugasan, semester, keputusan dorman) dicatat di catatan audit: aktor, waktu, entitas, aksi, nilai sebelum/sesudah yang relevan (tanpa kata sandi).

#### Isian & Validasi

| Kolom | Tipe | Wajib | Validasi / Aturan | Pesan Kesalahan |
|-------|------|-------|-------------------|-----------------|
| `nama_minat` | teks | Ya | 3–100 karakter, unik | "Nama minat wajib diisi (3–100 karakter) dan belum digunakan." |
| `deskripsi_minat` | teks | Ya | 10–500 karakter | "Deskripsi minat wajib diisi (10–500 karakter)." |
| `rumpun` | pilihan | Ya | Salah satu dari 4 rumpun tetap | "Pilih salah satu rumpun yang tersedia." |
| `kompetensi[]` | daftar teks | Ya | 3–5 item, masing-masing 3–120 karakter | "Minat harus memiliki 3–5 kompetensi." |
| `nama_akun` / `surel` / `peran` | teks/pilihan | Ya saat buat akun | Nama 3–100; surel valid & unik; peran Fasilitator/Mentor/Admin | "Surel sudah terdaftar." / "Peran tidak valid." |
| `kapasitas_fasilitator` | angka | Ya | Bilangan bulat 1–999, ≥ jumlah pendampingan aktif | "Kapasitas tidak boleh kurang dari jumlah pendampingan aktif ({n})." |
| `cakupan_minat[]` | pilihan | Ya | 1–2 minat `aktif`; tidak boleh mencabut minat yang masih memiliki permintaan `menunggu`/pendampingan `aktif` | "Cakupan Fasilitator harus 1–2 minat aktif." / "Minat masih memiliki permintaan atau pendampingan aktif." |
| `minat_keahlian[]` | pilihan | Ya | ≥1 minat `aktif`; tidak boleh melanggar FS007-R2 | "Pilih sedikitnya satu minat keahlian." / "Mentor ini satu-satunya Mentor aktif untuk minat {minat}." |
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
- **Hak akses:** seluruh menu hanya untuk Admin; kata sandi sementara tidak pernah ditampilkan lagi setelah dialog ditutup.

#### Efek Samping
- Notifikasi ke Admin untuk Kader baru mendaftar (dari FS-001) dan akun dorman (FS-009).
- Pembuatan/pencabutan sesi saat reset kata sandi atau penonaktifan akun.
- Catatan audit untuk setiap perubahan Admin.
- Perubahan katalog memengaruhi pilihan pada FS-001 (hanya minat aktif).

#### Kriteria Penerimaan
- [ ] Empat rumpun tetap tersedia dan katalog 20 minat dapat dikelola Admin.
- [ ] Aktivasi minat mensyaratkan 3–5 kompetensi dan ≥1 Mentor aktif; penghapusan hanya untuk minat yang belum dirujuk.
- [ ] Akun non-Kader dibuat Admin dengan kata sandi sementara wajib ganti; Kader mendaftar mandiri.
- [ ] Semua kunci penghalang penonaktifan/pengalihan peran diberlakukan.
- [ ] Akun dorman ditandai dan diberi notifikasi sekali; Admin memutuskan; data tidak dihapus otomatis.
- [ ] Kata sandi sementara dan hash tidak pernah tercatat di audit atau ditampilkan ulang.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-007-01 | Minat `nonaktif` dengan 2 kompetensi atau tanpa Mentor aktif | Admin mencoba mengaktifkan; lalu melengkapi 3–5 kompetensi dan menambah Mentor aktif lalu mengaktifkan lagi | Percobaan pertama ditolak; setelah syarat lengkap aktivasi berhasil |
| TC-007-02 | Minat aktif yang sudah dipakai pendampingan | Admin menonaktifkan minat | Minat hilang dari pilihan baru; pendampingan lama tetap utuh; tidak ada aksi hapus yang tersedia |
| TC-007-03 | Admin membuat akun Fasilitator/Mentor/Admin | Akun dibuat lalu pengguna masuk pertama kali | Kata sandi sementara tampil sekali; pengguna wajib mengganti kata sandi sebelum mengakses halaman lain |
| TC-007-04 | Hanya satu Admin aktif; atau akun dengan pendampingan aktif | Admin mencoba menonaktifkan/menurunkan peran | Ditolak dengan pesan yang sesuai; data penghalang ditampilkan |
| TC-007-05 | Fasilitator punya 3 pendampingan aktif | Admin mencoba mengatur kapasitas 2; atau memberi cakupan 3 minat | Keduanya ditolak dengan pesan validasi |
| TC-007-06 | Mentor satu-satunya untuk minat aktif; atau Mentor punya rujukan `menunggu` | Admin mencoba menonaktifkan Mentor atau menghapus minat keahliannya | Ditolak dengan pesan validasi; Mentor tetap aktif dengan cakupan utuh |
| TC-007-07 | Akun aktif terakhir masuk 6 bulan + 1 hari lalu | Pemeriksaan harian berjalan; Admin membuka dasbor dan memutuskan menonaktifkan | Akun ditandai dorman; notifikasi Admin dibuat sekali; tidak ada perubahan status otomatis; setelah dinonaktifkan seluruh data tetap ada dan Admin dapat mengaktifkannya kembali |
| TC-007-08 | Semester A aktif | Admin mencoba menyimpan semester dengan tanggal mulai > selesai; lalu mengaktifkan semester B yang valid | Tanggal tidak valid ditolak; semester B aktif dan semester A otomatis nonaktif |

---

### FS-008: Dasbor Pemantauan

- **Terkait:** PR-008, BR-008
- **Aktor:** Kader, Fasilitator, Mentor, Admin Perkaderan
- **Prakondisi:** Pengguna masuk dengan peran masing-masing.

#### Alur Utama
1. **Dasbor Kader:** menampilkan setiap pendampingan per minat beserta rumpun, status, langkah berikutnya (asesmen awal, menyusun/menunggu rencana, refleksi, asesmen akhir, atau selesai), kemajuan tujuan, status rujukan Mentor (tanpa kontak Mentor), serta pintasan ke notifikasi.
2. **Dasbor Fasilitator:** menampilkan permintaan `menunggu` yang perlu ditanggapi dan kader binaan yang dikelompokkan per rumpun/minat; setiap pendampingan menampilkan beban terhadap kapasitas dan tanda: rencana belum diterbitkan (>14 hari), asesmen awal/akhir terlambat, tanpa sesi >30 hari, rujukan `menunggu` >3 hari kerja, dan rujukan `diterima` berjalan.
3. **Dasbor Mentor:** menampilkan rujukan `menunggu` yang perlu direspons, rujukan `diterima` berjalan, serta riwayat `selesai`/`ditolak`/`dibatalkan` miliknya; setiap item menaut ke detail rujukan dan formulir catatan/hasil.
4. **Dasbor Admin:** memakai semester aktif sebagai periode bawaan; dapat disaring berdasarkan periode (semester), rumpun, minat, Fasilitator, dan Mentor. Menampilkan kartu dan daftar:
   - kader terdaftar dan kader aktif (metrik);
   - permintaan per status dan umur; `belum_terhubung`; `menunggu` >7 hari;
   - pendampingan `aktif` per rumpun/minat dan per Fasilitator terhadap kapasitas;
   - pendampingan `aktif` dengan rencana `draf` >14 hari;
   - pendampingan `aktif` tanpa sesi >30 hari;
   - kelengkapan asesmen awal dan akhir;
   - rujukan Mentor per status; rujukan `menunggu` >3 hari kerja;
   - jumlah Mentor aktif per minat dan peringatan minat aktif tanpa Mentor (bila ada anomali data);
   - akun dorman yang menunggu keputusan Admin;
   - indikator hasil BO-001–BO-006 dan tautan ke daftar sumbernya.
5. **Ringkasan bulanan:** tampilan hanya-baca untuk periode terpilih yang menyajikan indikator BO-001–BO-006 beserta jumlah absolut dan persentase. Setiap angka menaut ke daftar rekaman tersaring yang membentuk angka tersebut.

#### Alur Alternatif
- **A1 — Semester aktif belum dikonfigurasi:** dasbor Admin menampilkan keadaan kosong "Semester aktif belum diatur" dengan tautan ke pengaturan semester (FS-007); statistik periode tidak ditampilkan sampai semester diatur.
- **A2 — Tidak ada data pada saringan:** setiap kartu/daftar menampilkan pesan kosong yang sesuai; persentase tanpa penyebut ditampilkan "—" (bukan 0% atau pembagian nol).
- **A3 — Mentor tanpa kontak di dasbor:** dasbor tidak pernah memuat kolom kontak Mentor, baik untuk Admin, Fasilitator, maupun Mentor sendiri.

#### Alur Kesalahan / Pengecualian
- **E1 — Pengguna mencoba membuka dasbor peran lain:** ditolak 403 dan diarahkan ke dasbor perannya.
- **E2 — Data gagal dimuat:** pesan "Gagal memuat data. Coba lagi." dengan tombol muat ulang; tidak menampilkan angka lama sebagai angka baru.
- **E3 — Tautan daftar dari metrik tidak menemukan rekaman:** tampilkan daftar kosong, bukan kesalahan server 500.

#### Aturan Bisnis & Rumus Indikator
- **FS008-R1:** Cakupan data mengikuti Bagian 2.2; Admin melihat semua; peran lain hanya data dalam lingkupnya.
- **FS008-R2:** "Kader aktif (metrik)" = akun Kader `aktif` dengan ≥1 pendampingan `aktif`; "Kader terdaftar" = seluruh akun Kader `aktif`.
- **FS008-R3 — Permintaan diterima ≤7 hari (BO-002):** pembilang = pendampingan yang dibuat dalam periode dan mencapai `aktif` dengan `active_at − created_at ≤ 7 hari kalender`; penyebut = seluruh pendampingan yang dibuat dalam periode; tampilkan `—` bila penyebut 0.
- **FS008-R4 — Pendampingan dengan ≥2 sesi per bulan (BO-003):** pembilang = pendampingan yang aktif pada bulan kalender terpilih dan memiliki ≥2 catatan sesi bertanggal di bulan itu; penyebut = pendampingan yang berstatus `aktif` pada bulan itu (aktif paling lambat akhir bulan dan belum berakhir sebelum awal bulan); tampilkan `—` bila penyebut 0.
- **FS008-R5 — Kader meningkat (BO-004):** pembilang = pendampingan `selesai` dalam periode dengan asesmen awal dan akhir serta selisih ≥ +1 pada ≥1 kompetensi; penyebut = pendampingan `selesai` dalam periode yang memiliki asesmen awal dan akhir; tampilkan `—` bila penyebut 0.
- **FS008-R6 — Rujukan direspons ≤3 hari kerja (BO-006):** pembilang = rujukan yang dibuat dalam periode dan mencapai `diterima`/`ditolak` dalam ≤3 hari kerja sejak dibuat; penyebut = seluruh rujukan yang dibuat dalam periode; tampilkan `—` bila penyebut 0.
- **FS008-R7 — Rujukan selesai dengan catatan hasil (BO-006):** pembilang = rujukan yang dibuat dalam periode, berstatus `selesai`, dan catatan hasil terisi; penyebut = seluruh rujukan yang dibuat dalam periode; tampilkan `—` bila penyebut 0.
- **FS008-R8:** Semua tanda ambang mengikuti definisi Bagian 2.3 (7 hari, 14 hari, 30 hari, 3 hari kerja, 6 bulan). Ambang dihitung saat kueri, bukan disimpan sebagai status.
- **FS008-R9:** Angka dasbor dan ringkasan bulanan harus sama dengan jumlah rekaman pada daftar sumber yang ditautkan.
- **FS008-R10:** Kontak Mentor tidak pernah ditampilkan di dasbor, metrik, atau tautan daftar mana pun.

#### Keadaan Antarmuka
- **Memuat:** kerangka kartu dan tabel; filter nonaktif selama memuat.
- **Kosong:** pesan kosong per bagian; keadaan khusus "Semester aktif belum diatur" untuk Admin; "Belum ada pendampingan" untuk Kader/Fasilitator.
- **Kesalahan:** komponen yang gagal menampilkan pesan dan tombol coba lagi tanpa merusak bagian lain.
- **Berhasil:** indikator, kartu, dan daftar konsisten setelah filter berubah.
- **Hak akses:** setiap peran hanya melihat dasbornya; pecahan tautan mengarah ke daftar yang sudah tersaring sesuai peran.

#### Efek Samping
- Membuka ringkasan bulanan Admin (aksi "buka dasbor/ringkasan") dapat menghasilkan peristiwa analitik `dasbor_dibuka` dengan properti `periode`.
- Tidak ada perubahan data lain.

#### Kriteria Penerimaan
- [ ] Empat dasbor peran tersedia dengan cakupan data dan tanda yang ditetapkan.
- [ ] Filter periode/rumpun/minat/Fasilitator/Mentor bekerja dan memengaruhi semua metrik serta daftar terkait.
- [ ] Semua ambang dan rumus indikator dihitung sesuai Bagian 2.3 dan FS008-R3–R7.
- [ ] Setiap kartu/angka menaut ke daftar tersaring yang jumlahnya sama.
- [ ] Kontak Mentor tidak muncul di dasbor mana pun.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-008-01 | Data milik Kader A, Kader B, dan Mentor | Masing-masing peran membuka dasbor dan mencoba membuka dasbor peran lain | Setiap peran hanya melihat data dalam lingkupnya; percobaan lintas peran mendapat 403; tidak ada kontak Mentor di dasbor |
| TC-008-02 | Data tersebar di beberapa rumpun/minat/Fasilitator/Mentor | Admin mengubah filter rumpun, minat, Fasilitator, Mentor, dan periode | Kartu, daftar, dan tautan sumber berubah sesuai saringan |
| TC-008-03 | Data dengan umur permintaan 4/8 hari, rencana draf 15 hari, sesi terakhir 31 hari, rujukan 4 hari kerja, akun 6 bulan | Dasbor dibuka | Tanda dan daftar yang sesuai muncul tepat pada rekaman yang memenuhi ambang |
| TC-008-04 | Semester aktif dengan data uji | Admin membuka ringkasan bulanan | Indikator BO-001–BO-006 tampil dan nilainya sama dengan hitungan manual atas rekaman sumber |
| TC-008-05 | Dasbor Admin dengan metrik berangka >0 | Admin mengklik angka metrik "permintaan diterima ≤7 hari" | Daftar tersaring terbuka dan jumlah barisnya sama dengan angka metrik |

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
| Permintaan baru (`menunggu`) | Fasilitator yang dituju |
| Permintaan diterima/ditolak | Kader |
| Permintaan dibatalkan oleh Kader | Fasilitator yang dituju (bila ada) |
| Permintaan dibatalkan oleh Admin | Kader dan Fasilitator yang dituju (bila ada) |
| Penugasan Admin atas permintaan nonaktif | Kader dan Fasilitator baru |
| Pengalihan pendampingan aktif | Kader, Fasilitator baru, dan Fasilitator lama |
| Rencana diterbitkan | Kader |
| Catatan sesi baru | Kader |
| Rujukan Mentor baru | Mentor yang dirujuk |
| Rujukan diterima/ditolak | Fasilitator dan Kader |
| Rujukan selesai | Fasilitator dan Kader |
| Rujukan dibatalkan (oleh Fasilitator atau sistem) | Fasilitator, Mentor, dan Kader |
| Tinjauan akhir siklus dibuka | Kader |
| Asesmen dikirim (awal/akhir) | Fasilitator saat ini |

2. **Peringatan ambang Admin:** proses pemeriksaan berjalan harian pukul 00.15 WIB dan sekali lagi saat Admin membuka dasbor; kunci deduplikasi mencegah notifikasi ganda. Pemeriksaan membuat notifikasi Admin satu kali untuk setiap item yang melewati ambang: permintaan `menunggu` >3 hari kalender; `belum_terhubung` >7 hari kalender; rencana `draf` >14 hari sejak aktif; pendampingan `aktif` tanpa sesi >30 hari; rujukan `menunggu` >3 hari kerja; akun dorman (tidak masuk 6 bulan kalender).
3. **Notifikasi dorman:** dibuat satu kali saat akun melewati ambang 6 bulan tanpa masuk; tidak berulang sampai akun masuk kembali lalu kembali memenuhi syarat dorman. Notifikasi ini tidak mengubah status akun.
4. **Membaca notifikasi:** pengguna membuka pusat notifikasi (urut terbaru), melihat jumlah belum dibaca, membuka notifikasi (otomatis ditandai sudah dibaca), atau menekan "Tandai semua sudah dibaca". Tautan notifikasi mengarah ke rekaman terkait.

#### Alur Alternatif
- **A1 — Ambang terlewati tetapi kondisi hilang sebelum notifikasi dibaca (mis. permintaan sudah diterima):** notifikasi ambang tetap tersimpan sebagai riwayat dan tautannya menampilkan status terkini; tidak dibuat notifikasi baru untuk kondisi yang sama. Dasbor tetap menghitung kondisi secara waktu nyata.
- **A2 — Pengguna tidak membuka aplikasi:** notifikasi tetap tersimpan; tidak ada surel/WhatsApp yang dikirim pada MVP.
- **A3 — Notifikasi ganda karena proses berjalan ulang:** deduplikasi mencegah duplikat.

#### Alur Kesalahan / Pengecualian
- **E1 — Gagal membuat notifikasi dalam transaksi yang sama:** aksi utama tetap berhasil? Untuk konsistensi, notifikasi non-kritis dibuat setelah commit dengan mekanisme coba lagi; bila gagal total, aksi utama tidak dibatalkan tetapi dicatat di log. (Sederhananya: kegagalan notifikasi tidak membatalkan aksi bisnis utama.)
- **E2 — Membuka notifikasi yang rekaman-nya sudah dihapus/di luar akses:** tampilkan "Data terkait tidak lagi tersedia atau tidak dapat diakses."; notifikasi tetap dapat ditandai dibaca.
- **E3 — Pengguna menandai notifikasi milik orang lain:** ditolak 403.

#### Aturan Bisnis
- **FS009-R1:** Semua notifikasi versi awal hanya di dalam aplikasi; tidak ada pengiriman surel atau WhatsApp.
- **FS009-R2:** Penerima ditentukan sesuai tabel peristiwa; notifikasi tidak boleh dikirim ke pengguna di luar daftar tersebut.
- **FS009-R3:** Kunci deduplikasi = `pengguna + jenis + entitas + periode/kondisi`. Satu peristiwa tidak boleh menghasilkan dua notifikasi untuk penerima yang sama.
- **FS009-R4:** Notifikasi ambang Admin dibuat sekali selama kondisi berlanjut. Kondisi yang berulang setelah pulih (mis. sesi baru dicatat lalu 30 hari tanpa sesi lagi, atau akun masuk lalu kembali dorman) dapat memicu notifikasi baru.
- **FS009-R5:** Notifikasi untuk Kader tidak pernah memuat kontak Mentor, catatan internal Mentor, atau tautan yang membuka kontak Mentor.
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
- [ ] Tidak ada pengiriman surel/WhatsApp pada versi awal.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|------|
| TC-009-01 | Kader mengirim permintaan ke Fasilitator | Permintaan dibuat lalu Fasilitator menerimanya | Fasilitator menerima notifikasi permintaan baru; Kader menerima notifikasi diterima; tidak ada penerima lain |
| TC-009-02 | Permintaan `menunggu`; rujukan `diterima` | Kader membatalkan permintaan; Mentor menandai rujukan selesai | Fasilitator menerima notifikasi pembatalan; Fasilitator dan Kader menerima notifikasi rujukan selesai |
| TC-009-03 | Data yang melewati ambang: permintaan 4 hari, unmatched 8 hari, draf 15 hari, sesi 31 hari, rujukan 4 hari kerja, akun 6 bulan | Pemeriksaan harian berjalan dua kali | Setiap ambang menghasilkan satu notifikasi Admin untuk item terkait |
| TC-009-04 | Notifikasi ambang sudah dibuat; kondisi masih berlanjut | Pemeriksaan berikutnya berjalan | Tidak ada notifikasi ganda; setelah kondisi pulih lalu terulang, notifikasi baru dapat dibuat |
| TC-009-05 | Pengguna punya 3 notifikasi belum dibaca | Pengguna membuka satu notifikasi, lalu menekan tandai semua dibaca dua kali | Jumlah belum dibaca berkurang 1 lalu 0; aksi berulang tidak mengubah apa pun |
| TC-009-06 | Rujukan Mentor untuk Kader | Semua notifikasi untuk Kader diperiksa (isi, tautan, properti) | Tidak ada kontak Mentor, catatan internal Mentor, atau tautan yang membuka kontak Mentor |

---

### FS-010: Ekspor Laporan (P1)

- **Terkait:** PR-010, BR-010
- **Aktor:** Admin Perkaderan
- **Prakondisi:** Admin masuk; filter periode/rumpun/minat/Fasilitator/Mentor dapat diterapkan.

#### Alur Utama
1. Admin memilih kumpulan data: akun & kader, pendampingan, rencana & tujuan, catatan sesi, rujukan Mentor, atau perbandingan asesmen, serta filter yang diinginkan.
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
- **FS010-R4:** Kumpulan data dan kolom minimum: akun/kader (identitas, peran, status, tanggal daftar, terakhir masuk), pendampingan (kader, minat, rumpun, Fasilitator, status, tanggal), rencana & tujuan (pendampingan, judul, indikator, target, status), catatan sesi (pendampingan, tanggal, moda, topik, tindak lanjut), rujukan Mentor (kader, minat, Mentor, status, kontak Mentor, catatan hasil), perbandingan asesmen (kader, minat, kompetensi, skor awal, skor akhir, selisih).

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
- [ ] Ekspor CSV UTF-8 dengan judul kolom dan baris sesuai filter tersedia untuk enam kumpulan data.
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
2. Halaman menampilkan bagian: hero (identitas program, ringkasan, tombol "Masuk" dan "Daftar sebagai Kader"), tentang/manfaat, 4 rumpun tetap dan 20 minat dari PRD Lampiran A, alur pendampingan (daftar → pilih minat → pendampingan → rujukan Mentor → asesmen/tinjauan), berita terbaru dari situs resmi IMM Uinsa Surabaya, dan footer.
3. Frontend memanggil `GET /api/berita?limit=4`; backend mengambil feed resmi `https://www.immuinsasby.com/feeds/posts/default?alt=json`, memetakan maksimal 4 berita (judul, tautan, tanggal, ringkasan, gambar), lalu mengembalikannya. Bila sumber gagal, backend merespons 200 dengan `data: []` dan `meta.tersedia: false`.
4. Bagian Berita menampilkan hingga 4 berita dalam grid 4 kolom satu baris di desktop (2 kolom di tablet, 1 kolom di ponsel); setiap kartu memuat gambar di bagian atas bila tersedia, lalu tanggal, judul, dan ringkasan di bawahnya, diakhiri teks "Lihat selengkapnya" yang menaut ke artikel asli. Judul berwarna marun dan berubah menjadi warna teks utama saat hover. Tautan eksternal memakai `target="_blank"` dan `rel="noopener noreferrer"`.
5. Setiap bagian utama (hero, tentang, minat, alur, berita, serta CTA dan footer) mengisi satu layar penuh (`100svh`) dan memakai scroll snap. Header melekat di atas (sticky) saat halaman digulir. Navigasi bagian menandai bagian yang sedang dibaca (`aria-current="location"`) dan tautan jangkar menggulir halus bila pengguna tidak memilih kurangi gerak. Pengunjung dapat membaca seluruh bagian pada ponsel maupun desktop; navigasi bagian pada ponsel membungkus tanpa scroll horizontal dan menggunakan tautan jangkar yang dapat diakses papan ketik.
6. Pada bagian Katalog Minat, pengunjung dapat menyaring minat per rumpun melalui tombol "Semua" dan 4 tombol rumpun (`aria-pressed`); status jumlah minat yang ditampilkan diumumkan dengan `role="status"`. Tampilan "Semua" memakai grid 4 kolom di desktop dengan deskripsi ringkas satu baris; memilih satu rumpun menampilkan deskripsi lengkap.
7. Pengunjung menekan "Masuk" → diarahkan ke `/masuk`; menekan "Daftar sebagai Kader" → diarahkan ke `/daftar`.
8. Jika pengunjung sudah memiliki sesi masuk dan membuka `/`, sistem mengarahkan ke `/dasbor` (atau `/ganti-kata-sandi` bila `must_change_password = true`).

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
- **FS012-R2:** Konten wajib mencakup identitas program, ringkasan tujuan/manfaat, 4 rumpun tetap dan 20 minat (PRD Lampiran A), alur pendampingan, berita terbaru dari situs resmi IMM Uinsa Surabaya, serta tombol Masuk dan Daftar sebagai Kader. Bagian peran pengguna dan FAQ tidak ditampilkan.
- **FS012-R3:** Tombol "Masuk" mengarah ke `/masuk`; tombol "Daftar sebagai Kader" mengarah ke `/daftar`; keduanya tampil di bagian atas halaman (hero/header) dan memiliki target sentuh minimal 44×44 px.
- **FS012-R4:** Pengguna dengan sesi aktif yang membuka `/` diarahkan ke `/dasbor` atau `/ganti-kata-sandi` bila wajib mengganti sandi.
- **FS012-R5:** Halaman tidak memuat data pribadi, daftar akun, statistik operasional, catatan internal, atau kontak Mentor; tidak ada efek samping perubahan data.
- **FS012-R6:** Halaman menggunakan Bahasa Indonesia, responsif mulai 360 px, memenuhi WCAG 2.1 AA (navigasi papan ketik, fokus terlihat, kontras, teks status tidak bergantung warna), serta menempatkan logo putih IMM Uinsa hanya pada permukaan marun; pada latar putih memakai wordmark teks.
- **FS012-R7:** Sumber berita adalah feed resmi `https://www.immuinsasby.com/`; backend hanya membaca feed (tanpa menulis data), membatasi `limit` 1–6 (bawaan 3), membersihkan HTML dari ringkasan, dan menyimpan cache 15 menit per limit. Kegagalan sumber tidak boleh menggagalkan halaman.
- **FS012-R8:** Katalog minat memiliki saringan rumpun (Semua dan 4 rumpun) dengan tombol `aria-pressed`; bawaan Semua menampilkan 20 minat dalam grid 4 kolom di desktop dengan deskripsi ringkas satu baris, status jumlah minat diumumkan dengan `role="status"`, dan navigasi bagian menandai bagian aktif dengan `aria-current="location"` saat halaman digulir.
- **FS012-R9:** Setiap bagian utama halaman informasi publik mengisi satu layar penuh (`100svh`) dan memiliki titik scroll snap. Pada desktop dengan tinggi layar memadai, scroll memakai snap `mandatory`; pada viewport kecil atau pendek yang kontennya lebih tinggi dari layar, snap memakai `proximity` agar seluruh konten tetap dapat dijangkau. Preferensi `prefers-reduced-motion: reduce` menonaktifkan snap dan gulir halus.

#### Isian & Validasi
Tidak ada isian formulir. Tautan/aksi:

| Elemen | Tujuan | Aturan |
|--------|--------|--------|
| Tombol `Masuk` | `/masuk` | Tautan/aksi utama sekunder; dapat diakses papan ketik; label teks jelas |
| Tombol `Daftar sebagai Kader` | `/daftar` | Tautan/aksi utama; dapat diakses papan ketik; label teks jelas |
| Tautan jangkar bagian | `#tentang`, `#minat`, `#alur`, `#berita` | Hanya navigasi dalam halaman; tidak memicu permintaan data tambahan; menandai bagian aktif saat digulir |
| Tombol saring rumpun | Menyaring katalog minat di halaman | `aria-pressed`; target sentuh minimal 44 px; tidak memicu permintaan API |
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
- [ ] Konten wajib (identitas, ringkasan, 4 rumpun & 20 minat, alur, berita terbaru) tampil lengkap; bagian peran pengguna dan FAQ tidak ditampilkan.
- [ ] Bagian Berita memiliki keadaan memuat, kosong, dan gagal muat; tautan berita mengarah ke artikel asli di situs resmi dan membuka tab baru dengan aman.
- [ ] Tombol Masuk dan Daftar sebagai Kader terlihat jelas dan mengarah ke `/masuk` dan `/daftar`.
- [ ] Pengguna yang sudah masuk dan membuka `/` diarahkan ke dasbor/ganti sandi.
- [ ] Tampilan responsif 360 px dan navigasi papan ketik berfungsi.

#### Skenario Uji

| ID Uji | Kondisi Awal | Tindakan | Hasil yang Diharapkan |
|-------|-------|------|-------|
| TC-012-01 | Pengunjung belum masuk | Membuka `/` | Halaman informasi publik tampil lengkap; tombol Masuk dan Daftar terlihat; berita terbaru tampil atau keadaan kosong/gagal dengan tautan situs resmi; tidak ada data pribadi/kontak Mentor |
| TC-012-02 | Halaman informasi publik terbuka | Menekan tombol Masuk lalu kembali dan menekan tombol Daftar sebagai Kader | Diarahkan ke `/masuk`; setelah kembali, tombol Daftar mengarah ke `/daftar` |
| TC-012-03 | Pengguna sudah masuk dengan `must_change_password = false`; lalu dengan `true` | Membuka `/` | Diarahkan ke `/dasbor`; pada kondisi wajib ganti sandi diarahkan ke `/ganti-kata-sandi` |
| TC-012-04 | Halaman informasi publik terbuka pada lebar 360 px | Menelusuri halaman dengan papan ketik dan pembaca layar | Semua bagian terbaca, urutan fokus logis, tombol dapat dijangkau, kontras dan label memenuhi WCAG 2.1 AA |
| TC-012-05 | Sumber berita mengembalikan feed valid | Membuka `/` | Maksimal 4 berita tampil dengan judul, tanggal, ringkasan, dan tautan artikel asli; tautan eksternal memakai `target="_blank"` dan `rel="noopener noreferrer"`; bagian peran dan FAQ tidak tampil |
| TC-012-06 | Sumber berita gagal atau mengembalikan feed kosong | Membuka `/` | Halaman tetap tampil; bagian Berita menampilkan pesan yang sesuai beserta tautan ke situs resmi; tombol Masuk dan Daftar tetap berfungsi |

---

## 4. Transisi Status

| Entitas | Dari | Ke | Pemicu | Peran / Sistem |
|---------|------|----|--------|----------------|
| Pendampingan | (baru) | `menunggu` | Pengajuan dengan Fasilitator memenuhi syarat | Kader / Sistem |
| Pendampingan | (baru) | `belum_terhubung` | Tidak ada Fasilitator memenuhi syarat (termasuk minat ketiga) | Sistem |
| Pendampingan | `menunggu` | `aktif` | Fasilitator menerima | Fasilitator |
| Pendampingan | `menunggu` | `ditolak` | Fasilitator menolak dengan alasan | Fasilitator |
| Pendampingan | `menunggu` | `belum_terhubung` | Kapasitas penuh saat penerimaan | Sistem |
| Pendampingan | `menunggu`, `belum_terhubung`, `ditolak` | `aktif` | Penugasan Admin | Admin |
| Pendampingan | `menunggu`, `belum_terhubung`, `ditolak` | `dibatalkan` | Pembatalan oleh Kader atau Admin beralasan | Kader / Admin |
| Pendampingan | `aktif` | `aktif` | Pengalihan Fasilitator dengan alasan | Admin |
| Pendampingan | `aktif` | `selesai` | Menutup tinjauan akhir siklus | Fasilitator |
| Pendampingan | `aktif` | `diakhiri` | Pengakhiran lebih awal dengan alasan | Admin |
| Rencana | (baru) | `draf` | Pendampingan menjadi `aktif` | Sistem |
| Rencana | `draf` | `aktif` | Penerbitan rencana valid | Fasilitator |
| Rencana | `aktif` | `selesai` | Penutupan tinjauan akhir siklus | Sistem (dipicu Fasilitator) |
| Tujuan | `terbuka` ↔ `tercapai`/`tidak_tercapai` | — | Perubahan status selama rencana `aktif` | Fasilitator |
| Rujukan Mentor | (baru) | `menunggu` | Fasilitator membuat rujukan | Fasilitator |
| Rujukan Mentor | `menunggu` | `diterima` | Mentor menerima | Mentor |
| Rujukan Mentor | `menunggu` | `ditolak` | Mentor menolak dengan alasan | Mentor |
| Rujukan Mentor | `menunggu`, `diterima` | `dibatalkan` | Fasilitator membatalkan beralasan atau sistem menutup pendampingan | Fasilitator / Sistem |
| Rujukan Mentor | `diterima` | `selesai` | Mentor menyelesaikan dengan catatan hasil | Mentor |
| Akun | `aktif` | `nonaktif` | Keputusan Admin (termasuk akun dorman) | Admin |
| Akun | `nonaktif` | `aktif` | Admin mengaktifkan kembali | Admin |
| Asesmen | tersedia → terkirim → terkunci | — | Kader mengirim; 7 hari setelah pengiriman atau penutupan siklus | Kader / Sistem |

> Tidak ada transisi otomatis yang mengubah status akun, mengakhiri pendampingan karena waktu, atau mengaktifkan/menonaktifkan minat tanpa aksi Admin.

---

## 5. Matriks Ketertelusuran

| Kebutuhan PRD | Fitur FSD | Skenario Uji |
|---------------|-----------|--------------|
| PR-001 | FS-001 | TC-001-01 s.d. TC-001-06 |
| PR-002 | FS-002 | TC-002-01 s.d. TC-002-07 |
| PR-003 | FS-003 | TC-003-01 s.d. TC-003-05 |
| PR-004 | FS-004 | TC-004-01 s.d. TC-004-05 |
| PR-005 | FS-005 | TC-005-01 s.d. TC-005-07 |
| PR-006 | FS-006 | TC-006-01 s.d. TC-006-07 |
| PR-007 | FS-007 | TC-007-01 s.d. TC-007-08 |
| PR-008 | FS-008 | TC-008-01 s.d. TC-008-05 |
| PR-009 | FS-009 | TC-009-01 s.d. TC-009-06 |
| PR-010 | FS-010 | TC-010-01 s.d. TC-010-04 |
| PR-011 | FS-011 | Belum dijadwalkan (P2) |
| PR-012 | FS-012 | TC-012-01 s.d. TC-012-06 |

---

## 6. Asumsi & Pertanyaan Terbuka

### Asumsi
- Hari kerja untuk ambang rujukan adalah Senin–Jumat; hari libur nasional belum dikecualikan pada MVP.
- "Hari ini" dan tanggal sesi mengikuti WIB.
- Akun Kader langsung aktif setelah biodata valid; tidak ada verifikasi surel pada MVP.
- Notifikasi hanya dalam aplikasi; kegagalan pengiriman notifikasi tidak membatalkan aksi bisnis utama.
- Semester aktif dikonfigurasi Admin sebelum percontohan; tanpa semester aktif, statistik periode dasbor Admin tampil kosong.
- Katalog awal 20 minat mengikuti PRD Lampiran A dan dapat disunting Admin.

### Pertanyaan Terbuka
Tidak ada pertanyaan terbuka yang menghambat implementasi MVP. Kolom yang sengaja kosong (tanggal mulai percontohan, nama pemelihara, persetujuan BRD) tetap mengikuti [BRD](./BRD.md).

---

## Lampiran

### Glosarium
- **Pendampingan:** Hubungan kerja satu Kader–satu Fasilitator–satu Minat; sebelum `aktif` disebut permintaan.
- **Fasilitator saat ini:** Fasilitator yang tercatat pada `facilitator_id` pendampingan; setelah pengalihan, hanya Fasilitator baru yang berhak.
- **Tinjauan akhir siklus:** Proses penutupan pendampingan: asesmen akhir dan komentar Fasilitator, lalu penutupan siklus.
- **Rujukan Mentor:** Pencatatan oleh Fasilitator untuk menjembatani kader kepada Mentor.
- **Akun dorman:** Akun `aktif` tanpa masuk berhasil selama 6 bulan kalender berturut-turut.
- **Kader aktif (metrik):** Akun Kader `aktif` dengan ≥1 pendampingan `aktif`.

### Referensi
- [Dokumen Kebutuhan Produk (PRD)](./PRD.md) v0.7
- [Dokumen Kebutuhan Bisnis (BRD)](./BRD.md) v0.6
- [Dokumen Spesifikasi Teknis (TSD)](./TSD.md) v0.5
- [Dokumen Desain (DESIGN)](./DESIGN.md) v0.23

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
