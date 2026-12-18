# Dokumen Spesifikasi Teknis (TSD)

> **Proyek:** Platform Digital Perkaderan IMM Uinsa Surabaya  
> **Dokumen:** Dokumen Spesifikasi Teknis (TSD)  
> **Versi:** 0.5 (Draf)  
> **Status:** Draf  
> **Pemilik:** Bidang Perkaderan, IMM Uinsa Surabaya (Pemilik Produk)  
> **Terakhir Diperbarui:** 18 Desember 2026  
> **Terkait:** [PRD](./PRD.md) v0.7, [BRD](./BRD.md) v0.6, [FSD](./FSD.md) v0.11, [DESIGN](./DESIGN.md) v0.23

---

## 1. Ringkasan & Tujuan Teknis

**Gambaran:**  
Aplikasi web dipecah menjadi dua aplikasi dalam satu repositori: **frontend SPA React + Vite + TypeScript** di folder `frontend/` dan **backend REST API Laravel + MySQL 8** di folder `backend/`. Autentikasi memakai **cookie sesi Laravel Sanctum (mode SPA) + CSRF**. Pada produksi, keduanya dilayani dari **satu origin** melalui Nginx: `/` menyajikan berkas statis frontend, sedangkan `/api` dan `/sanctum` diteruskan ke Laravel. Tidak ada Redis, antrean eksternal, surel, atau WhatsApp pada MVP.

> **Catatan implementasi:** arsitektur pada dokumen ini sudah diimplementasikan di repositori: backend REST API Laravel + Sanctum di `backend/` dan frontend React + Vite + TypeScript di `frontend/`.

**Kebutuhan yang Dicakup:** PR-001 sampai PR-012 (P0 dan P1); PR-011 (P2) hanya batas integrasi. Perilaku fitur mengikuti [FSD](./FSD.md).

**Tujuan Teknis**
- Frontend dan backend dapat dikembangkan, diuji, dan diterapkan secara terpisah dalam satu repositori.
- Kontrak API JSON yang eksplisit, konsisten, dan cukup untuk seluruh fitur FSD, dengan cookie sesi HttpOnly dan perlindungan CSRF.
- Waktu muat halaman < 2 detik pada 4G; aksi API umum p95 < 500 ms; kueri dasbor/daftar < 1 detik untuk 500 akun, 150 kader aktif, 50 Fasilitator, 40 Mentor, 20 minat, dan 10.000 catatan sesi.
- Integritas aturan kapasitas/cakupan/batas 2 minat/status dijaga di backend melalui transaksi, penguncian baris, dan indeks unik.
- Kontak Mentor dan data pribadi tidak pernah dikirim API kepada Kader; otorisasi ditegakkan di server.
- Sederhana untuk satu pemelihara: satu repositori, dua aplikasi, satu basis data, penerapan lewat skrip/CI, tanpa layanan berbayar tambahan selain VPS/domain melalui Cloudflare.
- Pencadangan harian dan prosedur pemulihan dengan RPO/RTO ≤ 24 jam.

**Batasan & Non-Tujuan**
- Tidak ada aplikasi seluler khusus, PWA luring, chat internal, panggilan video, berbagi berkas, atau pembayaran.
- Tidak ada pengiriman surel/WhatsApp; tidak ada SSO kampus/SIAKAD; tidak ada rekomendasi AI.
- Tidak ada API publik untuk pihak ketiga; `/api` hanya dikonsumsi frontend sendiri.
- Anggaran masih melalui proposal; VPS dipilih sesuai skala sekitar 150 kader dan dapat ditingkatkan. Domain melalui Cloudflare (CF); pemeliharaan oleh pemohon.
- Tidak memakai Next.js/SSR, Redux, atau Bearer token di MVP.

---

## 2. Gambaran Arsitektur

```
┌───────────────────────────────┐
│ Peramban — Frontend SPA       │
│ React + TypeScript + Vite     │
│ React Router + TanStack Query │
│ React Hook Form + Zod + Axios │
│ Tailwind CSS + Lucide         │
└───────────────┬───────────────┘
                │ HTTPS (same-origin; cookie sesi + CSRF)
┌───────────────▼───────────────┐
│ Cloudflare (DNS, proxy, TLS)  │
└───────────────┬───────────────┘
                │ HTTPS ke origin
┌───────────────▼──────────────────────────────────────┐
│ VPS Ubuntu LTS — Nginx + PHP-FPM                     │
│  /                   → frontend/dist (statis)        │
│  /api/*              → backend/public/index.php (API)│
│  /sanctum/csrf-cookie→ backend (Sanctum/CSRF)        │
│  /up                 → health check Laravel          │
│  Scheduler cron      → backend: pemeliharaan:harian  │
└───────────────┬──────────────────────────────────────┘
                │
┌───────────────▼──────────────┐   ┌───────────────────┐
│ MySQL 8 (InnoDB)             │   │ Cadangan harian   │
│ data, sessions, notifikasi,  │   │ terenkripsi,      │
│ audit, analitik              │   │ penyimpanan pisah │
└──────────────────────────────┘   └───────────────────┘
```

### Komponen

| Komponen | Tanggung Jawab | Teknologi | Lokasi / Pemilik |
|----------|----------------|-----------|------------------|
| Frontend SPA | Antarmuka 20 layar per peran, routing, formulir, cache data server, polling notifikasi, unduhan ekspor | React, TypeScript, Vite, React Router, TanStack Query, React Hook Form, Zod, Axios, Tailwind CSS, Lucide | `frontend/` — Pemelihara |
| Backend API | Autentikasi sesi/CSRF, validasi, otorisasi Policy, aturan bisnis, transaksi, API Resource JSON, notifikasi, ekspor CSV, audit, analitik | PHP 8.3+, Laravel, Laravel Sanctum | `backend/` — Pemelihara |
| Pemeriksa harian | Ambang Admin, penandaan akun dorman, notifikasi berkala | Laravel Console Command + Scheduler | `backend/` — Pemelihara |
| Basis data | Data operasional, sesi login, notifikasi, audit, analitik | MySQL 8 (InnoDB, `utf8mb4`) | VPS / penyedia — Pemelihara |
| Web server | Menyajikan SPA statis, meneruskan `/api` dan `/sanctum` ke Laravel | Nginx + PHP-FPM | VPS — Pemelihara |
| Cloudflare | DNS, proxy, TLS, WAF dasar, cache aset statis | Cloudflare | Pemohon |
| Pencadangan | Dump basis data harian, enkripsi, salinan terpisah | Skrip + cron | Pemelihara |
| CI & pengujian | Lint, tipe, analisis statis, uji FE/BE, build, E2E | Git, GitHub Actions (atau setara), Vitest, Playwright, Pest | Pemelihara |

### Aliran Data
1. Peramban memuat SPA statis dari `/` (melalui Cloudflare → Nginx). SPA memanggil `GET /api/me` untuk memeriksa sesi; bila belum masuk, tampilkan halaman Masuk.
2. Sebelum permintaan tulis pertama (termasuk login), frontend memanggil `GET /sanctum/csrf-cookie`; Axios membaca cookie `XSRF-TOKEN` dan mengirim `X-XSRF-TOKEN` pada permintaan berikutnya. Login `POST /api/login` membuat sesi server (HttpOnly cookie).
3. Setelah masuk, frontend memuat data melalui `/api/*` dengan cookie sesi; backend memeriksa Policy, mengembalikan JSON (nama field `snake_case`), dan frontend menyimpannya di cache TanStack Query.
4. Aksi yang mengubah status dijalankan backend dalam transaksi basis data (dengan penguncian baris dan indeks unik bila relevan). Setelah commit, layanan notifikasi menulis baris `notifikasi`; frontend membatalkan cache terkait (invalidate) dan memuat data terbaru. Konflik status dikembalikan sebagai HTTP 409.
5. Frontend memeriksa `GET /api/notifikasi/ringkasan` setiap 60 detik untuk jumlah belum dibaca; daftar notifikasi diambil saat pusat notifikasi dibuka.
6. Perintah terjadwal backend `pemeliharaan:harian` berjalan 00:15 WIB untuk ambang Admin dan akun dorman. Pemeriksaan ambang yang sama juga dipicu saat Admin memuat `/api/admin/dasbor`; deduplikasi mencegah notifikasi ganda.
7. Ekspor Admin: frontend memanggil `GET /api/admin/ekspor/{dataset}` dengan `responseType: blob`; backend mengalirkan CSV; browser mengunduh berkas. Aksi Admin dan ekspor ditulis ke `catatan_audit`.

### Keputusan Teknis & Trade-off

| ID | Keputusan | Alternatif yang Dipertimbangkan | Alasan |
|----|-----------|----------------------------------|--------|
| TR-001 | Pisahkan frontend React SPA dan backend Laravel API dalam satu repo (`frontend/`, `backend/`) | Monolit Laravel + Livewire (implementasi awal saat ini); Laravel + Inertia | Sesuai arahan Pemilik Produk agar frontend dan backend berdiri sendiri; kontrak API jelas; dapat dikembangkan/diterapkan terpisah |
| TR-002 | Backend API-only Laravel + Sanctum mode cookie SPA; tanpa Blade UI/Livewire | Bearer token Sanctum; JWT; Livewire | Sesi HttpOnly lebih aman dari penyimpanan token di JavaScript; Sanctum mendukung SPA same-origin tanpa paket tambahan |
| TR-003 | Produksi **satu origin** lewat Nginx (`/` statis, `/api` & `/sanctum` ke Laravel) | Subdomain `app` + `api` dengan CORS; dua VPS | Cookie sesi/CSRF first-party, tanpa CORS dan tanpa pengaturan domain cookie; biaya tetap satu VPS |
| TR-004 | Model data MySQL dan aturan integritas dipertahankan dari rancangan sebelumnya | Skema baru | Memudahkan migrasi data dari implementasi awal; aturan bisnis tidak berubah |
| TR-005 | Aturan kapasitas/batas 2 minat/status dikunci dengan transaksi + `SELECT … FOR UPDATE` + indeks unik kolom generated | Pemeriksaan aplikasi saja | Mencegah balapan penerimaan/penugasan dan data ganda |
| TR-006 | Sesi dan cache backend di basis data; scheduler cron; tanpa Redis/antrean; frontend memakai TanStack Query (cache di memori) | Redis + Horizon; worker antrean | Skala kecil tidak membutuhkan layanan tambahan; lebih murah dan sederhana |
| TR-007 | Tumpukan frontend: React + Vite + TS + React Router + TanStack Query + React Hook Form + Zod + Axios + Tailwind | Next.js; Redux; SWR | SPA ringan tanpa runtime Node di produksi; pembagian state server/jawaban formulir jelas; sesuai pilihan Pemilik Produk |
| TR-008 | Semua metrik dan peristiwa analitik dihitung/dicatat di backend; JSON memakai `snake_case`; tanggal ISO 8601 UTC | Penghitungan di frontend; API camelCase | Angka dasbor konsisten dengan sumber; TypeScript mengikuti kontrak yang sama; mengurangi logika duplikat |
| TR-009 | Kontak Mentor dienkripsi di backend dan tidak pernah disertakan pada Resource JSON untuk Kader | Menyembunyikan di UI | Frontend terpisah tidak dapat dipercaya untuk privasi; data sensitif tidak boleh meninggalkan server ke peran yang salah |
| TR-010 | Ekspor CSV streaming dari backend; frontend mengunduh sebagai blob | Membuat CSV di frontend | Menjaga otorisasi, volume data, dan audit di server |

