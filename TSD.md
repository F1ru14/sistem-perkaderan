# Dokumen Spesifikasi Teknis (TSD)

> **Proyek:** Platform Digital Perkaderan IMM Uinsa Surabaya  
> **Dokumen:** Dokumen Spesifikasi Teknis (TSD)  
> **Versi:** 0.9 (Draf)  
> **Status:** Draf  
> **Pemilik:** Bidang Perkaderan, IMM Uinsa Surabaya (Pemilik Produk)  
> **Terakhir Diperbarui:** 25 Desember 2026  
> **Terkait:** [PRD](./PRD.md) v0.12, [BRD](./BRD.md) v0.10, [FSD](./FSD.md) v0.16, [DESIGN](./DESIGN.md) v0.30

---

## 1. Ringkasan & Tujuan Teknis

**Gambaran:**  
Aplikasi web dipecah menjadi dua aplikasi dalam satu repositori: **frontend SPA React + Vite + TypeScript** di folder `frontend/` dan **backend REST API Laravel + MySQL 8** di folder `backend/`. Autentikasi memakai **cookie sesi Laravel Sanctum (mode SPA) + CSRF**. Pada produksi, keduanya dilayani dari **satu origin** melalui Nginx: `/` menyajikan berkas statis frontend, sedangkan `/api` dan `/sanctum` diteruskan ke Laravel. Tidak ada Redis, antrean eksternal, surel, atau WhatsApp pada MVP.

> **Status implementasi:** arsitektur fisik frontend/backend dan aturan bisnis sampai TSD v0.8 sudah diimplementasikan, termasuk satu Kader satu Fasilitator dengan cakupan rumpun, 3 penugasan, rujukan Mentor per siklus minat, catatan pertemuan berulang, serta pencocokan Mentor per rumpun dengan prioritas minat keahlian persis. Migrasi `2026_12_23_000001_add_rumpun_to_facilitator_profiles` menambahkan `facilitator_profiles.rumpun` (JSON array satu sampai empat rumpun). Aturan baru TSD v0.9 — **Tes Minat wajib dengan bank soal seeder dan rekomendasi 3 minat, serta pemilihan tepat 1 minat per Kader (menggantikan 1–3 minat)** — belum diterapkan di kode; dokumen ini menjadi acuan penyesuaian kode dan migrasi data berikutnya.

**Kebutuhan yang Dicakup:** PR-001 sampai PR-013 (P0 dan P1); PR-011 (P2) hanya batas integrasi. Perilaku fitur mengikuti [FSD](./FSD.md).

**Tujuan Teknis**
- Frontend dan backend dapat dikembangkan, diuji, dan diterapkan secara terpisah dalam satu repositori.
- Kontrak API JSON yang eksplisit, konsisten, dan cukup untuk seluruh fitur FSD, dengan cookie sesi HttpOnly dan perlindungan CSRF.
- Waktu muat halaman < 2 detik pada 4G; aksi API umum p95 < 500 ms; kueri dasbor/daftar < 1 detik untuk 500 akun, 150 Kader aktif, 50 Fasilitator, 40 Mentor, 20 minat, dan 10.000 catatan sesi.
- Integritas aturan **satu Kader satu Fasilitator**, kapasitas per Kader, tepat 1 minat, Tes Minat wajib berbobot di backend, tepat 3 penugasan, `siap_rujukan`, rujukan Mentor per siklus minat, catatan pertemuan berulang, refleksi/rencana aksi, dan penutupan siklus dijaga di backend melalui transaksi, penguncian baris, dan indeks unik.
- Kontak Mentor dan data pribadi tidak pernah dikirim API kepada Kader; seluruh catatan pertemuan Mentor yang relevan justru dapat dibaca Kader. Otorisasi ditegakkan di server.
- Sederhana untuk satu pemelihara: satu repositori, dua aplikasi, satu basis data, penerapan lewat skrip/CI, tanpa layanan berbayar tambahan selain VPS/domain melalui Cloudflare.
- Pencadangan harian dan prosedur pemulihan dengan RPO/RTO ≤ 24 jam.

**Batasan & Non-Tujuan**
- Tidak ada aplikasi seluler khusus, PWA luring, chat internal, panggilan video, berbagi berkas/unggah bukti, atau pembayaran.
- Tidak ada pengiriman email/WhatsApp; tidak ada SSO kampus/SIAKAD; tidak ada rekomendasi berbasis AI (Tes Minat memakai bobot jawaban deterministik).
- Tidak ada antarmuka/endpoint Admin untuk mengelola bank soal Tes Minat pada MVP; bank soal diisi melalui seeder dan pengelolaan Admin direncanakan setelah percontohan.
- Tidak ada API publik untuk pihak ketiga; `/api` hanya dikonsumsi frontend sendiri (kecuali endpoint publik berita).
- Anggaran masih melalui proposal; VPS dipilih sesuai skala sekitar 150 Kader dan dapat ditingkatkan. Domain melalui Cloudflare (CF); pemeliharaan oleh pemohon.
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
| Frontend SPA | Antarmuka 24 layar (termasuk landing dan layar Tes Minat), routing, formulir onboarding/Tes Minat/penugasan/catatan pertemuan/refleksi, cache data server, polling notifikasi, unduhan ekspor | React, TypeScript, Vite, React Router, TanStack Query, React Hook Form, Zod, Axios, Tailwind CSS, Lucide | `frontend/` — Pemelihara |
| Backend API | Autentikasi sesi/CSRF, validasi, otorisasi Policy, gerbang onboarding, penilaian Tes Minat, aturan penugasan/rujukan/siklus, transaksi, API Resource JSON, notifikasi, ekspor CSV, audit, analitik | PHP 8.3+, Laravel, Laravel Sanctum | `backend/` — Pemelihara |
| Pemeriksa harian | Ambang Admin, penandaan akun dorman, notifikasi berkala | Laravel Console Command + Scheduler | `backend/` — Pemelihara |
| Basis data | Data operasional, sesi login, notifikasi, audit, analitik | MySQL 8 (InnoDB, `utf8mb4`) | VPS / penyedia — Pemelihara |
| Web server | Menyajikan SPA statis, meneruskan `/api` dan `/sanctum` ke Laravel | Nginx + PHP-FPM | VPS — Pemelihara |
| Cloudflare | DNS, proxy, TLS, WAF dasar, cache aset statis | Cloudflare | Pemohon |
| Pencadangan | Dump basis data harian, enkripsi, salinan terpisah | Skrip + cron | Pemelihara |
| CI & pengujian | Lint, tipe, analisis statis, uji FE/BE, build, E2E | Git, GitHub Actions (atau setara), Vitest, Playwright, Pest | Pemelihara |

### Aliran Data
1. Peramban memuat SPA statis dari `/` (melalui Cloudflare → Nginx). SPA memanggil `GET /api/me` untuk memeriksa sesi; bila belum masuk, tampilkan halaman Masuk.
2. Sebelum permintaan tulis pertama (termasuk login), frontend memanggil `GET /sanctum/csrf-cookie`; Axios membaca cookie `XSRF-TOKEN` dan mengirim `X-XSRF-TOKEN`. Login `POST /api/login` membuat sesi server (HttpOnly cookie).
3. Kader yang sudah masuk tetapi belum menyelesaikan onboarding diarahkan sesuai tahap: **Lengkapi Biodata** → **Tes Minat** → **Orientasi Minat** (tepat 1 minat + satu Fasilitator). Backend menolak rute data Kader selain rute onboarding dengan 403 `ONBOARDING_REQUIRED`. Setelah biodata lengkap, endpoint Tes Minat (`GET /api/tes-minat`, `POST /api/tes-minat`, `GET /api/tes-minat/hasil`) diizinkan; setelah onboarding dikirim, Tes Minat terkunci.
4. Saat Tes Minat dikirim, backend memvalidasi jawaban seluruh soal aktif, menghitung skor per minat aktif dari `tes_minat_opsi_bobot` di server (bobot tidak pernah dikirim ke frontend), menyimpan percobaan di `tes_minat_hasil`, dan mengembalikan 3 rekomendasi minat. Kader dapat mengulang tes sebelum onboarding dikirim; hasil terakhir dipakai.
5. Setelah onboarding dikirim, backend dalam satu transaksi menyimpan **tepat 1** `kader_minat` dan `pendampingan` (Kader–Fasilitator). Penerimaan/penugasan Admin mengubah pendampingan menjadi `aktif` dan membuat satu `siklus_minat` aktif untuk minat Kader. Penugasan Kader (`penugasan_kader`) maksimal 3 dikelola pada tingkat pendampingan.
6. Aksi status (penerimaan, pengalihan, pengakhiran, pembuatan/peninjauan penugasan, penutupan rujukan, pembukaan/penutupan siklus) dijalankan dalam transaksi dengan penguncian baris dan indeks unik. Setelah commit, layanan notifikasi menulis `notifikasi`; frontend membatalkan cache terkait. Konflik status dikembalikan 409.
7. Frontend memeriksa `GET /api/notifikasi/ringkasan` setiap 60 detik; daftar notifikasi diambil saat pusat notifikasi dibuka.
8. Perintah terjadwal backend `pemeliharaan:harian` berjalan 00:15 WIB untuk ambang Admin dan akun dorman; pemeriksaan ambang juga dipicu saat Admin memuat `/api/admin/dasbor`.
9. Ekspor Admin: frontend memanggil `GET /api/admin/ekspor/{dataset}` dengan `responseType: blob`; backend mengalirkan CSV; browser mengunduh berkas. Aksi Admin dan ekspor ditulis ke `catatan_audit`.

### Keputusan Teknis & Trade-off

| ID | Keputusan | Alternatif yang Dipertimbangkan | Alasan |
|----|-----------|----------------------------------|--------|
| TR-001 | Frontend React SPA dan backend Laravel API dalam satu repo (`frontend/`, `backend/`) | Monolit Laravel + Livewire; Laravel + Inertia | Frontend dan backend mandiri; kontrak API jelas; dikembangkan/diterapkan terpisah |
| TR-002 | Backend API-only Laravel + Sanctum mode cookie SPA; tanpa Blade UI | Bearer token; JWT | Sesi HttpOnly lebih aman dari penyimpanan token di JavaScript; Sanctum mendukung SPA same-origin |
| TR-003 | Produksi satu origin lewat Nginx (`/` statis, `/api` & `/sanctum` ke Laravel) | Subdomain `app` + `api` dengan CORS; dua VPS | Cookie sesi/CSRF first-party, tanpa CORS dan tanpa pengaturan domain cookie; biaya satu VPS |
| TR-004 | Model domain dipisah: **Pendampingan** (Kader–Fasilitator, 3 penugasan, sesi) dan **Siklus Minat** (per Kader–minat: rujukan, catatan pertemuan, refleksi, asesmen) | Satu tabel pendampingan per Kader–minat; rencana tujuan per minat | Satu Fasilitator membina lintas minat dalam cakupan rumpunnya; 3 penugasan dan sesi jelas milik Kader–Fasilitator; rujukan dan asesmen tetap per minat |
| TR-005 | Aturan kapasitas Kader, satu pendampingan terbuka per Kader, 3 penugasan, satu siklus aktif per Kader–minat, satu rujukan aktif per siklus–Mentor dikunci dengan transaksi + `SELECT … FOR UPDATE` + indeks unik/generated | Pemeriksaan aplikasi saja | Mencegah balapan penerimaan/penugasan/penutupan dan data ganda |
| TR-006 | Sesi dan cache backend di basis data; scheduler cron; tanpa Redis/antrean; frontend memakai TanStack Query (cache di memori) | Redis + Horizon; worker antrean | Skala kecil tidak membutuhkan layanan tambahan; lebih murah dan sederhana |
| TR-007 | Tumpukan frontend: React + Vite + TS + React Router + TanStack Query + React Hook Form + Zod + Axios + Tailwind | Next.js; Redux; SWR | SPA ringan tanpa runtime Node di produksi; pembagian state server/formulir jelas |
| TR-008 | Semua metrik dan peristiwa analitik dihitung/dicatat di backend; JSON memakai `snake_case`; tanggal ISO 8601 UTC | Penghitungan di frontend; API camelCase | Angka dasbor konsisten dengan sumber; TypeScript mengikuti kontrak yang sama |
| TR-009 | Kontak Mentor dienkripsi di backend dan tidak pernah disertakan pada Resource JSON untuk Kader; seluruh catatan pertemuan Mentor dikirim ke Kader melalui Resource rujukan | Menyembunyikan di UI; kolom catatan internal | Frontend tidak dapat dipercaya untuk privasi; catatan pertemuan adalah bagian dari hak Kader dan tidak boleh ada field tersembunyi |
| TR-010 | Ekspor CSV streaming dari backend; frontend mengunduh sebagai blob | Membuat CSV di frontend | Menjaga otorisasi, volume data, dan audit di server |
| TR-011 | Migrasi data dilakukan bertahap dari model lama setelah backup; bila data nyata belum ada, reset dan seed ulang lebih aman | Migrasi in-place langsung tanpa cadangan | Menghindari data ganda dan menjaga integritas relasi baru |
| TR-012 | Tes Minat memakai bank soal pilihan ganda berbobot yang dinilai deterministik di backend; hasil berupa 3 minat dengan skor tertinggi (tanpa AI); rekomendasi bersifat saran; bank soal awal dari seeder dan siap dikelola Admin kemudian | Rekomendasi AI/LLM; kuis benar-salah; bank soal dikelola penuh oleh Admin sejak MVP | Deterministik, dapat diuji, hemat biaya, tidak bergantung layanan eksternal; struktur tabel soal/opsi/bobot sudah mendukung pengelolaan Admin di masa depan |

---

## 3. Tumpukan Teknologi

