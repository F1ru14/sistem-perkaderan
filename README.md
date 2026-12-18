# Sistem Perkaderan Digital IMM Uinsa Surabaya

Platform web untuk pengembangan kader IMM Uinsa Surabaya berbasis minat dan pendampingan berkelanjutan. Kader memilih minat, terhubung dengan Fasilitator, menjalani siklus pendampingan, dan dijembatani kepada Mentor (pakar/ahli); Admin Perkaderan mengelola katalog, akun, dan pemantauan program.

> **Status:** Dokumentasi lengkap; implementasi kode belum dimulai di repositori ini.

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

- **Katalog:** 4 rumpun tetap (Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan) dan 20 minat; setiap minat memiliki 3–5 kompetensi target dan sedikitnya satu Mentor aktif sebelum diaktifkan.
- **Pemilihan minat:** Kader memilih 1–3 minat; rumpun dipetakan otomatis. Fasilitator membina 1–2 minat dan maksimal 2 minat untuk kader yang sama; minat ketiga ditangani Fasilitator lain.
- **Siklus pendampingan:** Dimulai saat pendampingan aktif dan berakhir saat tinjauan akhir siklus ditutup (atau diakhiri Admin). Tidak ada tanggal kedaluwarsa tetap; bisa lintas semester.
- **Kontak Mentor:** Tidak pernah ditampilkan kepada Kader di aplikasi. Admin dan Fasilitator dapat melihatnya; Fasilitator memberikan kontak kepada Kader setelah rujukan diterima.
- **Akun:** Kader mendaftar mandiri dengan mengisi biodata dan akun langsung aktif. Akun Fasilitator, Mentor, dan Admin dibuat Admin.
- **Akun dorman:** Akun aktif yang tidak masuk 6 bulan berturut-turut ditandai dan diberi notifikasi kepada Admin. Tidak ada penonaktifan atau penghapusan otomatis; Admin yang memutuskan.
- **Notifikasi:** Hanya di dalam aplikasi untuk MVP (tanpa surel/WhatsApp). Ekspor laporan masuk P1; WhatsApp dan sinkronisasi kalender P2.
- **Target percontohan:** Sekitar 150 kader dalam satu semester (26 minggu), 500 akun terdaftar, 50 Fasilitator, 40 Mentor.
- **Warna & logo:** Palet utama merah marun `#7A1F2B` dan putih. Logo putih IMM Uinsa ditempatkan pada permukaan marun; varian marun/resolusi tinggi diperlukan untuk latar putih.

---

## Dokumen Proyek

| Dokumen | Versi | Isi | Berkas |
|---------|-------|-----|--------|
| BRD | 0.4 | Masalah bisnis, tujuan, kebutuhan bisnis, ruang lingkup, risiko, jadwal | [BRD.md](./BRD.md) |
| PRD | 0.5 | Persona, skenario, kebutuhan fungsional P0/P1/P2, NFR, peluncuran, katalog 20 minat (Lampiran A) | [PRD.md](./PRD.md) |
| FSD | 0.1 | Aturan global, spesifikasi 11 fitur, transisi status, matriks ketertelusuran, 60 skenario uji | [FSD.md](./FSD.md) |
| TSD | 0.2 | Arsitektur, tumpukan teknologi, model data, kontrak antarmuka, keamanan, penerapan, pengujian | [TSD.md](./TSD.md) |
| DESIGN | 0.3 | Prinsip desain, 20 layar, token warna/tipografi, komponen, interaksi, aksesibilitas, aset logo | [DESIGN.md](./DESIGN.md) |

Urutan membaca yang disarankan: **BRD → PRD → FSD → TSD → DESIGN**.

---

## Rencana Tumpukan Teknologi

- **Bahasa & framework:** PHP 8.3+, Laravel (versi stabil terbaru yang didukung), Livewire 3, Alpine.js, Tailwind CSS.
- **Basis data:** MySQL 8 (InnoDB).
- **Server:** VPS Ubuntu LTS, Nginx, PHP-FPM; domain melalui Cloudflare (CF).
- **Operasional:** cron untuk pemeriksaan harian, session/cache berbasis database, cadangan harian terenkripsi.
- **Tanpa layanan tambahan wajib:** tanpa Redis, antrean eksternal, SMTP, atau WhatsApp API pada MVP.
- **Pengujian:** Pest/PHPUnit, uji Livewire, Playwright, k6, Larastan, Laravel Pint.

---

## Hal yang Perlu Disiapkan Sebelum Implementasi / Peluncuran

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
├── README.md      # Ringkasan proyek
├── BRD.md         # Business Requirements Document
├── PRD.md         # Product Requirements Document
├── FSD.md         # Functional Specification Document
├── TSD.md         # Technical Specification Document
└── DESIGN.md      # UI/UX Design Document
```

---

## Konvensi Perubahan Dokumen

- Semua dokumen menggunakan Bahasa Indonesia.
- Perubahan perilaku dimulai dari kebutuhan (BRD/PRD), lalu diturunkan ke FSD, TSD, dan DESIGN.
- Perbarui versi dan riwayat perubahan pada dokumen terkait.
- Jangan pernah menulis kredensial, token, atau data pribadi nyata ke repositori.

---

## Kepemilikan

Dokumen dan rencana aplikasi ini disusun untuk **Bidang Perkaderan, IMM Uinsa Surabaya**. Belum ada lisensi perangkat lunak yang ditetapkan.
