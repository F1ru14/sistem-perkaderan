# Dokumen Spesifikasi Teknis (TSD)

> **Proyek:** Sistem Perkaderan Digital IMM Uinsa Surabaya  
> **Dokumen:** Dokumen Spesifikasi Teknis (TSD)  
> **Versi:** 0.2 (Draf)  
> **Status:** Draf  
> **Pemilik:** Bidang Perkaderan, IMM Uinsa Surabaya (Pemilik Produk)  
> **Terakhir Diperbarui:** 18 Desember 2026  
> **Terkait:** [PRD](./PRD.md) v0.5, [BRD](./BRD.md) v0.4, [FSD](./FSD.md) v0.1, [DESIGN](./DESIGN.md)

---

## 1. Ringkasan & Tujuan Teknis

**Gambaran:**  
Membangun aplikasi web yang dirender di server (monolit modular Laravel + Livewire + MySQL) untuk empat peran dengan autentikasi sesi, transaksi basis data untuk aturan pencocokan/kapasitas, notifikasi dalam aplikasi, dan perintah terjadwal untuk pemeriksaan ambang. Tidak ada SPA, API publik, Redis, antrean eksternal, atau pengiriman surel/WhatsApp pada MVP.

**Kebutuhan yang Dicakup:** PR-001 sampai PR-010 (P0 dan P1); PR-011 (P2) hanya batas integrasi. Acuan perilaku ada di [FSD](./FSD.md).

**Tujuan Teknis**
- Halaman < 2 detik pada 4G; aksi umum p95 < 500 ms; kueri dasbor/daftar < 1 detik untuk 500 akun, 150 kader aktif, 50 Fasilitator, 40 Mentor, 20 minat, dan 10.000 catatan sesi.
- Menjaga integritas aturan kapasitas, cakupan, batas 2 minat per kader, status, dan kunci data melalui transaksi + indeks unik + pengujian.
- Menjaga kontak Mentor dan data pribadi: otorisasi server, enkripsi kolom kontak Mentor, tanpa kontak di dasbor/notifikasi/ekspor non-Admin.
- Sederhana untuk satu pemelihara: satu repositori, satu aplikasi, satu basis data, penerapan lewat skrip, tanpa layanan berbayar tambahan selain VPS/domain melalui Cloudflare.
- Tersedia pencadangan harian dan prosedur pemulihan dengan RPO/RTO ≤ 24 jam.

**Batasan & Non-Tujuan**
- Tidak ada aplikasi seluler khusus, PWA offline, chat internal, panggilan video, berbagi berkas, atau pembayaran.
- Tidak ada pengiriman surel/WhatsApp; tidak ada SSO kampus/SIAKAD; tidak ada rekomendasi AI.
- Anggaran masih melalui proposal; VPS dipilih sesuai kebutuhan skala sekitar 150 kader dan dapat ditingkatkan kemudian. Domain melalui Cloudflare (CF); pemeliharaan oleh pemohon.
- Tidak ada API publik untuk pihak ketiga pada MVP; kontrak antarmuka berupa rute web/Livewire dan ekspor CSV.

---

## 2. Gambaran Arsitektur

```
┌──────────────────────┐
│ Peramban (ponsel/PC) │
│ Blade + Livewire +   │
│ Alpine.js + Tailwind │
└──────────┬───────────┘
           │ HTTPS
┌──────────▼───────────┐
│ Cloudflare (DNS,     │
│ proxy, TLS, WAF)     │
└──────────┬───────────┘
           │ HTTPS (origin certificate)
┌──────────▼──────────────────────────────────────┐
│ VPS Ubuntu LTS — Nginx + PHP-FPM (Laravel)      │
│  - Modul: Akun, Katalog, Pencocokan, Pendampingan│
│    (Rencana, Sesi, Rujukan, Asesmen), Dasbor,   │
│    Notifikasi, Ekspor, Audit                     │
│  - Scheduler cron → perintah harian 00:15 WIB   │
│  - Sesi & cache: basis data                      │
└──────────┬───────────────────────┬──────────────┘
           │                       │
┌──────────▼──────────┐   ┌────────▼─────────────┐
│ MySQL 8 (InnoDB)    │   │ Penyimpanan cadangan │
│ data operasional,   │   │ terenkripsi (harian, │
│ sesi, notifikasi,   │   │ retensi 14 hari;     │
│ audit, analitik     │   │ salinan mingguan)    │
└─────────────────────┘   └──────────────────────┘
```

### Komponen

| Komponen | Tanggung Jawab | Teknologi | Pemilik |
|----------|----------------|-----------|---------|
| Lapisan web | Render halaman, formulir, validasi sisi klien, navigasi per peran | Blade, Livewire, Alpine.js, Tailwind CSS | Pemelihara |
| Modul domain aplikasi | Aturan bisnis (pencocokan, kapasitas, siklus, asesmen, rujukan), kebijakan akses | Laravel (Policy, Service, Form Request, Action) | Pemelihara |
| Layanan notifikasi | Membuat notifikasi dalam aplikasi dan deduplikasi | Laravel Notification/Service + tabel `notifikasi` | Pemelihara |
| Pemeriksa harian | Ambang Admin, akun dorman, pembuatan notifikasi berkala | Laravel Console Command + Scheduler | Pemelihara |
| Basis data | Penyimpanan transaksi, sesi, notifikasi, audit, analitik | MySQL 8 (InnoDB, `utf8mb4`) | Pemelihara |
| Cloudflare | DNS, proxy, TLS, WAF dasar, cache aset statis | Cloudflare | Pemohon |
| Pencadangan | Dump basis data harian, enkripsi, salinan terpisah | Skrip + cron | Pemelihara |
| CI & pengujian | Lint, analisis statis, uji otomatis, build aset | Git, GitHub Actions (atau setara), Pest, Playwright | Pemelihara |

### Aliran Data
1. Peramban mengirim permintaan HTTPS ke Cloudflare → Nginx → PHP-FPM → Laravel; sesi pengguna dibaca dari tabel `sessions`.
2. Aksi yang mengubah status (terima/tolak/tugaskan/alihkan, tutup siklus, perubahan katalog) dijalankan dalam transaksi basis data dengan penguncian baris/indeks unik; setelah commit, galat validasi/konflik dikembalikan ke formulir atau 409.
3. Peristiwa domain (mis. permintaan diterima, rujukan dibuat) memanggil layanan notifikasi untuk menulis baris `notifikasi` bagi penerima yang sah; jumlah belum dibaca diambil saat render/pemeriksaan berkala Livewire.
4. Perintah terjadwal `pemeliharaan:harian` berjalan 00:15 WIB untuk memeriksa ambang Admin (permintaan, rencana, sesi, rujukan) dan akun dorman; Admin juga memicu pemeriksaan ambang saat membuka dasbor.
5. Ekspor Admin membaca basis data dengan streaming CSV; aksi Admin dan ekspor menulis `catatan_audit`; peristiwa produk ditulis ke `peristiwa_analitik`.

### Keputusan Teknis & Trade-off