| Lapisan | Pilihan | Versi | Alasan |
|---------|---------|-------|--------|
| Bahasa frontend | TypeScript (strict) + JavaScript | Versi stabil terbaru | Tipe kontrak API dan komponen; mengurangi kesalahan integrasi |
| Framework UI | React + Vite | Versi stabil terbaru | SPA ringan; build cepat; tidak butuh runtime server Node di produksi |
| Routing FE | React Router | Versi stabil terbaru | Rute per peran, lazy loading halaman; guard onboarding/role |
| State server FE | TanStack Query | Versi stabil terbaru | Cache, refetch, invalidasi setelah mutasi, polling notifikasi |
| Formulir FE | React Hook Form + Zod | Versi stabil terbaru | Validasi klien selaras aturan server; form dinamis rencana aksi |
| HTTP klien FE | Axios | Versi stabil terbaru | Instance tunggal withCredentials, header CSRF, intersep 419/401 |
| Gaya & ikon FE | Tailwind CSS + Lucide React | Versi stabil terbaru | Token desain marun–putih; ikon SVG konsisten |
| Pengujian FE | Vitest, React Testing Library, MSW, Playwright | Versi stabil terbaru | Unit/komponen, mock kontrak API, E2E |
| Kualitas FE | ESLint, Prettier, `tsc --noEmit` | Versi stabil terbaru | Standar kode dan pemeriksaan tipe |
| Bahasa & framework BE | PHP 8.3+, Laravel | Versi stabil terbaru yang didukung (minimal 11) | REST API, validasi, Policy, Resource, scheduler |
| Autentikasi BE | Laravel Sanctum (cookie SPA) | Mengikuti Laravel | Sesi cookie HttpOnly + CSRF tanpa token di frontend |
| Basis data | MySQL (InnoDB) | 8.0+ | Transaksi, CHECK constraint, kolom generated, indeks unik |
| Web server | Nginx + PHP-FPM | Stabil terkini | Satu origin: statis + reverse/FastCGI ke Laravel |
| Pengujian BE | Pest (di atas PHPUnit), Larastan, Pint | Versi stabil terbaru | Uji fitur API, analisis statis, format |
| Infrastruktur | VPS Ubuntu LTS (2 vCPU / 2–4 GB RAM / 40 GB SSD), Cloudflare | — | Skala 150 Kader; dapat ditingkatkan sesuai proposal |
| Node.js | LTS | Hanya build/uji frontend | Tidak berjalan di produksi |

**Dependensi frontend (`frontend/package.json`):** `react`, `react-dom`, `react-router-dom`, `@tanstack/react-query`, `react-hook-form`, `zod`, `@hookform/resolvers`, `axios`, `lucide-react`, `tailwindcss`, `vite`, `typescript`; dev: `vitest`, `@testing-library/react`, `@testing-library/jest-dom`, `msw`, `@playwright/test`, `eslint`, `prettier`. Tidak memakai Redux, Next.js, atau pustaka komponen berat.

**Dependensi backend (`backend/composer.json`):** `laravel/framework`, `laravel/sanctum`; dev: `pestphp/pest`, `larastan/larastan`, `laravel/pint`. Tidak memakai Livewire, Breeze/Jetstream, atau paket antrean tambahan.

**Ekstensi PHP wajib:** `pdo_mysql`, `mbstring`, `openssl` (Argon2id), `intl`, `sodium`, `fileinfo`, `xml`, `zip`, `curl`, `opcache`.

---

## 4. Model Data

### Entitas

- **Pengguna & profil peran:** `users` menyimpan identitas masuk (username); `kader_profiles` (termasuk `siap_rujukan`), `facilitator_profiles` (kapasitas Kader dan `rumpun` JSON array cakupan rumpun), `mentor_profiles` (profil Mentor). Admin tidak memiliki profil tambahan.
- **Katalog:** `minat` (20 minat, 4 rumpun) dan `kompetensi` (3–5 per minat). Empat rumpun disimpan sebagai nilai tetap.
- **Keahlian Mentor:** `mentor_minat`; cakupan rumpun Mentor diturunkan dari relasi ke `minat.rumpun`. **Tidak ada** tabel `facilitator_minat`; cakupan rumpun Fasilitator disimpan sebagai JSON array `facilitator_profiles.rumpun` berisi kunci rumpun yang diatur Admin (satu sampai empat rumpun).
- **Tes Minat:** `tes_minat_soal` dan `tes_minat_opsi` (soal pilihan ganda dan opsi jawaban), `tes_minat_opsi_bobot` (bobot opsi per minat), serta `tes_minat_hasil` (percobaan jawaban, skor, dan 3 rekomendasi minat per Kader). Bank soal awal 20 soal disediakan `TesMinatSeeder`; struktur siap untuk pengelolaan Admin setelah percontohan.
- **Pendampingan:** `pendampingan` (satu hubungan permintaan/aktif Kader–Fasilitator; satu terbuka/aktif per Kader) dan `pendampingan_riwayat`. **Kader Minat:** `kader_minat` (tepat 1 minat pilihan Kader beserta motivasi dan tujuan awal). **Siklus Minat:** `siklus_minat` (satu siklus per Kader–minat; satu aktif pada satu waktu).
- **Rencana Pengembangan:** bukan tabel tujuan lagi; diwujudkan sebagai `penugasan_kader` (tepat 3 slot per pendampingan/Kader) dan `penugasan_riwayat`. Tabel lama `rencana_pengembangan`, `tujuan_pengembangan`, `tujuan_riwayat` **dihapus** setelah migrasi.
- **Sesi:** `catatan_sesi` dan `refleksi_sesi` melekat pada `pendampingan` (Kader–Fasilitator), bukan per minat.
- **Rujukan Mentor:** `rujukan_mentor` (per siklus minat), `rujukan_riwayat`, `catatan_pertemuan_mentor` (banyak per rujukan, dapat disunting, tanpa kolom internal), `refleksi_rujukan` (refleksi + rencana aksi Kader; satu per rujukan).
- **Asesmen:** `asesmen` (awal/akhir per siklus minat) dan `asesmen_skor` (skor 1–5 per kompetensi).
- **Operasional:** `notifikasi`, `semester`, `catatan_audit`, `peristiwa_analitik`.
- **Tabel bawaan Laravel:** `sessions` (wajib untuk sesi login cookie Sanctum), `cache_locks` bila cache database memerlukan kunci. `personal_access_tokens` tidak dipakai. Tabel antrean tidak diperlukan pada MVP.

### Skema & Relasi

Semua ID utama memakai `CHAR(36)` UUID. Semua waktu disimpan UTC (`DATETIME`/`TIMESTAMP`), ditampilkan WIB oleh frontend. Kolom status memakai `VARCHAR(20)` + `CHECK` constraint.

| Tabel | Kolom Kunci | Relasi, Indeks, & Aturan |
|-------|-------------|--------------------------|
| `users` | `id`, `name`, `username` (unik, huruf kecil), `email` (nullable, unik, huruf kecil), `password`, `role` (`kader`/`fasilitator`/`mentor`/`admin`), `status` (`aktif`/`nonaktif`), `must_change_password`, `last_login_at`, `created_at`, `updated_at` | Indeks `(role, status)`, `last_login_at`; `username` unik; `email` unik dan nullable |
| `kader_profiles` | `user_id` (PK/FK), `nim` (unik), `whatsapp` (terenkripsi), `angkatan` (SMALLINT), **`siap_rujukan`** (BOOLEAN default false) | FK `users` RESTRICT; `nim` unik; CHECK angkatan 2000–(tahun+1); `siap_rujukan` diisi true saat 3 penugasan diterima dan tidak pernah direset |
| `facilitator_profiles` | `user_id` (PK/FK), `kapasitas` (SMALLINT 1–999), `rumpun` (JSON array kunci rumpun, 1–4 item) | FK `users` RESTRICT; CHECK kapasitas ≥ 1; kapasitas = maksimum Kader dengan pendampingan `aktif`; cakupan rumpun divalidasi aplikasi dan setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif; migrasi mengisi Fasilitator lama dengan semua 4 rumpun |
| `mentor_profiles` | `user_id` (PK/FK), `jabatan_organisasi` (NULL), `biografi` (NULL), `contact_email` (TEXT terenkripsi, NULL), `contact_whatsapp` (TEXT terenkripsi, NULL) | FK `users` RESTRICT; CHECK bisnis: sedikitnya satu kontak terisi (validasi aplikasi) |
| `minat` | `id`, `nama` (unik), `deskripsi`, `rumpun` (`entrepreneur`/`politisi`/`akademisi`/`pengabdi_persyarikatan`), `status` (`aktif`/`nonaktif`), `created_at`, `updated_at` | Indeks `(rumpun, status)`; CHECK status; penghapusan hanya jika belum pernah dirujuk (FK RESTRICT) |
| `kompetensi` | `id`, `minat_id` (FK), `nama`, `urutan` (TINYINT), `created_at`, `updated_at` | FK `minat` RESTRICT; unik `(minat_id, nama)`; 3–5 per minat divalidasi aplikasi; daftar dibekukan setelah minat memiliki rekaman `siklus_minat` |
| `mentor_minat` | `mentor_id` (FK `users`), `minat_id` (FK) | PK gabungan; sedikitnya 1 minat untuk Mentor aktif (validasi aplikasi); cakupan rumpun Mentor = nilai unik `minat.rumpun` dari relasi ini; setiap rumpun wajib memiliki sedikitnya satu Mentor aktif |
| `tes_minat_soal` | `id`, `urutan` (TINYINT), `teks` (TEXT), `status` (`aktif`/`nonaktif`), `created_at`, `updated_at` | Indeks `(status, urutan)`; `urutan` unik; CHECK status; bank soal awal 20 baris dari seeder |
| `tes_minat_opsi` | `id`, `soal_id` (FK), `urutan` (TINYINT), `teks` (TEXT), `created_at`, `updated_at` | FK `tes_minat_soal` RESTRICT; unik `(soal_id, urutan)`; 4 opsi per soal pada bank soal awal |
| `tes_minat_opsi_bobot` | `opsi_id` (FK), `minat_id` (FK), `bobot` (TINYINT) | PK gabungan `(opsi_id, minat_id)`; FK RESTRICT; CHECK `bobot BETWEEN 1 AND 5`; sedikitnya 1 bobot per opsi (validasi aplikasi); seluruh minat aktif tercakup |
| `tes_minat_hasil` | `id`, `kader_id` (FK `users`), `jawaban` (JSON array `{soal_id, opsi_id}`), `skor` (JSON objek `minat_id → total bobot`), `rekomendasi` (JSON array 3 UUID minat berurutan), `created_at` | FK `users` RESTRICT; indeks `(kader_id, created_at)`; hanya-tambah; percobaan terbaru (created_at, id) dipakai untuk gate onboarding dan tampilan; tidak ada kolom bobot mentah yang dikirim ke frontend |
| `kader_minat` | `id`, `kader_id` (FK `users`), `minat_id` (FK), `motivasi` (TEXT), `tujuan_awal` (JSON array string 1–3), `created_at`, `updated_at` | Unik `kader_id` (tepat 1 minat per Kader); FK RESTRICT; minat tidak dapat diubah Kader setelah onboarding |
| `pendampingan` | `id`, `kader_id` (FK `users`), `fasilitator_id` (FK `users`, NULL saat belum terhubung), `status` (`menunggu`/`belum_terhubung`/`ditolak`/`aktif`/`dibatalkan`/`diakhiri`), `active_at`, `closed_at`, `closed_by`, `alasan_penolakan`, `alasan_pembatalan`, `alasan_pengakhiran`, `dibatalkan_oleh`, `open_key` (generated, unik), `created_at`, `updated_at` | FK RESTRICT; indeks `(kader_id, status)`, `(fasilitator_id, status)`, `(status, active_at)`; `open_key = kader_id` bila status ∈ {`menunggu`,`belum_terhubung`,`aktif`} selain itu NULL; CHECK status; satu Kader hanya satu pendampingan terbuka/aktif |
| `pendampingan_riwayat` | `id`, `pendampingan_id`, `jenis` (`status`/`penugasan`), `status_asal`, `status_tujuan`, `fasilitator_asal`, `fasilitator_tujuan`, `aktor_id`, `alasan`, `created_at` | FK RESTRICT; indeks `(pendampingan_id, created_at)`; hanya-tambah |
| `siklus_minat` | `id`, `pendampingan_id` (FK), `kader_id` (FK), `kader_minat_id` (FK), `minat_id` (FK), `status` (`aktif`/`selesai`/`diakhiri`), `active_at`, `review_opened_at`, `review_comment`, `review_closed_at`, `closed_at`, `closed_by`, `active_key` (generated, unik), `created_at`, `updated_at` | FK RESTRICT; indeks `(pendampingan_id, status)`, `(kader_id, minat_id, status)`, `(status, active_at)`, `(status, review_opened_at)`; `active_key = CONCAT(kader_id,':',minat_id)` bila status = `aktif` selain itu NULL; CHECK status; satu siklus aktif per Kader–minat |
| `penugasan_kader` | `id`, `pendampingan_id` (FK), `slot` (TINYINT 1–3), `judul`, `instruksi`, `hasil_diharapkan`, `tenggat` (DATE), `status` (`diberikan`/`dikumpulkan`/`revisi`/`diterima`), `catatan_kader` (NULL), `tautan_bukti` (NULL), `dikumpulkan_pada`, `umpan_balik` (NULL), `ditinjau_pada`, `ditinjau_oleh`, `dibuat_oleh`, `created_at`, `updated_at` | FK `pendampingan` RESTRICT; unik `(pendampingan_id, slot)`; CHECK `slot BETWEEN 1 AND 3`, CHECK status; 3 slot = maksimum 3 penugasan per Kader; tidak ada hapus setelah `dikumpulkan` |
| `penugasan_riwayat` | `id`, `penugasan_id`, `jenis` (`status`/`konten`/`kiriman`), `nilai_lama` (NULL), `nilai_baru` (NULL), `aktor_id`, `created_at` | FK RESTRICT; indeks `(penugasan_id, created_at)`; hanya-tambah |
| `catatan_sesi` | `id`, `pendampingan_id`, `fasilitator_id`, `tanggal_sesi` (DATE), `moda` (`luring`/`daring`), `topik`, `catatan_pembahasan`, `tindak_lanjut` (NULL), `tanggal_sesi_berikutnya` (DATE, NULL), `disunting_pada`, `created_at`, `updated_at` | FK RESTRICT; indeks `(pendampingan_id, tanggal_sesi)`, `(fasilitator_id, tanggal_sesi)`; tanpa hapus; tidak ada kolom minat |
| `refleksi_sesi` | `id`, `catatan_sesi_id` (unik), `kader_id`, `isi`, `created_at`, `updated_at` | FK RESTRICT; satu refleksi per sesi; unik `catatan_sesi_id` |
| `rujukan_mentor` | `id`, `siklus_minat_id` (FK), `mentor_id` (FK `users`), `dibuat_oleh`, `alasan_kebutuhan`, `catatan_untuk_mentor` (NULL), `persetujuan_kader_at`, `status`, `alasan_penolakan`, `catatan_hasil` (NULL), `alasan_pembatalan`, `responded_at`, `completed_at`, `cancelled_at`, `active_key` (generated, unik), `created_at`, `updated_at` | FK RESTRICT; indeks `(siklus_minat_id, status)`, `(mentor_id, status)`, `(status, created_at)`; `active_key = CONCAT(siklus_minat_id,':',mentor_id)` untuk `menunggu`/`diterima` selain itu NULL; CHECK status; tidak ada `tujuan_id`/`catatan_pendampingan` |
| `catatan_pertemuan_mentor` | `id`, `rujukan_id` (FK), `tanggal_pertemuan` (DATE), `catatan` (TEXT), `tanggal_pertemuan_berikutnya` (DATE, NULL), `disunting_pada` (NULL), `created_at`, `updated_at` | FK RESTRICT; indeks `(rujukan_id, tanggal_pertemuan)`; tanpa kolom internal/rahasia; hanya ditambah/disunting saat rujukan `diterima`; tidak dapat dihapus |
| `rujukan_riwayat` | `id`, `rujukan_id`, `jenis` (`status`/`pertemuan`/`hasil`), `status_asal`, `status_tujuan`, `aktor_id` (NULL untuk sistem), `catatan`, `created_at` | FK RESTRICT; hanya-tambah; indeks `(rujukan_id, created_at)` |
| `refleksi_rujukan` | `id`, `rujukan_id` (unik), `kader_id`, `isi` (TEXT), `rencana_aksi` (JSON array 1–3 `{tindakan, tenggat}`), `created_at`, `updated_at` | FK RESTRICT; satu refleksi per rujukan; divalidasi 1–3 langkah; dapat disunting selama siklus `aktif`; terkunci saat siklus selesai/diakhiri |
| `asesmen` | `id`, `siklus_minat_id` (FK), `jenis` (`awal`/`akhir`), `komentar` (NULL), `submitted_at`, `locked_at`, `created_at`, `updated_at` | FK RESTRICT; unik `(siklus_minat_id, jenis)`; CHECK jenis |
| `asesmen_skor` | `asesmen_id`, `kompetensi_id`, `skor` (TINYINT) | PK gabungan `(asesmen_id, kompetensi_id)`; FK RESTRICT; CHECK skor BETWEEN 1 AND 5 |
| `notifikasi` | `id`, `user_id`, `jenis`, `judul`, `pesan`, `entitas_jenis`, `entitas_id`, `kunci_deduplikasi`, `dibaca_pada` (NULL), `created_at` | FK `users` RESTRICT; unik `(user_id, kunci_deduplikasi)`; indeks `(user_id, dibaca_pada, created_at)` |
| `semester` | `id`, `nama` (unik), `tanggal_mulai` (DATE), `tanggal_selesai` (DATE), `aktif` (BOOLEAN), `active_key` (generated, unik), `created_at`, `updated_at` | CHECK `tanggal_mulai <= tanggal_selesai`; `active_key = 1` bila aktif, NULL bila tidak; hanya satu semester aktif |
| `catatan_audit` | `id` (BIGINT auto), `aktor_id` (NULL untuk sistem), `aksi`, `entitas_jenis`, `entitas_id`, `data_sebelum` (JSON, NULL), `data_sesudah` (JSON, NULL), `created_at` | Indeks `(entitas_jenis, entitas_id)`, `(aktor_id, created_at)`; tanpa kata sandi/hash |
| `peristiwa_analitik` | `id` (BIGINT auto), `nama`, `aktor_id` (NULL), `properti` (JSON), `created_at` | Indeks `(nama, created_at)`; hanya ID/agregat; tanpa nama, kontak, atau teks bebas |
| `sessions` | `id`, `user_id` (NULL), `ip_address`, `user_agent`, `payload`, `last_activity` | Tabel bawaan Laravel untuk sesi login cookie Sanctum; indeks `last_activity`; dipakai untuk mencabut sesi saat reset sandi/nonaktif |

