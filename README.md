# Platform Digital Perkaderan IMM Uinsa Surabaya

Platform web untuk pengembangan kader IMM Uinsa Surabaya berbasis minat dan pendampingan berkelanjutan. Kader memilih minat, terhubung dengan Fasilitator, menjalani siklus pendampingan, dan dijembatani kepada Mentor (pakar/ahli); Admin Perkaderan mengelola katalog, akun, dan pemantauan program.

> **Status dokumen:** arsitektur target dipisah menjadi **frontend React + Vite + TypeScript** (`frontend/`) dan **backend REST API Laravel + MySQL 8** (`backend/`) dalam satu repositori, dengan autentikasi **cookie Sanctum + CSRF**.
>
> **Status kode:** pemisahan sudah diimplementasikan — backend REST API Laravel 12 + Sanctum di `backend/`, frontend SPA React + TypeScript di `frontend/`, mengikuti kontrak TSD v0.5 dan DESIGN v0.23.

---

## Peran Pengguna

| Peran | Tanggung Jawab Utama |
|-------|----------------------|
| Kader | Mendaftar mandiri, memilih 1–3 minat, mengisi motivasi dan tujuan awal, menjalani asesmen diri, menulis refleksi, dan memantau pendampingan |
| Fasilitator | Menerima/menolak permintaan, menyusun rencana pengembangan, mencatat sesi, membuat rujukan Mentor, dan menutup siklus |
| Mentor | Menerima/menolak rujukan, melihat konteks kader, menulis catatan pendampingan, dan mencatat hasil |
| Admin Perkaderan | Mengelola akun non-Kader, katalog 20 minat, cakupan/kapasitas Fasilitator, profil Mentor, semester, antrean pencocokan, akun dorman, dan ekspor laporan |

---

## Aturan Inti

- **Akses publik:** halaman informasi publik di `/` dapat dibuka tanpa login, menjelaskan program, 4 rumpun dan 20 minat, alur pendampingan, serta berita terbaru dari situs resmi IMM Uinsa Surabaya (`https://www.immuinsasby.com/`) melalui endpoint publik `GET /api/berita` (cache 15 menit, fallback tautan situs resmi), dengan tombol "Masuk" (`/masuk`) dan "Daftar sebagai Kader" (`/daftar`); pengguna yang sudah masuk diarahkan ke dasbor perannya.
- **Katalog:** 4 rumpun tetap (Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan) dan 20 minat; setiap minat memiliki 3–5 kompetensi target dan sedikitnya satu Mentor aktif sebelum diaktifkan.
- **Pemilihan minat:** Kader memilih 1–3 minat; rumpun dipetakan otomatis. Fasilitator membina 1–2 minat dan maksimal 2 minat untuk kader yang sama; minat ketiga ditangani Fasilitator lain.
- **Siklus pendampingan:** Dimulai saat pendampingan aktif dan berakhir saat tinjauan akhir siklus ditutup (atau diakhiri Admin). Tidak ada tanggal kedaluwarsa tetap; bisa lintas semester.
- **Kontak Mentor:** Tidak pernah ditampilkan kepada Kader di aplikasi maupun dikirim dalam JSON API untuk Kader. Admin dan Fasilitator dapat melihatnya; Fasilitator memberikan kontak kepada Kader setelah rujukan diterima.
- **Akun:** Kader mendaftar mandiri dengan mengisi biodata dan akun langsung aktif. Akun Fasilitator, Mentor, dan Admin dibuat Admin.
- **Akun dorman:** Akun aktif yang tidak masuk 6 bulan berturut-turut ditandai dan diberi notifikasi kepada Admin. Tidak ada penonaktifan atau penghapusan otomatis; Admin yang memutuskan.
- **Notifikasi:** Hanya di dalam aplikasi untuk MVP (tanpa surel/WhatsApp). Ekspor laporan masuk P1; WhatsApp dan sinkronisasi kalender P2.
- **Target percontohan:** Sekitar 150 kader dalam satu semester (26 minggu), 500 akun terdaftar, 50 Fasilitator, 40 Mentor.
- **Warna & logo:** Palet utama merah marun `#7A1F2B` dan putih. Logo putih IMM Uinsa ditempatkan pada permukaan marun; varian marun/resolusi tinggi diperlukan untuk latar putih.

---

## Dokumen Proyek