| ID | Keputusan | Alternatif yang Dipertimbangkan | Alasan |
|----|-----------|----------------------------------|--------|
| TR-001 | Monolit modular Laravel + Livewire (render di server), tanpa SPA/API terpisah | Next.js + API; Laravel + Inertia/React | Satu basis kode, satu penerapan, cocok untuk pemelihara tunggal dan beban kecil; Livewire cukup untuk formulir dan pemeriksaan berkala notifikasi |
| TR-002 | MySQL 8 di VPS kecil yang sama dengan aplikasi | PostgreSQL; SQLite; layanan serverless | Murah, umum di layanan hosting Indonesia, mendukung transaksi/indeks/CHECK; VPS memudahkan cron dan berkas cadangan |
| TR-003 | Kontak Mentor disimpan terenkripsi aplikasi (Laravel encrypted cast) dan hanya diungkap lewat Policy | Kolom teks biasa; enkripsi penuh basis data saja | Mengurangi risiko bocor lewat dump/log untuk data paling sensitif; kolom tidak perlu dicari/diindeks |
| TR-004 | Aturan kapasitas/batas 2 minat/status dikunci dengan transaksi + `SELECT … FOR UPDATE` + indeks unik kolom generated | Pemeriksaan aplikasi saja | Mencegah balapan (race) penerimaan/penugasan dan data ganda |
| TR-005 | Sesi dan cache di basis data; notifikasi ambang lewat penjadwal cron; tanpa Redis/antrean | Redis + Horizon; antrean basis data | Skala kecil tidak membutuhkan pekerja tambahan; lebih sedikit komponen yang bisa gagal dan lebih murah |
| TR-006 | Cloudflare untuk DNS/proxy/TLS di depan Nginx; tidak ada surel/WhatsApp | Layanan email transaksional; WhatsApp Business API | Tanpa layanan eksternal berbayar di MVP; sesuai keputusan "notifikasi dalam aplikasi dulu" |
| TR-007 | Indikator dasbor dihitung dari tabel operasional; `peristiwa_analitik` hanya pelengkap | Hitung dari tabel analitik; tabel agregat terjadwal | Angka selalu sesuai rekaman sumber (FS008-R9); tabel analitik tidak boleh menjadi sumber kebenaran metrik |
| TR-008 | Tidak ada unggahan berkas; ekspor CSV dibuat streaming dari kueri | Penyimpanan objek untuk ekspor | Menghilangkan kebutuhan object storage dan pembersihan berkas |

---

## 3. Tumpukan Teknologi

| Lapisan | Pilihan | Versi | Alasan |
|---------|---------|-------|--------|
| Bahasa | PHP | 8.3+ (strict types) | Didukung luas di VPS murah; ekosistem Laravel matang |
| Framework | Laravel | Versi stabil terbaru yang didukung (minimal 11) | Routing, ORM, Policy, validasi, scheduler, sesi, antrean/notifikasi bawaan |
| UI reaktif | Livewire | 3.x | Formulir dan komponen yang dirender di server tanpa membangun API SPA |
| CSS/JS | Tailwind CSS + Alpine.js + Vite | Versi stabil terbaru; Node.js LTS hanya saat build | Ringan, mudah dibuat responsif dan aksesibel |
| Basis data | MySQL (InnoDB) | 8.0+ | Transaksi, CHECK constraint, kolom generated, indeks unik; umum di layanan hosting |
| Web server | Nginx + PHP-FPM | Nginx stabil, PHP 8.3+ | Kinerja dan konfigurasi sederhana di VPS |
| Sistem operasi | Ubuntu Server LTS | 24.04 LTS atau LTS berikutnya | Pembaruan keamanan jangka panjang |
| Sesi/cache | Driver `database` Laravel | — | Tidak perlu Redis pada skala MVP |
| Pengujian | Pest (di atas PHPUnit), uji Livewire, Playwright, k6 | Versi stabil terbaru | Uji unit/fitur, E2E peramban, dan beban dasar |
| Kualitas kode | Larastan (PHPStan), Laravel Pint | Versi stabil terbaru | Analisis statis dan format kode konsisten |
| Infrastruktur | VPS 2 vCPU / 2–4 GB RAM / 40 GB SSD, Cloudflare | — | Cukup untuk 150 kader aktif; dapat ditingkatkan sesuai proposal |

**Ekstensi PHP wajib:** `pdo_mysql`, `mbstring`, `openssl` (Argon2id), `intl`, `bcmath` (bila diperlukan), `fileinfo`, `sodium`, `opcache`, `curl`, `xml`, `zip`. Tidak ada Redis, ekstensi gambar, atau ekstensi khusus lain.

**Dependensi Composer utama:** `laravel/framework`, `livewire/livewire`, `laravel/breeze` (scaffold autentikasi Blade) atau autentikasi sesi bawaan Laravel; paket dev: `pestphp/pest`, `larastan/larastan`, `laravel/pint`. Hindari paket tambahan yang tidak perlu.

---

## 4. Model Data

### Entitas

- **Pengguna & profil peran:** `users` menyimpan identitas masuk; `kader_profiles`, `facilitator_profiles`, `mentor_profiles` menyimpan data khusus peran. Admin tidak memiliki profil tambahan.
- **Katalog:** `minat` (20 minat, 4 rumpun) dan `kompetensi` (3–5 per minat). Empat rumpun disimpan sebagai nilai enum tetap, bukan tabel terpisah.
- **Relasi keahlian:** `facilitator_minat` (cakupan 1–2 minat) dan `mentor_minat` (minat keahlian Mentor).
- **Pendampingan:** `pendampingan` adalah rekaman permintaan sekaligus siklus pendampingan; `pendampingan_riwayat` menyimpan perubahan status dan penugasan.
- **Rencana & sesi:** `rencana_pengembangan`, `tujuan_pengembangan`, `tujuan_riwayat`, `catatan_sesi`, `refleksi_sesi`.
- **Rujukan Mentor:** `rujukan_mentor`, `rujukan_riwayat`, `refleksi_rujukan`.
- **Asesmen:** `asesmen` (awal/akhir per pendampingan) dan `asesmen_skor` (skor 1–5 per kompetensi).
- **Operasional:** `notifikasi`, `semester` (konfigurasi periode), `catatan_audit`, `peristiwa_analitik`.
- **Tabel bawaan Laravel:** `sessions` (wajib karena sesi berbasis basis data), `cache_locks` bila cache database memerlukan kunci; tabel antrean tidak diperlukan pada MVP.

### Skema & Relasi

Semua ID memakai `CHAR(36)` UUID. Semua waktu disimpan UTC (`DATETIME`/`TIMESTAMP`), ditampilkan WIB oleh helper tampilan. Kolom status memakai `VARCHAR(20)` + `CHECK` constraint (bukan `ENUM` MySQL) agar mudah berevolusi.