**Relasi ringkas:** `users` 1–1 `kader_profiles`/`facilitator_profiles`/`mentor_profiles` sesuai peran; `users` (Kader) 1–N `tes_minat_hasil`, 1–1 `kader_minat`, 1–N `pendampingan`; `users` (Fasilitator) 1–N `pendampingan`; `minat` 1–N `kompetensi`, 1–N `tes_minat_opsi_bobot`; `minat` N–M `users` melalui `mentor_minat`; `tes_minat_soal` 1–N `tes_minat_opsi`; `tes_minat_opsi` 1–N `tes_minat_opsi_bobot`; `pendampingan` 1–N `siklus_minat`, `penugasan_kader` (maks. 3 slot), `catatan_sesi`; `kader_minat` 1–N `siklus_minat`; `siklus_minat` 1–N `rujukan_mentor`, `asesmen`; `rujukan_mentor` 1–N `catatan_pertemuan_mentor`, 1–1 `refleksi_rujukan`; `catatan_sesi` 1–1 `refleksi_sesi`; `asesmen` 1–N `asesmen_skor`.

### Aturan Data
- **Zona waktu:** semua waktu di basis data UTC; backend memakai `APP_TIMEZONE=UTC`; tampilan, batas hari, dan perhitungan "hari ini"/"hari kerja"/bulan kalender memakai `Asia/Jakarta`. API mengirim waktu ISO 8601 UTC dan tanggal `YYYY-MM-DD`; frontend memformat ke WIB.
- **Kontrak JSON:** nama field memakai `snake_case`; tipe TypeScript mencerminkan kontrak TSD.
- **UUID & tanpa soft delete:** semua ID utama UUID; `created_at`/`updated_at` di semua tabel transaksi; nonaktif memakai kolom `status`; tidak ada penghapusan otomatis.
- **Enkripsi aplikasi:** `kader_profiles.whatsapp`, `mentor_profiles.contact_email`, `mentor_profiles.contact_whatsapp` memakai cast terenkripsi Laravel (TEXT); tidak diindeks/dicari; tidak dikirim ke peran yang tidak berhak.
- **Indeks unik aktif:** `pendampingan.open_key` (satu permintaan/aktif per Kader), `siklus_minat.active_key` (satu siklus aktif per Kader–minat), `rujukan_mentor.active_key` (satu rujukan aktif per siklus–Mentor), `semester.active_key` (satu semester aktif), unik `kader_id` pada `kader_minat` (tepat 1 minat per Kader), dan unik `(pendampingan_id, slot)` pada `penugasan_kader` (maks. 3 penugasan per Kader).
- **Kapasitas dan cakupan rumpun Fasilitator:** kapasitas dihitung sebagai jumlah `pendampingan` berstatus `aktif` milik Fasilitator. Saat Kader mengirim onboarding, Fasilitator menerima, atau Admin menugaskan/mengalihkan, backend mengunci baris `facilitator_profiles` (`SELECT ... FOR UPDATE`) dan memeriksa `jumlah_aktif < kapasitas` serta kesesuaian cakupan rumpun. Fasilitator memenuhi syarat bila akun `aktif`, berperan Fasilitator, kapasitas tersedia, dan `rumpun` mencakup **rumpun minat Kader**. Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif; perubahan cakupan, penonaktifan, atau perubahan peran ditolak bila membuat rumpun kehilangan seluruh Fasilitator aktif atau bila Fasilitator masih mendampingi Kader aktif dengan minat di rumpun yang dilepas. Rekomendasi otomatis memilih kandidat layak dengan beban aktif terendah. Operasi yang memeriksa atau mengubah cakupan rumpun diserialkan dengan `GET_LOCK` MySQL pada koneksi yang sama untuk mencegah dua perubahan Admin bersamaan meloloskan pemeriksaan.
- **Tes Minat:** bank soal (`tes_minat_soal`, `tes_minat_opsi`, `tes_minat_opsi_bobot`) berasal dari `TesMinatSeeder` (20 soal, 4 opsi per soal, bobot 1–5 per opsi ke satu/lebih minat). Endpoint Kader hanya menerima `soal_id`/`opsi_id` tanpa bobot. Saat jawaban dikirim, backend memeriksa seluruh soal aktif terjawab dan opsi valid, menjumlahkan bobot per minat aktif, memilih 3 minat teratas dengan tie-break urutan katalog (rumpun lalu nama; dilengkapi minat aktif lain bila skor positif <3), lalu menyimpan `tes_minat_hasil` (jawaban, skor, rekomendasi) dalam transaksi. Percobaan terbaru digunakan untuk tampilan dan gate onboarding; percobaan lama tetap tersimpan. Setelah `pendampingan` untuk onboarding terbentuk, `POST /api/tes-minat` ditolak 409 `TES_MINAT_TERKUNCI`. Kader yang sudah memiliki `kader_minat`/`pendampingan` sebelum rilis tidak wajib tes retroaktif. Minat nonaktif tidak direkomendasikan.
- **Cakupan rumpun Mentor:** diturunkan dari minat keahlian Mentor (`mentor_minat` join `minat.rumpun`), tanpa kolom terpisah. Rujukan Mentor mensyaratkan Mentor `aktif` yang memiliki sedikitnya satu minat keahlian di rumpun yang sama dengan minat siklus; Mentor dengan minat keahlian persis minat siklus diurutkan lebih dulu. Setiap rumpun wajib memiliki sedikitnya satu Mentor aktif; aktivasi minat mensyaratkan rumpunnya memiliki Mentor aktif; perubahan rumpun minat, pencabutan minat keahlian, penonaktifan, atau perubahan peran ditolak bila membuat rumpun kehilangan seluruh Mentor aktif, membuat Fasilitator pendamping Kader aktif tidak mencakup rumpun tujuan, atau membuat Mentor rujukan `menunggu`/`diterima` tidak mencakup rumpun tujuan. Perubahan jumlah rumpun yang tercakup dihitung di aplikasi dari relasi `mentor_minat`.
- **Gerbang onboarding:** Kader dianggap selesai onboarding bila memiliki **tepat 1** `kader_minat` dan ada `pendampingan` miliknya (status apa pun). Untuk pengiriman onboarding baru, backend mensyaratkan hasil `tes_minat_hasil` terakhir (409 `BELUM_TES_MINAT` bila belum ada); setelah biodata lengkap, endpoint Tes Minat diizinkan (403 `ONBOARDING_REQUIRED` bila biodata belum lengkap). Sebelum onboarding selesai, middleware backend menolak rute data Kader dengan 403 `ONBOARDING_REQUIRED` kecuali rute onboarding (`GET /api/me`, `PUT /api/kader/biodata`, `GET /api/tes-minat`, `POST /api/tes-minat`, `GET /api/tes-minat/hasil`, `GET /api/minat`, `GET /api/kader/fasilitator-tersedia`, `POST /api/kader/permintaan-pendampingan`, `POST /api/change-password`, `POST /api/logout`). Kader yang sudah onboarding sebelum fitur Tes Minat berlaku tidak diwajibkan tes retroaktif dan `POST /api/tes-minat` untuk mereka ditolak 409 `TES_MINAT_TERKUNCI`.
- **Siklus & penugasan:** saat pendampingan menjadi `aktif`, dalam transaksi yang sama dibuat satu `siklus_minat` `aktif` untuk `kader_minat` milik Kader; `active_key` mencegah lebih dari satu siklus aktif untuk Kader–minat yang sama. Status `siap_rujukan` di `kader_profiles` di-set `true` dalam transaksi ketika penugasan ketiga berubah menjadi `diterima`; tidak pernah direset. Menutup siklus mengisi `status='selesai'`, `review_closed_at`, `closed_at`, `closed_by`; mengakhiri pendampingan mengisi siklus aktif menjadi `diakhiri`.
- **Integritas penugasan:** `slot` 1–3 unik per pendampingan; penugasan tidak dapat dihapus setelah status selain `diberikan`. Konten penugasan dikunci aplikasi setelah Kader mengirim; semua perubahan dicatat di `penugasan_riwayat`.
- **Integritas katalog:** daftar `kompetensi` suatu minat tidak dapat ditambah/dihapus setelah minat memiliki rekaman `siklus_minat`; nama/urutan masih dapat disunting. Minat yang sudah dirujuk tidak dapat dihapus (FK RESTRICT); hanya `status` yang diubah. Aktivasi minat mensyaratkan rumpunnya memiliki Mentor aktif; perpindahan rumpun minat ditolak bila rumpun lama kehilangan seluruh Mentor aktifnya. Minat `nonaktif` tidak dapat dipilih pada onboarding dan tidak dimasukkan ke rekomendasi Tes Minat, tetapi riwayat hasil/siklus lamanya tetap utuh.
- **Integritas asesmen:** skor hanya untuk kompetensi milik minat siklus; jumlah baris `asesmen_skor` harus sama dengan jumlah kompetensi minat saat asesmen dikirim (divalidasi dalam transaksi).
- **Catatan pertemuan & refleksi:** catatan pertemuan hanya dapat ditulis/disunting saat rujukan `diterima`; tidak ada hapus. Refleksi/rencana aksi hanya dapat diisi/disunting Kader saat rujukan `selesai` dan siklus `aktif`; aplikasi menolak perubahan saat siklus/pendampingan terkunci.
- **Audit & sesi:** tulis `catatan_audit` untuk perubahan Admin (peran, status akun, katalog, kompetensi, kapasitas, profil Mentor, penugasan/pengalihan/pengakhiran, semester, keputusan dorman), reset sandi, dan ekspor. Saat reset sandi, penonaktifan akun, atau perubahan peran, backend menghapus baris `sessions` milik pengguna. Jangan pernah menulis kata sandi sementara/hash/token ke audit atau log.
- **Retensi:** tidak ada penghapusan otomatis data operasional; akun dorman hanya ditandai lewat notifikasi. Cadangan 14 hari (harian) + salinan mingguan.
- **Data awal (seeder):** 4 rumpun tetap dan 20 minat + kompetensi dari PRD Lampiran A; `TesMinatSeeder` mengisi 20 soal pilihan ganda, 4 opsi per soal, dan bobot opsi per minat; akun Admin awal lewat perintah artisan dengan kata sandi sementara dan `must_change_password=true`. Fasilitator demo mencakup semua 4 rumpun; Mentor demo memiliki keahlian semua 20 minat. Data demo hanya lokal/pengujian.