---

## 3. Tumpukan Teknologi

| Lapisan | Pilihan | Versi | Alasan |
|---------|---------|-------|--------|
| Bahasa frontend | TypeScript (strict) + JavaScript | Versi stabil terbaru | Tipe kontrak API dan komponen; mengurangi kesalahan saat integrasi |
| Framework UI | React + Vite | Versi stabil terbaru | SPA ringan; build cepat; tidak butuh runtime server Node di produksi |
| Routing FE | React Router | Versi stabil terbaru | Rute per peran, lazy loading halaman |
| State server FE | TanStack Query | Versi stabil terbaru | Cache, refetch, invalidasi setelah mutasi, polling notifikasi |
| Formulir FE | React Hook Form + Zod | Versi stabil terbaru | Validasi klien selaras aturan server; form ringan |
| HTTP klien FE | Axios | Versi stabil terbaru | Instance tunggal withCredentials, header CSRF, intersep 419/401 |
| Gaya & ikon FE | Tailwind CSS + Lucide React | Versi stabil terbaru | Token desain marun–putih; ikon SVG konsisten |
| Pengujian FE | Vitest, React Testing Library, MSW, Playwright | Versi stabil terbaru | Unit/komponen, mock kontrak API, E2E |
| Kualitas FE | ESLint, Prettier, `tsc --noEmit` | Versi stabil terbaru | Standar kode dan pemeriksaan tipe |
| Bahasa & framework BE | PHP 8.3+, Laravel | Versi stabil terbaru yang didukung (minimal 11) | REST API, validasi, Policy, Resource, scheduler |
| Autentikasi BE | Laravel Sanctum (cookie SPA) | Mengikuti Laravel | Sesi cookie HttpOnly + CSRF tanpa token di frontend |
| Basis data | MySQL (InnoDB) | 8.0+ | Transaksi, CHECK constraint, kolom generated, indeks unik |
| Web server | Nginx + PHP-FPM | Stabil terkini | Satu origin: statis + reverse/FastCGI ke Laravel |
| Pengujian BE | Pest (di atas PHPUnit), Larastan, Pint | Versi stabil terbaru | Uji fitur API, analisis statis, format |
| Infrastruktur | VPS Ubuntu LTS (2 vCPU / 2–4 GB RAM / 40 GB SSD), Cloudflare | — | Skala 150 kader; dapat ditingkatkan sesuai proposal |
| Node.js | LTS | Hanya build/uji frontend | Tidak berjalan di produksi |

**Dependensi frontend (`frontend/package.json`):** `react`, `react-dom`, `react-router-dom`, `@tanstack/react-query`, `react-hook-form`, `zod`, `@hookform/resolvers`, `axios`, `lucide-react`, `tailwindcss`, `vite`, `typescript`; dev: `vitest`, `@testing-library/react`, `@testing-library/jest-dom`, `msw`, `@playwright/test`, `eslint`, `prettier`. Tidak memakai Redux, Next.js, atau pustaka komponen berat.

**Dependensi backend (`backend/composer.json`):** `laravel/framework`, `laravel/sanctum`; dev: `pestphp/pest`, `larastan/larastan`, `laravel/pint`. Tidak memakai Livewire, Breeze/Jetstream, atau paket antrean tambahan.

**Ekstensi PHP wajib:** `pdo_mysql`, `mbstring`, `openssl` (Argon2id), `intl`, `sodium`, `fileinfo`, `xml`, `zip`, `curl`, `opcache`.

---

## 4. Model Data

### Entitas

- **Pengguna & profil peran:** `users` menyimpan identitas masuk; `kader_profiles`, `facilitator_profiles`, `mentor_profiles` menyimpan data khusus peran. Admin tidak memiliki profil tambahan.
- **Katalog:** `minat` (20 minat, 4 rumpun) dan `kompetensi` (3–5 per minat). Empat rumpun disimpan sebagai nilai tetap, bukan tabel terpisah.
- **Relasi keahlian:** `facilitator_minat` (cakupan 1–2 minat) dan `mentor_minat` (minat keahlian Mentor).
- **Pendampingan:** `pendampingan` adalah rekaman permintaan sekaligus siklus pendampingan; `pendampingan_riwayat` menyimpan perubahan status dan penugasan.
- **Rencana & sesi:** `rencana_pengembangan`, `tujuan_pengembangan`, `tujuan_riwayat`, `catatan_sesi`, `refleksi_sesi`.
- **Rujukan Mentor:** `rujukan_mentor`, `rujukan_riwayat`, `refleksi_rujukan`.
- **Asesmen:** `asesmen` (awal/akhir per pendampingan) dan `asesmen_skor` (skor 1–5 per kompetensi).
- **Operasional:** `notifikasi`, `semester`, `catatan_audit`, `peristiwa_analitik`.
- **Tabel bawaan Laravel:** `sessions` (wajib untuk sesi login cookie Sanctum), `cache_locks` bila cache database memerlukan kunci. Tabel `personal_access_tokens` **tidak dipakai** karena autentikasi memakai cookie sesi, bukan token Bearer. Tabel antrean tidak diperlukan pada MVP.

### Skema & Relasi

Semua ID utama memakai `CHAR(36)` UUID. Semua waktu disimpan UTC (`DATETIME`/`TIMESTAMP`), ditampilkan WIB oleh frontend. Kolom status memakai `VARCHAR(20)` + `CHECK` constraint.

| Tabel | Kolom Kunci | Relasi, Indeks, & Aturan |
|-------|-------------|--------------------------|
| `users` | `id`, `name`, `email` (unik, huruf kecil), `password`, `role` (`kader`/`fasilitator`/`mentor`/`admin`), `status` (`aktif`/`nonaktif`), `must_change_password`, `last_login_at`, `created_at`, `updated_at` | Indeks `(role, status)`, `last_login_at`; `email` unik; tidak ada hapus fisik |
| `kader_profiles` | `user_id` (PK/FK), `nim` (unik), `whatsapp` (terenkripsi), `angkatan` (SMALLINT) | FK `users` ON DELETE RESTRICT; `nim` unik; CHECK angkatan 2000–(tahun+1) |
| `facilitator_profiles` | `user_id` (PK/FK), `kapasitas` (SMALLINT 1–999) | FK `users` RESTRICT; CHECK kapasitas ≥ 1 |
| `mentor_profiles` | `user_id` (PK/FK), `jabatan_organisasi` (NULL), `biografi` (NULL), `contact_email` (TEXT terenkripsi, NULL), `contact_whatsapp` (TEXT terenkripsi, NULL) | FK `users` RESTRICT; CHECK bisnis: sedikitnya satu kontak terisi (validasi aplikasi) |
| `minat` | `id`, `nama` (unik), `deskripsi`, `rumpun` (`entrepreneur`/`politisi`/`akademisi`/`pengabdi_persyarikatan`), `status` (`aktif`/`nonaktif`), `created_at`, `updated_at` | Indeks `(rumpun, status)`; CHECK status; penghapusan hanya jika belum pernah dirujuk (FK RESTRICT) |
| `kompetensi` | `id`, `minat_id` (FK), `nama`, `urutan` (TINYINT), `created_at`, `updated_at` | FK `minat` RESTRICT; unik `(minat_id, nama)`; 3–5 per minat divalidasi aplikasi; daftar dibekukan setelah minat punya rekaman pendampingan |
| `facilitator_minat` | `fasilitator_id` (FK `users`), `minat_id` (FK) | PK gabungan; maks. 2 minat per Fasilitator divalidasi aplikasi dalam transaksi |
| `mentor_minat` | `mentor_id` (FK `users`), `minat_id` (FK) | PK gabungan; sedikitnya 1 minat untuk Mentor aktif (validasi aplikasi) |
| `pendampingan` | `id`, `kader_id`, `fasilitator_id` (NULL saat belum terhubung), `minat_id`, `status`, `motivasi`, `active_at`, `closed_at`, `closed_by`, `review_opened_at`, `review_comment`, `review_closed_at`, `open_key` (generated, unik), `alasan_penolakan`, `alasan_pembatalan`, `alasan_pengakhiran`, `dibatalkan_oleh`, `created_at`, `updated_at` | FK `users`/`minat` RESTRICT; indeks `(kader_id, status)`, `(fasilitator_id, status)`, `(minat_id, status)`, `(status, active_at)`, `(status, review_opened_at)`; `open_key = CONCAT(kader_id,':',minat_id)` bila status ∈ {`menunggu`,`belum_terhubung`,`aktif`} selain itu NULL; CHECK status |
| `pendampingan_riwayat` | `id`, `pendampingan_id`, `jenis` (`status`/`penugasan`), `status_asal`, `status_tujuan`, `fasilitator_asal`, `fasilitator_tujuan`, `aktor_id`, `alasan`, `created_at` | FK RESTRICT; indeks `(pendampingan_id, created_at)`; hanya-tambah |
| `rencana_pengembangan` | `id`, `pendampingan_id` (unik), `status` (`draf`/`aktif`/`selesai`), `published_at`, `completed_at`, `created_at`, `updated_at` | FK `pendampingan` RESTRICT; satu rencana per pendampingan |
| `tujuan_pengembangan` | `id`, `rencana_id`, `judul`, `indikator_keberhasilan`, `tanggal_target` (DATE), `status` (`terbuka`/`tercapai`/`tidak_tercapai`), `created_at`, `updated_at` | FK `rencana` RESTRICT; CHECK status; 1–3 tujuan per rencana divalidasi aplikasi |
| `tujuan_riwayat` | `id`, `tujuan_id`, `jenis` (`tanggal`/`status`), `nilai_lama`, `nilai_baru`, `alasan`, `aktor_id`, `created_at` | FK RESTRICT; indeks `(tujuan_id, created_at)`; hanya-tambah |
| `catatan_sesi` | `id`, `pendampingan_id`, `fasilitator_id`, `tanggal_sesi` (DATE), `moda` (`luring`/`daring`), `topik`, `catatan_pembahasan`, `tindak_lanjut` (NULL), `tanggal_sesi_berikutnya` (DATE, NULL), `disunting_pada`, `created_at`, `updated_at` | FK RESTRICT; indeks `(pendampingan_id, tanggal_sesi)`, `(fasilitator_id, tanggal_sesi)`; tanpa hapus |
| `refleksi_sesi` | `id`, `catatan_sesi_id` (unik), `kader_id`, `isi`, `created_at`, `updated_at` | FK RESTRICT; satu refleksi per sesi; unik `catatan_sesi_id` |
| `rujukan_mentor` | `id`, `pendampingan_id`, `mentor_id`, `dibuat_oleh`, `tujuan_id` (NULL), `alasan_kebutuhan`, `catatan_untuk_mentor` (NULL), `persetujuan_kader_at`, `status`, `alasan_penolakan`, `catatan_pendampingan` (NULL), `catatan_hasil` (NULL), `alasan_pembatalan`, `responded_at`, `completed_at`, `cancelled_at`, `active_key` (generated, unik), `created_at`, `updated_at` | FK RESTRICT; indeks `(pendampingan_id, status)`, `(mentor_id, status)`, `(status, created_at)`; `active_key = CONCAT(pendampingan_id,':',mentor_id)` untuk `menunggu`/`diterima` selain itu NULL; CHECK status |
| `rujukan_riwayat` | `id`, `rujukan_id`, `status_asal`, `status_tujuan`, `aktor_id` (NULL untuk sistem), `catatan`, `created_at` | FK RESTRICT; hanya-tambah; indeks `(rujukan_id, created_at)` |
| `refleksi_rujukan` | `id`, `rujukan_id` (unik), `kader_id`, `isi`, `created_at`, `updated_at` | FK RESTRICT; satu refleksi per rujukan |
| `asesmen` | `id`, `pendampingan_id`, `jenis` (`awal`/`akhir`), `komentar` (NULL), `submitted_at`, `locked_at`, `created_at`, `updated_at` | FK RESTRICT; unik `(pendampingan_id, jenis)`; CHECK jenis |
| `asesmen_skor` | `asesmen_id`, `kompetensi_id`, `skor` (TINYINT) | PK gabungan `(asesmen_id, kompetensi_id)`; FK RESTRICT; CHECK skor BETWEEN 1 AND 5 |
| `notifikasi` | `id`, `user_id`, `jenis`, `judul`, `pesan`, `entitas_jenis`, `entitas_id`, `kunci_deduplikasi`, `dibaca_pada` (NULL), `created_at` | FK `users` RESTRICT; unik `(user_id, kunci_deduplikasi)`; indeks `(user_id, dibaca_pada, created_at)` |
| `semester` | `id`, `nama` (unik), `tanggal_mulai` (DATE), `tanggal_selesai` (DATE), `aktif` (BOOLEAN), `active_key` (generated, unik), `created_at`, `updated_at` | CHECK `tanggal_mulai <= tanggal_selesai`; `active_key = 1` bila aktif, NULL bila tidak; hanya satu semester aktif |
| `catatan_audit` | `id` (BIGINT auto), `aktor_id` (NULL untuk sistem), `aksi`, `entitas_jenis`, `entitas_id`, `data_sebelum` (JSON, NULL), `data_sesudah` (JSON, NULL), `created_at` | Indeks `(entitas_jenis, entitas_id)`, `(aktor_id, created_at)`; tanpa kata sandi/hash |
| `peristiwa_analitik` | `id` (BIGINT auto), `nama`, `aktor_id` (NULL), `properti` (JSON), `created_at` | Indeks `(nama, created_at)`; hanya ID/agregat; tanpa nama, kontak, atau teks bebas |
| `sessions` | `id`, `user_id` (NULL), `ip_address`, `user_agent`, `payload`, `last_activity` | Tabel bawaan Laravel untuk sesi login cookie Sanctum; indeks `last_activity`; dipakai untuk mencabut sesi saat reset sandi/nonaktif |