| Tabel | Kolom Kunci | Relasi, Indeks, & Aturan |
|-------|-------------|--------------------------|
| `users` | `id`, `name`, `email` (unik, lowercase), `password`, `role` (`kader`/`fasilitator`/`mentor`/`admin`), `status` (`aktif`/`nonaktif`), `must_change_password`, `last_login_at`, `created_at`, `updated_at` | Indeks `(role, status)`, `last_login_at`; `email` unik; tidak ada hapus fisik |
| `kader_profiles` | `user_id` (PK/FK), `nim` (unik), `whatsapp` (terenkripsi), `angkatan` (SMALLINT) | FK `users` ON DELETE RESTRICT; `nim` unik; CHECK angkatan 2000–(tahun+1) |
| `facilitator_profiles` | `user_id` (PK/FK), `kapasitas` (SMALLINT 1–999) | FK `users` RESTRICT; CHECK kapasitas ≥ 1 |
| `mentor_profiles` | `user_id` (PK/FK), `jabatan_organisasi` (NULL), `biografi` (NULL), `contact_email` (TEXT terenkripsi, NULL), `contact_whatsapp` (TEXT terenkripsi, NULL) | FK `users` RESTRICT; CHECK bisnis: sedikitnya satu kontak terisi (validasi aplikasi) |
| `minat` | `id`, `nama` (unik), `deskripsi`, `rumpun` (`entrepreneur`/`politisi`/`akademisi`/`pengabdi_persyarikatan`), `status` (`aktif`/`nonaktif`), `created_at`, `updated_at` | Indeks `(rumpun, status)`; CHECK status; penghapusan hanya jika belum pernah dirujuk (FK RESTRICT) |
| `kompetensi` | `id`, `minat_id` (FK), `nama`, `urutan` (TINYINT), `created_at`, `updated_at` | FK `minat` RESTRICT; unik `(minat_id, nama)`; 3–5 per minat divalidasi aplikasi; daftar dibekukan setelah minat punya rekaman pendampingan (lihat Aturan Data) |
| `facilitator_minat` | `fasilitator_id` (FK `users`), `minat_id` (FK) | PK gabungan; maks. 2 minat per Fasilitator divalidasi aplikasi dalam transaksi |
| `mentor_minat` | `mentor_id` (FK `users`), `minat_id` (FK) | PK gabungan; sedikitnya 1 minat untuk Mentor aktif (validasi aplikasi) |
| `pendampingan` | `id`, `kader_id`, `fasilitator_id` (NULL saat belum terhubung), `minat_id`, `status`, `motivasi`, `active_at`, `closed_at`, `closed_by`, `review_opened_at`, `review_comment`, `review_closed_at`, `open_key` (generated, unik), `created_at`, `updated_at` | FK `users`/`minat` RESTRICT; indeks `(kader_id, status)`, `(fasilitator_id, status)`, `(minat_id, status)`, `(status, active_at)`, `(status, review_opened_at)`; `open_key = CONCAT(kader_id,':',minat_id)` bila status ∈ {`menunggu`,`belum_terhubung`,`aktif`} selain itu NULL; CHECK skor/status; `alasan_penolakan`, `alasan_pembatalan`, `alasan_pengakhiran`, `dibatalkan_oleh` disimpan untuk status terkait |
| `pendampingan_riwayat` | `id`, `pendampingan_id`, `jenis` (`status`/`penugasan`), `status_asal`, `status_tujuan`, `fasilitator_asal`, `fasilitator_tujuan`, `aktor_id`, `alasan`, `created_at` | FK RESTRICT; indeks `(pendampingan_id, created_at)`; append-only |
| `rencana_pengembangan` | `id`, `pendampingan_id` (unik), `status` (`draf`/`aktif`/`selesai`), `published_at`, `completed_at`, `created_at`, `updated_at` | FK `pendampingan` RESTRICT; satu rencana per pendampingan |
| `tujuan_pengembangan` | `id`, `rencana_id`, `judul`, `indikator_keberhasilan`, `tanggal_target` (DATE), `status` (`terbuka`/`tercapai`/`tidak_tercapai`), `created_at`, `updated_at` | FK `rencana` RESTRICT; CHECK status; 1–3 tujuan per rencana divalidasi aplikasi |
| `tujuan_riwayat` | `id`, `tujuan_id`, `jenis` (`tanggal`/`status`), `nilai_lama`, `nilai_baru`, `alasan`, `aktor_id`, `created_at` | FK RESTRICT; indeks `(tujuan_id, created_at)`; append-only |
| `catatan_sesi` | `id`, `pendampingan_id`, `fasilitator_id`, `tanggal_sesi` (DATE), `moda` (`luring`/`daring`), `topik`, `catatan_pembahasan`, `tindak_lanjut` (NULL), `tanggal_sesi_berikutnya` (DATE, NULL), `disunting_pada`, `created_at`, `updated_at` | FK RESTRICT; indeks `(pendampingan_id, tanggal_sesi)`, `(fasilitator_id, tanggal_sesi)`; tanpa hapus |
| `refleksi_sesi` | `id`, `catatan_sesi_id` (unik), `kader_id`, `isi`, `created_at`, `updated_at` | FK RESTRICT; satu refleksi per sesi; unik `catatan_sesi_id` |
| `rujukan_mentor` | `id`, `pendampingan_id`, `mentor_id`, `dibuat_oleh`, `tujuan_id` (NULL), `alasan_kebutuhan`, `catatan_untuk_mentor` (NULL), `persetujuan_kader_at`, `status`, `alasan_penolakan`, `catatan_pendampingan` (NULL), `catatan_hasil` (NULL), `alasan_pembatalan`, `responded_at`, `completed_at`, `cancelled_at`, `active_key` (generated, unik), `created_at`, `updated_at` | FK RESTRICT; indeks `(pendampingan_id, status)`, `(mentor_id, status)`, `(status, created_at)`; `active_key = CONCAT(pendampingan_id,':',mentor_id)` untuk `menunggu`/`diterima` selain itu NULL; CHECK status |
| `rujukan_riwayat` | `id`, `rujukan_id`, `status_asal`, `status_tujuan`, `aktor_id` (NULL untuk sistem), `catatan`, `created_at` | FK RESTRICT; append-only; indeks `(rujukan_id, created_at)` |
| `refleksi_rujukan` | `id`, `rujukan_id` (unik), `kader_id`, `isi`, `created_at`, `updated_at` | FK RESTRICT; satu refleksi per rujukan |
| `asesmen` | `id`, `pendampingan_id`, `jenis` (`awal`/`akhir`), `komentar` (NULL), `submitted_at`, `locked_at`, `created_at`, `updated_at` | FK RESTRICT; unik `(pendampingan_id, jenis)`; CHECK jenis; baris dibuat saat pertama dikirim |
| `asesmen_skor` | `asesmen_id`, `kompetensi_id`, `skor` (TINYINT) | PK gabungan `(asesmen_id, kompetensi_id)`; FK RESTRICT; CHECK skor BETWEEN 1 AND 5 |
| `notifikasi` | `id`, `user_id`, `jenis`, `judul`, `pesan`, `entitas_jenis`, `entitas_id`, `kunci_deduplikasi`, `dibaca_pada` (NULL), `created_at` | FK `users` RESTRICT; unik `(user_id, kunci_deduplikasi)`; indeks `(user_id, dibaca_pada, created_at)` |
| `semester` | `id`, `nama` (unik), `tanggal_mulai` (DATE), `tanggal_selesai` (DATE), `aktif` (BOOLEAN), `active_key` (generated, unik), `created_at`, `updated_at` | CHECK `tanggal_mulai <= tanggal_selesai`; `active_key = 1` bila aktif, NULL bila tidak; hanya satu semester aktif |
| `catatan_audit` | `id` (BIGINT auto), `aktor_id` (NULL untuk sistem), `aksi`, `entitas_jenis`, `entitas_id`, `data_sebelum` (JSON, NULL), `data_sesudah` (JSON, NULL), `created_at` | Indeks `(entitas_jenis, entitas_id)`, `(aktor_id, created_at)`; tanpa kata sandi/hash |
| `peristiwa_analitik` | `id` (BIGINT auto), `nama`, `aktor_id` (NULL), `properti` (JSON), `created_at` | Indeks `(nama, created_at)`; hanya ID/agregat; tanpa nama, kontak, atau teks bebas |
| `sessions` | `id`, `user_id` (NULL), `ip_address`, `user_agent`, `payload`, `last_activity` | Tabel bawaan Laravel untuk sesi database; indeks `last_activity` |

