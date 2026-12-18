# Dokumen Kebutuhan Bisnis (BRD)

> **Proyek:** Platform Digital Perkaderan IMM Uinsa Surabaya  
> **Dokumen:** Dokumen Kebutuhan Bisnis (BRD)  
> **Versi:** 0.6 (Draf)  
> **Status:** Draf  
> **Pemilik:** Bidang Perkaderan, IMM Uinsa Surabaya (Pemilik Produk)  
> **Terakhir Diperbarui:** 18 Desember 2026  
> **Terkait:** [PRD](./PRD.md), [FSD](./FSD.md), [TSD](./TSD.md), [DESIGN](./DESIGN.md)

---

## 1. Ringkasan Eksekutif

**Inisiatif:** Platform Digital Perkaderan IMM Uinsa Surabaya — platform web untuk pengembangan kader berbasis minat dan pendampingan berkelanjutan.

**Masalah / Peluang:**  
Pengembangan kader (perkaderan) di IMM Uinsa Surabaya saat ini berjalan secara informal: kader belum dikelompokkan berdasarkan minat, belum memiliki hubungan pendampingan yang konsisten, dan belum memiliki jalur yang terstruktur menuju Mentor (pakar/ahli) yang relevan. Akibatnya, pengembangan bergantung pada inisiatif pribadi, jejaring Fasilitator dan Mentor yang ada belum termanfaatkan secara optimal, dan Pengurus tidak dapat mengukur apakah kader benar-benar berkembang.

**Usulan Inisiatif:**  
Membangun aplikasi web dengan empat aktor: Kader, Fasilitator, Mentor, dan Admin Perkaderan. Kader mendaftar sendiri, memilih 1–3 minat dari 20 pilihan yang tersebar dalam empat rumpun (Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan), lalu terhubung dengan Fasilitator yang membina minat tersebut. Bersama Fasilitator, kader menyusun rencana pengembangan singkat dan menjalani pendampingan melalui catatan sesi yang terstruktur. Fasilitator menjembatani kader kepada Mentor (pakar/ahli) melalui fitur rujukan; Mentor menerima atau menolak rujukan, melihat konteks kader, dan mencatat hasil arahan. Kontak Mentor tidak ditampilkan kepada Kader di platform; Fasilitator memberikannya kepada kader. Admin Perkaderan membuat akun non-Kader, mengelola katalog 4 rumpun dan 20 minat beserta kompetensinya, mengatur cakupan dan kapasitas Fasilitator serta Mentor, menangani pengecualian pencocokan, dan memantau kemajuan melalui dasbor dengan notifikasi dalam aplikasi.

**Hasil Bisnis yang Diharapkan:**  
Sekitar 150 kader pada semester percontohan memiliki rencana pengembangan yang terdokumentasi, Fasilitator aktif, akses terdokumentasi ke Mentor yang relevan, serta kemajuan kompetensi yang terukur; sementara Pengurus memperoleh visibilitas yang dapat diandalkan atas proses perkaderan dan seluruh data tersimpan di basis data.

**Rekomendasi:** Lanjutkan — inisiatif ini menjawab akar masalah (tidak ada struktur, kontinuitas, dan visibilitas) melalui platform web berbiaya rendah yang memanfaatkan jejaring Fasilitator dan Mentor yang sudah ada. Validasi melalui percontohan satu semester sebelum peluncuran penuh.

---

## 2. Masalah & Peluang Bisnis

### Kondisi Saat Ini
- Pengembangan kader didorong oleh komunikasi informal dan inisiatif pribadi; belum ada pengelompokan kader berdasarkan minat.
- Pendampingan tidak konsisten. Kader mungkin mengenal seorang Fasilitator secara pribadi, tetapi tidak memiliki hubungan pendampingan yang terjamin dan berkelanjutan.
- Akses ke pakar/ahli bergantung pada siapa yang mengenal siapa. Tidak ada pencatatan serah terima dari Fasilitator ke Mentor, sehingga rujukan mudah hilang atau berulang.
- Pengurus tidak memiliki data yang dapat diandalkan tentang berapa kader yang didampingi, di minat apa, seberapa sering, dan dengan hasil apa.
- Kontribusi Fasilitator dan Mentor tidak terlihat, sehingga sulit memberi pengakuan atau menyeimbangkan beban kerja.
- Data akun dan riwayat pendampingan tidak terkelola; akun yang tidak digunakan dapat menumpuk tanpa keputusan yang tercatat.