**Relasi ringkas:** `users` 1–1 `kader_profiles`/`facilitator_profiles`/`mentor_profiles` sesuai peran; `users` (Kader) 1–N `pendampingan`; `users` (Fasilitator) 1–N `pendampingan`; `minat` 1–N `kompetensi`; `minat` N–M `users` melalui `facilitator_minat` dan `mentor_minat`; `pendampingan` 1–1 `rencana_pengembangan`; `rencana_pengembangan` 1–N `tujuan_pengembangan`; `pendampingan` 1–N `catatan_sesi`; `catatan_sesi` 1–1 `refleksi_sesi`; `pendampingan` 1–N `rujukan_mentor`; `rujukan_mentor` 1–1 `refleksi_rujukan`; `pendampingan` 1–N `asesmen`; `asesmen` 1–N `asesmen_skor`.

### Aturan Data
- **Zona waktu:** semua waktu di basis data UTC; backend memakai `APP_TIMEZONE=UTC`; tampilan, batas hari, dan perhitungan "hari ini"/"hari kerja"/bulan kalender memakai `Asia/Jakarta` melalui helper layanan waktu backend. API mengirim waktu ISO 8601 UTC dan tanggal `YYYY-MM-DD`; frontend memformat ke WIB (`Asia/Jakarta`).
- **Kontrak JSON:** nama field memakai `snake_case` agar sama dengan kolom basis data dan istilah FSD; tipe TypeScript di frontend mencerminkan kontrak ini.
- **UUID & tanpa soft delete:** semua ID utama UUID; `created_at`/`updated_at` di semua tabel transaksi. Tidak ada penghapusan lunak; penonaktifan memakai kolom `status`.
- **Enkripsi aplikasi:** `kader_profiles.whatsapp`, `mentor_profiles.contact_email`, `mentor_profiles.contact_whatsapp` memakai cast terenkripsi Laravel (disimpan sebagai TEXT); tidak diindeks/dicari; hanya didekripsi di backend untuk pengguna berwenang dan tidak pernah dikirim ke peran yang tidak berhak.
- **Indeks unik aktif:** `pendampingan.open_key`, `rujukan_mentor.active_key`, dan `semester.active_key` mencegah duplikasi di tingkat basis data. Aplikasi tetap memeriksa aturan yang sama untuk pesan JSON yang ramah.
- **Aturan kapasitas & batas 2 minat:** dihitung di dalam transaksi dengan mengunci baris Fasilitator (`SELECT ... FOR UPDATE`) sebelum menghitung pendampingan `aktif`/`menunggu`. Dua permintaan bersamaan tidak dapat melampaui kapasitas/batas.
- **Integritas katalog:** daftar `kompetensi` suatu minat tidak dapat ditambah/dihapus setelah minat memiliki rekaman `pendampingan`; nama/urutan masih dapat disunting. Minat yang sudah dirujuk tidak dapat dihapus (FK RESTRICT); hanya `status` yang diubah.
- **Integritas asesmen:** skor hanya untuk kompetensi milik minat pendampingan; jumlah baris `asesmen_skor` harus sama dengan jumlah kompetensi minat saat asesmen dikirim (divalidasi dalam transaksi).
- **Audit & sesi:** tulis `catatan_audit` untuk perubahan Admin (FS007-R7), ekspor, dan keputusan dorman. Saat reset sandi, penonaktifan akun, atau perubahan peran, backend menghapus baris `sessions` milik pengguna agar semua sesi login tercabut. Jangan pernah menulis kata sandi sementara/hash/token ke audit atau log.
- **Retensi:** tidak ada penghapusan otomatis data operasional; akun dorman hanya ditandai lewat notifikasi. Cadangan disimpan 14 hari (harian) + salinan mingguan.
- **Data awal (seeder):** 4 rumpun tetap dan 20 minat + kompetensi dari PRD Lampiran A; akun Admin awal dibuat lewat perintah artisan dengan kata sandi sementara dan `must_change_password=true`. Data demo hanya untuk lokal/pengujian.

### Migrasi
- Semua perubahan skema memakai Laravel Migration di `backend/`; dijalankan di produksi dengan `php artisan migrate --force` setelah pencadangan basis data.
- Migrasi produksi bersifat maju; `down()` hanya untuk pengembangan. Perubahan destruktif wajib didahului cadangan dan rencana pemulihan.
- Seeder idempoten untuk katalog (perbarui-atau-buat berdasarkan nama) dan pembuatan Admin awal; tidak membuat data contoh di produksi.

---

## 5. Kontrak Antarmuka (REST API)

Backend menyediakan REST API JSON di bawah `/api` (internal untuk SPA, bukan API publik pihak ketiga) dan endpoint bawaan Sanctum `GET /sanctum/csrf-cookie`. Semua permintaan dari frontend memakai cookie sesi (`withCredentials: true` pada Axios) dan header `Accept: application/json`.

### Rute Publik Frontend
| Rute | Akses | Fungsi |
|------|-------|--------|
| `/` | Publik | Halaman informasi publik (`frontend/src/pages/LandingPage.tsx`) berisi identitas program, ringkasan, 4 rumpun & 20 minat dari PRD Lampiran A, alur pendampingan, berita terbaru dari situs resmi IMM Uinsa Surabaya, serta tombol "Masuk" dan "Daftar sebagai Kader". Hanya memanggil endpoint publik `GET /api/berita`; tidak memanggil API terproteksi dan tidak memuat data pribadi/kontak Mentor. Pengguna dengan sesi aktif yang membuka `/` diarahkan ke `/dasbor` (atau `/ganti-kata-sandi` bila wajib). |
| `/masuk` | Publik | Halaman masuk (form autentikasi) |
| `/daftar` | Publik | Halaman pendaftaran mandiri Kader |

Konten statis halaman informasi publik berada di frontend; berita terbaru diambil melalui endpoint publik `GET /api/berita` yang membaca feed resmi `https://www.immuinsasby.com/feeds/posts/default?alt=json` di backend dan di-cache 15 menit. Endpoint tersebut hanya membaca sumber tetap, tidak menulis data, dan tidak memerlukan sesi. Nginx `location / { try_files $uri $uri/ /index.html; }` yang sudah ada melayani `/` dan rute SPA lainnya.