**Relasi ringkas:** `users` 1–1 `kader_profiles`/`facilitator_profiles`/`mentor_profiles` sesuai peran; `users` (Kader) 1–N `pendampingan`; `users` (Fasilitator) 1–N `pendampingan`; `minat` 1–N `kompetensi`; `minat` N–M `users` melalui `facilitator_minat` dan `mentor_minat`; `pendampingan` 1–1 `rencana_pengembangan`; `rencana_pengembangan` 1–N `tujuan_pengembangan`; `pendampingan` 1–N `catatan_sesi`; `catatan_sesi` 1–1 `refleksi_sesi`; `pendampingan` 1–N `rujukan_mentor`; `rujukan_mentor` 1–1 `refleksi_rujukan`; `pendampingan` 1–N `asesmen`; `asesmen` 1–N `asesmen_skor`.

### Aturan Data
- **Zona waktu:** semua waktu di basis data UTC; aplikasi memakai `APP_TIMEZONE=UTC`; tampilan, batas hari, dan perhitungan "hari ini"/"hari kerja"/bulan kalender memakai `Asia/Jakarta` melalui helper layanan waktu.
- **UUID:** semua ID utama UUID; `created_at`/`updated_at` di semua tabel transaksi. Tidak ada penghapusan lunak (soft delete); penonaktifan memakai kolom `status`.
- **Enkripsi aplikasi:** `kader_profiles.whatsapp`, `mentor_profiles.contact_email`, `mentor_profiles.contact_whatsapp` memakai cast terenkripsi Laravel (disimpan sebagai TEXT); tidak diindeks/dicari; hanya didekripsi di server untuk pengguna berwenang.
- **Indeks unik aktif:** `pendampingan.open_key`, `rujukan_mentor.active_key`, dan `semester.active_key` mencegah duplikasi di tingkat basis data. Aplikasi tetap memeriksa aturan yang sama untuk pesan yang ramah.
- **Aturan kapasitas & batas 2 minat:** dihitung di dalam transaksi dengan mengunci baris Fasilitator (`SELECT ... FOR UPDATE`) sebelum menghitung `COUNT` pendampingan `aktif`/`menunggu`. Dua permintaan bersamaan tidak dapat melampaui kapasitas/batas.
- **Integritas katalog:** daftar `kompetensi` suatu minat tidak dapat ditambah/dihapus setelah minat memiliki rekaman `pendampingan`; nama/urutan masih dapat disunting. Ini menjaga agar kunci `asesmen_skor` tetap lengkap untuk setiap siklus. Minat yang sudah dirujuk tidak dapat dihapus (FK RESTRICT); hanya `status` yang diubah.
- **Integritas asesmen:** skor hanya untuk kompetensi milik minat pendampingan; jumlah baris `asesmen_skor` harus sama dengan jumlah kompetensi minat saat asesmen dikirim (divalidasi aplikasi dalam transaksi).
- **Audit:** tulis `catatan_audit` untuk perubahan Admin (FS007-R7), ekspor, dan keputusan dorman. Jangan pernah menulis kata sandi sementara/hash/token ke audit atau log.
- **Retensi:** tidak ada penghapusan otomatis data operasional; akun dorman hanya ditandai lewat notifikasi. Cadangan disimpan 14 hari (harian) + salinan mingguan sesuai kebijakan Pemilik Produk.
- **Data awal (seeder):** 4 rumpun tetap (enum) dan 20 minat + kompetensi dari PRD Lampiran A; akun Admin awal dibuat lewat perintah artisan dengan kata sandi sementara dan `must_change_password=true`. Data demo hanya untuk lokal/pengujian.

### Migrasi
- Semua perubahan skema memakai Laravel Migration; dijalankan di produksi dengan `php artisan migrate --force` setelah pencadangan basis data.
- Migrasi produksi bersifat maju; `down()` hanya untuk pengembangan. Perubahan destruktif (hapus/ubah kolom) wajib didahului backup dan rencana pemulihan.
- Seeder idempoten untuk katalog (perbarui-atau-buat berdasarkan nama) dan pembuatan Admin awal; tidak membuat data contoh di produksi.

---

## 5. Kontrak Antarmuka

MVP tidak menyediakan API publik. Antarmuka berupa rute web/Livewire dengan autentikasi sesi, CSRF, dan otorisasi Policy. Semua aksi yang mengubah data menggunakan metode `POST`/`PATCH`/`DELETE`; halaman daftar/detail memakai `GET`.

### Rute Utama