### Rumusan Masalah
IMM Uinsa Surabaya belum memiliki mekanisme yang terstruktur dan dapat dilacak untuk mengelompokkan kader berdasarkan minat, menghubungkan mereka dengan Fasilitator yang relevan, serta menjaga pendampingan menuju Mentor. Pengembangan kader karena itu tetap informal, tidak merata, dan sulit diukur.

### Peluang / Alasan Sekarang
- Aplikasi web yang ringan dapat memformalkan proses tanpa mengubah jejaring manusia (Fasilitator dan Mentor) yang sudah dimiliki IMM.
- Mahasiswa terbiasa menggunakan aplikasi web di ponsel, sehingga adopsi dapat dilakukan dengan pelatihan minimal.
- Katalog 4 rumpun dan 20 minat memberi bahasa bersama untuk mengelompokkan kebutuhan kader, menilai pertumbuhan, dan melaporkan hasil.
- Catatan pengembangan kader yang terstruktur memperkuat evaluasi semester, retensi anggota, dan kredibilitas program perkaderan.
- Platform dapat digunakan kembali setiap semester tanpa membangun ulang proses inti.

### Bukti
- **Ringkasan masalah dari sponsor (kualitatif):** pengembangan kader saat ini berjalan informal tanpa pengelompokan yang terstruktur dan pendampingan yang berkelanjutan. Ini adalah bukti utama untuk masalah ini.
- **Kesenjangan data:** belum ada data dasar untuk waktu pencocokan, frekuensi pendampingan, respons Mentor, atau pertumbuhan kompetensi. Percontohan akan mengumpulkan data dasar yang diperlukan untuk mengevaluasi target di Bagian 3.

---

## 3. Tujuan Bisnis & Indikator Keberhasilan

| ID | Tujuan Bisnis | Indikator | Kondisi Awal | Target | Jangka Waktu | Penanggung Jawab |
|----|---------------|-----------|--------------|--------|--------------|------------------|
| BO-001 | Membuat pengembangan kader terstruktur dan terencana | % kader aktif yang memiliki rencana pengembangan disetujui dalam 14 hari setelah pendampingan aktif | Belum terlacak (belum ada rencana terdokumentasi) | ≥ 80% | Akhir semester percontohan (26 minggu setelah peluncuran) | Bidang Perkaderan |
| BO-002 | Menghubungkan kader dengan Fasilitator yang relevan secara cepat | % permintaan koneksi per minat yang mendapatkan Fasilitator penerima dalam 7 hari kalender | Belum terlacak | ≥ 90% | Akhir semester percontohan | Admin Perkaderan |
| BO-003 | Menjaga pendampingan yang berkelanjutan | % pendampingan aktif dengan sedikitnya 2 catatan sesi per bulan | Belum terlacak | ≥ 70% | Akhir semester percontohan | Bidang Perkaderan / Fasilitator |
| BO-004 | Menumbuhkan wawasan dan kompetensi kader | % kader dengan asesmen awal dan akhir yang skornya meningkat minimal 1 poin (skala 5 poin) pada sedikitnya satu kompetensi target minat | Belum ada asesmen awal | ≥ 75% dari kader terasesmen | Akhir semester percontohan | Bidang Perkaderan |
| BO-005 | Memberi Pengurus visibilitas dan akuntabilitas | % pendampingan aktif dan rujukan Mentor yang tercatat di platform; tinjauan dasbor bulanan yang diselesaikan | Tercatat 0%; belum ada pelaporan | 100% tercatat; 6 tinjauan bulanan per semester | Semester percontohan | Pengurus IMM Uinsa Surabaya |
| BO-006 | Menghubungkan kader dengan Mentor (pakar/ahli) secara efektif | % rujukan Mentor yang mendapat respons dalam 3 hari kerja; % rujukan yang selesai dengan catatan hasil | Belum terlacak | ≥ 80% respons dalam 3 hari kerja; ≥ 70% rujukan selesai dengan catatan hasil | Akhir semester percontohan | Bidang Perkaderan / Fasilitator |

> Target berlaku untuk kohort percontohan dan akan ditinjau terhadap data dasar yang terkumpul sebelum peluncuran penuh.

---

## 4. Kebutuhan Bisnis