### Migrasi
- Semua perubahan skema memakai Laravel Migration di `backend/`; produksi dijalankan dengan `php artisan migrate --force` setelah pencadangan. Migrasi produksi bersifat maju; `down()` hanya pengembangan. Perubahan destruktif wajib didahului cadangan dan rencana pemulihan.
- **Migrasi cakupan rumpun Fasilitator (v0.8):** `2026_12_23_000001_add_rumpun_to_facilitator_profiles` menambahkan kolom JSON `rumpun` pada `facilitator_profiles` dan mengisi seluruh baris lama dengan empat kunci rumpun (`entrepreneur`, `politisi`, `akademisi`, `pengabdi_persyarikatan`). Tidak ada perubahan skema untuk cakupan rumpun Mentor karena diturunkan dari `mentor_minat`.
- **Migrasi Tes Minat & satu minat (v0.9):** (1) backup basis data; (2) buat `tes_minat_soal`, `tes_minat_opsi`, `tes_minat_opsi_bobot`, `tes_minat_hasil`; (3) jalankan `TesMinatSeeder` idempoten untuk 20 soal awal; (4) konsolidasi `kader_minat`: bila ada Kader dengan lebih dari satu baris minat, Admin memilih satu minat yang dipertahankan (atau bila data masih demo/belum produksi, reset basis data lalu seed ulang); setelah itu ganti indeks unik `(kader_id, minat_id)` menjadi unik `kader_id`; (5) Kader yang sudah menyelesaikan onboarding sebelum rilis tidak wajib memiliki `tes_minat_hasil`; gate tes hanya berlaku untuk onboarding baru; (6) rilis backend lebih dulu dengan kompatibilitas kontrak, lalu frontend. Semua perubahan skema memakai Laravel Migration di `backend/`; produksi dijalankan dengan `php artisan migrate --force` setelah pencadangan.
- **Migrasi v0.7 dari kode saat ini:** (1) backup basis data; (2) buat `kader_minat`, `siklus_minat`, `penugasan_kader`, `penugasan_riwayat`, `catatan_pertemuan_mentor`; (3) tambah `kader_profiles.siap_rujukan`; (4) ubah `pendampingan` menjadi Kader-level (pindahkan motivasi/tujuan awal ke `kader_minat`; jadikan `minat_id`/review fields sebagai data siklus; buat `open_key` baru per Kader); (5) ubah FK `catatan_sesi` tetap ke pendampingan, ubah FK `asesmen` dan `rujukan_mentor` ke siklus, pindahkan catatan pendampingan lama ke `catatan_pertemuan_mentor`; (6) hapus `facilitator_minat`, `rencana_pengembangan`, `tujuan_pengembangan`, `tujuan_riwayat`; (7) seed ulang katalog dan semester. Bila data nyata belum ada di produksi, langkah (4) dan (5) lebih aman diganti reset basis data + seed. Jika data nyata ada, pemetaan Fasilitator per Kader yang memiliki lebih dari satu Fasilitator harus diputuskan Admin sebelum migrasi.
- Seeder idempoten untuk katalog (perbarui-atau-buat berdasarkan nama), bank soal Tes Minat (berdasarkan urutan/teks soal dan urutan opsi), dan pembuatan Admin awal; tidak membuat data contoh di produksi.

---

## 5. Kontrak Antarmuka (REST API)

Backend menyediakan REST API JSON di bawah `/api` (internal untuk SPA, bukan API publik pihak ketiga) dan endpoint bawaan Sanctum `GET /sanctum/csrf-cookie`. Semua permintaan frontend memakai cookie sesi (`withCredentials: true`) dan header `Accept: application/json`.

### Rute Publik Frontend

| Rute | Akses | Fungsi |
|------|-------|--------|
| `/` | Publik | Halaman informasi publik (`frontend/src/pages/LandingPage.tsx`) berisi identitas program, ringkasan, 4 rumpun & 20 minat dari PRD Lampiran A, alur pendampingan (termasuk 3 penugasan dan rujukan Mentor), berita terbaru dari situs resmi IMM Uinsa Surabaya, serta tombol "Masuk" dan "Daftar sebagai Kader". Hanya memanggil `GET /api/berita`; tidak memanggil API terproteksi. Pengguna dengan sesi aktif yang membuka `/` diarahkan ke `/dasbor` (atau `/ganti-kata-sandi` bila wajib). |
| `/masuk` | Publik | Halaman login (username dan password) |
| `/daftar` | Publik | Halaman pendaftaran mandiri Kader (username dan password) |
| `/lengkapi-biodata` | Kader masuk | Halaman pelengkapan/penyuntingan biodata Kader setelah login; wajib sebelum Tes Minat dan onboarding |
| `/onboarding/tes-minat` | Kader masuk | Halaman pengerjaan Tes Minat (soal pilihan ganda, progres, navigasi, kirim jawaban); dapat diulang sebelum onboarding dikirim |
| `/onboarding/tes-minat/hasil` | Kader masuk | Halaman hasil Tes Minat berisi 3 rekomendasi minat dan tombol lanjut ke Orientasi Minat atau ulangi tes |
| `/onboarding` | Kader masuk | Halaman pemilihan tepat 1 minat (dengan penanda rekomendasi), motivasi, tujuan awal, dan satu Fasilitator; setelah dikirim Kader diarahkan ke `/dasbor` |

Konten statis halaman informasi publik berada di frontend; berita terbaru diambil melalui endpoint publik `GET /api/berita` yang membaca feed resmi `https://www.immuinsasby.com/feeds/posts/default?alt=json` di backend dan di-cache 15 menit. Endpoint tersebut hanya membaca sumber tetap, tidak menulis data, dan tidak memerlukan sesi. Nginx `location / { try_files $uri $uri/ /index.html; }` melayani `/` dan rute SPA lainnya.

### Alur Autentikasi, Onboarding, & CSRF
1. Frontend memanggil `GET /sanctum/csrf-cookie` → 204 dan cookie `XSRF-TOKEN` + cookie sesi awal.
2. Pendaftaran mandiri Kader: `POST /api/register` dengan `username` dan password → 201 + sesi login aktif, lalu Kader diarahkan ke `/lengkapi-biodata`. Login: `POST /api/login` dengan `{ "username", "password" }` → 200 `{ "data": { "user": … } }`; gagal kredensial → 401 `INVALID_CREDENTIALS`; validasi → 422; terlalu sering → 429.
3. **Gerbang password:** selama `must_change_password = true`, backend menolak rute `/api/*` terautentikasi selain `GET /api/me`, `POST /api/change-password`, `POST /api/logout` dengan 403 `PASSWORD_CHANGE_REQUIRED`.
4. **Gerbang onboarding:** Kader yang belum lengkap biodata/Tes Minat/minat/Fasilitator diarahkan frontend ke `/lengkapi-biodata`, `/onboarding/tes-minat`, atau `/onboarding` sesuai tahap. Backend menolak rute data Kader (selain `GET /api/me`, `PUT /api/kader/biodata`, `GET /api/tes-minat`, `POST /api/tes-minat`, `GET /api/tes-minat/hasil`, `GET /api/minat`, `GET /api/kader/fasilitator-tersedia`, `POST /api/kader/permintaan-pendampingan`, `POST /api/change-password`, `POST /api/logout`) dengan 403 `ONBOARDING_REQUIRED`. Endpoint Tes Minat ditolak 403 `ONBOARDING_REQUIRED` bila biodata belum lengkap dan ditolak 409 `TES_MINAT_TERKUNCI` untuk `POST /api/tes-minat` setelah onboarding dikirim. `POST /api/kader/permintaan-pendampingan` mensyaratkan hasil Tes Minat terakhir (409 `BELUM_TES_MINAT` bila belum ada) dan tepat 1 minat. Setelah `POST /api/kader/permintaan-pendampingan` berhasil, gerbang terbuka meskipun status `menunggu`/`belum_terhubung`.
5. Axios membaca `XSRF-TOKEN` dan mengirim `X-XSRF-TOKEN` pada setiap `POST/PUT/PATCH/DELETE`. Bila menerima 419 (CSRF kedaluwarsa), klien memanggil `/sanctum/csrf-cookie` sekali lalu mengulang permintaan sekali; bila masih gagal, tampilkan pesan muat ulang.
6. Cookie sesi (`sistem_perkaderan_session`) bersifat `HttpOnly`, `Secure` di produksi, `SameSite=Lax`, masa idle 120 menit. Frontend tidak pernah menyimpan token/sesi di `localStorage`.
7. `POST /api/logout` → 204, sesi diinvalidasi; frontend mengosongkan cache TanStack Query dan memanggil `/sanctum/csrf-cookie` lagi sebelum login berikutnya.

### Daftar Endpoint