| Area | Rute / Aksi | Metode | Akses | Fungsi |
|------|-------------|--------|-------|--------|
| Autentikasi | `/daftar` | GET, POST | Publik | Formulir & proses pendaftaran mandiri Kader |
| Autentikasi | `/masuk`, `/keluar` | GET/POST, POST | Publik / masuk | Masuk, keluar, regenerasi sesi |
| Autentikasi | `/ganti-kata-sandi` | GET, POST | Semua yang masuk (wajib bila `must_change_password`) | Ganti kata sandi; akhiri sesi lain |
| Umum | `/dasbor` | GET | Semua peran | Mengarahkan ke dasbor sesuai peran |
| Umum | `/notifikasi`, `/notifikasi/{id}/baca`, `/notifikasi/baca-semua` | GET, POST, POST | Pemilik notifikasi | Daftar, tandai satu, tandai semua |
| Kader | `/onboarding/minat` | GET, POST | Kader | Memilih 1–3 minat, motivasi, tujuan awal, preferensi Fasilitator |
| Kader | `/pendampingan/{id}/batalkan` | POST | Kader pemilik | Membatalkan permintaan nonaktif |
| Kader | `/pendampingan/{id}/refleksi` | POST | Kader pemilik | Menambah/menyunting refleksi sesi |
| Kader | `/pendampingan/{id}/asesmen/{jenis}` | GET, POST | Kader pemilik | Asesmen awal/akhir |
| Kader | `/rujukan/{id}/refleksi` | POST | Kader terkait | Refleksi hasil rujukan |
| Fasilitator | `/permintaan/{id}/terima`, `/permintaan/{id}/tolak` | POST | Fasilitator yang dituju | Terima/tolak permintaan |
| Fasilitator | `/pendampingan/{id}/rencana/tujuan` (tambah), `/tujuan/{id}` (ubah/hapus), `/rencana/{id}/terbitkan` | POST, PATCH/DELETE, POST | Fasilitator saat ini (draf dapat juga oleh Kader) | Kelola dan terbitkan rencana |
| Fasilitator | `/pendampingan/{id}/sesi`, `/sesi/{id}/refleksi` | POST, PATCH | Fasilitator saat ini; refleksi oleh Kader | Catat/sunting sesi; refleksi Kader |
| Fasilitator | `/pendampingan/{id}/rujukan`, `/rujukan/{id}/batal` | POST, POST | Fasilitator saat ini | Buat/batalkan rujukan |
| Fasilitator | `/pendampingan/{id}/tinjauan/buka` | POST | Fasilitator saat ini | Membuka tinjauan akhir siklus |
| Fasilitator | `/tinjauan/{id}/tutup`, `/pendampingan/{id}/tinjauan/komentar` | POST, PATCH | Fasilitator saat ini | Komentar dan menutup tinjauan |
| Mentor | `/rujukan/{id}/terima`, `/tolak`, `/catatan`, `/selesai` | POST, POST, PATCH, POST | Mentor yang dirujuk | Respons, catatan, dan hasil rujukan |
| Admin | `/admin/pengguna`, `/admin/pengguna/{id}/status`, `/admin/pengguna/{id}/reset-sandi`, `/admin/pengguna/{id}/peran` | GET/POST, POST, POST, PATCH | Admin | Kelola akun & peran |
| Admin | `/admin/minat`, `/admin/minat/{id}`, `/admin/minat/{id}/status` | GET/POST/PATCH, POST | Admin | Kelola katalog & kompetensi |
| Admin | `/admin/fasilitator/{id}`, `/admin/mentor/{id}` | GET/PATCH | Admin | Cakupan/kapasitas Fasilitator; profil Mentor |
| Admin | `/admin/semester`, `/admin/semester/{id}/aktifkan` | GET/POST/PATCH, POST | Admin | Konfigurasi semester aktif |
| Admin | `/admin/pendampingan/{id}/tugaskan`, `/alihkan`, `/batalkan`, `/akhiri` | POST | Admin | Penugasan, pengalihan, pembatalan, pengakhiran |
| Admin | `/admin/dasbor`, `/admin/ringkasan-bulanan` | GET | Admin | Dasbor & ringkasan bulanan |
| Admin | `/admin/ekspor/{dataset}` | GET | Admin | Unduhan CSV (P1/FS-010) |
| Admin | `/admin/akun-dorman/{id}/keputusan` | POST | Admin | Nonaktifkan/biarkan/aktifkan kembali akun dorman |

### Kontrak Detail
- **Bentuk permintaan:** formulir HTML/Livewire dengan token CSRF; isian divalidasi di server memakai Form Request/Validator. Untuk rute yang mengembalikan JSON (mis. permintaan ekspor gagal), bentuk galat: `{ "error": { "code": "STATE_CONFLICT", "message": "Data sudah berubah...", "galat_kolom": { "kolom": ["pesan"] } } }`.
- **Transaksi kritis:** terima/tolak/tugaskan/alihkan/batalkan/akhiri, buat/tutup tinjauan, buat/terima/tolak/selesaikan rujukan, aktifkan minat, ubah kapasitas/cakupan, tetapkan semester aktif — semuanya dalam `DB::transaction` dengan penguncian baris seperlunya dan memeriksa ulang status.
- **Respons halaman:** sukses → redirect dengan pesan status; validasi gagal → kembali ke formulir dengan galat per kolom; konflik status → 409 dengan pesan "Data sudah berubah. Muat ulang halaman lalu coba lagi."; tidak berwenang → 403; belum masuk → redirect `/masuk` (atau 401 untuk JSON).
- **Ekspor:** `GET /admin/ekspor/{dataset}` mengembalikan `text/csv; charset=UTF-8` dengan `Content-Disposition: attachment`. Dataset: `akun`, `pendampingan`, `rencana`, `sesi`, `rujukan`, `asesmen`. Filter query: `semester_id`, `rumpun`, `minat_id`, `fasilitator_id`, `mentor_id`.
- **Idempotensi:** aksi status memeriksa status saat ini; bila sudah berubah → 409. Menandai notifikasi dibaca memakai `UPDATE ... WHERE user_id = ? AND id = ? AND dibaca_pada IS NULL` (idempoten). Formulir pengajuan permintaan dilindungi indeks unik `open_key` dan transaksi (dua klik menghasilkan satu permintaan; permintaan kedua ditolak).
- **Validasi:** semua batas panjang, format, dan aturan status dari FSD Bagian 2.4 dan setiap fitur diterapkan di Form Request; validasi klien hanya pelengkap.

### Galat

| Status | Kode | Arti | Kapan |
|--------|------|------|-------|
| 302 | — | Redirect (sukses/gagal formulir) | Alur web biasa |
| 401 | `AUTH_REQUIRED` | Belum masuk/sesi berakhir | Rute non-web/JSON tanpa sesi |
| 403 | `FORBIDDEN` | Tidak berwenang/akses data di luar lingkup | Kader membuka data lain; Mentor salah rujukan; non-Admin ekspor |
| 404 | `NOT_FOUND` | Data tidak ditemukan | ID tidak ada atau sudah dialihkan sehingga tidak terlihat |
| 409 | `STATE_CONFLICT` | Status/versi data sudah berubah | Balapan terima/tolak, pengalihan, tutup tinjauan, dsb. |
| 422 | `VALIDATION_FAILED` | Validasi kolom gagal | Kolom tidak valid atau aturan bisnis dilanggar |
| 429 | `RATE_LIMITED` | Terlalu banyak permintaan | Masuk, daftar, ekspor, atau aksi sensitif berulang |
| 500 | `SERVER_ERROR` | Kesalahan internal | Pengecualian tak tertangani; detail hanya di log |
| 503 | `SERVICE_UNAVAILABLE` | Pemeliharaan/gangguan basis data | Mode pemeliharaan atau DB tidak tersedia |

### Peristiwa, Pekerjaan Latar, & Webhook
- **Peristiwa domain internal (sinkron setelah commit):** `PendampinganDiajukan`, `PendampinganDiterima`, `PendampinganDitolak`, `PendampinganDitugaskan`, `PendampinganDialihkan`, `PendampinganDibatalkan`, `PendampinganDiakhiri`, `RencanaDiterbitkan`, `SesiDicatat`, `RujukanDibuat`, `RujukanDiterima`, `RujukanDitolak`, `RujukanDiselesaikan`, `RujukanDibatalkan`, `TinjauanDibuka`, `AsesmenDikirim`. Listener memanggil layanan notifikasi dan, bila perlu, mencatat perubahan riwayat/audit.
- **Tugas terjadwal (`pemeliharaan:harian`):** berjalan 00:15 WIB setiap hari (cron `* * * * * php artisan schedule:run`), membuat notifikasi ambang Admin (permintaan `menunggu` >3 hari, `belum_terhubung` >7 hari, rencana `draf` >14 hari, tanpa sesi >30 hari, rujukan `menunggu` >3 hari kerja), menandai akun dorman (6 bulan kalender) beserta notifikasinya. Pemeriksaan ambang yang sama juga dipanggil saat Admin membuka dasbor; deduplikasi mencegah notifikasi ganda.
- **Tanpa webhook keluar** pada MVP; PR-011 (WhatsApp/kalender) akan menambah integrasi eksternal di luar cakupan TSD ini.