### Alur Autentikasi & CSRF
1. Frontend memanggil `GET /sanctum/csrf-cookie` → 204 dan cookie `XSRF-TOKEN` + cookie sesi awal.
2. Pendaftaran mandiri Kader: `POST /api/register` dengan biodata → 201 + sesi login aktif. Masuk: `POST /api/login` dengan `{ "email", "password" }` → 200 `{ "data": { "user": … } }`, regenerasi ID sesi; gagal kredensial → 401 `INVALID_CREDENTIALS`; validasi → 422; terlalu sering → 429.
3. Axios membaca `XSRF-TOKEN` dan mengirim `X-XSRF-TOKEN` pada setiap `POST/PUT/PATCH/DELETE`. Bila menerima 419 (CSRF kedaluwarsa), klien memanggil `/sanctum/csrf-cookie` sekali lalu mengulang permintaan sekali; bila masih gagal, tampilkan pesan muat ulang.
4. Cookie sesi (`sistem_perkaderan_session`) bersifat `HttpOnly`, `Secure` di produksi, `SameSite=Lax`, masa idle 120 menit. Frontend tidak pernah menyimpan token/sesi di `localStorage`.
5. Selama `must_change_password = true`, backend menolak semua rute `/api/*` terautentikasi selain `GET /api/me`, `POST /api/change-password`, dan `POST /api/logout` dengan 403 `PASSWORD_CHANGE_REQUIRED`.
6. `POST /api/logout` → 204, sesi diinvalidasi; frontend mengosongkan cache TanStack Query dan memanggil `/sanctum/csrf-cookie` lagi sebelum login berikutnya.

### Daftar Endpoint

| Area | Metode & Rute | Akses | Fungsi | Permintaan / Respons Kunci |
|------|---------------|-------|--------|----------------------------|
| Berita | `GET /api/berita` | Publik | Berita terbaru dari situs resmi IMM Uinsa Surabaya | Query `limit` (1–6, bawaan 3); 200 `{data:[{judul,tautan,tanggal_publikasi,ringkasan,gambar}],meta:{sumber:"https://www.immuinsasby.com/",tersedia:boolean}}`; 422 limit tidak valid; bila sumber gagal 200 `data:[]`, `meta.tersedia:false`; cache 15 menit |
| Auth | `GET /sanctum/csrf-cookie` | Publik | Menyiapkan cookie CSRF & sesi | 204; cookie `XSRF-TOKEN`, cookie sesi |
| Auth | `POST /api/register` | Publik | Pendaftaran mandiri Kader (biodata) | `name`, `email`, `password`, `password_confirmation`, `nim`, `whatsapp`, `angkatan`; 201 `{data:{user}}` + sesi login aktif; 422 duplikat/validasi; 429 (5/jam per IP) |
| Auth | `POST /api/login` | Publik | Masuk | Body `email`, `password`; 200 `{data:{user}}`; 401 `INVALID_CREDENTIALS`; 429 |
| Auth | `POST /api/logout` | Semua masuk | Keluar | 204; sesi diinvalidasi |
| Auth | `GET /api/me` | Semua masuk | Pengguna sesi saat ini | 200 `{data:{id,name,email,role,status,must_change_password,profil}}`; profil sesuai peran |
| Auth | `POST /api/change-password` | Semua masuk | Ganti kata sandi | `current_password`, `password`, `password_confirmation`; 204; sesi lain dicabut; `must_change_password` menjadi false |
| Katalog | `GET /api/minat` | Semua masuk | Daftar minat aktif + rumpun + kompetensi | 200 daftar tanpa pagination (20 item), urut rumpun lalu nama |
| Kader | `GET /api/kader/fasilitator-tersedia?minat_ids[]=…` | Kader | Fasilitator memenuhi syarat per minat pilihan | 200 `{data:{minat_id:[{id,nama,beban_aktif}]}}` |
| Kader | `POST /api/kader/permintaan-minat` | Kader | Mengajukan 1–3 minat | `minat:[{minat_id, motivasi, tujuan_awal:[…], fasilitator_id?}]`; 201 `{data:[pendampingan]}`; 409 bila permintaan aktif/terbuka untuk minat sama; 422 |
| Pendampingan | `GET /api/pendampingan` | Kader, Fasilitator, Admin (lingkup peran) | Daftar pendampingan | Query `status`, `rumpun`, `minat_id`, `fasilitator_id`, `mentor_id`, `page`, `per_page`; 200 daftar berpaginasi; Kader hanya miliknya, Fasilitator yang ditugaskan, Admin semua |
| Pendampingan | `GET /api/pendampingan/{id}` | Pemilik/lingkup | Detail lengkap (rencana, tujuan, sesi, refleksi, rujukan, asesmen, tinjauan) | 200 `{data:…}`; Resource menyesuaikan peran; Kader tidak menerima kontak Mentor; Mentor hanya detail rujukan lewat `/api/rujukan/{id}` |
| Kader | `POST /api/pendampingan/{id}/batalkan` | Kader pemilik (nonaktif) | Batalkan permintaan nonaktif | 200 `{data:pendampingan}`; 409 bila `aktif`/terminal |
| Kader | `PUT /api/sesi/{id}/refleksi` | Kader pemilik | Tambah/sunting refleksi sesi | `isi` (maks. 500); 200; upsert satu refleksi |
| Kader | `PUT /api/rujukan/{id}/refleksi` | Kader terkait | Tambah/sunting refleksi hasil rujukan | `isi` (maks. 500); 200 |
| Kader | `POST /api/pendampingan/{id}/asesmen/{jenis}` | Kader pemilik | Kirim asesmen `awal`/`akhir` | `skor:[{kompetensi_id,skor}]`, `komentar?`; 201; 409 bila belum tersedia/terkunci |
| Kader | `PATCH /api/asesmen/{id}` | Kader pemilik | Sunting asesmen dalam 7 hari | Body skor/komentar; 200; 409 `ASSESSMENT_LOCKED` bila lewat 7 hari/terkunci |
| Fasilitator | `POST /api/pendampingan/{id}/terima` | Fasilitator dituju | Terima permintaan `menunggu` | 200; 409/422; kapasitas penuh → status `belum_terhubung` lalu 409 `CAPACITY_FULL` atau 200 dengan status baru? **Kontrak:** 200 `{data:pendampingan}` dengan status `belum_terhubung` bila kapasitas penuh saat diproses; konflik lain 409 |
| Fasilitator | `POST /api/pendampingan/{id}/tolak` | Fasilitator dituju | Tolak permintaan | `alasan` (5–500); 200 `{data:pendampingan}` |
| Rencana | `POST /api/pendampingan/{id}/rencana/tujuan` | Kader/Fasilitator saat `draf` | Tambah tujuan | `judul`, `indikator_keberhasilan`, `tanggal_target`; 201 |
| Rencana | `PATCH /api/tujuan/{id}` | Kader/Fasilitator saat `draf`; Fasilitator setelah `aktif` | Sunting tujuan/tanggal/status | `judul?`, `indikator_keberhasilan?`, `tanggal_target?`, `status?`, `alasan?` (wajib untuk ubah tanggal setelah terbit); 200; 409 bila terkunci |
| Rencana | `DELETE /api/tujuan/{id}` | Kader/Fasilitator saat `draf` | Hapus tujuan | 204; 409 bila rencana sudah terbit |
| Rencana | `POST /api/rencana/{id}/terbitkan` | Fasilitator saat ini | Terbitkan rencana | 200; 422 bila bukan 1–3 tujuan valid; 409 bila bukan `draf` |
| Sesi | `POST /api/pendampingan/{id}/sesi` | Fasilitator saat ini | Catat sesi | `tanggal_sesi`, `moda`, `topik`, `catatan_pembahasan`, `tindak_lanjut?`, `tanggal_sesi_berikutnya?`; 201 |
| Sesi | `PATCH /api/sesi/{id}` | Fasilitator saat ini | Sunting catatan sesi | Body sama (parsial); 200; 409 bila pendampingan terkunci |
| Rujukan | `POST /api/pendampingan/{id}/rujukan` | Fasilitator saat ini | Buat rujukan Mentor | `mentor_id`, `alasan_kebutuhan`, `tujuan_id?`, `catatan_untuk_mentor?`, `persetujuan_kader:true`; 201; 409 duplikat aktif; 422 |
| Rujukan | `POST /api/rujukan/{id}/batal` | Fasilitator saat ini | Batalkan rujukan `menunggu`/`diterima` | `alasan` (5–500); 200; 409 bila terminal |
| Rujukan | `POST /api/rujukan/{id}/terima` | Mentor yang dirujuk | Terima rujukan `menunggu` | 200 `{data:rujukan}` (tanpa kontak Kader); 409 bila status berubah |
| Rujukan | `POST /api/rujukan/{id}/tolak` | Mentor yang dirujuk | Tolak rujukan | `alasan` (5–500); 200; 409 |
| Rujukan | `PATCH /api/rujukan/{id}/catatan` | Mentor yang dirujuk | Tulis catatan pendampingan (saat `diterima`) | `catatan_pendampingan` (maks. 1000); 200; 409 |
| Rujukan | `POST /api/rujukan/{id}/selesai` | Mentor yang dirujuk | Selesaikan rujukan | `catatan_hasil` (5–1000); 200; 409 bila belum `diterima` |
| Mentor | `GET /api/rujukan` | Mentor yang dirujuk | Daftar rujukan miliknya | Query `status`, `page`; 200 daftar berpaginasi; konteks kader tanpa NIM/WA/kontak Kader |
| Mentor | `GET /api/rujukan/{id}` | Mentor yang dirujuk | Detail rujukan & konteks kader | 200; hanya konteks yang diizinkan FSD; bukan kontak Kader |
| Tinjauan | `POST /api/pendampingan/{id}/tinjauan/buka` | Fasilitator saat ini | Buka tinjauan akhir siklus | 200; 409 `REVIEW_NOT_READY` bila asesmen awal belum ada/rencana belum `aktif` |
| Tinjauan | `POST /api/pendampingan/{id}/tinjauan/tutup` | Fasilitator saat ini | Tutup tinjauan | `komentar_tinjauan` (5–500), `konfirmasi_tanpa_asesmen_akhir?` (boolean); 200; bila asesmen akhir belum ada dan flag tidak true → 409 `KONFIRMASI_DIPERLUKAN` dengan `meta.alasan = "asesmen_akhir_belum_dikirim"`; frontend menampilkan dialog lalu mengirim ulang dengan flag true |
| Admin | `GET /api/admin/minat`, `POST /api/admin/minat`, `PATCH /api/admin/minat/{id}` | Admin | Lihat/buat/ubah minat & kompetensi | Body minat: `nama`, `deskripsi`, `rumpun`, `status`, `kompetensi:[{nama,urutan}]`; 200/201/422/409; tidak ada endpoint hapus |
| Admin | `GET /api/admin/pengguna` | Admin | Daftar pengguna & filter | Query `role`, `status`, `dorman` (0/1), `q`, `page`; 200 daftar berpaginasi |
| Admin | `POST /api/admin/pengguna` | Admin | Buat akun non-Kader | `name`, `email`, `role` (fasilitator/mentor/admin); 201 `{data:{user, password_sementara}}` (ditampilkan sekali oleh backend, tidak disimpan di log) |
| Admin | `PATCH /api/admin/pengguna/{id}` | Admin | Ubah peran/nama | `name?`, `role?`; 200; 409 bila melanggar kunci (Admin terakhir/data aktif) |
| Admin | `POST /api/admin/pengguna/{id}/reset-sandi` | Admin | Reset kata sandi | 200 `{data:{user, password_sementara}}`; semua sesi pengguna dicabut; `must_change_password=true` |
| Admin | `POST /api/admin/pengguna/{id}/status` | Admin | Nonaktifkan/aktifkan akun | `status` (`aktif`/`nonaktif`); 200; 409 bila ada data penghalang |
| Admin | `GET /api/admin/akun-dorman` | Admin | Daftar akun dorman menunggu keputusan | 200 daftar berpaginasi |
| Admin | `POST /api/admin/akun-dorman/{id}/keputusan` | Admin | Putuskan akun dorman | `keputusan` (`nonaktifkan`/`biarkan`/`aktifkan_kembali`), `catatan?`; 200; 409 bila bukan dorman/status tidak sesuai |
| Admin | `PATCH /api/admin/fasilitator/{id}` | Admin | Atur cakupan minat & kapasitas | `cakupan_minat:[…]` (1–2), `kapasitas` (1–999); 200; 422/409 |
| Admin | `PATCH /api/admin/mentor/{id}` | Admin | Atur profil Mentor | `minat_keahlian:[…]`, `jabatan_organisasi?`, `biografi?`, `contact_email?`, `contact_whatsapp?`; 200; 422/409 |
| Admin | `GET /api/admin/semester`, `POST /api/admin/semester`, `PATCH /api/admin/semester/{id}`, `POST /api/admin/semester/{id}/aktifkan` | Admin | Kelola & aktifkan semester | `nama`, `tanggal_mulai`, `tanggal_selesai`; 200/201; aktivasi menonaktifkan semester aktif sebelumnya |
| Admin | `POST /api/admin/pendampingan/{id}/tugaskan` | Admin | Tugaskan Fasilitator pada permintaan nonaktif | `fasilitator_id`, `catatan_admin?`; 200 status `aktif` atau 409/422 |
| Admin | `POST /api/admin/pendampingan/{id}/alihkan` | Admin | Alihkan pendampingan aktif | `fasilitator_id` (berbeda, memenuhi syarat), `alasan`; 200 |
| Admin | `POST /api/admin/pendampingan/{id}/batalkan` | Admin | Batalkan permintaan nonaktif | `alasan` (5–500); 200 |
| Admin | `POST /api/admin/pendampingan/{id}/akhiri` | Admin | Akhiri pendampingan aktif | `alasan` (5–500); 200; status `diakhiri`, rujukan terbuka dibatalkan |
| Dasbor | `GET /api/dasbor` | Kader/Fasilitator/Mentor | Ringkasan beranda sesuai peran | 200 `{data:…}` berisi langkah berikutnya/tanda prioritas; daftar detail diambil dari resource masing-masing |
| Admin | `GET /api/admin/dasbor` | Admin | Kartu, daftar prioritas, indikator; sekaligus memeriksa ambang | Query `semester_id`, `rumpun`, `minat_id`, `fasilitator_id`, `mentor_id`; 200 `{data:…}`; tanpa semester aktif → 200 dengan `semester_aktif:null` |
| Admin | `GET /api/admin/ringkasan-bulanan` | Admin | Ringkasan hanya-baca BO-001–BO-006 | Query `semester_id`; 200 `{data:{indikator:[…], sumber:[…]}}`; mencatat `dasbor_dibuka` di `peristiwa_analitik` |
| Admin | `GET /api/admin/ekspor/{dataset}` | Admin | Unduh CSV | `dataset` ∈ {`akun`,`pendampingan`,`rencana`,`sesi`,`rujukan`,`asesmen`}; filter sama dasbor; 200 `text/csv` + `Content-Disposition`; 403 non-Admin |
| Notifikasi | `GET /api/notifikasi` | Semua masuk | Daftar notifikasi milik sendiri | Query `page`, `per_page`; 200 daftar berpaginasi, terbaru dulu |
| Notifikasi | `GET /api/notifikasi/ringkasan` | Semua masuk | Jumlah belum dibaca (polling 60 detik) | 200 `{data:{belum_dibaca: n}}` |
| Notifikasi | `POST /api/notifikasi/{id}/baca`, `POST /api/notifikasi/baca-semua` | Semua masuk | Tandai dibaca (idempoten) | 200 `{data:{belum_dibaca: n}}`; 403/404 untuk notifikasi bukan miliknya |
| Kesehatan | `GET /up` | Publik | Health check untuk pemantauan | 200 teks/JSON status aplikasi & DB |

