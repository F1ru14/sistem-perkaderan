# Platform Digital Perkaderan IMM Uinsa Surabaya

Platform web untuk pengembangan kader IMM Uinsa Surabaya berbasis minat dan pendampingan berkelanjutan. Setiap Kader didampingi satu Fasilitator yang cakupan rumpunnya mencakup seluruh rumpun minat Kader, mengerjakan tepat 3 penugasan, lalu dijembatani kepada Mentor dari rumpun minat yang sama melalui rujukan per siklus minat; Admin Perkaderan mengelola katalog, akun, kapasitas dan cakupan rumpun Fasilitator, profil Mentor, serta pemantauan program.

> **Status dokumen:** arsitektur target dipisah menjadi **frontend React + Vite + TypeScript** (`frontend/`) dan **backend REST API Laravel + MySQL 8** (`backend/`) dalam satu repositori, dengan autentikasi **cookie Sanctum + CSRF**. Dokumen acuan saat ini: BRD v0.9, PRD v0.11, FSD v0.15, TSD v0.8, DESIGN v0.29.
>
> **Status kode:** pemisahan frontend/backend, login username, halaman informasi publik, aturan Opsi B (satu Kader satu Fasilitator, 3 penugasan per Kader, rujukan per siklus minat, beberapa catatan pertemuan Mentor, refleksi & rencana aksi, syarat penutupan siklus), cakupan rumpun Fasilitator, serta pencocokan Mentor per rumpun sudah diterapkan di kode. Migrasi `2026_12_23_000001_add_rumpun_to_facilitator_profiles` menambahkan kolom `rumpun` dan mengisi Fasilitator lama dengan semua rumpun.

---

## Peran Pengguna

| Peran | Tanggung Jawab Utama |
|-------|----------------------|
| Kader | Mendaftar mandiri, melengkapi biodata, memilih 1–3 minat dan satu Fasilitator, mengerjakan 3 penugasan, membaca catatan pertemuan Mentor, menulis refleksi & rencana aksi serta asesmen per siklus |
| Fasilitator | Menerima/menolak permintaan, memberi dan meninjau 3 penugasan per Kader, mencatat sesi, membuat rujukan Mentor per siklus minat, membuka/menutup tinjauan akhir siklus |
| Mentor | Menerima/menolak rujukan, melihat konteks Kader yang dibatasi, menambah beberapa catatan pertemuan, dan menutup rujukan dengan catatan hasil |
| Admin Perkaderan | Mengelola akun non-Kader, katalog 20 minat, kapasitas dan cakupan rumpun Fasilitator, profil Mentor, semester, antrean pencocokan, pengalihan/pengakhiran pendampingan, akun dorman, dan ekspor laporan |

---

## Aturan Inti