| Dokumen | Versi | Isi | Berkas |
|---------|-------|-----|--------|
| BRD | 0.6 | Masalah bisnis, tujuan, kebutuhan bisnis, ruang lingkup, risiko, jadwal | [BRD.md](./BRD.md) |
| PRD | 0.7 | Persona, skenario, kebutuhan fungsional P0/P1/P2, NFR, peluncuran, katalog 20 minat (Lampiran A) | [PRD.md](./PRD.md) |
| FSD | 0.11 | Aturan global, spesifikasi 12 fitur, transisi status, matriks ketertelusuran, skenario uji | [FSD.md](./FSD.md) |
| TSD | 0.5 | Arsitektur frontend/backend terpisah, tumpukan teknologi, model data, kontrak API, keamanan, penerapan, pengujian | [TSD.md](./TSD.md) |
| DESIGN | 0.23 | Prinsip desain, 21 layar (termasuk landing), token warna/tipografi, komponen React, interaksi, aksesibilitas, aset logo | [DESIGN.md](./DESIGN.md) |

Urutan membaca yang disarankan: **BRD → PRD → FSD → TSD → DESIGN**.

---

## Arsitektur Target

| Bagian | Lokasi | Teknologi | Tanggung Jawab |
|--------|--------|-----------|----------------|
| Frontend | `frontend/` | React, TypeScript, Vite, React Router, TanStack Query, React Hook Form + Zod, Axios, Tailwind CSS | SPA dengan halaman informasi publik `/` dan 20 layar per peran, formulir, cache data server, polling notifikasi 60 detik, unduh CSV |
| Backend | `backend/` | PHP 8.3+, Laravel (versi stabil terbaru, minimal 11), Laravel Sanctum, MySQL 8 | REST API `/api`, autentikasi sesi cookie, validasi, Policy, transaksi, notifikasi, scheduler, ekspor CSV |
| Autentikasi | Satu origin | Cookie sesi HttpOnly Sanctum + CSRF `XSRF-TOKEN` | Tanpa Bearer token di `localStorage`; frontend memanggil `/sanctum/csrf-cookie` |
| Hosting | VPS Ubuntu LTS + Cloudflare | Nginx + PHP-FPM + MySQL 8 | `/` menyajikan `frontend/dist`; `/api`, `/sanctum`, `/up` diteruskan ke Laravel; cron backend 00:15 WIB |
| Tanpa layanan wajib | — | Tanpa Redis, antrean eksternal, SMTP, WhatsApp API | Cukup skala percontohan |

**Alur singkat:** Frontend SPA (React) → API JSON Laravel → MySQL. Aksi status berjalan dalam transaksi backend; notifikasi ditulis backend dan diambil frontend lewat polling. Kontak Mentor tidak pernah disertakan pada Resource JSON untuk Kader.

---

## Hal yang Perlu Disiapkan Sebelum Implementasi / Peluncuran

- [x] Pisahkan kode backend ke `backend/` sebagai API-only (tanpa Blade/Livewire) dan bangun frontend React di `frontend/`; migrasikan 20 layar per peran.
- [ ] Konfirmasi penerapan produksi satu origin Nginx (default TSD) atau subdomain terpisah.
- [ ] Konfirmasi penyedia VPS dan anggaran setelah proposal disetujui.
- [ ] Tinjau katalog 20 minat rekomendasi di PRD Lampiran A.
- [ ] Siapkan daftar Fasilitator (cakupan 1–2 minat, kapasitas) dan Mentor (minat keahlian, kontak, persetujuan) dengan sedikitnya 1 Mentor aktif per minat.
- [ ] Sediakan varian logo marun untuk latar putih, SVG/PNG resolusi tinggi, dan crest-only untuk favicon.
- [ ] Setujui teks pemberitahuan privasi dan persetujuan kader.
- [ ] Isi semester aktif, tanggal mulai percontohan, nama pemelihara, dan pihak persetujuan BRD (masih dikosongkan).

---

## Struktur Repositori