> **Catatan kontrak terima permintaan:** Bila Fasilitator menekan Terima tetapi kapasitas penuh saat transaksi berjalan, backend mengubah status menjadi `belum_terhubung` dan mengembalikan 200 dengan Resource pendampingan berstatus `belum_terhubung` (frontend menampilkan pesan bahwa permintaan dialihkan ke Admin). Konflik status lain (mis. sudah ditolak) memakai 409 `STATE_CONFLICT`.

### Kontrak Detail
- **Format respons:** resource tunggal `{ "data": { … } }`; daftar `{ "data": [ … ], "meta": { "current_page": 1, "last_page": 1, "per_page": 20, "total": 0 } }`. Aksi tanpa isi boleh 204.
- **Paginasi & filter:** `page` (bawaan 1), `per_page` (bawaan 20, maks. 100); daftar default terbaru lebih dulu, katalog diurutkan rumpun lalu nama. Filter tidak valid → 422.
- **Format galat:** selalu JSON. Validasi 422: `{ "message": "…", "code": "VALIDATION_FAILED", "errors": { "nama_kolom": ["pesan"] } }`. Galat lain: `{ "message": "…", "code": "KODE", "errors": {}, "meta": { … } }` (meta opsional).
- **Kode galat penting:** `INVALID_CREDENTIALS` (401), `PASSWORD_CHANGE_REQUIRED` (403), `FORBIDDEN` (403), `NOT_FOUND` (404), `STATE_CONFLICT` (409), `KONFIRMASI_DIPERLUKAN` (409), `ASSESSMENT_LOCKED` (409), `REVIEW_NOT_READY` (409), `CSRF_TOKEN_MISMATCH` (419), `VALIDATION_FAILED` (422), `RATE_LIMITED` (429), `SERVER_ERROR` (500), `SERVICE_UNAVAILABLE` (503).
- **Konkurensi:** aksi status mengunci baris dan memeriksa ulang status; bila sudah berubah → 409 `STATE_CONFLICT` dengan pesan "Data sudah berubah. Muat ulang halaman lalu coba lagi."
- **Privasi Respons:** Resource JSON untuk Kader tidak pernah memuat `contact_email`/`contact_whatsapp` Mentor, catatan internal Mentor, atau field sensitif lain. Resource rujukan untuk Fasilitator/Admin memuat kontak Mentor; untuk Mentor memuat konteks kader tanpa NIM/WA Kader.
- **Idempotensi:** tandai notifikasi dibaca memakai `UPDATE ... WHERE user_id = ? AND id = ? AND dibaca_pada IS NULL` (idempoten); formulir pengajuan permintaan dilindungi indeks unik `open_key` dan transaksi; `POST /api/pendampingan/{id}/terima` kedua pada status selain `menunggu` → 409.
- **Ekspor:** `GET /api/admin/ekspor/{dataset}` mengembalikan `text/csv; charset=UTF-8` + `Content-Disposition: attachment; filename="ekspor_{dataset}_{YYYYMMDD-HHmm}.csv"`. Frontend memakai Axios `responseType: 'blob'`; nama berkas dibaca dari header (fallback nama bawaan). Bila tidak ada data, backend tetap mengirim CSV berisi baris judul kolom.
- **Kesalahan jaringan FE:** TanStack Query melakukan retry terbatas (1×) untuk GET idempoten; mutasi tidak di-retry otomatis kecuali pengguna mengulang.

### Peristiwa, Pekerjaan Latar, & Integrasi
- **Peristiwa domain backend (sinkron setelah commit):** `PendampinganDiajukan`, `PendampinganDiterima`, `PendampinganDitolak`, `PendampinganDitugaskan`, `PendampinganDialihkan`, `PendampinganDibatalkan`, `PendampinganDiakhiri`, `RencanaDiterbitkan`, `SesiDicatat`, `RujukanDibuat`, `RujukanDiterima`, `RujukanDitolak`, `RujukanDiselesaikan`, `RujukanDibatalkan`, `TinjauanDibuka`, `AsesmenDikirim`. Listener menulis `notifikasi` dan riwayat/audit terkait.
- **Tugas terjadwal (`pemeliharaan:harian`):** berjalan 00:15 WIB setiap hari (cron `* * * * * php artisan schedule:run` di `backend/`), membuat notifikasi ambang Admin (permintaan `menunggu` >3 hari, `belum_terhubung` >7 hari, rencana `draf` >14 hari, tanpa sesi >30 hari, rujukan `menunggu` >3 hari kerja), menandai akun dorman (6 bulan kalender) beserta notifikasinya. Pemeriksaan ambang yang sama juga dipicu saat Admin memuat `/api/admin/dasbor`; deduplikasi mencegah notifikasi ganda.
- **Polling frontend:** `GET /api/notifikasi/ringkasan` setiap 60 detik saat pengguna masuk; pusat notifikasi memuat daftar saat dibuka. Tidak ada WebSocket/SSE.
- **Tanpa webhook keluar** pada MVP; PR-011 (WhatsApp/kalender) di luar cakupan.

---

## 6. Keamanan & Privasi