| ID | Kebutuhan | Prioritas | Alasan | Pemangku Kepentingan |
|----|-----------|-----------|--------|----------------------|
| BR-001 | Menyediakan katalog 4 rumpun (Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan) dan 20 minat yang terkelola; setiap minat memiliki rumpun, deskripsi, dan 3–5 kompetensi target. | Wajib | Katalog bersama menjadi dasar pengelompokan kader, pencocokan Fasilitator, dan pengukuran pertumbuhan secara konsisten. | Bidang Perkaderan |
| BR-002 | Mencatat 1–3 minat yang dipilih setiap kader dari 20 pilihan yang tersedia beserta tujuan pengembangan awalnya. | Wajib | Memfokuskan kader pada minat yang dipilih dan memberi konteks kepada Fasilitator sebelum sesi pertama. | Kader, Fasilitator |
| BR-003 | Menghubungkan setiap minat yang dipilih dengan Fasilitator aktif yang membina minat tersebut dan memiliki kapasitas; satu Fasilitator membina maksimal 2 minat dan dapat mendampingi kader pada maksimal 2 minat, sehingga minat ketiga ditangani Fasilitator lain; sediakan antrean admin serta penugasan manual untuk pengecualian. | Wajib | Ini adalah inti "koneksi langsung" yang dijanjikan platform dan mencegah kader tertahan tanpa Fasilitator. | Kader, Fasilitator, Admin Perkaderan |
| BR-004 | Mendukung rencana pengembangan terdokumentasi dengan 1–3 tujuan, indikator keberhasilan, dan tanggal target untuk setiap pendampingan aktif. | Wajib | Mengubah minat yang abstrak menjadi rencana yang dapat dilacak dan ditinjau. | Kader, Fasilitator |
| BR-005 | Mendukung sesi pendampingan berkelanjutan dengan catatan terstruktur, tindak lanjut, dan visibilitas tanggal sesi terakhir. | Wajib | Pendampingan berkelanjutan hanya terjadi jika komunikasi rutin dan terlihat oleh kedua pihak. | Kader, Fasilitator |
| BR-006 | Menghubungkan kader dengan Mentor (pakar/ahli) melalui rujukan yang dibuat Fasilitator; setiap minat yang dibuka harus memiliki sedikitnya satu Mentor aktif; Mentor dapat menerima atau menolak rujukan, melihat konteks kader, dan mencatat hasil arahan; kontak Mentor tidak ditampilkan kepada Kader di platform dan diberikan oleh Fasilitator. | Wajib | Menjaga model Fasilitator sebagai jembatan menuju pakar, membuat akses ke Mentor dapat diulang serta terlacak, dan mengendalikan penyebaran kontak Mentor. | Kader, Fasilitator, Mentor |
| BR-007 | Mencatat asesmen diri kompetensi pada awal dan akhir siklus pendampingan untuk setiap minat, dengan siklus yang tidak dibatasi tanggal tetap. | Wajib | Menyediakan ukuran pertumbuhan kader per minat yang ringan dan dapat dibandingkan tanpa memaksa tutup siklus pada tanggal tertentu. | Kader, Bidang Perkaderan |
| BR-008 | Menyediakan dasbor operasional berbasis peran dan ringkasan berkala bagi Pengurus, termasuk pemantauan akun dorman dan keputusan penonaktifan. | Wajib | Pengurus membutuhkan bukti untuk mengelola beban Fasilitator, menangani hambatan, mengevaluasi program, dan mengendalikan akun. | Pengurus IMM Uinsa Surabaya |
| BR-009 | Memberi tahu pengguna melalui notifikasi dalam aplikasi tentang tindakan yang tertunda dan menandai langkah yang terlambat, serta memberi tahu Admin saat akun tidak masuk selama 6 bulan agar Admin memutuskan penonaktifannya. | Wajib | Mengurangi kader yang berhenti di tengah proses dan menjaga keberlanjutan pendampingan; penonaktifan akun tetap merupakan keputusan Admin. | Semua pengguna, Admin Perkaderan |
| BR-010 | Menyediakan ekspor data operasional dan hasil untuk evaluasi serta pelaporan semester. | Sebaiknya | Pengurus membutuhkan data di luar aplikasi untuk laporan dan perencanaan program. | Pengurus IMM Uinsa Surabaya |
| BR-011 | Mengirim pengingat melalui WhatsApp dan menyediakan ekspor jadwal ke kalender. | Bisa | Meningkatkan tingkat respons jika notifikasi dalam aplikasi belum memadai. | Kader, Fasilitator, Mentor |
| BR-012 | Menyediakan halaman informasi publik (situs informasi) yang dapat diakses tanpa masuk, memuat penjelasan program, 4 rumpun dan 20 minat, alur pendampingan, berita terbaru dari situs resmi IMM Uinsa Surabaya, serta tombol menuju Masuk dan Daftar sebagai Kader. | Wajib | Calon kader dan pengunjung memahami program sebelum mendaftar atau masuk, tanpa harus menghubungi pengurus terlebih dahulu. | Calon Kader, Pengurus, Bidang Perkaderan |