---

## 6. Keamanan & Privasi

- **Autentikasi:** sesi Laravel dengan surel + kata sandi; pencacahan Argon2id (bcrypt sebagai cadangan hanya bila ekstensi Argon2id tidak tersedia di server, diputuskan saat penyiapan server); kebijakan kata sandi 8–72 byte, huruf + angka; `must_change_password` memaksa ganti sandi sebelum rute lain; regenerasi ID sesi saat masuk; cookie `Secure`, `HttpOnly`, `SameSite=Lax`; masa idle sesi 120 menit; tidak ada "ingat saya".
- **Pendaftaran & pembuatan akun:** pendaftaran mandiri Kader dengan validasi surel/NIM unik dan pembatasan laju per IP; akun non-Kader hanya dibuat Admin dengan kata sandi sementara acak 12 karakter yang ditampilkan sekali; reset sandi Admin mencabut semua sesi pengguna dan mewajibkan ganti sandi.
- **Otorisasi:** middleware peran + Laravel Policy per model; query selalu dibatasi pemilik/relasi (Kader → `kader_id = auth()->id()`; Fasilitator → penugasan saat ini; Mentor → `mentor_id = auth()->id()`; Admin → semua). Pemeriksaan akses dilakukan di server pada setiap aksi Livewire/rute; tidak mengandalkan penyembunyian menu. Setiap rekaman yang dialihkan dicek kepemilikan `fasilitator_id` saat ini.
- **Data Protection:** HTTPS di Cloudflare (Full Strict) hingga origin; enkripsi kolom kontak Mentor dan nomor WhatsApp Kader dengan cast terenkripsi Laravel (AES-256-CBC, kunci `APP_KEY`); enkripsi disk/volume VPS bila tersedia dari penyedia; cadangan terenkripsi (GPG/age) dan disimpan terpisah; tidak ada kontak Mentor di dasbor, notifikasi Kader, atau ekspor non-Admin; data yang dibagikan ke Mentor terbatas pada konteks rujukan.
- **Rahasia & konfigurasi:** `.env` tidak pernah masuk repositori; izin berkas 600; `APP_KEY`, kredensial DB, kunci cadangan disimpan di pengelola kata sandi pemelihara; rotasi kredensial setelah serah terima bila ada pergantian pengelola.
- **Validasi & perlindungan OWASP:** escape keluaran Blade (tanpa `{!! !!}` untuk masukan pengguna), token CSRF, validasi server, proteksi mass assignment (`$fillable`), pembatasan laju masuk/daftar/ekspor, header keamanan (CSP dasar, X-Frame-Options, Referrer-Policy), upload tidak ada; SQL injection dicegah Eloquent/binding; log tidak memuat kata sandi, token, atau kontak Mentor.
- **Audit:** `catatan_audit` untuk perubahan Admin (peran, status akun, katalog, kompetensi, cakupan, kapasitas, profil Mentor, penugasan, semester, keputusan dorman), reset sandi, dan ekspor; menyimpan aktor, waktu, nilai sebelum/sesudah yang relevan tanpa rahasia.
- **Privasi & UU PDP No. 27/2022:** data disimpan tanpa penghapusan otomatis; akun dorman ditandai dan diberi notifikasi ke Admin untuk diputuskan; pemberitahuan privasi dan mekanisme persetujuan kader tercatat pada data rujukan; permintaan penghapusan data ditangani manual oleh Admin sesuai kebijakan Pengurus (tidak ada fitur hapus otomatis di MVP).
- **Kontrol penyalahgunaan:** pembatasan laju (masuk 5/menit per surel+IP; daftar 5/jam per IP; aksi tulis 60/menit per pengguna; ekspor 10/jam per Admin); pembatasan percobaan gagal; pencatatan IP/agen pengguna di sesi.

---

## 7. Kinerja, Skalabilitas & Keandalan

| Kebutuhan | Target | Cara Mencapai / Memverifikasi |
|-----------|--------|-------------------------------|
| Waktu muat halaman | < 2 detik pada 4G | Render di server + Tailwind, aset statis terkompresi lewat Cloudflare, halaman 20 baris, pemuatan relasi sekaligus (eager loading); uji Lighthouse/perangkat mobile |
| Latensi aksi | p95 < 500 ms | Indeks, query terarah, cache konfigurasi/rute/view; ukur log lambat dan uji beban dasar |
| Dasbor | < 1 detik | Kueri agregat dengan indeks tanggal/status, batasi rentang periode, hindari N+1; uji dengan data 150 kader/10.000 sesi |
| Kapasitas data | 500 akun, 150 kader aktif, 50 Fasilitator, 40 Mentor, 20 minat, 10.000 sesi | Skema terindeks; VPS 2 vCPU/2–4 GB; benchmark k6 dan seed data |
| Ketersediaan | 99% per semester | VPS dengan Nginx/PHP-FPM/MySQL di bawah pemantauan ketersediaan eksternal; jadwal pemeliharaan di luar jam sibuk |
| Pemulihan | RPO ≤ 24 jam, RTO ≤ 24 jam | Backup harian 02:00 WIB + salinan mingguan; uji restore sebelum peluncuran dan berkala |
| Konkurensi | 50 pengguna aktif bersamaan | Pekerja PHP-FPM cukup (mulai 4–6 pekerja), sesi basis data; uji asap dengan k6 |

- **Cache:** `config:cache`, `route:cache`, `view:cache`; cache daftar minat aktif/kompetensi (diinvalidasi saat Admin mengubah katalog); aset statis `public/build` di-cache Cloudflare; halaman terautentikasi dan data pribadi tidak pernah di-cache di Cloudflare (lewati cache untuk rute aplikasi).
- **Mode kegagalan:** VPS/basis data mati → halaman 503; cron gagal → notifikasi ambang tetap diperiksa saat Admin membuka dasbor (cadangan); notifikasi gagal ditulis → aksi utama tetap berhasil dan kegagalan dicatat di log; Cloudflare gangguan → DNS dapat diarahkan sementara ke origin (prosedur manual).
- **Batas MVP:** tanpa Redis/antrean; batas ini cukup untuk skala percontohan. Bila jumlah pengguna/trafik meningkat jauh (mis. >1.000 akun aktif atau notifikasi/ekspor berat), tambahkan antrean basis data/Redis untuk pekerjaan latar tanpa mengubah model data. Batas aman antrean sinkron saat ini adalah sekitar 500 akun aktif.
- **Pencadangan & pemulihan:** dump harian `mysqldump --single-transaction --routines --triggers` (02:00 WIB), enkripsi, salin ke penyimpanan terpisah; retensi 14 hari + arsip mingguan; prosedur pemulihan terdokumentasi dan diuji sebelum peluncuran; pencadangan tambahan sebelum setiap migrasi/penerapan.

---

## 8. Integrasi & Dependensi