- **Autentikasi (cookie Sanctum SPA):** `POST /api/login` memakai surel + kata sandi; hashing Argon2id (bcrypt hanya sebagai cadangan bila ekstensi Argon2id tidak tersedia, diputuskan saat penyiapan server); regenerasi ID sesi saat login. Cookie sesi `HttpOnly`, `Secure` (produksi), `SameSite=Lax`; masa idle 120 menit; tidak ada "ingat saya". Frontend tidak menyimpan token/sesi di `localStorage`/`sessionStorage`.
- **CSRF:** cookie `XSRF-TOKEN` dibaca Axios dan dikirim sebagai `X-XSRF-TOKEN`; backend memakai middleware CSRF Sanctum untuk rute stateful. Frontend memanggil `/sanctum/csrf-cookie` sebelum login dan setelah logout; 419 ditangani dengan menyegarkan cookie dan mengulang sekali. `SANCTUM_STATEFUL_DOMAINS` mencakup domain frontend; pada produksi same-origin nilai ini mencakup host aplikasi.
- **Same-origin & CORS:** default produksi satu origin (Nginx); tidak ada CORS. Bila suatu saat frontend dipindah ke subdomain terpisah, wajib mengatur `config/cors.php` (`supports_credentials=true`, origin eksplisit), domain cookie, dan `SANCTUM_STATEFUL_DOMAINS`; jangan memakai wildcard `*`.
- **Pendaftaran & pembuatan akun:** pendaftaran mandiri Kader (`POST /api/register`) dengan validasi surel/NIM unik dan pembatasan laju per IP; akun non-Kader hanya dibuat Admin dengan kata sandi sementara acak 12 karakter yang dikembalikan sekali dalam respons pembuatan/reset sandi (tidak di log/audit); `must_change_password=true` memaksa ganti sandi sebelum mengakses rute lain. Reset sandi Admin dan penonaktifan akun mencabut semua sesi pengguna dengan menghapus baris `sessions` miliknya.
- **Otorisasi:** middleware peran + Laravel Policy per model; query selalu dibatasi pemilik/relasi (Kader → `kader_id = auth()->id()`; Fasilitator → penugasan saat ini; Mentor → `mentor_id = auth()->id()`; Admin → semua). Setiap resource/aksi memeriksa izin di server; frontend hanya menyembunyikan menu/aksi sebagai kenyamanan. Setiap rekaman yang dialihkan dicek kepemilikan `fasilitator_id` saat ini.
- **Data Protection:** HTTPS di Cloudflare (Full Strict) hingga origin; enkripsi kolom kontak Mentor dan nomor WhatsApp Kader dengan cast terenkripsi Laravel (AES-256-CBC, kunci `APP_KEY`); enkripsi disk/volume VPS bila tersedia dari penyedia; cadangan terenkripsi (GPG/age) dan disimpan terpisah; kontak Mentor tidak pernah ada di Resource JSON untuk Kader, dasbor Kader, notifikasi Kader, atau ekspor non-Admin; data yang dibagikan ke Mentor terbatas pada konteks rujukan.
- **Keamanan frontend:** React meng-escape keluaran; larangan `dangerouslySetInnerHTML` untuk data pengguna; CSP melarang skrip inline yang tidak diizinkan (nonce/hash bila perlu), `frame-ancestors 'none'`, `object-src 'none'`; hanya variabel `VITE_*` publik yang boleh masuk build (tanpa rahasia); tidak menyimpan data pribadi di penyimpanan lokal; cache TanStack Query dibersihkan saat logout; dependensi dikunci `package-lock.json` dan diperbarui berkala; source map produksi tidak dipublikasikan.
- **Validasi & OWASP:** validasi server via Form Request; mass assignment dibatasi `$fillable`; SQL injection dicegah Eloquent/binding; rate limit login 5/menit per surel+IP, daftar 5/jam per IP, aksi tulis 60/menit per pengguna, ekspor 10/jam per Admin; header keamanan (`X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options`, CSP); tidak ada unggahan berkas; log tidak memuat kata sandi, token, atau kontak Mentor.
- **Audit:** `catatan_audit` untuk perubahan Admin (peran, status akun, katalog, kompetensi, cakupan, kapasitas, profil Mentor, penugasan, semester, keputusan dorman), reset sandi, dan ekspor; menyimpan aktor, waktu, nilai sebelum/sesudah yang relevan tanpa rahasia.
- **Privasi & UU PDP No. 27/2022:** data disimpan tanpa penghapusan otomatis; akun dorman ditandai dan diberi notifikasi ke Admin untuk diputuskan; pemberitahuan privasi dan mekanisme persetujuan kader tercatat pada data rujukan (`persetujuan_kader_at`); permintaan penghapusan data ditangani manual oleh Admin sesuai kebijakan Pengurus (tidak ada fitur hapus otomatis di MVP).
- **Kontrol penyalahgunaan:** sesi disimpan di basis data; `throttle` per rute; pembatasan percobaan gagal; pencatatan IP/agen pengguna di sesi; `POST /api/logout` menghapus sesi aktif dan meregenerasi token CSRF.

---

## 7. Kinerja, Skalabilitas & Keandalan

| Kebutuhan | Target | Cara Mencapai / Memverifikasi |
|-----------|--------|-------------------------------|
| Muat awal SPA | < 2 detik pada 4G; LCP < 2,5 detik | Vite code splitting per rute/peran (lazy), aset statis terkompresi lewat Cloudflare, font lokal WOFF2 `font-display: swap`, ikon SVG; uji Lighthouse perangkat mobile |
| Ukuran bundel awal | JS awal ≤ 250 KB gzip, CSS ≤ 40 KB gzip | Analisis bundel Vite, impor dinamis halaman Admin; hindari pustaka berat |
| Latensi API | p95 < 500 ms | Indeks, query terarah, API Resource tanpa N+1 (eager loading), cache konfigurasi/rute; ukur log lambat dan uji beban dasar |
| Dasbor | Respons API < 1 detik & render < 1,5 detik | Kueri agregat dengan indeks tanggal/status, batasi rentang periode, hindari N+1; uji dengan 150 kader/10.000 sesi |
| Kapasitas data | 500 akun, 150 kader aktif, 50 Fasilitator, 40 Mentor, 20 minat, 10.000 sesi | Skema terindeks; VPS 2 vCPU/2–4 GB; benchmark k6 API dan seed data |
| Ketersediaan | 99% per semester | VPS dengan Nginx/PHP-FPM/MySQL di bawah pemantauan ketersediaan eksternal (`/up`, `/`); jadwal pemeliharaan di luar jam sibuk |
| Pemulihan | RPO ≤ 24 jam, RTO ≤ 24 jam | Cadangan harian 02:00 WIB + salinan mingguan; uji pemulihan sebelum peluncuran dan berkala |
| Konkurensi | 50 pengguna aktif bersamaan | PHP-FPM worker cukup (mulai 4–6 pekerja), sesi basis data; uji asap dengan k6 |

- **Cache backend:** `config:cache`, `route:cache`, `view:cache` (bila diperlukan); cache daftar minat aktif/kompetensi (diinvalidasi saat Admin mengubah katalog); tidak ada cache respons API terautentikasi.
- **Cache frontend:** TanStack Query menyimpan data di memori dengan `staleTime` pendek (mis. katalog 5 menit; detail 30 detik; notifikasi refetch 60 detik); invalidasi eksplisit setelah mutasi. Tidak memakai localStorage untuk data API. Aset statis ber-hash di-cache Cloudflare jangka panjang; `index.html` tidak di-cache lama (harus revalidasi) agar rilis baru langsung terpakai.
- **Mode kegagalan:** API/basis data mati → frontend menampilkan pesan galat + tombol coba lagi (tidak menampilkan data lama sebagai baru); cron gagal → notifikasi ambang tetap diperiksa saat Admin memuat `/api/admin/dasbor` (cadangan); notifikasi gagal ditulis → aksi utama tetap berhasil dan kegagalan dicatat di log; Cloudflare gangguan → DNS dapat diarahkan sementara ke origin (prosedur manual); frontend statis tetap tersaji dari Nginx.
- **Batas MVP:** tanpa Redis/antrean; batas ini cukup untuk skala percontohan. Bila pengguna/trafik meningkat jauh (mis. >1.000 akun aktif atau ekspor/notifikasi berat), tambahkan antrean basis data/Redis dan worker tanpa mengubah kontrak API. Batas aman antrean sinkron saat ini sekitar 500 akun aktif.
- **Pencadangan & pemulihan:** dump harian `mysqldump --single-transaction --routines --triggers` (02:00 WIB), enkripsi, salin ke penyimpanan terpisah; retensi 14 hari + arsip mingguan; prosedur pemulihan terdokumentasi dan diuji sebelum peluncuran; pencadangan tambahan sebelum setiap migrasi/penerapan.

---

## 8. Integrasi & Dependensi

| Integrasi | Tujuan | Autentikasi | Batas Laju | Kegagalan & Cadangan |
|-----------|--------|-------------|------------|----------------------|
| Cloudflare (DNS, proxy, TLS, WAF) | Mengamankan dan mempercepat akses; mengelola domain | Akun Cloudflare pemohon | Kebijakan Cloudflare | DNS dapat diarahkan sementara ke IP VPS bila proxy bermasalah; origin tetap wajib HTTPS |
| VPS/penyedia server | Menjalankan Nginx, PHP-FPM, MySQL, frontend statis, cron | SSH kunci | — | Tidak ada redundansi otomatis; cadangan untuk pemulihan; naikkan paket bila beban naik |
| Laravel Sanctum | Sesi cookie SPA, CSRF, stateful domain | Cookie + middleware Sanctum | Terikat rate limit login | Bila CSRF gagal, klien menyegarkan cookie & mengulang sekali; bila tetap gagal pengguna diminta muat ulang |
| Penyimpanan cadangan terpisah | Menyimpan dump terenkripsi di luar VPS | Kunci akses di pengelola sandi | Kuota penyimpanan | Bila gagal, cadangan lokal tetap ada; pemelihara menindaklanjuti manual |
| WhatsApp Business API (P2, PR-011) | Pengingat WhatsApp | Akan ditentukan | Akan ditentukan | Tidak dipakai di MVP |
| Kalender (P2, PR-011) | Ekspor tanggal sesi | — | — | Tidak dipakai di MVP |
| SSO kampus/SIAKAD | — | — | — | Di luar ruang lingkup; autentikasi lokal |
| Surel transaksional | — | — | — | Tidak dipakai; reset sandi melalui Admin |

**Dependensi lingkungan:** Node.js LTS + npm (hanya build/uji frontend); PHP 8.3+ dengan ekstensi pada Bagian 3; MySQL 8.0+; Nginx; cron; Git; Playwright + Chromium untuk E2E; akses SSH/Cloudflare oleh pemelihara. Tidak ada dependensi wajib berbayar selain VPS/domain; biaya cadangan mengikuti penyedia yang dipilih. Runtime produksi **tidak** membutuhkan Node.js.

---

## 9. Penerapan & Operasional

### Struktur Target Repositori