**Keterangan prioritas:** Wajib = diperlukan agar inisiatif berhasil; Sebaiknya = penting tetapi tidak menghambat peluncuran; Bisa = diinginkan jika biayanya rendah.

---

## 5. Ruang Lingkup

### Dalam Ruang Lingkup
- Halaman informasi publik di `/` yang dapat diakses tanpa login, berisi ringkasan program, 4 rumpun dan 20 minat, alur pendampingan, berita terbaru dari situs resmi IMM Uinsa Surabaya, serta tombol "Masuk" dan "Daftar sebagai Kader"; pengguna yang sudah masuk diarahkan ke dasbor perannya.
- Aplikasi web berbahasa Indonesia dengan akses berbasis peran untuk empat aktor: Kader, Fasilitator, Mentor, dan Admin Perkaderan.
- Pendaftaran mandiri Kader; pembuatan akun Fasilitator, Mentor, dan Admin oleh Admin.
- Katalog 4 rumpun dan 20 minat beserta deskripsi, kompetensi target, dan status aktif/nonaktif; katalog 20 minat mengikuti rekomendasi pada PRD Lampiran A; minat hanya dapat dibuka jika memiliki sedikitnya satu Mentor aktif.
- Pemilihan 1–3 minat oleh Kader (pemetaan otomatis ke rumpun) dan alur koneksi Fasilitator dengan penanganan pengecualian oleh Admin; cakupan Fasilitator maksimal 2 minat dan pendampingan maksimal 2 minat per kader untuk Fasilitator yang sama.
- Rencana pengembangan, catatan sesi pendampingan, dan refleksi kader.
- Rujukan ke Mentor: Fasilitator membuat rujukan kepada Mentor aktif yang sesuai; Mentor menerima atau menolak, melihat konteks kader, menulis catatan pendampingan, dan mencatat hasil; Kader melihat status dan hasil tanpa kontak Mentor di platform; Fasilitator memberikan kontak Mentor kepada Kader.
- Asesmen diri kompetensi awal dan akhir siklus; siklus pendampingan tanpa batas tanggal tetap dan dapat lintas semester.
- Dasbor untuk keempat peran, termasuk sebaran per rumpun/minat, beban Fasilitator, cakupan Mentor, rujukan Mentor, serta akun dorman.
- Notifikasi dan pengingat di dalam aplikasi.
- Ekspor laporan (prioritas Sebaiknya).
- Percontohan satu semester (26 minggu) dengan target sekitar 150 kader.

### Di Luar Ruang Lingkup
- Mengganti kurikulum formal kaderisasi IMM atau menjadi sistem penilaian akademik kampus.
- Percakapan internal, panggilan video, atau berbagi berkas (tautan ke alat eksternal diperbolehkan di catatan).
- Pembayaran, donasi, atau pengelolaan keuangan.
- Aplikasi seluler khusus.
- SSO kampus atau integrasi SIAKAD.
- Penonaktifan akun otomatis; sistem hanya memberi tanda dan notifikasi, keputusan tetap di Admin.
- Notifikasi surel dan WhatsApp (WhatsApp ditunda ke P2).
- Sinkronisasi kalender (ditunda ke P2).
- Profil publik kader, portofolio, lencana, atau direktori alumni.
- Rekomendasi berbasis AI.

---

## 6. Pemangku Kepentingan

| Nama / Peran | Kepentingan | Pengaruh | Perlu Persetujuan? |
|--------------|-------------|----------|--------------------|
| Ketua Umum / Pengurus IMM Uinsa Surabaya | Hasil program, anggaran, reputasi perkaderan | Tinggi | Ya |
| Ketua Bidang Perkaderan | Proses terstruktur, katalog relevan, adopsi, pertumbuhan terukur | Tinggi | Ya |
| Admin Perkaderan (nama akun: admin) | Operasional harian: akun, pengecualian pencocokan, data Mentor, pemantauan, pelaporan | Sedang | Tidak (dikonsultasikan) |
| Fasilitator | Beban kerja wajar, konteks kader jelas, pencatatan sesi dan rujukan mudah | Sedang | Tidak (dikonsultasikan) |
| Mentor (pakar/ahli) | Rujukan relevan dengan konteks jelas, mudah memberi arahan dan mencatat hasil | Sedang | Tidak (dikonsultasikan) |
| Kader | Jalur jelas untuk memilih minat, mendapat Fasilitator dan Mentor, serta berkembang | Rendah | Tidak (dikonsultasikan) |
| Pengembang / Pemelihara | Lingkup dapat dibangun, biaya rendah, mudah dipelihara | Sedang | Tidak (dikonsultasikan) |