| Integrasi | Tujuan | Autentikasi | Batas Laju | Kegagalan & Cadangan |
|-----------|--------|-------------|------------|-----------------------|
| Cloudflare (DNS, proxy, TLS, WAF) | Mengamankan dan mempercepat akses; mengelola domain | Akun Cloudflare pemohon | Kebijakan Cloudflare | DNS dapat diarahkan langsung ke IP VPS bila proxy bermasalah; origin tetap wajib HTTPS |
| VPS/penyedia server | Menjalankan Nginx, PHP-FPM, MySQL, cron | SSH kunci | — | Tidak ada redundansi otomatis; backup untuk pemulihan; upgrade paket bila beban naik |
| Penyimpanan cadangan terpisah (penyedia yang dipilih) | Menyimpan dump terenkripsi di luar VPS | Kunci akses di pengelola sandi | Kuota penyimpanan | Bila gagal, backup lokal tetap ada; notifikasi manual oleh pemelihara |
| WhatsApp Business API (P2, PR-011) | Pengingat WhatsApp | Akan ditentukan | Akan ditentukan | Tidak dipakai di MVP |
| Kalender (P2, PR-011) | Ekspor tanggal sesi | — | — | Tidak dipakai di MVP |
| SSO kampus/SIAKAD | — | — | — | Di luar ruang lingkup; autentikasi lokal |
| Surel transaksional | — | — | — | Tidak dipakai; reset sandi melalui Admin |

**Dependensi lingkungan:** PHP 8.3+ dengan ekstensi pada Bagian 3; MySQL 8.0+; Nginx; cron; Git; Node.js LTS hanya untuk build aset; Playwright + peramban Chromium untuk E2E; akses SSH/Cloudflare oleh pemelihara. Tidak ada dependensi wajib berbayar selain VPS/domain; biaya cadangan mengikuti penyedia yang dipilih.

---

## 9. Penerapan & Operasional

- **Lingkungan:** Local (PHP 8.3 + MySQL 8 via Docker/Laragon, `.env.local`), Pengujian (CI memakai MySQL service container), Produksi (VPS Ubuntu LTS, Nginx + PHP-FPM + MySQL). Tidak ada staging khusus pada MVP; UAT dilakukan di lingkungan local yang di-seed data percontohan atau subdomain UAT bila anggaran memungkinkan.
- **CI/CD:** pada setiap push/PR — `composer install`, `composer lint` (Pint), `phpstan` (Larastan), `php artisan test` (Pest dengan MySQL), `npm ci && npm run build`; penerapan manual/otomatis via SSH setelah CI hijau di cabang utama.
- **Langkah penerapan produksi:**
  1. Aktifkan mode pemeliharaan singkat (`php artisan down`) atau jendela di luar jam sibuk.
  2. Backup basis data + arsip rilis sebelumnya.
  3. `git pull` rilis, `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`.
  4. `php artisan migrate --force`; `php artisan db:seed --class=KatalogSeeder --force` (idempoten) bila katalog awal baru.
  5. `php artisan optimize` (config/route/view cache), restart PHP-FPM; `php artisan up`; cek kesehatan (`/masuk`, masuk sebagai Admin, dasbor).