- **Akses publik:** halaman informasi publik di `/` dapat dibuka tanpa login, menjelaskan program, 4 rumpun dan 20 minat, alur pendampingan, serta berita terbaru dari situs resmi IMM Uinsa Surabaya (`https://www.immuinsasby.com/`) melalui endpoint publik `GET /api/berita` (cache 15 menit, fallback tautan situs resmi), dengan tombol "Login" (`/masuk`) dan "Daftar sebagai Kader" (`/daftar`); pengguna yang sudah masuk diarahkan ke dasbor perannya.
- **Katalog:** 4 rumpun tetap (Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan) dan 20 minat; setiap minat memiliki 3–5 kompetensi target. Aktivasi minat mensyaratkan rumpunnya memiliki sedikitnya satu Mentor aktif.
- **Onboarding & Opsi B:** Kader mendaftar mandiri dengan username/password dan akun langsung aktif. Sebelum dasbor terbuka, Kader wajib melengkapi biodata, memilih 1–3 minat, dan memilih tepat satu Fasilitator aktif yang kapasitasnya tersedia dan cakupan rumpunnya mencakup semua rumpun minat Kader, atau "Tanpa preferensi". Satu Kader didampingi satu Fasilitator untuk seluruh minatnya; Fasilitator dapat mencakup satu atau beberapa rumpun dan kapasitasnya dihitung per Kader aktif. Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif; Admin mengatur cakupan rumpun Fasilitator dan tidak dapat melepas cakupan atau menonaktifkan Fasilitator terakhir suatu rumpun. Bila tidak ada Fasilitator memenuhi syarat, permintaan berstatus `belum_terhubung` dan masuk antrean Admin.
- **Rencana Pengembangan:** tepat 3 penugasan per Kader, diberikan sekali per pendampingan dan tidak diulang saat siklus baru. Setiap penugasan berisi judul, instruksi, hasil yang diharapkan, dan tenggat; Kader mengirim catatan dan tautan bukti opsional (tanpa unggah berkas), lalu Fasilitator menerima atau meminta revisi. Setelah ketiga penugasan diterima, Kader `siap_rujukan`.
- **Siklus minat & rujukan Mentor:** setiap minat Kader memiliki siklus `aktif`/`selesai`/`diakhiri`. Rujukan Mentor dibuat Fasilitator per siklus minat hanya setelah `siap_rujukan`. Mentor yang dapat dipilih adalah Mentor aktif yang memiliki minat keahlian di rumpun yang sama dengan minat siklus; Mentor dengan minat keahlian persis minat siklus diurutkan lebih dulu. Setiap rumpun wajib memiliki sedikitnya satu Mentor aktif; cakupan rumpun Mentor diturunkan dari minat keahliannya. Mentor dapat menambah beberapa catatan pertemuan selama rujukan `diterima` (semua dapat dibaca Kader, Fasilitator, dan Admin; tidak ada catatan internal tersembunyi) dan hanya dapat menutup rujukan bila minimal ada satu catatan pertemuan dan catatan hasil. Setelah rujukan `selesai`, Kader menulis refleksi dan rencana aksi 1–3 langkah. Siklus hanya dapat ditutup setelah asesmen awal terkirim, `siap_rujukan`, dan minimal satu rujukan `selesai` pada siklus itu telah direfleksikan; setelah siklus `selesai`/`diakhiri` dan pendampingan masih aktif, Kader dapat memulai siklus baru untuk minat yang sama dengan asesmen awal baru tanpa mengulang 3 penugasan.
- **Kontak Mentor:** tidak pernah ditampilkan kepada Kader di aplikasi maupun dikirim dalam JSON API untuk Kader; hanya Admin, Fasilitator saat ini, dan Mentor pemilik data yang dapat melihatnya. Fasilitator memberikan kontak kepada Kader di luar aplikasi setelah rujukan diterima.
- **Pengakhiran oleh Admin:** Admin dapat mengakhiri pendampingan aktif dengan alasan wajib; pendampingan menjadi `diakhiri`, seluruh siklus aktif menjadi `diakhiri`, rujukan terbuka dibatalkan, dan seluruh catatan terkunci hanya-baca. Pengalihan Fasilitator mempertahankan seluruh riwayat dan mencabut akses Fasilitator lama.
- **Akun dorman:** akun aktif yang tidak masuk 6 bulan berturut-turut ditandai dan diberi notifikasi kepada Admin. Tidak ada penonaktifan atau penghapusan otomatis; Admin yang memutuskan.
- **Notifikasi:** hanya di dalam aplikasi untuk MVP (tanpa surel/WhatsApp). Ekspor laporan masuk P1; WhatsApp dan sinkronisasi kalender P2.
- **Target percontohan:** sekitar 150 Kader dalam satu semester (26 minggu), 500 akun terdaftar, 50 Fasilitator, 40 Mentor.
- **Warna & logo:** palet utama merah marun `#7A1F2B` dan putih. Logo putih IMM Uinsa ditempatkan pada permukaan marun; varian marun/resolusi tinggi diperlukan untuk latar putih.

---

## Dokumen Proyek

| Dokumen | Versi | Isi | Berkas |
|---------|-------|-----|--------|
| BRD | 0.9 | Masalah bisnis, tujuan, kebutuhan bisnis (Opsi B, cakupan rumpun Fasilitator dan Mentor), ruang lingkup, risiko, jadwal | [BRD.md](./BRD.md) |
| PRD | 0.11 | Persona, skenario, kebutuhan fungsional P0/P1/P2, NFR, peluncuran, katalog 20 minat (Lampiran A) | [PRD.md](./PRD.md) |
| FSD | 0.15 | Aturan global, spesifikasi 12 fitur, transisi status, matriks ketertelusuran, skenario uji | [FSD.md](./FSD.md) |
| TSD | 0.8 | Arsitektur frontend/backend terpisah, tumpukan teknologi, model data, kontrak API, keamanan, penerapan, pengujian | [TSD.md](./TSD.md) |
| DESIGN | 0.29 | Prinsip desain, 21 layar (termasuk landing), token warna/tipografi, komponen React, interaksi, aksesibilitas, aset logo | [DESIGN.md](./DESIGN.md) |

Urutan membaca yang disarankan: **BRD → PRD → FSD → TSD → DESIGN**.

---

## Arsitektur Target