---

## 7. Asumsi, Batasan & Ketergantungan

### Asumsi
- Pengunjung dapat membaca informasi program pada halaman informasi publik sebelum memutuskan masuk atau mendaftar; halaman tersebut tidak memuat data pribadi atau kontak Mentor.
- Peserta adalah anggota IMM Uinsa Surabaya. Kader terlebih dahulu mengisi biodata pada formulir pendaftaran mandiri (nama, surel unik, kata sandi, NIM unik, nomor WhatsApp, angkatan); setelah biodata valid, akun langsung aktif tanpa persetujuan Admin. Admin dapat menonaktifkan atau mengaktifkan kembali akun.
- Admin membuat akun untuk peran Fasilitator, Mentor, dan Admin; pengguna memakai kata sandi sementara dan wajib menggantinya saat pertama masuk.
- Kader memilih 1–3 minat dari 20 minat yang tersedia. Setiap minat terpetakan ke tepat satu dari empat rumpun: Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan.
- Katalog 20 minat, rumpun, deskripsi, dan 3–5 kompetensi target mengikuti rekomendasi pada PRD Lampiran A dan dapat disunting Admin.
- Setiap minat yang berstatus aktif memiliki sedikitnya satu Mentor aktif. Fasilitator membina 1–2 minat, dapat mendampingi kader pada maksimal 2 minat, dan memiliki kapasitas pendampingan aktif yang diatur Admin. Bila kader memilih 3 minat, minat ketiga ditangani Fasilitator lain.
- Mentor adalah pakar/ahli yang memiliki akun di platform. Admin memetakan minat keahlian dan kontak Mentor; Mentor berkomunikasi dengan kader di luar platform setelah rujukan diterima.
- Rujukan kepada Mentor memerlukan persetujuan kader untuk membagikan data yang relevan (nama, minat, motivasi, tujuan pengembangan) kepada Mentor tersebut.
- Kontak Mentor tidak ditampilkan kepada Kader di platform; setelah rujukan diterima, Fasilitator memberikan kontak Mentor kepada kader. Admin dan Fasilitator dapat melihat kontak Mentor; Mentor dapat melihat kontaknya sendiri.
- Satu siklus pendampingan berlaku untuk satu pasangan Kader–Fasilitator–Minat, dimulai saat pendampingan aktif dan berakhir saat ditutup melalui tinjauan akhir siklus atau diakhiri Admin. Siklus tidak memiliki tanggal kedaluwarsa tetap dan dapat berlangsung lintas semester. Setelah siklus selesai, kader dapat memulai siklus baru untuk minat yang sama dengan asesmen awal baru.
- Akun yang tidak pernah masuk selama 6 bulan berturut-turut ditandai sebagai akun dorman; sistem mengirim notifikasi dalam aplikasi kepada Admin dan Admin memutuskan apakah akun dinonaktifkan. Tidak ada penonaktifan atau penghapusan otomatis; seluruh data tetap disimpan di basis data.
- Notifikasi pada versi awal hanya tersedia di dalam aplikasi (tanpa surel dan WhatsApp).
- Platform berbentuk aplikasi web yang mengutamakan ponsel dan menggunakan Bahasa Indonesia.
- Nilai data dasar BO-001 sampai BO-006 berasal dari percontohan; target bersifat sementara sampai data dasar terkumpul.

### Batasan
- Anggaran rendah; dana masih diajukan melalui proposal. Jenis server disesuaikan dengan kebutuhan skala sekitar 150 kader. Domain akan dikelola melalui Cloudflare (CF). Pemeliharaan dilakukan oleh pemohon/pemilik produk.
- Tim pengembang kecil, sehingga versi awal (MVP) harus ringkas dan tidak memuat integrasi yang tidak penting.
- Pengembangan harus selaras dengan siklus semester akademik; percontohan dirancang 26 minggu.
- Data pribadi kader dan kontak Mentor harus dikelola sesuai Undang-Undang Perlindungan Data Pribadi (UU PDP No. 27/2022) serta aturan kampus. Data disimpan di basis data; tidak ada penghapusan otomatis.
- Kapasitas Fasilitator dan Mentor terbatas pada waktu relawan dan harus dihormati oleh sistem.