```
sistem-perkaderan/
├── README.md, BRD.md, PRD.md, FSD.md, TSD.md, DESIGN.md
├── frontend/                    # Aplikasi React + Vite + TypeScript
│   ├── src/
│   │   ├── app/                 # router, provider (QueryClient, auth)
│   │   ├── components/          # komponen UI (tombol, lencana, dialog, tabel)
│   │   ├── features/            # fitur per domain: auth, minat, pendampingan, rujukan, asesmen, admin
│   │   ├── lib/                 # apiClient (Axios), csrf, format tanggal, tipe
│   │   └── pages/               # layar S-000…S-020 (termasuk LandingPage)
│   ├── .env.example             # hanya variabel VITE_* publik
│   └── package.json
└── backend/                     # REST API Laravel
    ├── app/                     # Controllers/Api, Requests, Resources, Policies, Actions, Models, Console
    ├── database/migrations/     # skema MySQL 8 (UUID, generated column unik, CHECK)
    ├── database/seeders/        # KatalogSeeder (20 minat) & DatabaseSeeder (demo lokal)
    ├── routes/api.php           # rute /api
    ├── routes/console.php       # jadwal pemeliharaan:harian 00:15 WIB
    ├── tests/Feature/           # uji API (auth, RBAC, transaksi, notifikasi, ekspor)
    ├── .env.example
    └── composer.json
```

> Struktur di atas sudah diterapkan di repositori ini.

### Lingkungan
- **Local:** backend `cd backend && php artisan serve --port=8000`; frontend `cd frontend && npm run dev` (Vite, port 5173) dengan proxy `/api`, `/sanctum`, dan `/up` ke `http://localhost:8000`; MySQL lokal. Frontend memakai base URL relatif `/api`; tidak perlu CORS karena proxy same-origin.
- **Pengujian (CI):** job frontend dan backend terpisah; backend memakai service MySQL 8; frontend memakai Node LTS.
- **Produksi:** VPS Ubuntu LTS dengan Nginx + PHP-FPM + MySQL; `frontend/dist` disajikan Nginx; `/api`, `/sanctum`, `/up` diteruskan ke `backend/public/index.php`; Cloudflare di depan. Tidak ada staging khusus pada MVP; UAT memakai data seed di lokal/lingkungan UAT.

### Konfigurasi Nginx (ringkas, satu origin)
- `root /var/www/sistem-perkaderan/frontend/dist;`
- `location / { try_files $uri $uri/ /index.html; }` untuk fallback routing SPA.
- `location /api { try_files $uri /index.php?$query_string; }` dan setara untuk `/sanctum`, `/up` ke `backend/public/index.php` melalui PHP-FPM (fastcgi). Jangan menyajikan `backend/.env` atau berkas backend lain lewat root Nginx.
- Berkas statis ber-hash (`/assets/*`) dapat di-cache lama; `index.html` memakai `Cache-Control: no-cache` (atau revalidasi) agar rilis baru terbaca.
- Header keamanan dasar di Nginx/Cloudflare; ukuran unggahan tidak relevan (tanpa unggahan).

### CI/CD
- **Frontend:** `cd frontend && npm ci && npm run lint && npm run typecheck && npm run test && npm run build`; artifak `frontend/dist` diterapkan ke direktori rilis statis.
- **Backend:** `cd backend && composer install --no-dev --optimize-autoloader` (uji memakai dev), `composer lint` (Pint), `composer analyse` (Larastan), `php artisan test` (Pest + MySQL); penerapan via SSH setelah CI hijau.
- **Urutan rilis:** backend yang kompatibel mundur dulu → migrasi (setelah backup) → frontend; atau jendela pemeliharaan singkat. Rilis frontend saja cukup mengganti `dist` tanpa memutus sesi backend (cookie same-origin tetap berlaku selama domain sama).

### Langkah Penerapan Produksi
1. Aktifkan mode pemeliharaan singkat (opsional) atau jendela di luar jam sibuk; backup basis data + arsip rilis sebelumnya (backend dan `dist` frontend).
2. Backend: tarik rilis, `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan db:seed --class=KatalogSeeder --force` bila perlu, `php artisan optimize`, restart PHP-FPM.
3. Frontend: salin `frontend/dist` hasil CI ke direktori rilis statis; pastikan `index.html` tidak ter-cache lama; bersihkan cache Cloudflare untuk `index.html` bila perlu.
4. Nonaktifkan mode pemeliharaan; cek kesehatan `/up`, halaman `/`, login Admin, satu aksi API.
- **Konfigurasi backend (`.env`):** `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY`, `APP_TIMEZONE=UTC`, `APP_DISPLAY_TIMEZONE=Asia/Jakarta`, `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`, `SESSION_SECURE_COOKIE=true`, `SESSION_COOKIE=sistem_perkaderan_session`, `SESSION_SAME_SITE=lax`, `SANCTUM_STATEFUL_DOMAINS=<host-aplikasi>`, `CACHE_STORE=database`, `BACKUP_PATH`, `BACKUP_RETENTION_DAYS=14`.
- **Konfigurasi frontend (`.env`):** hanya variabel publik, mis. `VITE_APP_NAME`, `VITE_API_BASE_URL=/api` (default relatif same-origin), `VITE_CSRF_COOKIE_PATH=/sanctum/csrf-cookie`. Tidak ada rahasia di build frontend.
- **Cron:** `* * * * * cd /var/www/sistem-perkaderan/backend && php artisan schedule:run >> /dev/null 2>&1`; jadwal `pemeliharaan:harian` 00:15 WIB; dump harian 02:00 WIB; rotasi log Laravel 14 hari.
- **Pemantauan:** log backend harian + log akses Nginx; `catatan_audit` untuk tindakan Admin; pemantauan ketersediaan eksternal gratis (mis. UptimeRobot) memeriksa `/up` dan `/` setiap 5 menit; pemeriksaan berkala ukuran basis data, waktu respons API, dan keberhasilan pencadangan oleh pemelihara; tidak ada APM berbayar.
- **Rollback:** frontend → kembalikan direktori `dist` sebelumnya; backend → kembalikan rilis sebelumnya dan pulihkan cadangan basis data bila migrasi mengubah skema/data; uji asap setelah rollback. Tidak ada penghapusan data otomatis sehingga data historis tetap aman.
- **Rencana kapasitas:** pantau ukuran basis data, jumlah sesi aktif, waktu respons API, dan ukuran bundel frontend; naikkan VPS atau tambahkan cache/antrean backend sesuai kebutuhan.

---

## 10. Strategi Pengujian

| Tingkat | Cakupan | Alat |
|---------|---------|------|
| Unit frontend | Komponen murni, helper format tanggal/angka, skema Zod, guard peran | Vitest + React Testing Library |
| Integrasi frontend | Halaman dengan MSW: form & galat 422, state loading/kosong/galat, alur CSRF/419, polling notifikasi, unduhan blob | Vitest + RTL + MSW |
| Unit/fitur backend | Aturan domain (kelayakan Fasilitator, kapasitas, batas 2 minat, transisi status, kelayakan katalog, asesmen, rumus indikator, ambang waktu), endpoint API, Policy/RBAC, transaksi konkurensi, notifikasi & deduplikasi, perintah harian, ekspor CSV, proxy feed berita publik & cache | Pest/PHPUnit + MySQL test |
| Kontrak | Bentuk JSON sesuai TSD (`data/meta`, nama field `snake_case`, kode galat), Resource tidak memuat kontak Mentor untuk Kader, tipe TypeScript selaras | Pest feature test + MSW handler/tes tipe |
| End-to-End | Alur utama 4 peran lintas frontend + backend nyata: daftar → pilih minat → terima Fasilitator → rencana → sesi → rujukan Mentor → asesmen → tutup siklus → dasbor Admin → ekspor; viewport 390×844 & 1366×768 | Playwright (Chromium) |
| Keamanan/akses | IDOR lintas peran via API, akses data Fasilitator lama setelah pengalihan, kontak Mentor tidak pernah ada di respons Kader, CSRF tanpa token ditolak 419, rate limit, XSS/CSP, pengecekan OWASP manual | Pest + daftar periksa OWASP |
| Beban/kinerja | 500 akun, 150 kader, 50 Fasilitator, 40 Mentor, 10.000 sesi; endpoint kunci (login, daftar, terima, sesi, dasbor, ekspor); Lighthouse frontend | k6 + seed data + log waktu kueri |

- **Data uji:** factory Laravel untuk backend; MSW handler untuk frontend; seeder khusus pengujian; tidak pernah memakai data pribadi produksi; katalog uji memakai 20 minat PRD Lampiran A. Akun demo lokal tidak boleh dipakai di produksi.
- **Gerbang mutu CI:** frontend lint + typecheck + Vitest + build lulus; backend Pint + Larastan level 6 + Pest lulus; build frontend berhasil; seluruh TC FSD kritis (TC-001–TC-010) tercakup otomatis atau daftar periksa UAT. Target cakupan baris domain ≥ 70%.
- **Uji khusus backend:** dua `POST /api/pendampingan/{id}/terima` bersamaan; dua penerimaan pada slot kapasitas terakhir; pengalihan bersamaan dengan penutupan tinjauan; dua rujukan aktif ke Mentor sama; notifikasi dibaca ganda; tutup tinjauan tanpa asesmen akhir (409 konfirmasi lalu sukses dengan flag); pemetaan feed berita resmi, cache 15 menit, validasi `limit`, dan fallback saat sumber gagal.
- **Uji khusus frontend:** halaman informasi publik `/` tampil tanpa login dengan tombol Masuk/Daftar yang benar, bagian Berita memiliki keadaan memuat/kosong/gagal dengan tautan situs resmi, bagian peran dan FAQ tidak tampil, serta pengalihan pengguna yang sudah masuk; penanganan 401 (redirect masuk), 403 `PASSWORD_CHANGE_REQUIRED` (redirect ganti sandi), 409 (dialog muat ulang), 419 (segarkan CSRF, ulang sekali), 422 (galat per kolom), polling notifikasi, unduhan CSV blob, serta memastikan tidak ada field kontak Mentor pada data Kader.
- **Uji rumus dasbor:** fixture dengan angka yang dihitung manual (termasuk penyebut 0 → tampil "—") untuk memastikan FS008-R3–R7 sesuai.

---

## 11. Risiko Teknis & Pertanyaan Terbuka

### Risiko Teknis