- **Konfigurasi (contoh kunci `.env`):** `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY`, `APP_TIMEZONE=UTC`, `DISPLAY_TIMEZONE=Asia/Jakarta`, `DB_CONNECTION=mysql`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`, `SESSION_SECURE_COOKIE=true`, `CACHE_STORE=database`, `BACKUP_PATH`, `BACKUP_RETENTION_DAYS=14`.
- **Cron:** `* * * * * cd /var/www/sistem-perkaderan && php artisan schedule:run >> /dev/null 2>&1`; jadwal `pemeliharaan:harian` 00:15 WIB; dump harian 02:00 WIB; rotasi log Laravel 14 hari.
- **Pemantauan:** log aplikasi harian (rotasi 14 hari) + log akses Nginx; `catatan_audit` untuk tindakan Admin; pemantauan ketersediaan eksternal gratis (mis. UptimeRobot) memeriksa `/masuk` setiap 5 menit; pemeriksaan berkala ukuran basis data, waktu respons, dan keberhasilan pencadangan oleh pemelihara; tidak ada APM berbayar.
- **Peluncuran:** terapkan kode → migrasi → seed katalog → buat akun Admin `admin` → uji asap → buka pendaftaran Kader. Penanda fitur tidak diperlukan; P1 ekspor diaktifkan setelah rilis.
- **Rollback:** bila rilis bermasalah, aktifkan pemeliharaan, kembalikan rilis sebelumnya, pulihkan backup DB bila migrasi mengubah data/skema, lalu uji asap. Karena tidak ada penghapusan data otomatis, data historis tetap aman.
- **Rencana kapasitas:** pantau ukuran DB, jumlah sesi aktif, dan waktu respons dasbor; naikkan VPS atau tambahkan cache/antrean sesuai kebutuhan.

---

## 10. Strategi Pengujian

| Tingkat | Cakupan | Alat |
|---------|---------|------|
| Unit | Aturan domain: kelayakan Fasilitator, kapasitas, batas 2 minat, transisi status, kelayakan katalog, validasi asesmen, rumus indikator & ambang waktu | Pest/PHPUnit |
| Fitur/Integrasi | Rute & komponen Livewire, Policy/RBAC, transaksi konkurensi (dua proses), indeks unik, notifikasi & deduplikasi, perintah harian, ekspor CSV | Pest + Livewire test + MySQL test |
| End-to-End | Alur utama 4 peran di peramban: daftar → pilih minat → terima Fasilitator → rencana → sesi → rujukan Mentor → asesmen → tutup siklus → dasbor → ekspor; viewport 390×844 dan 1366×768 | Playwright (Chromium) |
| Keamanan/Akses | IDOR lintas peran, akses data Mentor/Fasilitator lama setelah pengalihan, kontak Mentor tidak pernah sampai ke Kader, pembatasan laju, CSRF, XSS, validasi server | Pest + daftar periksa OWASP manual |
| Beban/Kinerja | 500 akun, 150 kader, 50 Fasilitator, 40 Mentor, 10.000 sesi; ukur halaman kunci, aksi terima/tolak, dasbor, ekspor | k6 / seed data + log waktu kueri |
| UAT | Skenario TC FSD dengan data percontohan; verifikasi oleh Admin/Bidang Perkaderan | Checklist UAT + data uji |

- **Data uji:** factory Laravel untuk semua model; seeder khusus pengujian; tidak pernah memakai data pribadi produksi di lingkungan pengujian; katalog uji memakai 20 minat PRD Lampiran A.
- **Gerbang mutu CI:** semua uji lulus; Larastan level 6 tanpa galat; Pint bersih; build aset berhasil. Target cakupan baris domain ≥ 70% (laporan, bukan penghambat tunggal); seluruh TC FSD kritis (TC-001 s.d. TC-010) harus tercakup otomatis atau checklist UAT.
- **Uji konkurensi wajib:** dua permintaan menerima permintaan yang sama; dua penerimaan pada slot kapasitas terakhir; pengalihan bersamaan dengan penutupan tinjauan; pembuatan rujukan ganda ke Mentor yang sama; penandaan notifikasi dibaca ganda.
- **Uji rumus dasbor:** fixture dengan angka yang dihitung manual (termasuk penyebut 0 → tampil "—") untuk memastikan FS008-R3–R7 sesuai.

---

## 11. Risiko Teknis & Pertanyaan Terbuka

### Risiko Teknis

| Risiko | Kemungkinan | Dampak | Mitigasi |
|--------|-------------|--------|----------|
| Satu VPS menjadi titik kegagalan tunggal | Sedang | Tinggi | Pencadangan harian terenkripsi + salinan terpisah, uji pemulihan, pemantau ketersediaan, prosedur pemulihan; siapkan opsi peningkatan paket |
| Layanan hosting bersama tidak mendukung kebutuhan (Argon2id, cron, PHP 8.3, MySQL 8, kolom generated) | Sedang | Sedang | Gunakan VPS; verifikasi daftar periksa hosting sebelum pembelian; bcrypt sebagai cadangan hanya bila Argon2id tidak tersedia |
| Cron tidak berjalan sehingga notifikasi ambang/dorman tidak terbentuk | Sedang | Sedang | Pemeriksaan ambang juga dipicu saat Admin membuka dasbor; pantau denyut cron; dokumentasi cron di panduan operasional |
| Balapan kapasitas/batas 2 minat saat aksi bersamaan | Rendah | Tinggi | Transaksi + `SELECT … FOR UPDATE` + indeks unik aktif + uji konkurensi khusus |
| Kontak Mentor bocor lewat log, ekspor, atau akses salah peran | Rendah | Tinggi | Kolom terenkripsi, Policy ketat, tanpa kontak di dasbor/notifikasi Kader, uji IDOR, audit ekspor, larangan log PII |
| Kinerja dasbor menurun saat data bertambah | Sedang | Sedang | Indeks komposit, batasi rentang periode, pengukuran kueri dengan 10.000 sesi; siapkan cache/penambahan VPS |
| Ketergantungan pada satu pemelihara | Sedang | Sedang | Dokumentasi TSD/panduan operasional, skrip penerapan & pencadangan, akses Cloudflare/VPS di pengelola sandi, tunjuk Admin cadangan |
| Cloudflare/proxy bermasalah | Rendah | Sedang | Prosedur DNS langsung ke origin sementara; origin tetap HTTPS; cache hanya aset statis |
| Perubahan daftar kompetensi merusak asesmen berjalan | Rendah | Sedang | Daftar kompetensi dibekukan setelah minat punya pendampingan; validasi transaksi jumlah skor = jumlah kompetensi |
| Tidak ada surel/WhatsApp membuat pengguna melewatkan notifikasi | Sedang | Sedang | Pusat notifikasi + pemeriksaan berkala 60 detik di bilah atas, langkah berikutnya di dasbor, peringatan Admin; WhatsApp masuk P2 |

### Keputusan yang Perlu Dikonfirmasi Sebelum Implementasi
- [x] Tumpukan **PHP/Laravel + Livewire + MySQL 8** telah dikonfirmasi oleh pemelihara; arsitektur dan model data pada TSD ini menjadi acuan implementasi.
- [ ] Konfirmasi penyedia VPS dan batas anggaran (spesifikasi minimum 2 vCPU / 2–4 GB RAM / 40 GB SSD; pencadangan terpisah) setelah proposal disetujui. — Penanggung jawab: Pemohon/Pengurus, sebelum penyiapan server

---

## 12. Ketertelusuran

| Kebutuhan PRD | Komponen / Keputusan Teknis | Referensi FSD |
|---------------|-----------------------------|---------------|
| PR-001 | Rute pendaftaran & onboarding; `users`, `kader_profiles`, `pendampingan`; TR-004 | FS-001 |
| PR-002 | Layanan Pencocokan (transaksi, row lock, indeks unik `open_key`); rute terima/tolak/tugaskan/alihkan/batalkan; TR-004 | FS-002 |
| PR-003 | Modul Rencana; `rencana_pengembangan`, `tujuan_pengembangan`, `tujuan_riwayat`; rute rencana | FS-003 |
| PR-004 | Modul Sesi; `catatan_sesi`, `refleksi_sesi`; rute sesi/refleksi | FS-004 |
| PR-005 | Modul Rujukan; `rujukan_mentor`, `rujukan_riwayat`, `refleksi_rujukan`; enkripsi kontak & Policy; TR-003 | FS-005 |
| PR-006 | Layanan Siklus & Asesmen; kolom tinjauan pada `pendampingan`; `asesmen`, `asesmen_skor`; transaksi penutupan | FS-006 |
| PR-007 | Modul Admin/Katalog; `minat`, `kompetensi`, profil Fasilitator/Mentor, `semester`, `catatan_audit`; TR-002, TR-003 | FS-007 |
| PR-008 | Modul Dasbor; kueri agregat dari tabel operasional + `peristiwa_analitik`; TR-007 | FS-008 |
| PR-009 | Layanan Notifikasi; `notifikasi`; listener peristiwa; perintah `pemeliharaan:harian`; TR-005 | FS-009 |
| PR-010 | Ekspor CSV streaming; `GET /admin/ekspor/{dataset}`; audit ekspor; TR-008 | FS-010 |
| PR-011 | Belum dirancang pada MVP; batas integrasi disiapkan di Bagian 8 | FS-011 |

---

## Lampiran

### Referensi
- [Dokumen Kebutuhan Produk (PRD)](./PRD.md) v0.5
- [Dokumen Kebutuhan Bisnis (BRD)](./BRD.md) v0.4
- [Dokumen Spesifikasi Fungsional (FSD)](./FSD.md) v0.1
- [Dokumen Desain (DESIGN)](./DESIGN.md)

### Glosarium
- **Monolit modular:** satu aplikasi Laravel dengan modul domain terpisah; bukan layanan mikro.
- **Indeks unik aktif:** kolom generated yang bernilai unik hanya untuk status aktif/terbuka, untuk mencegah duplikasi tanpa mengganggu riwayat.
- **Penguncian baris (row lock):** penguncian baris basis data (`SELECT … FOR UPDATE`) selama transaksi untuk mencegah balapan.
- **Streaming CSV:** pengiriman baris CSV langsung ke respons tanpa menyimpan berkas di server.
- **Hashing Argon2id:** fungsi pencacahan kata sandi yang kuat dan tahan serangan GPU.
- **RPO / RTO:** titik pemulihan maksimum (data yang boleh hilang) / waktu pemulihan maksimum.

### Riwayat Perubahan
| Tanggal | Versi | Perubahan | Penulis |
|---------|-------|-----------|---------|
| 18 Des 2026 | 0.1 | Draf awal TSD: arsitektur monolit Laravel + Livewire + MySQL, model data, kontrak rute web, keamanan, kinerja, penerapan, pengujian, risiko, ketertelusuran | Pemilik Produk |
| 18 Des 2026 | 0.2 | Tumpukan PHP/Laravel + Livewire + MySQL 8 dikonfirmasi pemelihara; pertanyaan terbuka tentang tumpukan ditutup; tersisa konfirmasi penyedia VPS dan anggaran | Pemilik Produk |