### Ketergantungan

| Ketergantungan | Penanggung Jawab | Dibutuhkan Paling Lambat | Dampak jika Tidak Tersedia |
|----------------|------------------|--------------------------|----------------------------|
| Persetujuan BRD/PRD dan lingkup percontohan | Pengurus IMM Uinsa Surabaya, Bidang Perkaderan | Sebelum pembangunan dimulai (Minggu ke-2) | Pembangunan tidak dapat dimulai; lingkup melenceng |
| Peninjauan dan persetujuan Bidang Perkaderan atas katalog 20 minat rekomendasi (PRD Lampiran A) beserta deskripsi dan 3–5 kompetensi per minat | Bidang Perkaderan | Sebelum percontohan (Minggu ke-9) | Katalog belum final untuk percontohan; pencocokan dan asesmen belum memiliki dasar yang disepakati |
| Daftar Fasilitator dengan cakupan 1–2 minat dan kapasitas pendampingan aktif | Admin Perkaderan | Sebelum percontohan (Minggu ke-9) | Kader tidak dapat dicocokkan; platform tidak memiliki sisi pasokan |
| Daftar Mentor dengan minat keahlian, kontak, dan persetujuan; sedikitnya 1 Mentor aktif per minat yang dibuka | Bidang Perkaderan, Admin Perkaderan | Sebelum percontohan (Minggu ke-9) | Minat tidak dapat diaktifkan; fitur rujukan Mentor tidak dapat dijalankan |
| Penanggung jawab admin dan proses operasional (pencocokan, tinjauan bulanan, keputusan akun dorman) | Bidang Perkaderan | Sebelum percontohan (Minggu ke-9) | Permintaan tidak ditangani; dasbor tidak ditindaklanjuti |
| Server, domain melalui Cloudflare (CF), dan akses pemelihara | Pemohon / Pemelihara | Sebelum Uji Penerimaan Pengguna (UAT) (Minggu ke-8) | Platform tidak dapat diuji atau diluncurkan |
| Pemberitahuan privasi dan teks persetujuan data kader serta kontak Mentor | Pengurus IMM Uinsa Surabaya | Sebelum percontohan (Minggu ke-9) | Peluncuran harus ditunda demi kepatuhan |
| Ketersediaan waktu Mentor selama percontohan | Mentor | Selama percontohan | Rujukan tidak menghasilkan dampak nyata bagi kader |
| Sumber dana dari proposal dan kepastian biaya server/domain | Pemohon / Pengurus IMM Uinsa Surabaya | Sebelum percontohan (Minggu ke-9) | Peluncuran dapat tertunda atau kapasitas server tidak memadai |

---

## 8. Risiko