| Bagian | Lokasi | Teknologi | Tanggung Jawab |
|--------|--------|-----------|----------------|
| Frontend | `frontend/` | React, TypeScript, Vite, React Router, TanStack Query, React Hook Form + Zod, Axios, Tailwind CSS | SPA dengan halaman informasi publik `/` dan 21 layar (S-000–S-020) per peran; formulir onboarding, penugasan, catatan pertemuan, refleksi & rencana aksi; cache data server; polling notifikasi 60 detik; unduh CSV |
| Backend | `backend/` | PHP 8.3+, Laravel (versi stabil terbaru, minimal 11), Laravel Sanctum, MySQL 8 | REST API `/api`, autentikasi sesi cookie, validasi, Policy, transaksi (kapasitas per Kader, 3 penugasan, siklus & rujukan aktif unik), notifikasi, scheduler, ekspor CSV |
| Autentikasi | Satu origin | Cookie sesi HttpOnly Sanctum + CSRF `XSRF-TOKEN` | Tanpa Bearer token di `localStorage`; frontend memanggil `/sanctum/csrf-cookie` |
| Hosting | VPS Ubuntu LTS + Cloudflare | Nginx + PHP-FPM + MySQL 8 | `/` menyajikan `frontend/dist`; `/api`, `/sanctum`, `/up` diteruskan ke Laravel; cron backend 00:15 WIB |
| Tanpa layanan wajib | — | Tanpa Redis, antrean eksternal, SMTP, WhatsApp API | Cukup skala percontohan |

**Alur singkat:** Frontend SPA (React) → API JSON Laravel → MySQL. Backend menjaga model Pendampingan (Kader–Fasilitator, 3 penugasan, sesi) dan Siklus Minat (rujukan, catatan pertemuan, refleksi & rencana aksi, asesmen); aksi status berjalan dalam transaksi. Notifikasi ditulis backend dan diambil frontend lewat polling. Kontak Mentor tidak pernah disertakan pada Resource JSON untuk Kader.

---

## Hal yang Perlu Disiapkan Sebelum Implementasi / Peluncuran

- [x] Pisahkan kode backend ke `backend/` sebagai API-only (tanpa Blade/Livewire) dan bangun frontend React di `frontend/`; migrasikan layar per peran.
- [x] **Sesuaikan kode dan migrasikan data ke aturan Opsi B, FSD v0.15, TSD v0.8, dan DESIGN v0.29** (permintaan pendampingan per Kader, `kader_minat`, `siklus_minat`, `penugasan_kader`, `catatan_pertemuan_mentor`, `refleksi_rujukan`, cakupan rumpun Fasilitator, pencocokan Mentor per rumpun).
- [ ] Konfirmasi penerapan produksi satu origin Nginx (default TSD) atau subdomain terpisah.
- [ ] Konfirmasi penyedia VPS dan anggaran setelah proposal disetujui.
- [ ] Tinjau katalog 20 minat rekomendasi di PRD Lampiran A.
- [ ] Siapkan daftar Fasilitator (kapasitas Kader aktif 1–999; cakupan rumpun sedikitnya satu, dan setiap rumpun memiliki sedikitnya satu Fasilitator aktif) dan Mentor (minat keahlian, kontak, persetujuan; setiap rumpun memiliki sedikitnya satu Mentor aktif dan disarankan mencakup minat yang relevan).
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
│   ├── src/features/               # auth, onboarding, penugasan, sesi, siklus, rujukan, pertemuan, refleksi, asesmen, admin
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

| Peran | Username | Kata sandi |
|-------|----------|------------|
| Admin Perkaderan | `admin` | `Admin1234` |
| Fasilitator | `fasilitator` | `Fasilitator123` |
| Mentor | `mentor` | `Mentor123` |
| Kader | `kader` | `Kader123` |

> **Catatan kode:** akun demo `fasilitator` mencakup semua 4 rumpun dan akun demo `mentor` memiliki keahlian pada semua 20 minat sehingga cocok untuk semua rumpun.

**Produksi (ringkas):** backend `php artisan migrate --force`, `php artisan db:seed --class=KatalogSeeder --force`, buat Admin awal dengan `php artisan admin:buat admin --email=admin@domain --nama="Admin Perkaderan"`; bangun frontend `cd frontend && npm ci && npm run build` lalu sajikan `frontend/dist` dan teruskan `/api`, `/sanctum`, `/up` ke `backend/public/index.php` pada satu origin (lihat TSD Bagian 9). Jalankan cron `* * * * * cd /path/aplikasi/backend && php artisan schedule:run >> /dev/null 2>&1`.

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