| Area | Metode & Rute | Akses | Fungsi | Permintaan / Respons Kunci |
|------|---------------|-------|--------|----------------------------|
| Berita | `GET /api/berita` | Publik | Berita terbaru dari situs resmi IMM Uinsa Surabaya | Query `limit` (1–6, bawaan 3); 200 `{data:[{judul,tautan,tanggal_publikasi,ringkasan,gambar}],meta:{sumber:"https://www.immuinsasby.com/",tersedia:boolean}}`; 422 limit tidak valid; bila sumber gagal 200 `data:[]`, `meta.tersedia:false`; cache 15 menit |
| Auth | `GET /sanctum/csrf-cookie` | Publik | Menyiapkan cookie CSRF & sesi | 204; cookie `XSRF-TOKEN`, cookie sesi |
| Auth | `POST /api/register` | Publik | Pendaftaran mandiri Kader (username & password) | `username` (3–30, unik), `password`, `password_confirmation`; 201 `{data:{user}}` + sesi login aktif; 422 duplikat/validasi; 429 |
| Auth | `POST /api/login` | Publik | Login dengan username | `username`, `password`; 200 `{data:{user}}`; 401 `INVALID_CREDENTIALS`; 429 |
| Auth | `PUT /api/kader/biodata` | Kader masuk | Lengkapi/ubah biodata Kader | `name`, `email` (unik), `nim` (5–30 unik), `whatsapp`, `angkatan`; 200 `{data:user}`; 422 |
| Auth | `GET /api/me` | Semua masuk | Pengguna sesi saat ini | 200 `{data:{id,name,username,email,role,status,must_change_password,profil,onboarding_selesai,tes_minat_selesai}}`; `email`/`profil` nullable; `tes_minat_selesai` true bila ada `tes_minat_hasil` |
| Auth | `POST /api/change-password` | Semua masuk | Ganti kata sandi | `current_password`, `password`, `password_confirmation`; 204; sesi lain dicabut; `must_change_password=false` |
| Auth | `POST /api/logout` | Semua masuk | Logout | 204; sesi diinvalidasi |
| Katalog | `GET /api/minat` | Semua masuk | Daftar minat aktif + rumpun + kompetensi | 200 daftar tanpa pagination (20 item), urut rumpun lalu nama; saat Kader belum onboarding tetap boleh dipanggil |
| Tes Minat | `GET /api/tes-minat` | Kader masuk (biodata lengkap) | Daftar soal aktif + opsi jawaban tanpa bobot | 200 `{data:{soal:[{id,urutan,teks,opsi:[{id,urutan,teks}]}]}}`; 403 `ONBOARDING_REQUIRED` bila biodata belum lengkap; 200 `data:[]` + pesan bila bank soal kosong |
| Tes Minat | `POST /api/tes-minat` | Kader masuk (biodata lengkap, sebelum onboarding dikirim) | Mengirim jawaban, menghitung skor, menyimpan percobaan, mengembalikan 3 rekomendasi | `jawaban:[{soal_id,opsi_id}]` wajib untuk semua soal aktif; 201 `{data:{rekomendasi:[{minat_id,nama,rumpun}]}}` tanpa skor/bobot; 422 jawaban kurang/tidak valid; 409 `TES_MINAT_TERKUNCI` bila onboarding sudah dikirim |
| Tes Minat | `GET /api/tes-minat/hasil` | Kader pemilik; Fasilitator/Admin melalui detail Kader | Hasil terakhir Tes Minat | 200 `{data:{rekomendasi:[{minat_id,nama,rumpun}], minat_dipilih?, percobaan_ke, dibuat_pada}}`; 404 bila belum ada hasil; Mentor tidak memiliki akses |
| Kader | `GET /api/kader/fasilitator-tersedia` | Kader masuk | Fasilitator aktif dengan kapasitas tersedia | 200 `{data:[{id,nama,beban_aktif,kapasitas,rumpun}]}`; penyaringan cakupan rumpun untuk tampilan dilakukan frontend, validasi pencocokan tetap di server saat kirim |
| Kader | `POST /api/kader/permintaan-pendampingan` | Kader masuk | Mengirim onboarding (tepat 1 minat + Fasilitator) / memilih ulang Fasilitator setelah ditolak | `minat:{minat_id, motivasi, tujuan_awal:[…]}`, `fasilitator_id?`; wajib punya hasil `tes_minat_hasil` terakhir; Fasilitator pilihan harus mencakup rumpun minat; 201 `{data:permintaan}`; 403 `ONBOARDING_REQUIRED` bila biodata belum lengkap; 409 `BELUM_TES_MINAT` bila tes belum selesai; 409 bila ada pendampingan terbuka/aktif; 422 validasi (termasuk lebih dari 1 minat) |
| Pendampingan | `GET /api/pendampingan` | Kader, Fasilitator, Admin (lingkup peran) | Daftar pendampingan | Query `status`, `rumpun`, `minat_id`, `fasilitator_id`, `mentor_id`, `page`, `per_page`; 200 daftar berpaginasi; Kader hanya miliknya, Fasilitator yang ditugaskan, Admin semua |
| Pendampingan | `GET /api/pendampingan/{id}` | Pemilik/lingkup | Detail lengkap: Kader Minat (tunggal), hasil Tes Minat/rekomendasi, 3 penugasan, sesi, siklus minat (rujukan, catatan pertemuan, refleksi, asesmen, tinjauan, `mentor_tersedia`) | 200 `{data:…}`; Resource menyesuaikan peran; `mentor_tersedia` berisi Mentor satu rumpun terurut dengan `minat_sama` lebih dulu, `rumpun`, `minat_keahlian`, dan kontak hanya untuk Fasilitator/Admin; `fasilitator_tersedia` Admin berisi `rumpun`; `tes_minat_hasil` berisi rekomendasi dan minat dipilih untuk Kader/Fasilitator/Admin; Kader tidak menerima kontak Mentor; Mentor tidak memakai endpoint ini |
| Kader | `POST /api/pendampingan/{id}/batalkan` | Kader pemilik (nonaktif) | Batalkan permintaan nonaktif | 200 `{data:pendampingan}`; 409 bila `aktif`/terminal |
| Kader | `POST /api/penugasan/{id}/kirim` | Kader pemilik | Mengirim/menyunting kiriman penugasan | `catatan_kader`, `tautan_bukti?`; 200 `{data:penugasan}`; 409 bila status tidak mengizinkan/terkunci |
| Kader | `PUT /api/sesi/{id}/refleksi` | Kader pemilik | Tambah/sunting refleksi sesi | `isi` (maks. 500); 200; upsert satu refleksi |
| Kader | `PUT /api/rujukan/{id}/refleksi` | Kader terkait | Mengirim/menyunting refleksi & rencana aksi | `isi` (5–500), `rencana_aksi:[{tindakan,tenggat}]` (1–3); 200; 409 bila rujukan belum `selesai` atau siklus terkunci |
| Kader | `POST /api/siklus/{id}/asesmen/{jenis}` | Kader pemilik | Kirim asesmen `awal`/`akhir` | `skor:[{kompetensi_id,skor}]`, `komentar?`; 201; 409 bila belum tersedia/terkunci |
| Kader | `PATCH /api/asesmen/{id}` | Kader pemilik | Sunting asesmen dalam 7 hari | Body skor/komentar; 200; 409 `ASSESSMENT_LOCKED` bila lewat 7 hari/terkunci |
| Kader | `POST /api/kader/minat/{kader_minat_id}/siklus` | Kader pemilik | Memulai siklus minat baru setelah siklus sebelumnya terminal | 201 `{data:siklus}`; 409 bila siklus lama masih aktif/pendampingan tidak aktif |
| Fasilitator | `POST /api/pendampingan/{id}/terima` | Fasilitator dituju | Terima permintaan `menunggu` | 200 `{data:pendampingan}`; kapasitas penuh saat transaksi → 200 dengan status `belum_terhubung`; konflik lain 409 |
| Fasilitator | `POST /api/pendampingan/{id}/tolak` | Fasilitator dituju | Tolak permintaan | `alasan` (5–500); 200 `{data:pendampingan}` |
| Penugasan | `POST /api/pendampingan/{id}/penugasan` | Fasilitator saat ini | Tambah penugasan (maks. 3) | `judul`, `instruksi`, `hasil_diharapkan`, `tenggat`; slot 1–3 otomatis; 201; 422 bila slot penuh/validasi |
| Penugasan | `PATCH /api/penugasan/{id}` | Fasilitator saat ini saat `diberikan` | Sunting penugasan | Body parsial; 200; 409 bila sudah dikirim Kader |
| Penugasan | `DELETE /api/penugasan/{id}` | Fasilitator saat ini saat `diberikan` | Hapus penugasan (membebaskan slot) | 204; 409 bila sudah dikirim |
| Penugasan | `POST /api/penugasan/{id}/terima`, `POST /api/penugasan/{id}/minta-revisi` | Fasilitator saat ini | Tinjau kiriman `dikumpulkan` | Terima: 200 `{data:penugasan}`; revisi: `umpan_balik` (5–500); 200; 409 bila status bukan `dikumpulkan`; saat ketiga diterima `siap_rujukan=true` |
| Sesi | `POST /api/pendampingan/{id}/sesi` | Fasilitator saat ini | Catat sesi | `tanggal_sesi`, `moda`, `topik`, `catatan_pembahasan`, `tindak_lanjut?`, `tanggal_sesi_berikutnya?`; 201 |
| Sesi | `PATCH /api/sesi/{id}` | Fasilitator saat ini | Sunting catatan sesi | Body parsial; 200; 409 bila pendampingan terkunci |
| Rujukan | `POST /api/siklus/{id}/rujukan` | Fasilitator saat ini | Buat rujukan Mentor pada siklus | `mentor_id`, `alasan_kebutuhan`, `catatan_untuk_mentor?`, `persetujuan_kader:true`; Mentor harus aktif dan memiliki minat keahlian di rumpun yang sama dengan siklus; 201; 409 `BELUM_SIAP_RUJUKAN` bila Kader belum siap; 409 duplikat aktif; 422 |
| Rujukan | `POST /api/rujukan/{id}/batal` | Fasilitator saat ini | Batalkan rujukan `menunggu`/`diterima` | `alasan` (5–500); 200; 409 bila terminal |
| Rujukan | `POST /api/rujukan/{id}/terima` | Mentor yang dirujuk | Terima rujukan `menunggu` | 200 `{data:rujukan}` (tanpa kontak Kader); 409 bila status berubah |
| Rujukan | `POST /api/rujukan/{id}/tolak` | Mentor yang dirujuk | Tolak rujukan | `alasan` (5–500); 200; 409 |
| Rujukan | `POST /api/rujukan/{id}/pertemuan` | Mentor yang dirujuk | Tambah catatan pertemuan saat `diterima` | `tanggal_pertemuan`, `catatan`, `tanggal_pertemuan_berikutnya?`; 201; 409 bila bukan `diterima` |
| Rujukan | `PATCH /api/pertemuan/{id}` | Mentor yang dirujuk | Sunting catatan pertemuan saat `diterima` | Body parsial; 200; 409 bila rujukan bukan `diterima` |
| Rujukan | `POST /api/rujukan/{id}/selesai` | Mentor yang dirujuk | Tutup rujukan | `catatan_hasil` (5–1000); 200; 422/409 bila belum ada catatan pertemuan atau belum `diterima` |
| Mentor | `GET /api/rujukan` | Mentor yang dirujuk | Daftar rujukan miliknya | Query `status`, `page`; 200 daftar berpaginasi; konteks Kader tanpa NIM/WA/kontak Kader |
| Mentor | `GET /api/rujukan/{id}` | Mentor yang dirujuk | Detail rujukan, konteks Kader, seluruh catatan pertemuan | 200; tidak ada kontak Kader; tidak ada kolom internal |
| Tinjauan | `POST /api/siklus/{id}/tinjauan/buka` | Fasilitator saat ini | Buka tinjauan akhir siklus | 200; 409 `REVIEW_NOT_READY` dengan daftar syarat: asesmen awal belum ada, `siap_rujukan` false, atau belum ada rujukan selesai yang refleksi & rencana aksi Kader-nya terisi |
| Tinjauan | `POST /api/siklus/{id}/tinjauan/tutup` | Fasilitator saat ini | Tutup tinjauan akhir siklus | `komentar_tinjauan` (5–500), `konfirmasi_tanpa_asesmen_akhir?` (boolean); 200; bila asesmen akhir belum ada dan flag tidak true → 409 `KONFIRMASI_DIPERLUKAN` dengan `meta.alasan="asesmen_akhir_belum_dikirim"` |
| Admin | `GET /api/admin/minat`, `POST /api/admin/minat`, `PATCH /api/admin/minat/{id}` | Admin | Lihat/buat/ubah minat & kompetensi | Body minat: `nama`, `deskripsi`, `rumpun`, `status`, `kompetensi:[{nama,urutan}]`; 200/201/422/409; aktivasi minat mensyaratkan Mentor aktif di rumpunnya; tanpa endpoint hapus |
| Admin | `GET /api/admin/pengguna` | Admin | Daftar pengguna & filter | Query `role`, `status`, `dorman` (0/1), `q`, `page`; 200 daftar berpaginasi; `profil.rumpun` tersedia untuk Fasilitator dan Mentor |
| Admin | `POST /api/admin/pengguna` | Admin | Buat akun non-Kader | `name`, `username`, `email`, `role` (fasilitator/mentor/admin), opsional `rumpun` untuk Fasilitator (bawaan semua rumpun); 201 `{data:{user, password_sementara}}`; 422/409 |
| Admin | `PATCH /api/admin/pengguna/{id}` | Admin | Ubah peran/nama | `name?`, `role?`; 200; 409 bila melanggar kunci termasuk Fasilitator/Mentor terakhir suatu rumpun |
| Admin | `POST /api/admin/pengguna/{id}/reset-sandi` | Admin | Reset kata sandi | 200 `{data:{user, password_sementara}}`; semua sesi pengguna dicabut; `must_change_password=true` |
| Admin | `POST /api/admin/pengguna/{id}/status` | Admin | Nonaktifkan/aktifkan akun | `status` (`aktif`/`nonaktif`); 200; 409 bila ada data penghalang |
| Admin | `GET /api/admin/akun-dorman` | Admin | Daftar akun dorman menunggu keputusan | 200 daftar berpaginasi |
| Admin | `POST /api/admin/akun-dorman/{id}/keputusan` | Admin | Putuskan akun dorman | `keputusan` (`nonaktifkan`/`biarkan`/`aktifkan_kembali`), `catatan?`; 200; 409 bila bukan dorman |
| Admin | `PATCH /api/admin/fasilitator/{id}` | Admin | Atur kapasitas dan cakupan rumpun Fasilitator | `kapasitas` (1–999, ≥ jumlah Kader aktif), `rumpun` opsional array 1–4 rumpun; 200; 422/409; perubahan cakupan ditolak jika membuat rumpun tanpa Fasilitator aktif |
| Admin | `PATCH /api/admin/mentor/{id}` | Admin | Atur profil Mentor | `minat_keahlian:[…]` (minat aktif, cakupan rumpun diturunkan), `jabatan_organisasi?`, `biografi?`, `contact_email?`, `contact_whatsapp?`; 200; 422/409 bila membuat rumpun tanpa Mentor aktif |
| Admin | `GET /api/admin/semester`, `POST /api/admin/semester`, `PATCH /api/admin/semester/{id}`, `POST /api/admin/semester/{id}/aktifkan` | Admin | Kelola & aktifkan semester | `nama`, `tanggal_mulai`, `tanggal_selesai`; 200/201; aktivasi menonaktifkan semester aktif sebelumnya |
| Admin | `POST /api/admin/pendampingan/{id}/tugaskan` | Admin | Tugaskan Fasilitator pada permintaan nonaktif | `fasilitator_id`, `catatan_admin?`; Fasilitator harus memenuhi syarat kapasitas dan cakupan rumpun; 200 status `aktif` dan siklus dibuat; 409/422 |
| Admin | `POST /api/admin/pendampingan/{id}/alihkan` | Admin | Alihkan pendampingan aktif | `fasilitator_id` (berbeda, kapasitas tersedia, cakupan rumpun sesuai), `alasan`; 200; seluruh riwayat tetap |
| Admin | `POST /api/admin/pendampingan/{id}/batalkan` | Admin | Batalkan permintaan nonaktif | `alasan` (5–500); 200 |
| Admin | `POST /api/admin/pendampingan/{id}/akhiri` | Admin | Akhiri pendampingan aktif | `alasan` (5–500); 200; status `diakhiri`, seluruh siklus aktif `diakhiri`, rujukan terbuka dibatalkan, catatan terkunci |
| Dasbor | `GET /api/dasbor` | Kader/Fasilitator/Mentor | Ringkasan beranda sesuai peran | 200 `{data:…}` berisi langkah berikutnya/tanda prioritas; daftar detail diambil dari resource masing-masing |
| Admin | `GET /api/admin/dasbor` | Admin | Kartu, daftar prioritas, indikator; sekaligus memeriksa ambang | Query `semester_id`, `rumpun`, `minat_id`, `fasilitator_id`, `mentor_id`; 200 `{data:…}`; `operasional` memuat `mentor_per_rumpun` dan `mentor_per_minat`; tanpa semester aktif → 200 dengan `semester_aktif:null` |
| Admin | `GET /api/admin/ringkasan-bulanan` | Admin | Ringkasan hanya-baca BO-001–BO-006 | Query `semester_id`; 200 `{data:{indikator:[…], sumber:[…]}}`; mencatat `dasbor_dibuka` di `peristiwa_analitik` |
| Admin | `GET /api/admin/ekspor/{dataset}` | Admin | Unduh CSV | `dataset` ∈ {`akun`,`pendampingan`,`penugasan`,`sesi`,`rujukan`,`pertemuan`,`asesmen`}; filter sama dasbor; 200 `text/csv` + `Content-Disposition`; 403 non-Admin |
| Notifikasi | `GET /api/notifikasi` | Semua masuk | Daftar notifikasi milik sendiri | Query `page`, `per_page`; 200 daftar berpaginasi, terbaru dulu |
| Notifikasi | `GET /api/notifikasi/ringkasan` | Semua masuk | Jumlah belum dibaca (polling 60 detik) | 200 `{data:{belum_dibaca: n}}` |
| Notifikasi | `POST /api/notifikasi/{id}/baca`, `POST /api/notifikasi/baca-semua` | Semua masuk | Tandai dibaca (idempoten) | 200 `{data:{belum_dibaca: n}}`; 403/404 untuk notifikasi bukan miliknya |
| Kesehatan | `GET /up` | Publik | Health check untuk pemantauan | 200 teks/JSON status aplikasi & DB |