| Risiko | Kemungkinan | Dampak | Mitigasi | Penanggung Jawab |
|--------|-------------|--------|----------|------------------|
| Fasilitator kelebihan beban atau kelelahan | Sedang | Tinggi | Batasi kapasitas, tampilkan beban per Fasilitator di dasbor, izinkan Admin mengalihkan, beri pengakuan atas kontribusi Fasilitator. | Bidang Perkaderan |
| Kebutuhan Fasilitator/Mentor tidak sebanding dengan 150 kader dan 20 minat | Sedang | Tinggi | Hitung kebutuhan berdasarkan kapasitas dan cakupan 2 minat, rekrut Fasilitator/Mentor sebelum peluncuran, buka pendaftaran kader secara bertahap bila perlu, pantau kekurangan Mentor per minat di dasbor. | Bidang Perkaderan, Admin Perkaderan |
| Katalog 20 minat rekomendasi belum ditinjau atau disesuaikan Bidang Perkaderan | Sedang | Tinggi | Tinjau PRD Lampiran A, finalkan 20 minat beserta 3–5 kompetensi sebelum Minggu ke-9, verifikasi bahwa setiap minat memiliki Mentor aktif sebelum diaktifkan. | Bidang Perkaderan |
| Kader kurang terlibat dan pencatatan sesi tidak rutin | Sedang | Tinggi | Orientasikan kader melalui Pengurus, buat pencatatan ringan, tandai pendampingan tidak aktif setelah 30 hari, kirim notifikasi dalam aplikasi (BR-009), tinjau pada pertemuan bulanan. | Admin Perkaderan |
| Minat diminta tanpa Fasilitator tersedia | Sedang | Sedang | Arahkan ke antrean Admin, tampilkan minat yang benar-benar dibuka, rekrut Fasilitator dari alumni/pakar, tinjau kebutuhan setiap bulan. | Bidang Perkaderan |
| Mentor lambat atau tidak merespons rujukan | Sedang | Sedang | Hanya Mentor aktif yang dapat dirujuk, tandai rujukan tanpa respons lebih dari 3 hari kerja, kirim pengingat dalam aplikasi (BR-009), izinkan Fasilitator membatalkan dan merujuk ke Mentor lain. | Admin Perkaderan, Fasilitator |
| Data pribadi atau kontak Mentor bocor ke pengguna yang salah | Rendah | Tinggi | Akses berbasis peran, kontak Mentor tidak ditampilkan kepada Kader, hanya Admin, Fasilitator, dan Mentor pemilik data yang dapat melihat, persetujuan kader, catatan audit perubahan Admin, dan data tersimpan terkendali. | Pengembang / Pemelihara |
| Penilaian diri kompetensi bias atau tidak konsisten | Sedang | Sedang | Tetapkan 3–5 kompetensi konkret per minat, beri rubrik penilaian sederhana, gunakan komentar tinjauan Fasilitator dan bukti catatan sesi, jangan jadikan nilai formal. | Bidang Perkaderan |
| Akun dorman menumpuk tanpa keputusan | Sedang | Sedang | Tandai akun tanpa aktivitas masuk 6 bulan, kirim notifikasi ke Admin, sediakan daftar keputusan di dasbor; Admin dapat menonaktifkan atau membiarkan akun. | Admin Perkaderan |
| Perluasan lingkup ke kurikulum formal atau fitur sosial | Sedang | Sedang | Jadikan daftar di luar ruang lingkup sebagai batas mengikat; tunda butir Sebaiknya/Bisa sampai evaluasi percontohan. | Pemilik Produk |
| Ketergantungan pada satu pemelihara | Sedang | Sedang | Jaga arsitektur tetap sederhana, dokumentasikan operasional di TSD, tunjuk sedikitnya dua Admin dan satu pemelihara cadangan. | Pemohon / Pemelihara |

---

## 9. Anggaran & Jadwal

**Estimasi Biaya:** Belum ditentukan — server disesuaikan dengan kebutuhan skala sekitar 150 kader; dana diajukan melalui proposal.  
**Sumber Dana:** Proposal yang diajukan oleh pemohon/Pengurus IMM Uinsa Surabaya.  
**Domain:** Dikelola melalui Cloudflare (CF).  
**Pemeliharaan:** Pemohon / Pemilik Produk (nama pemelihara: [belum diisi]).  
**Admin Perkaderan:** admin  
**Tanggal Mulai Percontohan:** [belum diisi]

| Tonggak | Tanggal Target | Deskripsi |
|---------|----------------|-----------|
| Persetujuan kebutuhan | Minggu ke-2 setelah proyek dimulai | BRD, PRD, dan lingkup percontohan disetujui Pengurus dan Bidang Perkaderan |
| MVP siap Uji Penerimaan Pengguna (UAT) | Minggu ke-8 | Semua kebutuhan P0 selesai dibangun dan diuji |
| Peluncuran percontohan | Minggu ke-10 | 4 rumpun dan 20 minat aktif dengan sedikitnya 1 Mentor aktif per minat, Fasilitator dengan cakupan dan kapasitas memadai, pendaftaran Kader dibuka dengan target sekitar 150 kader sepanjang semester |
| Tinjauan tengah percontohan | Minggu ke-23 | Tinjauan metrik terhadap BO-001 sampai BO-006; penyesuaian proses atau lingkup |
| Evaluasi percontohan dan keputusan perluasan | Minggu ke-36 | Keputusan lanjut/tidak lanjut untuk peluncuran penuh setelah percontohan 26 minggu |

> Tanggal bersifat relatif terhadap waktu mulai proyek dan harus disesuaikan dengan kalender semester Uinsa setelah disetujui.

---

## 10. Persetujuan

| Nama | Peran | Keputusan | Tanggal |
|------|-------|-----------|---------|
| [Nama] | Ketua Umum IMM Uinsa Surabaya | Menunggu | — |
| [Nama] | Ketua Bidang Perkaderan | Menunggu | — |
| [Nama] | Pemilik Produk / Pemimpin Proyek | Menunggu | — |

> Nama dan tanda tangan persetujuan dilewati pada draf ini.

---

## Lampiran