```
sistem-perkaderan/
├── README.md, BRD.md, PRD.md, FSD.md, TSD.md, DESIGN.md   # Dokumen proyek
├── frontend/                       # React + Vite + TypeScript
│   ├── src/app/                    # router & provider (QueryClient, auth)
│   ├── src/components/             # komponen UI reusable (tailwind)
│   ├── src/features/               # auth, minat, pendampingan, rujukan, asesmen, admin
│   ├── src/lib/                    # apiClient (Axios), csrf, format, tipe
│   ├── src/pages/                  # layar S-000…S-020 (termasuk LandingPage publik)
│   ├── .env.example                # hanya variabel VITE_* publik
│   └── package.json
└── backend/                        # Laravel REST API + MySQL
    ├── app/                        # Controllers/Api, Resources, Policies, Services, Models, Console
    ├── database/migrations/        # skema MySQL 8 (UUID, generated column unik, CHECK)
    ├── database/seeders/           # KatalogSeeder (20 minat) & DatabaseSeeder (demo lokal)
    ├── routes/api.php              # rute /api
    ├── routes/console.php          # jadwal pemeliharaan:harian 00:15 WIB
    ├── tests/Feature/              # uji API (auth, RBAC, transaksi, notifikasi, ekspor)
    ├── .env.example                # konfigurasi produksi (satu origin)
    ├── .env.local.example          # konfigurasi lokal (Vite proxy)
    └── composer.json
```

---

## Menjalankan Aplikasi (Lokal)

Prasyarat: PHP 8.3+ (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `intl`, `fileinfo`, `xml`, `zip`), Composer, Node.js LTS, MySQL 8.

```bash
# Terminal 1 — backend API
cd backend
composer install
cp .env.local.example .env       # sesuaikan DB_* dengan MySQL lokal Anda
php artisan key:generate
php artisan migrate --seed       # DatabaseSeeder memuat katalog 20 minat, akun demo lokal, semester aktif
php artisan serve --port=8000

# Terminal 2 — frontend React (Vite mem-proxy /api, /sanctum, /up ke :8000)
cd frontend
npm install
npm run dev                      # buka http://localhost:5173 (halaman informasi publik di /)
```

Jika port 8000 sudah dipakai aplikasi lain sehingga backend berjalan di port lain (mis. 8001), buat `frontend/.env.local` berisi `VITE_API_PROXY_TARGET=http://127.0.0.1:8001` lalu jalankan ulang `npm run dev`.

Akun demo lokal (`DatabaseSeeder`, jangan dipakai di produksi):

| Peran | Surel | Kata sandi |
|-------|-------|------------|
| Admin Perkaderan | `admin@imm.test` | `Admin1234` |
| Fasilitator | `fasilitator@imm.test` | `Fasilitator123` |
| Mentor | `mentor@imm.test` | `Mentor123` |
| Kader | `kader@imm.test` | `Kader123` |

**Produksi (ringkas):** backend `php artisan migrate --force`, `php artisan db:seed --class=KatalogSeeder --force`, buat Admin awal dengan `php artisan admin:buat admin@domain --nama="Admin Perkaderan"`; bangun frontend `cd frontend && npm ci && npm run build` lalu sajikan `frontend/dist` dan teruskan `/api`, `/sanctum`, `/up` ke `backend/public/index.php` pada satu origin (lihat TSD Bagian 9). Jalankan cron `* * * * * cd /path/aplikasi/backend && php artisan schedule:run >> /dev/null 2>&1`.

**Berita publik:** backend mengambil feed resmi `https://www.immuinsasby.com/feeds/posts/default?alt=json` untuk `GET /api/berita` (cache 15 menit). Server produksi membutuhkan akses keluar HTTPS ke situs tersebut; bila gagal, halaman tetap tampil dan menampilkan tautan ke situs resmi.

**Pengujian & kualitas:** backend `cd backend && php artisan test`, `composer lint`, `composer analyse` (butuh basis data uji MySQL sesuai `phpunit.xml`); frontend `cd frontend && npm run lint && npm run typecheck && npm run test && npm run build`.

---

## Konvensi Perubahan Dokumen

- Semua dokumen menggunakan Bahasa Indonesia.
- Perubahan perilaku dimulai dari kebutuhan (BRD/PRD), lalu diturunkan ke FSD, TSD, dan DESIGN.
- Perubahan kontrak API wajib memperbarui TSD dan tipe/klien di frontend serta tes backend sekaligus.
- Perbarui versi dan riwayat perubahan pada dokumen terkait.
- Jangan pernah menulis kredensial, token, atau data pribadi nyata ke repositori.

---

## Kepemilikan

Dokumen dan rencana aplikasi ini disusun untuk **Bidang Perkaderan, IMM Uinsa Surabaya**. Belum ada lisensi perangkat lunak yang ditetapkan.