> **Catatan kontrak terima permintaan:** Bila Fasilitator menekan Terima tetapi kapasitas penuh atau cakupan rumpun tidak sesuai saat transaksi berjalan, backend mengubah status menjadi `belum_terhubung` dan mengembalikan 200 dengan Resource pendampingan berstatus `belum_terhubung` (frontend menampilkan pesan bahwa permintaan dialihkan ke Admin). Konflik status lain (mis. sudah ditolak) memakai 409 `STATE_CONFLICT`.
>
> **Catatan gerbang onboarding:** `POST /api/kader/permintaan-pendampingan` hanya boleh dipanggil setelah `PUT /api/kader/biodata` berhasil dan memiliki hasil `tes_minat_hasil` terakhir. Kader yang sudah memiliki pendampingan `menunggu`/`belum_terhubung`/`aktif` tidak dapat mengirim onboarding baru. Setelah pendampingan `ditolak`, Kader dapat memanggil endpoint yang sama dengan `fasilitator_id` baru (tanpa mengirim ulang minat) untuk membuat permintaan baru. Body `minat` adalah objek tunggal; array berisi lebih dari satu minat ditolak 422.
>
> **Catatan Tes Minat:** `GET /api/tes-minat` hanya mengembalikan soal dan opsi aktif tanpa bobot. `POST /api/tes-minat` menerima jawaban seluruh soal aktif, menghitung skor di server, menyimpan percobaan baru, dan mengembalikan 3 rekomendasi minat aktif. Kader dapat mengulang sebelum onboarding dikirim; `POST /api/tes-minat` ditolak 409 `TES_MINAT_TERKUNCI` setelah onboarding dikirim atau untuk Kader yang sudah onboard sebelum fitur berlaku. Bank soal MVP berasal dari `TesMinatSeeder`; belum ada endpoint Admin untuk mengelola soal.

### Kontrak Detail
- **Format respons:** resource tunggal `{ "data": { … } }`; daftar `{ "data": [ … ], "meta": { "current_page": 1, "last_page": 1, "per_page": 20, "total": 0 } }`. Aksi tanpa isi boleh 204.
- **Paginasi & filter:** `page` (bawaan 1), `per_page` (bawaan 20, maks. 100); daftar default terbaru lebih dulu, katalog diurutkan rumpun lalu nama. Filter tidak valid → 422.
- **Format galat:** selalu JSON. Validasi 422: `{ "message": "…", "code": "VALIDATION_FAILED", "errors": { "nama_kolom": ["pesan"] } }`. Galat lain: `{ "message": "…", "code": "KODE", "errors": {}, "meta": { … } }` (meta opsional).
- **Kode galat penting:** `INVALID_CREDENTIALS` (401), `PASSWORD_CHANGE_REQUIRED` (403), `ONBOARDING_REQUIRED` (403), `FORBIDDEN` (403), `NOT_FOUND` (404), `STATE_CONFLICT` (409), `BELUM_TES_MINAT` (409), `TES_MINAT_TERKUNCI` (409), `BELUM_SIAP_RUJUKAN` (409), `REFERRAL_NOT_DONE` (409), `KONFIRMASI_DIPERLUKAN` (409), `ASSESSMENT_LOCKED` (409), `REVIEW_NOT_READY` (409), `CSRF_TOKEN_MISMATCH` (419), `VALIDATION_FAILED` (422), `RATE_LIMITED` (429), `SERVER_ERROR` (500), `SERVICE_UNAVAILABLE` (503).
- **Konkurensi:** aksi status mengunci baris dan memeriksa ulang status; bila sudah berubah → 409 `STATE_CONFLICT` dengan pesan "Data sudah berubah. Muat ulang halaman lalu coba lagi." Kapasitas dan cakupan rumpun diperiksa terhadap baris Fasilitator; slot penugasan unik (1–3) dan siklus/rujukan aktif dilindungi indeks unik.
- **Privasi Respons:** Resource JSON untuk Kader tidak pernah memuat `contact_email`/`contact_whatsapp` Mentor atau field sensitif lain; Resource rujukan untuk Kader memuat seluruh catatan pertemuan, catatan hasil, refleksi & rencana aksi miliknya. Resource rujukan untuk Fasilitator/Admin memuat kontak Mentor; untuk Mentor memuat konteks Kader tanpa NIM/WA Kader. Hasil Tes Minat (`rekomendasi`, minat dipilih) hanya disertakan pada Resource untuk Kader, Fasilitator saat ini, dan Admin; Mentor tidak menerima hasil tes. Bobot soal (`tes_minat_opsi_bobot`) tidak pernah disertakan pada Resource/response API mana pun. Tidak ada field catatan internal pada Resource mana pun.
- **Idempotensi:** tandai notifikasi dibaca memakai `UPDATE ... WHERE user_id = ? AND id = ? AND dibaca_pada IS NULL` (idempoten); formulir onboarding dilindungi `pendampingan.open_key` dan transaksi; `POST /api/pendampingan/{id}/terima` kedua pada status selain `menunggu` → 409; pengiriman penugasan pada status yang tidak mengizinkan → 409; penutupan rujukan kedua → 409.
- **Ekspor:** `GET /api/admin/ekspor/{dataset}` mengembalikan `text/csv; charset=UTF-8` + `Content-Disposition: attachment; filename="ekspor_{dataset}_{YYYYMMDD-HHmm}.csv"`. Frontend memakai Axios `responseType: 'blob'`; nama berkas dibaca dari header (fallback nama bawaan). Bila tidak ada data, backend tetap mengirim CSV berisi baris judul kolom.
- **Kesalahan jaringan FE:** TanStack Query melakukan retry terbatas (1×) untuk GET idempoten; mutasi tidak di-retry otomatis kecuali pengguna mengulang.

### Peristiwa, Pekerjaan Latar, & Integrasi
- **Peristiwa domain backend (sinkron setelah commit):** `TesMinatDikirim`, `PendampinganDiajukan`, `PendampinganDiterima`, `PendampinganDitolak`, `PendampinganDitugaskan`, `PendampinganDialihkan`, `PendampinganDibatalkan`, `PendampinganDiakhiri`, `SiklusMinatDibuat`, `SiklusMinatSelesai`, `SiklusMinatDiakhiri`, `SiklusMinatBaruDimulai`, `PenugasanDibuat`, `PenugasanDisunting`, `PenugasanDihapus`, `PenugasanDikirim`, `PenugasanDirevisi`, `PenugasanDiterima`, `SiapRujukanDitetapkan`, `RujukanDibuat`, `RujukanDiterima`, `RujukanDitolak`, `RujukanDiselesaikan`, `RujukanDibatalkan`, `PertemuanMentorDicatat`, `PertemuanMentorDisunting`, `RefleksiKaderDisimpan`, `TinjauanDibuka`, `AsesmenDikirim`. Listener menulis `notifikasi` (kecuali `TesMinatDikirim` hanya mencatat analitik), riwayat, dan audit terkait.
- **Tugas terjadwal (`pemeliharaan:harian`):** berjalan 00:15 WIB setiap hari (cron `* * * * * php artisan schedule:run` di `backend/`), membuat notifikasi ambang Admin (permintaan `menunggu` >3 hari, `belum_terhubung` >7 hari, penugasan <3 setelah 14 hari sejak pendampingan aktif, penugasan lewat tenggat belum `diterima`, tanpa sesi >30 hari, rujukan `menunggu` >3 hari kerja), menandai akun dorman (6 bulan kalender) beserta notifikasinya. Pemeriksaan ambang yang sama juga dipicu saat Admin memuat `/api/admin/dasbor`; deduplikasi mencegah notifikasi ganda.
- **Polling frontend:** `GET /api/notifikasi/ringkasan` setiap 60 detik saat pengguna masuk; pusat notifikasi memuat daftar saat dibuka. Tidak ada WebSocket/SSE.
- **Tanpa webhook keluar** pada MVP; PR-011 (WhatsApp/kalender) di luar cakupan.

---

## 6. Keamanan & Privasi

- **Autentikasi (cookie Sanctum SPA):** `POST /api/login` memakai username + kata sandi; hashing Argon2id (bcrypt hanya cadangan bila ekstensi Argon2id tidak tersedia, diputuskan saat penyiapan server); regenerasi ID sesi saat login. Cookie sesi `HttpOnly`, `Secure` (produksi), `SameSite=Lax`; masa idle 120 menit; tidak ada "ingat saya". Frontend tidak menyimpan token/sesi di `localStorage`/`sessionStorage`.
- **Gerbang akses:** setelah login, urutan pemeriksaan backend: `must_change_password` (403 `PASSWORD_CHANGE_REQUIRED`) lalu onboarding Kader (403 `ONBOARDING_REQUIRED`) dengan tahapan biodata → Tes Minat → orientasi minat/Fasilitator. Endpoint Tes Minat hanya dapat diakses setelah biodata lengkap; `POST /api/tes-minat` terkunci (409 `TES_MINAT_TERKUNCI`) setelah onboarding dikirim; hasil Tes Minat hanya untuk Kader pemilik, Fasilitator saat ini, dan Admin. Frontend juga mengarahkan pengguna, tetapi backend tetap penentu.
- **CSRF:** cookie `XSRF-TOKEN` dibaca Axios dan dikirim sebagai `X-XSRF-TOKEN`; backend memakai middleware CSRF Sanctum untuk rute stateful. Frontend memanggil `/sanctum/csrf-cookie` sebelum login dan setelah logout; 419 ditangani dengan menyegarkan cookie dan mengulang sekali. `SANCTUM_STATEFUL_DOMAINS` mencakup domain frontend; pada produksi same-origin nilai ini mencakup host aplikasi.
- **Same-origin & CORS:** default produksi satu origin (Nginx); tidak ada CORS. Bila frontend dipindah ke subdomain terpisah, wajib mengatur `config/cors.php` (`supports_credentials=true`, origin eksplisit), domain cookie, dan `SANCTUM_STATEFUL_DOMAINS`; jangan memakai wildcard `*`.
- **Pendaftaran & pembuatan akun:** pendaftaran mandiri Kader (`POST /api/register`) memvalidasi username unik dan kekuatan password dengan pembatasan laju per IP; pelengkapan biodata (`PUT /api/kader/biodata`) memvalidasi email dan NIM unik; akun non-Kader hanya dibuat Admin dengan username, email, dan kata sandi sementara acak 12 karakter yang dikembalikan sekali dalam respons pembuatan/reset sandi (tidak di log/audit); `must_change_password=true` memaksa ganti sandi. Reset sandi Admin dan penonaktifan akun mencabut semua sesi pengguna dengan menghapus baris `sessions` miliknya.
- **Otorisasi:** middleware peran + Laravel Policy per model; query selalu dibatasi pemilik/relasi (Kader → `kader_id = auth()->id()`; Fasilitator → `pendampingan.fasilitator_id = auth()->id()` saat ini; Mentor → `mentor_id = auth()->id()`; Admin → semua). Setiap resource/aksi memeriksa izin di server; frontend hanya menyembunyikan menu/aksi sebagai kenyamanan. Setiap rekaman yang dialihkan dicek kepemilikan `fasilitator_id` saat ini. Resource rujukan untuk Kader tidak pernah memuat kontak Mentor; seluruh catatan pertemuan dikirim hanya untuk rujukan milik Kader tersebut. Hasil Tes Minat hanya dapat diakses Kader pemilik, Fasilitator saat ini, dan Admin; Mentor tidak dapat mengaksesnya, dan bobot soal tidak pernah dikirim ke klien.
- **Data Protection:** HTTPS di Cloudflare (Full Strict) hingga origin; enkripsi kolom kontak Mentor dan nomor WhatsApp Kader dengan cast terenkripsi Laravel (AES-256-CBC, kunci `APP_KEY`); enkripsi disk/volume VPS bila tersedia dari penyedia; cadangan terenkripsi (GPG/age) dan disimpan terpisah; kontak Mentor tidak pernah ada di Resource JSON untuk Kader, dasbor Kader, notifikasi Kader, atau ekspor non-Admin; data yang dibagikan ke Mentor terbatas pada konteks rujukan.
- **Keamanan frontend:** React meng-escape keluaran; larangan `dangerouslySetInnerHTML` untuk data pengguna; CSP melarang skrip inline yang tidak diizinkan (nonce/hash bila perlu), `frame-ancestors 'none'`, `object-src 'none'`; hanya variabel `VITE_*` publik yang boleh masuk build (tanpa rahasia); tidak menyimpan data pribadi di penyimpanan lokal; cache TanStack Query dibersihkan saat logout; dependensi dikunci `package-lock.json` dan diperbarui berkala; source map produksi tidak dipublikasikan.
- **Validasi & OWASP:** validasi server via Form Request; mass assignment dibatasi `$fillable`; SQL injection dicegah Eloquent/binding; rate limit login 5/menit per username+IP, daftar 5/jam per IP, aksi tulis 60/menit per pengguna (termasuk kirim Tes Minat), ekspor 10/jam per Admin; header keamanan (`X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options`, CSP); tidak ada unggahan berkas (tautan bukti divalidasi http/https); log tidak memuat kata sandi, token, atau kontak Mentor.
- **Audit:** `catatan_audit` untuk perubahan Admin (peran, status akun, katalog, kompetensi, kapasitas, profil Mentor, penugasan/pengalihan/pengakhiran, semester, keputusan dorman), reset sandi, dan ekspor; menyimpan aktor, waktu, nilai sebelum/sesudah yang relevan tanpa rahasia.
- **Privasi & UU PDP No. 27/2022:** data disimpan tanpa penghapusan otomatis; akun dorman ditandai dan diberi notifikasi ke Admin untuk diputuskan; pemberitahuan privasi dan mekanisme persetujuan Kader tercatat pada data rujukan (`persetujuan_kader_at`); catatan pertemuan Mentor tidak memiliki kolom internal/rahasia; permintaan penghapusan data ditangani manual oleh Admin sesuai kebijakan Pengurus.
- **Kontrol penyalahgunaan:** sesi disimpan di basis data; `throttle` per rute; pembatasan percobaan gagal; pencatatan IP/agen pengguna di sesi; `POST /api/logout` menghapus sesi aktif dan meregenerasi token CSRF.