| Risiko | Kemungkinan | Dampak | Mitigasi |
|--------|-------------|--------|----------|
| Ketidaksesuaian kontrak frontend–backend (nama field, status, bentuk galat) | Sedang | Tinggi | Kontrak TSD sebagai acuan; tipe TypeScript `snake_case`; uji kontrak/MSW dan Pest; perubahan kontrak mengubah TSD + kedua sisi sekaligus |
| Salah konfigurasi cookie/CSRF/419 (mis. domain/`SANCTUM_STATEFUL_DOMAINS` salah) | Sedang | Tinggi | Default satu origin; uji login/logout/CSRF di local proxy dan produksi; intersep 419 menyegarkan cookie dan mengulang sekali; checklist rilis |
| Migrasi kode dari implementasi awal Livewire di root ke API + React | Tinggi | Sedang | Kerjakan per modul (auth → katalog → pendampingan → rujukan → dasbor), pertahankan skema data, uji regresi terhadap FSD, hapus rute lama setelah modul React setara |
| Dua artefak rilis tidak sinkron (backend baru, frontend lama) | Sedang | Sedang | Kontrak kompatibel mundur; rilis backend dulu; nomor versi build frontend dicatat di log/health; rollback terpisah |
| XSS membaca cookie `XSRF-TOKEN` (cookie sesi tetap HttpOnly) | Rendah | Sedang | CSP ketat; larangan `dangerouslySetInnerHTML`; escape React; validasi input; dependensi terkunci; tidak menyimpan PII di localStorage |
| CORS/cookie bermasalah bila kelak frontend dipisah ke subdomain | Sedang | Sedang | Dokumentasikan langkah CORS + `SANCTUM_STATEFUL_DOMAINS` + domain cookie; uji sebelum pindah; default tetap same-origin |
| Satu VPS menjadi titik kegagalan tunggal | Sedang | Tinggi | Pencadangan harian terenkripsi + salinan terpisah, uji pemulihan, pemantau ketersediaan, prosedur pemulihan; opsi peningkatan paket |
| Layanan hosting bersama tidak mendukung kebutuhan (PHP 8.3, MySQL 8, kolom generated, cron, Argon2id) | Sedang | Sedang | Gunakan VPS; verifikasi daftar periksa sebelum pembelian; bcrypt sebagai cadangan hanya bila Argon2id tidak tersedia |
| Cron tidak berjalan sehingga notifikasi ambang/dorman tidak terbentuk | Sedang | Sedang | Pemeriksaan ambang juga dipicu saat Admin memuat `/api/admin/dasbor`; pantau denyut cron; dokumentasi cron di panduan operasional |
| Balapan kapasitas/batas 2 minat saat aksi bersamaan | Rendah | Tinggi | Transaksi + `SELECT … FOR UPDATE` + indeks unik aktif + uji konkurensi khusus |
| Kontak Mentor bocor lewat respons API, ekspor, atau log | Rendah | Tinggi | Field terenkripsi, Resource/Policy ketat (tidak pernah dikirim ke Kader), uji kontrak, audit ekspor, larangan log PII |
| Frontend membengkak / pengalaman lambat di 4G | Sedang | Sedang | Code splitting per rute/peran, anggaran bundel, audit Lighthouse, TanStack Query caching, aset statis Cloudflare |
| Ketergantungan pada satu pemelihara | Sedang | Sedang | Dokumentasi TSD/panduan operasional, skrip penerapan & pencadangan, akses Cloudflare/VPS di pengelola sandi, tunjuk Admin cadangan |
| Tidak ada surel/WhatsApp membuat pengguna melewatkan notifikasi | Sedang | Sedang | Pusat notifikasi + polling 60 detik di bilah atas, langkah berikutnya di dasbor, peringatan Admin; WhatsApp masuk P2 |

### Keputusan yang Perlu Dikonfirmasi Sebelum Implementasi
- [x] Pemisahan frontend/backend: **React + Vite + TypeScript** di `frontend/`, **Laravel REST API + MySQL 8** di `backend/`, satu repositori, autentikasi cookie Sanctum + CSRF.
- [ ] Konfirmasi penerapan produksi **satu origin Nginx** (default TSD) atau frontend di subdomain terpisah (memerlukan CORS + pengaturan domain cookie + `SANCTUM_STATEFUL_DOMAINS`). — Penanggung jawab: Pemohon/Pemelihara, sebelum implementasi
- [ ] Konfirmasi penyedia VPS dan batas anggaran (spesifikasi minimum 2 vCPU / 2–4 GB RAM / 40 GB SSD; pencadangan terpisah) setelah proposal disetujui. — Penanggung jawab: Pemohon/Pengurus, sebelum penyiapan server

---

## 12. Ketertelusuran

| Kebutuhan PRD | Komponen / Keputusan Teknis | Referensi FSD |
|---------------|-----------------------------|---------------|
| PR-001 | Frontend: halaman daftar & onboarding (`frontend/src/features/auth`, `minat`); Backend: `AuthController`, `KaderController`, endpoint `/api/kader/*`, tabel `users`, `kader_profiles`, `pendampingan`; TR-001, TR-004, TR-007 | FS-001 |
| PR-002 | Frontend: beranda/antrean Fasilitator, aksi terima/tolak; Backend: layanan Pencocokan (transaksi, row lock, `open_key` unik), endpoint penerimaan/penolakan/penugasan/pengalihan; TR-005 | FS-002 |
| PR-003 | Frontend: komponen Rencana; Backend: endpoint rencana/tujuan, tabel `rencana_pengembangan`, `tujuan_pengembangan`, `tujuan_riwayat` | FS-003 |
| PR-004 | Frontend: linimasa sesi & refleksi; Backend: endpoint sesi, tabel `catatan_sesi`, `refleksi_sesi` | FS-004 |
| PR-005 | Frontend: form/detail rujukan (Kader tanpa kontak Mentor); Backend: endpoint rujukan, tabel `rujukan_mentor`, `rujukan_riwayat`, `refleksi_rujukan`, enkripsi kontak + Resource per peran; TR-009 | FS-005 |
| PR-006 | Frontend: asesmen, tinjauan, perbandingan; Backend: endpoint asesmen/tinjauan, kolom tinjauan pada `pendampingan`, `asesmen`, `asesmen_skor`; TR-005 | FS-006 |
| PR-007 | Frontend: halaman Admin (pengguna, katalog, Fasilitator/Mentor, semester); Backend: endpoint `/api/admin/*`, `minat`, `kompetensi`, profil, `semester`, `catatan_audit`; TR-004, TR-005 | FS-007 |
| PR-008 | Frontend: dasbor per peran (TanStack Query); Backend: endpoint `/api/dasbor`, `/api/admin/dasbor`, `/api/admin/ringkasan-bulanan`, kueri agregat + `peristiwa_analitik`; TR-008 | FS-008 |
| PR-009 | Frontend: lonceng notifikasi & pusat notifikasi (polling 60 detik); Backend: `notifikasi`, listener peristiwa, `pemeliharaan:harian`; TR-006 | FS-009 |
| PR-010 | Frontend: unduhan blob CSV; Backend: `GET /api/admin/ekspor/{dataset}` streaming, audit ekspor; TR-010 | FS-010 |
| PR-011 | Belum dirancang pada MVP; batas integrasi di Bagian 8 | FS-011 |
| PR-012 | Frontend: `LandingPage` publik di `/` dengan bagian berita, tombol Masuk `/masuk` dan Daftar `/daftar`, redirect pengguna masuk; Backend: endpoint publik `GET /api/berita` membaca feed `https://www.immuinsasby.com/`, cache 15 menit, fallback saat gagal | FS-012 |

---

## Lampiran

### Referensi
- [Dokumen Kebutuhan Produk (PRD)](./PRD.md) v0.7
- [Dokumen Kebutuhan Bisnis (BRD)](./BRD.md) v0.6
- [Dokumen Spesifikasi Fungsional (FSD)](./FSD.md) v0.11
- [Dokumen Desain (DESIGN)](./DESIGN.md) v0.23

### Glosarium
- **SPA:** Single Page Application; antarmuka React berjalan di peramban dan berkomunikasi dengan backend lewat API JSON.
- **Vite:** alat build dan server pengembangan frontend React/TypeScript.
- **TanStack Query:** pustaka pengelola state server di frontend (cache, refetch, invalidasi).
- **Cookie Sanctum:** autentikasi sesi Laravel berbasis cookie HttpOnly untuk SPA; bukan Bearer token.
- **CSRF / XSRF-TOKEN:** token anti-pemalsuan permintaan lintas situs; cookie `XSRF-TOKEN` dibaca klien dan dikirim sebagai header `X-XSRF-TOKEN`.
- **Same-origin:** frontend dan API dilayani dari skema, host, dan port yang sama; cookie first-party tanpa CORS.
- **CORS:** aturan berbagi sumber daya lintas origin; tidak dipakai pada penerapan default, hanya bila frontend dipindah ke subdomain.
- **Kontrak API:** kesepakatan metode, rute, bentuk JSON, kode status, dan galat antara backend dan frontend.
- **Indeks unik aktif:** kolom generated yang bernilai unik hanya untuk status aktif/terbuka, mencegah duplikasi tanpa mengganggu riwayat.
- **Penguncian baris (row lock):** penguncian baris basis data (`SELECT … FOR UPDATE`) selama transaksi untuk mencegah balapan.
- **Streaming CSV:** pengiriman baris CSV langsung ke respons backend tanpa menyimpan berkas di server.
- **RPO / RTO:** titik pemulihan maksimum (data yang boleh hilang) / waktu pemulihan maksimum.

### Riwayat Perubahan
| Tanggal | Versi | Perubahan | Penulis |
|---------|-------|-----------|---------|
| 18 Des 2026 | 0.1 | Draf awal TSD: arsitektur monolit Laravel + Livewire + MySQL, model data, kontrak rute web, keamanan, kinerja, penerapan, pengujian, risiko, ketertelusuran | Pemilik Produk |
| 18 Des 2026 | 0.2 | Tumpukan PHP/Laravel + Livewire + MySQL 8 dikonfirmasi pemelihara; pertanyaan terbuka tentang tumpukan ditutup | Pemilik Produk |
| 18 Des 2026 | 0.3 | Arsitektur diubah menjadi frontend React + Vite + TypeScript (`frontend/`) dan backend Laravel REST API + MySQL (`backend/`); cookie Sanctum + CSRF; satu origin Nginx; kontrak API JSON; keamanan, kinerja, penerapan, pengujian, risiko, dan ketertelusuran diperbarui | Pemilik Produk |
| 18 Des 2026 | 0.4 | Menambahkan rute publik frontend `/` (halaman informasi publik statis) dengan tombol Masuk/Daftar, pengalihan pengguna masuk, catatan pengujian, dan ketertelusuran PR-012/FS-012; tidak ada endpoint backend baru | Pemilik Produk |
| 18 Des 2026 | 0.5 | Mengganti bagian peran dan FAQ di halaman informasi publik dengan berita terbaru dari situs resmi IMM Uinsa Surabaya; menambah kontrak `GET /api/berita` publik (feed resmi, cache 15 menit, fallback), memperbarui rute, pengujian, dan ketertelusuran PR-012 | Pemilik Produk |