### Referensi
- [Dokumen Kebutuhan Produk (PRD)](./PRD.md)
- Katalog 20 minat rekomendasi: [PRD Lampiran A](./PRD.md)
- [Dokumen Spesifikasi Fungsional (FSD)](./FSD.md)
- [Dokumen Spesifikasi Teknis (TSD)](./TSD.md)
- [Dokumen Desain (DESIGN)](./DESIGN.md)
- Ringkasan masalah inisiatif (diberikan oleh pemohon, Desember 2026)

### Glosarium
- **IMM:** Ikatan Mahasiswa Muhammadiyah.
- **Uinsa:** Universitas Islam Negeri Sunan Ampel Surabaya.
- **Kader:** Anggota IMM yang sedang menjalani pengembangan.
- **Perkaderan:** Proses pengembangan kader di IMM.
- **Rumpun:** Empat kelompok besar minat: Entrepreneur, Politisi, Akademisi, dan Pengabdi Persyarikatan.
- **Minat:** Salah satu dari 20 pilihan pengembangan yang dapat dipilih kader; setiap minat terpetakan ke tepat satu rumpun dan memiliki 3–5 kompetensi target.
- **Fasilitator:** Anggota IMM yang berpengalaman, membina 1–2 minat, mendampingi kader, dan menjembatani kader kepada Mentor.
- **Mentor:** Pakar/ahli di minat tertentu yang memiliki akun platform, menerima rujukan dari Fasilitator, memberi arahan, dan mencatat hasil.
- **Admin Perkaderan:** Pengelola operasional platform dari Bidang Perkaderan.
- **Pendampingan:** Hubungan kerja antara satu kader, satu Fasilitator, dan satu minat.
- **Siklus Pendampingan:** Masa berlaku satu pendampingan, dari aktif hingga ditutup; tidak memiliki tanggal kedaluwarsa tetap dan dapat lintas semester.
- **Rencana Pengembangan:** Kumpulan 1–3 tujuan beserta indikator keberhasilan dan tanggal target dalam satu pendampingan.
- **Rujukan Mentor:** Pencatatan oleh Fasilitator yang menjembatani kader kepada Mentor untuk suatu kebutuhan pengembangan.
- **Asesmen Awal / Akhir:** Penilaian diri kader terhadap kompetensi target minat pada awal dan akhir siklus pendampingan.
- **Akun Dorman:** Akun aktif yang tidak pernah masuk selama 6 bulan berturut-turut; ditandai untuk keputusan Admin, tidak dinonaktifkan otomatis.
- **Pengurus:** Pimpinan/pengelola IMM Uinsa Surabaya.
- **Dasbor:** Halaman ringkasan status dan metrik sesuai peran pengguna.

### Riwayat Perubahan
| Tanggal | Versi | Perubahan | Penulis |
|---------|-------|-----------|---------|
| 17 Des 2026 | 0.1 | Draf awal berdasarkan ringkasan inisiatif | Pemilik Produk |
| 17 Des 2026 | 0.2 | Judul proyek ditetapkan; Mentor (pakar/ahli) menjadi aktor platform; dokumen diterjemahkan ke Bahasa Indonesia | Pemilik Produk |
| 18 Des 2026 | 0.3 | Katalog 4 rumpun dan 20 minat; kader memilih 1–3 minat; pendaftaran mandiri kader; kontak Mentor tidak ditampilkan ke kader; notifikasi dalam aplikasi; siklus tanpa batas tetap; akun dorman 6 bulan diputuskan Admin; target 150 kader; dana proposal, server disesuaikan, domain Cloudflare, pemeliharaan pemohon | Pemilik Produk |
| 18 Des 2026 | 0.4 | Katalog rekomendasi 20 minat tersedia di PRD Lampiran A; kader mengisi biodata terlebih dahulu dan langsung aktif setelah registrasi; kontak Mentor dapat dilihat Admin/Fasilitator/Mentor pemilik data; Admin Perkaderan bernama akun admin; tanggal mulai percontohan, nama pemelihara, dan kolom persetujuan sengaja dikosongkan/dilewati | Pemilik Produk |
| 18 Des 2026 | 0.5 | Menambahkan BR-012: halaman informasi publik yang dapat diakses tanpa masuk dengan tombol Masuk dan Daftar sebagai Kader; memperbarui ruang lingkup dan asumsi | Pemilik Produk |
| 18 Des 2026 | 0.6 | Mengganti bagian peran pengguna dan FAQ pada halaman informasi publik dengan berita terbaru dari situs resmi IMM Uinsa Surabaya (`https://www.immuinsasby.com/`); memperbarui BR-012 dan ruang lingkup | Pemilik Produk |