---

## 7. Kinerja, Skalabilitas & Keandalan

| Kebutuhan | Target | Cara Mencapai / Memverifikasi |
|-----------|--------|-------------------------------|
| Muat awal SPA | < 2 detik pada 4G; LCP < 2,5 detik | Vite code splitting per rute/peran (lazy), aset statis terkompresi lewat Cloudflare, font lokal WOFF2 `font-display: swap`, ikon SVG; uji Lighthouse perangkat mobile |
| Ukuran bundel awal | JS awal ≤ 250 KB gzip, CSS ≤ 40 KB gzip | Analisis bundel Vite, impor dinamis halaman Admin; hindari pustaka berat |
| Latensi API | p95 < 500 ms | Indeks, query terarah, API Resource tanpa N+1 (eager loading), cache konfigurasi/rute; ukur log lambat dan uji beban dasar |
| Dasbor | Respons API < 1 detik & render < 1,5 detik | Kueri agregat dengan indeks tanggal/status, batasi rentang periode, hindari N+1; uji dengan 150 Kader/10.000 sesi |
| Kapasitas data | 500 akun, 150 Kader aktif, 50 Fasilitator, 40 Mentor, 20 minat, 10.000 sesi | Skema terindeks; VPS 2 vCPU/2–4 GB; benchmark k6 API dan seed data |
| Ketersediaan | 99% per semester | VPS dengan Nginx/PHP-FPM/MySQL di bawah pemantauan ketersediaan eksternal (`/up`, `/`); jadwal pemeliharaan di luar jam sibuk |
| Pemulihan | RPO ≤ 24 jam, RTO ≤ 24 jam | Cadangan harian 02:00 WIB + salinan mingguan; uji pemulihan sebelum peluncuran dan berkala |
| Konkurensi | 50 pengguna aktif bersamaan | Pekerja PHP-FPM cukup (mulai 4–6 pekerja), sesi basis data; uji asap dengan k6 |

- **Cache backend:** `config:cache`, `route:cache`, `view:cache` (bila diperlukan); cache daftar minat aktif/kompetensi (diinvalidasi saat Admin mengubah katalog); tidak ada cache respons API terautentikasi.
- **Cache frontend:** TanStack Query menyimpan data di memori dengan `staleTime` pendek (mis. katalog 5 menit; detail 30 detik; notifikasi refetch 60 detik); invalidasi eksplisit setelah mutasi. Tidak memakai localStorage untuk data API. Aset statis ber-hash di-cache Cloudflare jangka panjang; `index.html` tidak di-cache lama (harus revalidasi).
- **Mode kegagalan:** API/basis data mati → frontend menampilkan pesan galat + tombol coba lagi (tidak menampilkan data lama sebagai baru); cron gagal → notifikasi ambang tetap diperiksa saat Admin memuat `/api/admin/dasbor` (cadangan); notifikasi gagal ditulis → aksi utama tetap berhasil dan kegagalan dicatat di log; Cloudflare gangguan → DNS dapat diarahkan sementara ke origin (prosedur manual); frontend statis tetap tersaji dari Nginx.
- **Batas MVP:** tanpa Redis/antrean; batas ini cukup untuk skala percontohan. Bila pengguna/trafik meningkat jauh (mis. >1.000 akun aktif atau ekspor/notifikasi berat), tambahkan antrean basis data/Redis dan pekerja tanpa mengubah kontrak API. Batas aman antrean sinkron saat ini sekitar 500 akun aktif.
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
│   │   ├── features/            # auth, onboarding, tes minat, penugasan, siklus, rujukan, pertemuan, refleksi, asesmen, admin
│   │   ├── lib/                 # apiClient (Axios), csrf, format tanggal, tipe, data tes minat
│   │   └── pages/               # layar S-000…S-020, S-002B/S-002C (termasuk LandingPage)
│   ├── .env.example             # hanya variabel VITE_* publik
│   └── package.json
└── backend/                     # REST API Laravel
    ├── app/                     # Controllers/Api, Requests, Resources, Policies, Actions, Models, Console
    ├── database/migrations/     # skema MySQL 8 (UUID, generated column unik, CHECK)
    ├── database/seeders/        # KatalogSeeder (20 minat), TesMinatSeeder (20 soal) & DatabaseSeeder (demo lokal)
    ├── routes/api.php           # rute /api
    ├── routes/console.php       # jadwal pemeliharaan:harian 00:15 WIB
    ├── tests/Feature/           # uji API (auth, RBAC, transaksi, notifikasi, ekspor)
    ├── .env.example
    └── composer.json
```

> Struktur folder sudah ada di repositori. Kode backend dan frontend saat ini sudah mengimplementasikan aturan sampai TSD v0.8 (termasuk cakupan rumpun Fasilitator dan pencocokan Mentor per rumpun). Aturan baru TSD v0.9 (Tes Minat wajib dan tepat 1 minat per Kader) belum diterapkan dan harus disesuaikan setelah dokumen disetujui.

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
2. Backend: tarik rilis, `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan db:seed --class=KatalogSeeder --force` dan `php artisan db:seed --class=TesMinatSeeder --force` bila perlu, `php artisan optimize`, restart PHP-FPM.
3. Frontend: salin `frontend/dist` hasil CI ke direktori rilis statis; pastikan `index.html` tidak ter-cache lama; bersihkan cache Cloudflare untuk `index.html` bila perlu.
4. Nonaktifkan mode pemeliharaan; cek kesehatan `/up`, halaman `/`, login Admin, satu aksi API (onboarding, penugasan, siklus).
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
| Unit frontend | Komponen murni, helper format tanggal/angka, skema Zod (onboarding, tes minat, penugasan, rencana aksi), guard peran & onboarding | Vitest + React Testing Library |
| Integrasi frontend | Halaman dengan MSW: guard onboarding (biodata → tes → orientasi), layar Tes Minat & hasil rekomendasi, form & galat 422, state loading/kosong/galat, alur CSRF/419, polling notifikasi, unduhan blob | Vitest + RTL + MSW |
| Unit/fitur backend | Aturan domain (penilaian Tes Minat deterministik, tie-break, percobaan terakhir, gate `BELUM_TES_MINAT`/`TES_MINAT_TERKUNCI`, tepat 1 minat, kapasitas dan cakupan rumpun Kader, satu pendampingan terbuka per Kader, 3 penugasan, `siap_rujukan`, gerbang rujukan, beberapa catatan pertemuan, refleksi & rencana aksi, prasyarat tinjauan, siklus baru tanpa penugasan ulang, kelayakan katalog per rumpun, pencocokan Mentor per rumpun dengan prioritas minat sama, penjagaan Mentor/Fasilitator terakhir per rumpun, asesmen, rumus indikator, ambang waktu), endpoint API, Policy/RBAC, transaksi konkurensi, notifikasi & deduplikasi, perintah harian, ekspor CSV, proxy feed berita publik & cache | Pest/PHPUnit + MySQL test |
| Kontrak | Bentuk JSON sesuai TSD (`data/meta`, nama field `snake_case`, kode galat), Resource tidak memuat kontak Mentor untuk Kader tetapi memuat seluruh catatan pertemuan, bobot Tes Minat tidak pernah muncul di respons API, tipe TypeScript selaras | Pest feature test + MSW handler/tes tipe |
| End-to-End | Alur utama 4 peran lintas frontend + backend nyata: daftar → biodata → Tes Minat → rekomendasi → pilih 1 minat + Fasilitator → terima → 3 penugasan → rujukan Mentor → beberapa catatan pertemuan → refleksi & rencana aksi → asesmen akhir → tutup siklus → siklus baru → dasbor Admin → ekspor; viewport 390×844 & 1366×768 | Playwright (Chromium) |
| Keamanan/akses | IDOR lintas peran via API, gerbang onboarding & Tes Minat, akses data Fasilitator lama setelah pengalihan, hasil Tes Minat tidak dapat diakses Mentor, bobot soal tidak bocor, kontak Mentor tidak pernah ada di respons Kader, CSRF tanpa token ditolak 419, rate limit, XSS/CSP, pengecekan OWASP manual | Pest + daftar periksa OWASP |
| Beban/kinerja | 500 akun, 150 Kader, 50 Fasilitator, 40 Mentor, 10.000 sesi; endpoint kunci (login, onboarding, penugasan, terima, catatan pertemuan, sesi, dasbor, ekspor); Lighthouse frontend | k6 + seed data + log waktu kueri |

- **Data uji:** factory Laravel untuk backend (termasuk factory Soal Tes Minat, Opsi, Bobot, Hasil Tes Minat, Kader Minat, Siklus Minat, Penugasan, Catatan Pertemuan); MSW handler untuk frontend; seeder khusus pengujian; tidak pernah memakai data pribadi produksi; katalog uji memakai 20 minat PRD Lampiran A dan bank soal uji 20 soal.
- **Gerbang mutu CI:** frontend lint + typecheck + Vitest + build lulus; backend Pint + Larastan level 6 + Pest lulus; seluruh TC FSD kritis (TC-001–TC-013) tercakup otomatis atau daftar periksa UAT. Target cakupan baris domain ≥ 70%.
- **Uji khusus backend:** jawaban tes tidak lengkap/opsi tidak valid; skor dan tie-break 3 rekomendasi; percobaan terakhir dipakai; submit tes setelah onboarding 409 `TES_MINAT_TERKUNCI`; onboarding tanpa hasil tes 409 `BELUM_TES_MINAT`; lebih dari satu minat ditolak; Kader onboarding lama dikecualikan; hasil tes tidak dapat diakses Mentor; bobot tidak muncul di respons; dua `POST /api/pendampingan/{id}/terima` bersamaan; dua penerimaan pada slot kapasitas Kader terakhir; pengalihan bersamaan dengan penutupan siklus; permintaan onboarding ganda; penugasan ke-4 pada slot penuh; pengiriman penugasan setelah status terkunci; dua rujukan aktif ke Mentor sama pada siklus sama; catatan pertemuan saat rujukan belum/sudah tidak `diterima`; penutupan rujukan tanpa catatan pertemuan; refleksi sebelum rujukan selesai; pembukaan tinjauan tanpa rujukan selesai/refleksi; penutupan siklus dengan rujukan terbuka lain (auto-cancel); dua siklus aktif untuk Kader–minat sama; siklus baru setelah selesai tanpa penugasan baru; notifikasi dibaca ganda; fallback berita; pencocokan Mentor satu rumpun dan urutan prioritas minat sama; penjagaan pelepasan cakupan rumpun Fasilitator dan Mentor; aktivasi minat berdasarkan Mentor rumpun; ringkasan `mentor_per_rumpun` di dasbor.
- **Uji khusus frontend:** gerbang onboarding (biodata → tes minat → orientasi; redirect sebelum selesai; dasbor terbuka setelah onboarding dikirim), layar Tes Minat (progres, semua soal wajib, ulangi tes, hasil 3 rekomendasi tanpa skor), form pemilihan tepat satu minat dengan penanda rekomendasi dan penyaringan cakupan rumpun Fasilitator, halaman 3 penugasan (penghitung x/3, revisi, tautan bukti), timeline catatan pertemuan, form refleksi + 1–3 langkah rencana aksi, tombol buat rujukan nonaktif bila belum `siap_rujukan`, tombol buka tinjauan dengan syarat yang kurang, tombol mulai siklus baru, penanganan 401/403 `PASSWORD_CHANGE_REQUIRED`/403 `ONBOARDING_REQUIRED`/409 `BELUM_TES_MINAT`/409 `TES_MINAT_TERKUNCI`/409/419/422, polling notifikasi, unduhan CSV blob, serta memastikan tidak ada field kontak Mentor pada data Kader.
- **Uji rumus dasbor:** fixture dengan angka yang dihitung manual (termasuk penyebut 0 → tampil "—") untuk memastikan FS008-R3–R8 sesuai.

---

## 11. Risiko Teknis & Pertanyaan Terbuka

### Risiko Teknis

| Risiko | Kemungkinan | Dampak | Mitigasi |
|--------|-------------|--------|----------|
| Ketidaksesuaian kontrak frontend–backend | Sedang | Tinggi | Kontrak TSD sebagai acuan; tipe TypeScript `snake_case`; uji kontrak/MSW dan Pest; perubahan kontrak mengubah TSD + kedua sisi sekaligus |
| Kode dan data lama belum sesuai aturan TSD v0.9 (Tes Minat wajib, tepat 1 minat) | Tinggi | Sedang | Rencanakan migrasi v0.9: backup, buat tabel tes minat, konsolidasi `kader_minat` menjadi satu baris per Kader, seed `TesMinatSeeder`, rilis backend lebih dulu, uji regresi FSD |
| Rekomendasi Tes Minat bias atau tidak relevan | Sedang | Sedang | Bank soal awal ditinjau Bidang Perkaderan; rekomendasi hanya saran; Kader dapat mengulang; tampilkan tanpa skor; evaluasi sebaran rekomendasi saat percontohan |
| Perpindahan paksa Kader dengan lebih dari satu minat lama ke satu minat | Sedang | Sedang | Jika data nyata ada, Admin memilih minat utama per Kader sebelum unique `kader_minat.kader_id` dipasang; bila data masih demo, reset + seed; backup sebelum migrasi |
| Salah konfigurasi cookie/CSRF/419 | Sedang | Tinggi | Default satu origin; uji login/logout/CSRF di local proxy dan produksi; intersep 419 menyegarkan cookie dan mengulang sekali; checklist rilis |
| Dua artefak rilis tidak sinkron (backend baru, frontend lama) | Sedang | Sedang | Kontrak kompatibel mundur; rilis backend dulu; nomor versi build frontend dicatat di log/health; rollback terpisah |
| XSS membaca cookie `XSRF-TOKEN` (cookie sesi tetap HttpOnly) | Rendah | Sedang | CSP ketat; larangan `dangerouslySetInnerHTML`; escape React; validasi input; dependensi terkunci; tidak menyimpan PII di localStorage |
| Balapan kapasitas Kader saat aksi bersamaan | Rendah | Tinggi | Transaksi + `SELECT … FOR UPDATE` pada profil Fasilitator + indeks unik `open_key` + uji konkurensi khusus |
| Dua siklus aktif atau dua rujukan aktif untuk pasangan yang sama | Rendah | Sedang | Indeks unik `siklus_minat.active_key` dan `rujukan_mentor.active_key` + transaksi + uji khusus |
| Penugasan ke-3/ke-4, revisi, atau `siap_rujukan` tidak konsisten akibat balapan | Rendah | Sedang | Transaksi + unique `(pendampingan_id, slot)` + hitung ulang status dalam transaksi + uji konkurensi |
| Catatan pertemuan/refleksi tetap dapat diubah setelah siklus ditutup | Rendah | Sedang | Pemeriksaan status siklus di server pada setiap aksi + uji regresi; UI read-only |
| Kontak Mentor bocor lewat respons API, ekspor, atau log | Rendah | Tinggi | Field terenkripsi, Resource/Policy ketat (tidak pernah dikirim ke Kader), uji kontrak, audit ekspor, larangan log PII |
| Catatan pertemuan atau refleksi Kader terlalu panjang/berulang membuat UI berat | Sedang | Rendah | Batas panjang kolom, pagination, urut tanggal; tanpa unggah berkas |
| Frontend membengkak di 4G | Sedang | Sedang | Code splitting per rute/peran, anggaran bundel, audit Lighthouse, TanStack Query caching, aset statis Cloudflare |
| Satu VPS menjadi titik kegagalan tunggal | Sedang | Tinggi | Pencadangan harian terenkripsi + salinan terpisah, uji pemulihan, pemantau ketersediaan, prosedur pemulihan; opsi peningkatan paket |
| Cron tidak berjalan sehingga notifikasi ambang/dorman tidak terbentuk | Sedang | Sedang | Pemeriksaan ambang juga dipicu saat Admin memuat `/api/admin/dasbor`; pantau denyut cron; dokumentasi cron di panduan operasional |
| Tidak ada email/WhatsApp membuat pengguna melewatkan notifikasi | Sedang | Sedang | Pusat notifikasi + polling 60 detik di bilah atas, langkah berikutnya di dasbor, peringatan Admin; WhatsApp masuk P2 |
| Ketergantungan pada satu pemelihara | Sedang | Sedang | Dokumentasi TSD/panduan operasional, skrip penerapan & pencadangan, akses Cloudflare/VPS di pengelola sandi, tunjuk Admin cadangan |

### Keputusan yang Perlu Dikonfirmasi Sebelum Implementasi
- [x] Pemisahan frontend/backend: React + Vite + TypeScript di `frontend/`, Laravel REST API + MySQL 8 di `backend/`, satu repositori, autentikasi cookie Sanctum + CSRF.
- [x] Aturan bisnis: Opsi B (satu Kader satu Fasilitator dengan cakupan rumpun), setiap rumpun memiliki sedikitnya satu Fasilitator dan satu Mentor aktif, 3 penugasan per Kader sekali, pencocokan Mentor per rumpun dengan prioritas minat keahlian persis, catatan pertemuan Mentor berulang yang dapat dibaca Kader, refleksi & rencana aksi, serta syarat penutupan siklus (rujukan selesai + refleksi terisi).
- [x] Aturan v0.9: Tes Minat wajib berupa tes minat/kecenderungan dengan bank soal awal 20 soal pilihan ganda melalui seeder (pengelolaan Admin direncanakan kemudian), bobot dinilai di backend, rekomendasi 3 minat teratas sebagai saran, boleh diulang sebelum onboarding dikirim, hasil dapat dilihat Kader/Fasilitator saat ini/Admin (bukan Mentor); Kader memilih tepat 1 minat.
- [ ] Konfirmasi penerapan produksi **satu origin Nginx** (default TSD) atau frontend di subdomain terpisah (memerlukan CORS + pengaturan domain cookie + `SANCTUM_STATEFUL_DOMAINS`). — Penanggung jawab: Pemohon/Pemelihara, sebelum implementasi
- [ ] Konfirmasi penyedia VPS dan batas anggaran (spesifikasi minimum 2 vCPU / 2–4 GB RAM / 40 GB SSD; pencadangan terpisah) setelah proposal disetujui. — Penanggung jawab: Pemohon/Pengurus, sebelum penyiapan server

---

## 12. Ketertelusuran

| Kebutuhan PRD | Komponen / Keputusan Teknis | Referensi FSD |
|---------------|-----------------------------|---------------|
| PR-001 | Frontend: halaman daftar, lengkapi biodata, onboarding (`frontend/src/features/auth`, `onboarding`); Backend: `AuthController`, `KaderController`, `POST /api/kader/permintaan-pendampingan` (tepat 1 minat), cakupan rumpun Fasilitator, gerbang `ONBOARDING_REQUIRED` + `BELUM_TES_MINAT`, tabel `users`, `kader_profiles`, `facilitator_profiles.rumpun`, `kader_minat` (unik `kader_id`), `pendampingan`; TR-004, TR-005, TR-007 | FS-001, FS-013 |
| PR-013 | Frontend: layar Tes Minat & hasil rekomendasi (`frontend/src/features/tes-minat`), penanda rekomendasi di Orientasi Minat; Backend: endpoint `GET/POST /api/tes-minat`, `GET /api/tes-minat/hasil`, penilaian bobot di `TesMinatService`, gerbang `BELUM_TES_MINAT`/`TES_MINAT_TERKUNCI`, tabel `tes_minat_soal`, `tes_minat_opsi`, `tes_minat_opsi_bobot`, `tes_minat_hasil`, `TesMinatSeeder`; TR-012 | FS-013 |
| PR-002 | Frontend: beranda/antrean Fasilitator, aksi terima/tolak/pilih ulang; Backend: layanan Pencocokan (transaksi, row lock profil Fasilitator, `open_key` unik per Kader, cek cakupan rumpun), endpoint penerimaan/penolakan/penugasan/pengalihan/pengakhiran, pembuatan siklus minat; TR-005 | FS-002 |
| PR-003 | Frontend: komponen Rencana Pengembangan (3 penugasan), form kirim & tinjau; Backend: endpoint penugasan, `penugasan_kader` (slot 1–3), `penugasan_riwayat`, `kader_profiles.siap_rujukan`; TR-005 | FS-003 |
| PR-004 | Frontend: linimasa sesi & refleksi; Backend: endpoint sesi, tabel `catatan_sesi`, `refleksi_sesi` (melekat pada pendampingan) | FS-004 |
| PR-005 | Frontend: form/detail rujukan dengan pilihan Mentor satu rumpun dan prioritas minat sama, linimasa catatan pertemuan, form refleksi & rencana aksi (Kader tanpa kontak Mentor); Backend: endpoint rujukan/pertemuan/refleksi, validasi Mentor satu rumpun, tabel `rujukan_mentor`, `rujukan_riwayat`, `catatan_pertemuan_mentor`, `refleksi_rujukan`, enkripsi kontak + Resource per peran; TR-009 | FS-005 |
| PR-006 | Frontend: asesmen, tinjauan, perbandingan, mulai siklus baru; Backend: endpoint siklus/asesmen/tinjauan, tabel `siklus_minat`, `asesmen`, `asesmen_skor`, syarat penutupan, auto-cancel rujukan terbuka; TR-004, TR-005 | FS-006 |
| PR-007 | Frontend: halaman Admin (pengguna, katalog, kapasitas dan cakupan rumpun Fasilitator, Mentor, semester); Backend: endpoint `/api/admin/*`, `minat`, `kompetensi`, `facilitator_profiles.rumpun`, `mentor_profiles`, `mentor_minat`, `semester`, `catatan_audit`; TR-005 | FS-007 |
| PR-008 | Frontend: dasbor per peran (TanStack Query); Backend: endpoint `/api/dasbor`, `/api/admin/dasbor`, `/api/admin/ringkasan-bulanan`, kueri agregat + `peristiwa_analitik`; TR-008 | FS-008 |
| PR-009 | Frontend: lonceng notifikasi & pusat notifikasi (polling 60 detik); Backend: `notifikasi`, listener peristiwa (termasuk penugasan, catatan pertemuan, refleksi), `pemeliharaan:harian`; TR-006 | FS-009 |
| PR-010 | Frontend: unduhan blob CSV; Backend: `GET /api/admin/ekspor/{dataset}` streaming (termasuk dataset penugasan dan pertemuan), audit ekspor; TR-010 | FS-010 |
| PR-011 | Belum dirancang pada MVP; batas integrasi di Bagian 8 | FS-011 |
| PR-012 | Frontend: `LandingPage` publik di `/` dengan bagian berita, tombol Masuk `/masuk` dan Daftar `/daftar`, redirect pengguna masuk; Backend: endpoint publik `GET /api/berita` membaca feed `https://www.immuinsasby.com/`, cache 15 menit, fallback saat gagal | FS-012 |

---

## Lampiran

### Referensi
- [Dokumen Kebutuhan Produk (PRD)](./PRD.md) v0.12
- [Dokumen Kebutuhan Bisnis (BRD)](./BRD.md) v0.10
- [Dokumen Spesifikasi Fungsional (FSD)](./FSD.md) v0.16
- [Dokumen Desain (DESIGN)](./DESIGN.md) v0.30

### Glosarium
- **SPA:** Single Page Application; antarmuka React berjalan di peramban dan berkomunikasi dengan backend lewat API JSON.
- **Vite:** alat build dan server pengembangan frontend React/TypeScript.
- **TanStack Query:** pustaka pengelola state server di frontend (cache, refetch, invalidasi).
- **Cookie Sanctum:** autentikasi sesi Laravel berbasis cookie HttpOnly untuk SPA; bukan Bearer token.
- **CSRF / XSRF-TOKEN:** token anti-pemalsuan permintaan lintas situs; cookie `XSRF-TOKEN` dibaca klien dan dikirim sebagai header `X-XSRF-TOKEN`.
- **Same-origin:** frontend dan API dilayani dari skema, host, dan port yang sama; cookie first-party tanpa CORS.
- **Gerbang onboarding:** aturan server yang menolak rute data Kader sampai biodata, Tes Minat, tepat 1 minat, dan pilihan Fasilitator dikirim; kode galat `ONBOARDING_REQUIRED`, `BELUM_TES_MINAT`, `TES_MINAT_TERKUNCI`.
- **Tes Minat:** Tes minat/kecenderungan wajib dengan bank soal pilihan ganda berbobot; penilaian di backend menghasilkan 3 rekomendasi minat sebagai saran; bank soal awal dari seeder.
- **Rekomendasi Minat:** Tiga minat aktif teratas hasil penilaian Tes Minat, ditampilkan tanpa skor/persentase/alasan dan tidak mengikat pilihan Kader.
- **Pendampingan:** Rekaman hubungan Kader–Fasilitator; satu terbuka/aktif per Kader.
- **Cakupan Rumpun:** Untuk Fasilitator, array JSON pada `facilitator_profiles.rumpun` yang diatur Admin; untuk Mentor, himpunan rumpun dari minat keahliannya pada `mentor_minat`. Menjadi syarat pencocokan dan wajib terpenuhi untuk setiap rumpun oleh sedikitnya satu Fasilitator dan satu Mentor aktif.
- **Siklus Minat:** Rekaman siklus per Kader–minat; satu aktif per Kader–minat; berisi rujukan, catatan pertemuan, refleksi, asesmen.
- **Penugasan Kader:** Tugas pada pendampingan dengan slot 1–3; status `diberikan`/`dikumpulkan`/`revisi`/`diterima`.
- **Siap Rujukan:** Flag `kader_profiles.siap_rujukan` yang menjadi syarat pembuatan rujukan Mentor.
- **Catatan Pertemuan Mentor:** Baris `catatan_pertemuan_mentor` per pertemuan; tanpa kolom internal; dapat disunting Mentor selama rujukan `diterima`.
- **Refleksi & Rencana Aksi:** Baris `refleksi_rujukan` berisi `isi` dan `rencana_aksi` JSON (1–3 langkah).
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
| 20 Des 2026 | 0.6 | Mengubah autentikasi menjadi login username; pendaftaran Kader hanya username/password dan biodata dilengkapi melalui `PUT /api/kader/biodata` setelah masuk; menambah kolom `username` dan membuat `email` nullable pada `users` | Pemilik Produk |
| 20 Des 2026 | 0.7 | Opsi B: model data dipisah menjadi Pendampingan (Kader–Fasilitator) dan Siklus Minat; kapasitas Fasilitator per Kader tanpa cakupan minat; 3 penugasan Kader; gerbang onboarding; rujukan Mentor per siklus setelah `siap_rujukan`; beberapa catatan pertemuan Mentor; refleksi & rencana aksi; syarat penutupan siklus; pembaruan kontrak API, keamanan, pengujian, migrasi, risiko, dan ketertelusuran | Pemilik Produk |
| 23 Des 2026 | 0.8 | Menambahkan `facilitator_profiles.rumpun` (JSON array) dan migrasi pengisian cakupan Fasilitator lama; aturan pencocokan Kader–Fasilitator dan Fasilitator–Mentor berbasis rumpun; cakupan rumpun Mentor diturunkan dari `mentor_minat`; prioritas minat keahlian persis; validasi dan penjagaan Admin untuk setiap rumpun; ringkasan `mentor_per_rumpun` di dasbor; pembaruan kontrak API, model data, aturan data, pengujian, risiko, glosarium | Pemilik Produk |
| 25 Des 2026 | 0.9 | Menambahkan Tes Minat (tabel `tes_minat_soal`, `tes_minat_opsi`, `tes_minat_opsi_bobot`, `tes_minat_hasil`; endpoint `GET/POST /api/tes-minat`, `GET /api/tes-minat/hasil`; penilaian bobot server-side; rekomendasi 3 minat; gate `BELUM_TES_MINAT`/`TES_MINAT_TERKUNCI`; seeder 20 soal); mengubah `kader_minat` menjadi unik satu minat per Kader; memperbarui alur data, gerbang onboarding, rute frontend, model data, migrasi, kontrak API, keamanan, pengujian, risiko, ketertelusuran, dan glosarium | Pemilik Produk |
