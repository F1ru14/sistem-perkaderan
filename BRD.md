# Dokumen Kebutuhan Bisnis (BRD)

> **Proyek:** Platform Digital Perkaderan IMM Uinsa Surabaya  
> **Dokumen:** Dokumen Kebutuhan Bisnis (BRD)  
> **Versi:** 0.10 (Draf)  
> **Status:** Draf  
> **Pemilik:** Bidang Perkaderan, IMM Uinsa Surabaya (Pemilik Produk)  
> **Terakhir Diperbarui:** 25 Desember 2026  
> **Terkait:** [PRD](./PRD.md), [FSD](./FSD.md), [TSD](./TSD.md), [DESIGN](./DESIGN.md)

---

## 1. Ringkasan Eksekutif

**Inisiatif:** Platform Digital Perkaderan IMM Uinsa Surabaya — platform web untuk pengembangan kader berbasis minat dan pendampingan berkelanjutan.

**Masalah / Peluang:**  
Pengembangan kader (perkaderan) di IMM Uinsa Surabaya saat ini berjalan secara informal: kader belum dikelompokkan berdasarkan minat, belum memiliki hubungan pendampingan yang konsisten, dan belum memiliki jalur yang terstruktur menuju Mentor (pakar/ahli) yang relevan. Akibatnya, pengembangan bergantung pada inisiatif pribadi, jejaring Fasilitator dan Mentor yang ada belum termanfaatkan secara optimal, dan Pengurus tidak dapat mengukur apakah kader benar-benar berkembang.

**Usulan Inisiatif:**  
Membangun aplikasi web dengan empat aktor: Kader, Fasilitator, Mentor, dan Admin Perkaderan. Setiap Kader didampingi **satu Fasilitator** sejak onboarding. Sebelum mengakses dasbor, Kader wajib melengkapi biodata, mengerjakan **Tes Minat** (tes minat/kecenderungan), memilih **tepat 1 minat** dari 20 pilihan yang tersebar dalam empat rumpun (Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan), dan memilih Fasilitator yang cakupan rumpunnya mencakup rumpun minat Kader. Tes Minat menampilkan rekomendasi minat sebagai saran; Kader tetap dapat memilih minat aktif lain. Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif dan sedikitnya satu Mentor aktif. Fasilitator memberi **3 penugasan per Kader** pada Rencana Pengembangan; Kader mengirim catatan dan tautan bukti, lalu Fasilitator menerima atau meminta revisi. Setelah ketiga penugasan diterima, Fasilitator dapat merekomendasikan Mentor aktif dari rumpun yang sama dengan minat siklus Kader (Mentor dengan minat keahlian persis diprioritaskan) melalui rujukan. Mentor dapat mencatat beberapa pertemuan, semuanya dapat dibaca Kader, lalu menutup rujukan dengan catatan hasil. Kader menulis refleksi dan rencana aksi; siklus minat baru dapat ditutup setelah minimal satu rujukan Mentor selesai dan refleksi Kader terisi. Kontak Mentor tidak ditampilkan kepada Kader di platform; Fasilitator memberikannya. Admin Perkaderan membuat akun non-Kader, mengelola katalog 4 rumpun dan 20 minat, kapasitas dan cakupan rumpun Fasilitator, profil Mentor, antrean pencocokan, dan dasbor dengan notifikasi dalam aplikasi.

**Hasil Bisnis yang Diharapkan:**  
Sekitar 150 kader pada semester percontohan memperoleh rekomendasi minat sebelum memilih satu minat, memiliki satu Fasilitator aktif, 3 penugasan yang terdokumentasi, arahan Mentor yang tercatat pada siklus minat yang relevan, refleksi dan rencana aksi, serta kemajuan kompetensi yang terukur; sementara Pengurus memperoleh visibilitas yang dapat diandalkan atas proses perkaderan dan seluruh data tersimpan di basis data.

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
- **Kesenjangan data:** belum ada data dasar untuk waktu pencocokan, frekuensi pendampingan, penyelesaian penugasan, respons Mentor, atau pertumbuhan kompetensi. Percontohan akan mengumpulkan data dasar yang diperlukan untuk mengevaluasi target di Bagian 3.

---

## 3. Tujuan Bisnis & Indikator Keberhasilan

| ID | Tujuan Bisnis | Indikator | Kondisi Awal | Target | Jangka Waktu | Penanggung Jawab |
|----|---------------|-----------|--------------|--------|--------------|------------------|
| BO-001 | Membuat pengembangan kader terstruktur dan terencana | % kader aktif yang memiliki 3 penugasan ditetapkan Fasilitator dalam 14 hari setelah pendampingan aktif | Belum terlacak (belum ada penugasan terdokumentasi) | ≥ 80% | Akhir semester percontohan (26 minggu setelah peluncuran) | Bidang Perkaderan |
| BO-002 | Menghubungkan kader dengan Fasilitator yang relevan secara cepat | % permintaan pendampingan (per Kader) yang mendapatkan Fasilitator penerima dalam 7 hari kalender | Belum terlacak | ≥ 90% | Akhir semester percontohan | Admin Perkaderan |
| BO-003 | Menjaga pendampingan yang berkelanjutan | % pendampingan aktif dengan sedikitnya 2 catatan sesi per bulan | Belum terlacak | ≥ 70% | Akhir semester percontohan | Bidang Perkaderan / Fasilitator |
| BO-004 | Menumbuhkan wawasan dan kompetensi kader | % kader dengan sedikitnya satu siklus minat selesai yang asesmen awal dan akhirnya meningkat minimal 1 poin (skala 5 poin) pada sedikitnya satu kompetensi target minat | Belum ada asesmen awal | ≥ 75% dari kader terasesmen | Akhir semester percontohan | Bidang Perkaderan |
| BO-005 | Memberi Pengurus visibilitas dan akuntabilitas | % pendampingan aktif dan rujukan Mentor yang tercatat di platform; tinjauan dasbor bulanan yang diselesaikan | Tercatat 0%; belum ada pelaporan | 100% tercatat; 6 tinjauan bulanan per semester | Semester percontohan | Pengurus IMM Uinsa Surabaya |
| BO-006 | Menghubungkan kader dengan Mentor (pakar/ahli) secara efektif | % rujukan Mentor yang mendapat respons dalam 3 hari kerja; % rujukan yang selesai dengan catatan hasil | Belum terlacak | ≥ 80% respons dalam 3 hari kerja; ≥ 70% rujukan selesai dengan catatan hasil | Akhir semester percontohan | Bidang Perkaderan / Fasilitator |

> Target berlaku untuk kohort percontohan dan akan ditinjau terhadap data dasar yang terkumpul sebelum peluncuran penuh.

---

## 4. Kebutuhan Bisnis

| ID | Kebutuhan | Prioritas | Alasan | Pemangku Kepentingan |
|----|-----------|-----------|--------|----------------------|
| BR-001 | Menyediakan katalog 4 rumpun (Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan) dan 20 minat yang terkelola; setiap minat memiliki rumpun, deskripsi, dan 3–5 kompetensi target. | Wajib | Katalog bersama menjadi dasar pengelompokan kader, rujukan Mentor, dan pengukuran pertumbuhan secara konsisten. | Bidang Perkaderan |
| BR-002 | Mewajibkan Kader melengkapi biodata, menyelesaikan Tes Minat, dan memilih tepat 1 minat beserta motivasi dan tujuan awal sebelum mengakses dasbor. | Wajib | Data dasar dan fokus pengembangan tersedia sebelum pendampingan dimulai; Kader memperoleh rekomendasi minat sebelum menentukan satu bidang yang akan dikembangkan. | Kader, Fasilitator |
| BR-003 | Menghubungkan setiap Kader dengan tepat satu Fasilitator aktif yang kapasitasnya tersedia dan cakupan rumpunnya mencakup rumpun minat Kader, disertai antrean Admin, penugasan manual, dan pengalihan untuk pengecualian. Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif; Admin mengatur cakupan rumpun Fasilitator. | Wajib | Satu Fasilitator per Kader menyederhanakan kepemilikan 3 penugasan dan menjaga hubungan pendampingan yang konsisten; cakupan rumpun memastikan setiap rumpun terlayani tanpa memecah pendampingan per minat. | Kader, Fasilitator, Admin Perkaderan |
| BR-004 | Menyediakan Rencana Pengembangan berisi tepat 3 penugasan per Kader yang diberikan Fasilitator; Kader mengirim catatan dan tautan bukti, Fasilitator menerima atau meminta revisi. | Wajib | Memberi jalur pembinaan yang terukur sebelum Kader dihubungkan dengan Mentor; menggantikan rencana tujuan 1–3 yang longgar dengan penugasan yang harus diselesaikan. | Kader, Fasilitator |
| BR-005 | Mendukung sesi pendampingan berkelanjutan antara Kader dan Fasilitatornya dengan catatan terstruktur, tindak lanjut, refleksi, dan visibilitas tanggal sesi terakhir. | Wajib | Pendampingan berkelanjutan hanya terjadi jika komunikasi rutin dan terlihat oleh kedua pihak. | Kader, Fasilitator |
| BR-006 | Menghubungkan Kader dengan Mentor melalui rujukan per siklus minat setelah 3 penugasan Kader diterima. Mentor yang dapat dipilih adalah Mentor aktif yang memiliki minat keahlian di rumpun yang sama dengan minat siklus, dengan prioritas pada minat keahlian yang persis sama; setiap rumpun wajib memiliki sedikitnya satu Mentor aktif. Mentor dapat menambah beberapa catatan pertemuan yang dapat dibaca Kader, lalu menutup rujukan dengan catatan hasil; kontak Mentor tidak ditampilkan kepada Kader. | Wajib | Menjaga model Fasilitator sebagai jembatan menuju pakar, membuat akses ke Mentor dapat diulang serta terlacak, dan memastikan Kader memahami arahan Mentor. | Kader, Fasilitator, Mentor |
| BR-007 | Mencatat asesmen diri kompetensi pada awal dan akhir setiap siklus minat; siklus hanya dapat ditutup setelah ada rujukan Mentor selesai yang sudah direfleksikan Kader (refleksi dan rencana aksi); siklus baru untuk minat yang sama tidak mengulang 3 penugasan. | Wajib | Menyediakan ukuran pertumbuhan kader per minat, memastikan tindak lanjut setelah pertemuan Mentor, tanpa membebani Kader dengan penugasan berulang. | Kader, Fasilitator, Bidang Perkaderan |
| BR-008 | Menyediakan dasbor operasional berbasis peran dan ringkasan berkala bagi Pengurus, termasuk pemantauan penugasan, beban Fasilitator per Kader, cakupan rumpun Fasilitator dan Mentor, rujukan Mentor, dan keputusan akun dorman. | Wajib | Pengurus membutuhkan bukti untuk mengelola beban Fasilitator, menangani hambatan, mengevaluasi program, dan mengendalikan akun. | Pengurus IMM Uinsa Surabaya |
| BR-009 | Memberi tahu pengguna melalui notifikasi dalam aplikasi tentang tindakan yang tertunda (termasuk penugasan, catatan pertemuan Mentor, dan refleksi) dan menandai langkah yang terlambat, serta memberi tahu Admin saat akun tidak masuk 6 bulan agar Admin memutuskan penonaktifannya. | Wajib | Mengurangi Kader yang berhenti di tengah proses dan menjaga keberlanjutan pendampingan; penonaktifan akun tetap merupakan keputusan Admin. | Semua pengguna, Admin Perkaderan |
| BR-010 | Menyediakan ekspor data operasional dan hasil untuk evaluasi serta pelaporan semester. | Sebaiknya | Pengurus membutuhkan data di luar aplikasi untuk laporan dan perencanaan program. | Pengurus IMM Uinsa Surabaya |
| BR-011 | Mengirim pengingat melalui WhatsApp dan menyediakan ekspor jadwal ke kalender. | Bisa | Meningkatkan tingkat respons jika notifikasi dalam aplikasi belum memadai. | Kader, Fasilitator, Mentor |
| BR-012 | Menyediakan halaman informasi publik (situs informasi) yang dapat diakses tanpa masuk, memuat penjelasan program, 4 rumpun dan 20 minat, alur pendampingan, berita terbaru dari situs resmi IMM Uinsa Surabaya, serta tombol menuju Masuk dan Daftar sebagai Kader. | Wajib | Calon kader dan pengunjung memahami program sebelum mendaftar atau masuk, tanpa harus menghubungi pengurus terlebih dahulu. | Calon Kader, Pengurus, Bidang Perkaderan |
| BR-013 | Menyediakan Tes Minat wajib berupa soal minat/kecenderungan sebelum Kader memilih minat; hasil tes menampilkan rekomendasi 3 minat teratas sebagai saran, dengan bank soal awal 20 soal pilihan ganda melalui seeder dan pengelolaan bank soal oleh Admin direncanakan setelah percontohan. Hasil tes dapat dilihat Kader, Fasilitator saat ini, dan Admin, tidak untuk Mentor. | Wajib | Membantu Kader mengenali minat yang sesuai sebelum memilih satu bidang pengembangan; rekomendasi yang terarah meningkatkan kesesuaian minat, Fasilitator, dan Mentor tanpa mengunci pilihan Kader. | Kader, Fasilitator, Bidang Perkaderan |

**Keterangan prioritas:** Wajib = diperlukan agar inisiatif berhasil; Sebaiknya = penting tetapi tidak menghambat peluncuran; Bisa = diinginkan jika biayanya rendah.

---

## 5. Ruang Lingkup

### Dalam Ruang Lingkup
- Halaman informasi publik di `/` yang dapat diakses tanpa login, berisi ringkasan program, 4 rumpun dan 20 minat, alur pendampingan, berita terbaru dari situs resmi IMM Uinsa Surabaya, serta tombol "Masuk" dan "Daftar sebagai Kader"; pengguna yang sudah masuk diarahkan ke dasbor perannya.
- Aplikasi web berbahasa Indonesia dengan akses berbasis peran untuk empat aktor: Kader, Fasilitator, Mentor, dan Admin Perkaderan.
- Pendaftaran mandiri Kader (username dan password) dengan gerbang onboarding: biodata, **Tes Minat**, pemilihan **tepat 1 minat**, dan pemilihan satu Fasilitator wajib selesai sebelum dasbor terbuka; bila belum ada Fasilitator memenuhi syarat, permintaan masuk antrean Admin tanpa menahan Kader di onboarding.
- Tes Minat wajib berupa soal minat/kecenderungan tentang 4 rumpun dan 20 minat; bank soal awal 20 soal pilihan ganda disediakan melalui seeder dan menghasilkan rekomendasi 3 minat teratas sebagai saran. Kader dapat mengulang tes sebelum onboarding dikirim; hasil terakhir yang dipakai. Pengelolaan bank soal oleh Admin direncanakan setelah percontohan.
- Katalog 4 rumpun dan 20 minat beserta deskripsi, kompetensi target, dan status aktif/nonaktif; katalog 20 minat mengikuti rekomendasi pada PRD Lampiran A; minat hanya dapat diaktifkan jika rumpunnya memiliki sedikitnya satu Mentor aktif.
- Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif. Satu Kader didampingi satu Fasilitator yang cakupan rumpunnya mencakup rumpun minat Kader; Fasilitator dapat mencakup lebih dari satu rumpun dan cakupannya diatur Admin. Kapasitas Fasilitator dihitung dari jumlah Kader aktif; Admin dapat menugaskan, mengalihkan, atau membatalkan permintaan nonaktif.
- Rencana Pengembangan berisi tepat 3 penugasan per Kader (sekali per Kader, tidak diulang saat siklus baru): judul, instruksi, hasil yang diharapkan, tenggat; Kader mengirim catatan dan tautan bukti; Fasilitator menerima atau meminta revisi; rujukan Mentor baru terbuka setelah ketiga penugasan diterima.
- Sesi pendampingan Kader–Fasilitator, catatan sesi, dan refleksi kader.
- Siklus minat per Kader–minat: rujukan kepada Mentor aktif yang memiliki minat keahlian di rumpun yang sama dengan minat siklus (prioritas minat persis), beberapa catatan pertemuan Mentor yang dapat dibaca Kader/Fasilitator/Admin, catatan hasil, refleksi dan rencana aksi Kader, asesmen awal dan akhir. Setiap rumpun wajib memiliki sedikitnya satu Mentor aktif; cakupan rumpun Mentor diturunkan dari minat keahliannya.
- Penutupan siklus minat hanya setelah minimal satu rujukan Mentor selesai dan refleksi Kader pada rujukan tersebut terisi; siklus baru untuk minat yang sama menggunakan asesmen awal baru tanpa mengulang 3 penugasan.
- Dasbor untuk keempat peran, termasuk penugasan, beban Fasilitator per Kader, cakupan rumpun Fasilitator dan Mentor, rujukan dan catatan pertemuan Mentor, akun dorman, serta ekspor laporan.
- Notifikasi dan pengingat di dalam aplikasi.
- Percontohan satu semester (26 minggu) dengan target sekitar 150 kader.

### Di Luar Ruang Lingkup
- Mengganti kurikulum formal kaderisasi IMM atau menjadi sistem penilaian akademik kampus.
- Percakapan internal, panggilan video, atau berbagi berkas (tautan ke alat eksternal diperbolehkan di catatan); tidak ada unggah berkas bukti penugasan.
- Pembayaran, donasi, atau pengelolaan keuangan.
- Aplikasi seluler khusus.
- SSO kampus atau integrasi SIAKAD.
- Penonaktifan akun otomatis; sistem hanya memberi tanda dan notifikasi, keputusan tetap di Admin.
- Notifikasi surel dan WhatsApp (WhatsApp ditunda ke P2).
- Sinkronisasi kalender (ditunda ke P2).
- Profil publik kader, portofolio, lencana, atau direktori alumni.
- Rekomendasi berbasis AI (rekomendasi minat pada MVP dihitung dari bobot jawaban tes yang ditetapkan).
- Pengelolaan bank soal tes minat oleh Admin pada MVP (bank soal diisi seeder; fitur pengelolaan direncanakan setelah percontohan).

---

## 6. Pemangku Kepentingan

| Nama / Peran | Kepentingan | Pengaruh | Perlu Persetujuan? |
|--------------|-------------|----------|--------------------|
| Ketua Umum / Pengurus IMM Uinsa Surabaya | Hasil program, anggaran, reputasi perkaderan | Tinggi | Ya |
| Ketua Bidang Perkaderan | Proses terstruktur, katalog relevan, adopsi, pertumbuhan terukur | Tinggi | Ya |
| Admin Perkaderan (nama akun: admin) | Operasional harian: akun, pencocokan Kader–Fasilitator, data Mentor, pemantauan, pelaporan | Sedang | Tidak (dikonsultasikan) |
| Fasilitator | Beban kerja per Kader wajar, konteks Kader jelas, pemberian 3 penugasan dan rujukan mudah | Sedang | Tidak (dikonsultasikan) |
| Mentor (pakar/ahli) | Rujukan relevan dengan konteks jelas, mudah mencatat beberapa pertemuan dan hasil | Sedang | Tidak (dikonsultasikan) |
| Kader | Jalur jelas untuk memilih minat, mendapat satu Fasilitator dan Mentor yang relevan, memahami tindak lanjut, serta berkembang | Rendah | Tidak (dikonsultasikan) |
| Pengembang / Pemelihara | Lingkup dapat dibangun, biaya rendah, mudah dipelihara | Sedang | Tidak (dikonsultasikan) |

---

## 7. Asumsi, Batasan & Ketergantungan

### Asumsi
- Pengunjung dapat membaca informasi program pada halaman informasi publik sebelum memutuskan masuk atau mendaftar; halaman tersebut tidak memuat data pribadi atau kontak Mentor.
- Peserta adalah anggota IMM Uinsa Surabaya. Kader terlebih dahulu mendaftar mandiri cukup dengan username dan password; akun langsung aktif tanpa persetujuan Admin. Setelah masuk, Kader wajib melengkapi biodata (nama, email, NIM, nomor WhatsApp, angkatan), menyelesaikan Tes Minat, memilih tepat 1 minat, dan memilih Fasilitator sebelum dasbor terbuka. Login menggunakan username. Admin dapat menonaktifkan atau mengaktifkan kembali akun.
- Admin membuat akun untuk peran Fasilitator, Mentor, dan Admin; pengguna memakai kata sandi sementara dan wajib menggantinya saat pertama masuk.
- Kader memilih tepat 1 minat dari 20 minat yang tersedia. Setiap minat terpetakan ke tepat satu dari empat rumpun: Entrepreneur, Politisi, Akademisi, Pengabdi Persyarikatan.
- Tes Minat adalah tes minat/kecenderungan (bukan ujian benar-salah) dengan bank soal awal 20 soal pilihan ganda yang disediakan seeder; setiap opsi memiliki bobot ke satu atau beberapa minat dan total skor dihitung di backend. Bobot tidak dikirim ke frontend.
- Rekomendasi tes berupa 3 minat teratas (nama dan rumpun, tanpa persentase/alasan) sebagai saran; Kader tetap bebas memilih minat aktif mana pun. Tes bersifat wajib, dapat diulang sebelum onboarding dikirim, dan hasil terakhir yang dipakai.
- Hasil tes dan rekomendasi dapat dilihat Kader, Fasilitator saat ini, dan Admin; Mentor tidak dapat melihatnya. Pengelolaan bank soal oleh Admin (tambah, ubah, kurangi) direncanakan pada pengembangan setelah percontohan.
- Katalog 20 minat, rumpun, deskripsi, dan 3–5 kompetensi target mengikuti rekomendasi pada PRD Lampiran A dan dapat disunting Admin.
- Setiap rumpun memiliki sedikitnya satu Mentor aktif dan sedikitnya satu Fasilitator aktif. Setiap Kader memiliki **tepat satu Fasilitator aktif** yang cakupan rumpunnya mencakup rumpun minat Kader. Fasilitator dapat mencakup lebih dari satu rumpun; cakupan rumpun Fasilitator diatur Admin. Beban Fasilitator untuk rekomendasi otomatis = jumlah Kader dengan pendampingan aktif; kapasitas Fasilitator diatur Admin dan dihitung per Kader aktif.
- Fasilitator memberi tepat **3 penugasan per Kader** pada Rencana Pengembangan, sekali per Kader dan tidak diulang saat siklus baru. Setiap penugasan berisi judul, instruksi, hasil yang diharapkan, dan tenggat. Kader mengirim catatan dan tautan bukti (tanpa unggah berkas); Fasilitator menerima atau meminta revisi. Rujukan Mentor hanya dapat dibuat setelah ketiga penugasan diterima.
- Mentor adalah pakar/ahli yang memiliki akun di platform. Admin memetakan minat keahlian dan kontak Mentor; cakupan rumpun Mentor diturunkan dari minat keahliannya. Setiap rumpun wajib memiliki sedikitnya satu Mentor aktif. Mentor berkomunikasi dengan Kader di luar platform setelah rujukan diterima.
- Rujukan kepada Mentor dibuat per siklus minat dan memerlukan persetujuan Kader untuk membagikan data yang relevan (nama, minat dan rumpun, motivasi, tujuan awal, alasan/kebutuhan) kepada Mentor tersebut. Fasilitator dapat memilih Mentor aktif yang memiliki minat keahlian di rumpun yang sama dengan minat siklus; Mentor yang minat keahliannya persis sama diprioritaskan.
- Kontak Mentor tidak ditampilkan kepada Kader di platform; setelah rujukan diterima, Fasilitator memberikan kontak Mentor kepada Kader. Admin dan Fasilitator dapat melihat kontak Mentor; Mentor dapat melihat kontaknya sendiri.
- Selama rujukan berstatus `diterima`, Mentor dapat menambah beberapa catatan pertemuan (tanggal, catatan/arahan, opsional jadwal berikutnya); semua catatan dapat dibaca Kader, Fasilitator, dan Admin. Mentor menutup rujukan dengan catatan hasil; setelah itu catatan terkunci.
- Kader menulis refleksi dan rencana aksi (1–3 langkah beserta tenggat) setelah rujukan selesai. Siklus minat hanya dapat ditutup setelah minimal satu rujukan Mentor selesai pada siklus itu dan refleksi Kader pada rujukan tersebut terisi.
- Satu pendampingan adalah hubungan Kader–Fasilitator. Di bawahnya terdapat satu minat Kader dan siklus minat untuk minat tersebut (satu siklus aktif pada satu waktu). Siklus minat dimulai saat pendampingan aktif, tidak memiliki tanggal kedaluwarsa tetap, dan dapat berlangsung lintas semester. Setelah siklus selesai atau diakhiri, Kader dapat memulai siklus baru untuk minat yang sama dengan asesmen awal baru tanpa mengulang 3 penugasan.
- Admin dapat mengakhiri pendampingan aktif lebih awal dengan alasan; seluruh siklus minat aktif menjadi `diakhiri`, rujukan terbuka dibatalkan, dan seluruh catatan menjadi hanya-baca.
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
- Implementasi kode saat ini sudah menerapkan model Opsi B dan cakupan rumpun; aturan baru pada dokumen ini (Tes Minat wajib dan pemilihan tepat 1 minat) belum diterapkan di kode dan menjadi acuan penyesuaian berikutnya.

### Ketergantungan

| Ketergantungan | Penanggung Jawab | Dibutuhkan Paling Lambat | Dampak jika Tidak Tersedia |
|----------------|------------------|--------------------------|----------------------------|
| Persetujuan BRD/PRD dan lingkup percontohan | Pengurus IMM Uinsa Surabaya, Bidang Perkaderan | Sebelum pembangunan dimulai (Minggu ke-2) | Pembangunan tidak dapat dimulai; lingkup melenceng |
| Peninjauan dan persetujuan Bidang Perkaderan atas katalog 20 minat rekomendasi (PRD Lampiran A) beserta deskripsi dan 3–5 kompetensi per minat | Bidang Perkaderan | Sebelum percontohan (Minggu ke-9) | Katalog belum final untuk percontohan; rujukan dan asesmen belum memiliki dasar yang disepakati |
| Bank soal Tes Minat awal (20 soal pilihan ganda beserta opsi dan bobot per minat) ditinjau Bidang Perkaderan | Bidang Perkaderan | Sebelum percontohan (Minggu ke-9) | Tes Minat tidak tersedia atau rekomendasi minat tidak relevan |
| Daftar Fasilitator dengan kapasitas Kader aktif dan cakupan rumpun; sedikitnya 1 Fasilitator aktif per rumpun | Admin Perkaderan | Sebelum percontohan (Minggu ke-9) | Kader tidak dapat dicocokkan untuk rumpun yang tidak tercakup; platform tidak memiliki sisi pasokan |
| Daftar Mentor dengan minat keahlian, kontak, dan persetujuan; sedikitnya 1 Mentor aktif per rumpun (cakupan diturunkan dari minat keahlian) | Bidang Perkaderan, Admin Perkaderan | Sebelum percontohan (Minggu ke-9) | Rumpun tanpa Mentor aktif; rujukan Mentor untuk rumpun tersebut tidak dapat dijalankan |
| Penanggung jawab admin dan proses operasional (pencocokan, tinjauan bulanan, keputusan akun dorman) | Bidang Perkaderan | Sebelum percontohan (Minggu ke-9) | Permintaan tidak ditangani; dasbor tidak ditindaklanjuti |
| Server, domain melalui Cloudflare (CF), dan akses pemelihara | Pemohon / Pemelihara | Sebelum Uji Penerimaan Pengguna (UAT) (Minggu ke-8) | Platform tidak dapat diuji atau diluncurkan |
| Pemberitahuan privasi dan teks persetujuan data kader serta kontak Mentor | Pengurus IMM Uinsa Surabaya | Sebelum percontohan (Minggu ke-9) | Peluncuran harus ditunda demi kepatuhan |
| Ketersediaan waktu Mentor selama percontohan | Mentor | Selama percontohan | Rujukan tidak menghasilkan dampak nyata bagi kader |
| Sumber dana dari proposal dan kepastian biaya server/domain | Pemohon / Pengurus IMM Uinsa Surabaya | Sebelum percontohan (Minggu ke-9) | Peluncuran dapat tertunda atau kapasitas server tidak memadai |
| Penyesuaian kode dan migrasi data ke model satu Fasilitator per Kader dengan cakupan rumpun, Tes Minat wajib, satu minat per Kader, 3 penugasan, dan catatan pertemuan Mentor | Pengembang / Pemelihara | Sebelum UAT (Minggu ke-8) | Implementasi tidak sesuai aturan bisnis yang disetujui |

---

## 8. Risiko

| Risiko | Kemungkinan | Dampak | Mitigasi | Penanggung Jawab |
|--------|-------------|--------|----------|------------------|
| Fasilitator kelebihan beban atau kelelahan | Sedang | Tinggi | Batasi kapasitas per Kader aktif, tampilkan beban per Fasilitator di dasbor, izinkan Admin mengalihkan, beri pengakuan atas kontribusi Fasilitator. | Bidang Perkaderan |
| Kebutuhan Fasilitator/Mentor tidak sebanding dengan 150 kader dan 20 minat | Sedang | Tinggi | Hitung kebutuhan berdasarkan kapasitas Kader, jumlah rumpun, dan jumlah minat, rekrut Fasilitator/Mentor sebelum peluncuran, pastikan setiap rumpun memiliki Fasilitator dan Mentor aktif, buka pendaftaran Kader secara bertahap bila perlu, pantau kekurangan Mentor per rumpun dan sebaran Mentor ahli per minat di dasbor. | Bidang Perkaderan, Admin Perkaderan |
| Fasilitator kurang menguasai minat spesifik Kader karena pembinaan lintas minat | Sedang | Sedang | Batasi cakupan rumpun Fasilitator dan jadikan Admin pengatur cakupan; satu Kader fokus pada satu minat; tegaskan peran Fasilitator sebagai pembina proses dan jembatan; pakar minat tetap Mentor melalui rujukan; pilih Mentor satu rumpun dengan prioritas minat yang sama. | Bidang Perkaderan |
| Soal Tes Minat bias atau tidak relevan sehingga rekomendasi menyesatkan | Sedang | Sedang | Tinjau bank soal bersama Bidang Perkaderan sebelum percontohan; tampilkan rekomendasi sebagai saran, bukan kewajiban; Kader dapat mengulang tes sebelum onboarding dikirim; evaluasi sebaran rekomendasi saat percontohan; sediakan pengelolaan bank soal pada pengembangan berikutnya. | Bidang Perkaderan |
| Mentor satu rumpun kurang spesifik pada minat siklus Kader | Sedang | Sedang | Prioritaskan Mentor yang minat keahliannya persis sama, tampilkan minat keahlian dan rumpun pada pilihan, wajibkan alasan kebutuhan, dan pantau sebaran Mentor ahli per minat di dasbor. | Bidang Perkaderan, Admin Perkaderan |
| 3 penugasan tidak relevan atau terlalu berat | Sedang | Tinggi | Fasilitator wajib menuliskan instruksi dan hasil yang diharapkan yang terukur; Kader dapat mengirim revisi; pantau penugasan lewat tenggat di dasbor; evaluasi contoh penugasan di percontohan. | Bidang Perkaderan |
| Kader tidak menyelesaikan penugasan atau asesmen | Sedang | Tinggi | Dorongan langkah berikutnya, tanda penugasan lewat tenggat, notifikasi dalam aplikasi, formulir ringan, orientasi melalui Pengurus. | Admin Perkaderan |
| Fasilitator melewati tenggat pemberian 3 penugasan atau tidak meninjau kiriman Kader | Sedang | Tinggi | Tandai penugasan belum lengkap setelah 14 hari dan kiriman menunggu tinjauan di dasbor; kirim pengingat dalam aplikasi; pantau pada pertemuan bulanan. | Admin Perkaderan |
| Mentor lambat atau tidak merespons rujukan | Sedang | Sedang | Hanya Mentor aktif yang dapat dirujuk, tandai rujukan tanpa respons lebih dari 3 hari kerja, kirim pengingat dalam aplikasi, izinkan Fasilitator membatalkan dan merujuk ke Mentor lain. | Admin Perkaderan, Fasilitator |
| Catatan pertemuan Mentor tidak lengkap atau tidak dibaca Kader | Sedang | Sedang | Wajibkan minimal satu catatan pertemuan sebelum rujukan selesai; semua catatan dapat dibaca Kader; wajibkan refleksi dan rencana aksi sebelum siklus ditutup. | Fasilitator, Mentor |
| Data pribadi atau kontak Mentor bocor ke pengguna yang salah | Rendah | Tinggi | Akses berbasis peran, kontak Mentor tidak ditampilkan kepada Kader, hanya Admin, Fasilitator, dan Mentor pemilik data yang dapat melihat, persetujuan kader, catatan audit perubahan Admin, dan data tersimpan terkendali. | Pengembang / Pemelihara |
| Penilaian diri kompetensi bias atau tidak konsisten | Sedang | Sedang | Tetapkan 3–5 kompetensi konkret per minat, beri rubrik penilaian sederhana, gunakan komentar tinjauan Fasilitator dan bukti catatan sesi, jangan jadikan nilai formal. | Bidang Perkaderan |
| Akun dorman menumpuk tanpa keputusan | Sedang | Sedang | Tandai akun tanpa aktivitas masuk 6 bulan, kirim notifikasi ke Admin, sediakan daftar keputusan di dasbor; Admin dapat menonaktifkan atau membiarkan akun. | Admin Perkaderan |
| Kode dan data lama tidak sesuai aturan baru sehingga menimbulkan data ganda | Sedang | Tinggi | Selesaikan dokumen, siapkan skrip migrasi (tes minat, satu minat per Kader, Fasilitator per Kader, 3 penugasan, catatan pertemuan), uji regresi terhadap FSD, dan backup sebelum migrasi. | Pengembang / Pemelihara |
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
| MVP siap Uji Penerimaan Pengguna (UAT) | Minggu ke-8 | Semua kebutuhan P0 selesai dibangun dan diuji, termasuk penyesuaian kode ke aturan baru |
| Peluncuran percontohan | Minggu ke-10 | 4 rumpun dan 20 minat aktif; setiap rumpun memiliki sedikitnya 1 Mentor aktif dan 1 Fasilitator aktif; Fasilitator memiliki kapasitas Kader memadai; pendaftaran Kader dibuka dengan target sekitar 150 kader sepanjang semester |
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
- **Minat:** Salah satu dari 20 pilihan pengembangan yang dapat dipilih kader; setiap Kader memilih tepat satu minat yang terpetakan ke tepat satu rumpun dan memiliki 3–5 kompetensi target.
- **Tes Minat:** Tes minat/kecenderungan wajib sebelum Kader memilih minat; berisi soal pilihan ganda dengan bobot ke minat dan menghasilkan rekomendasi minat sebagai saran.
- **Rekomendasi Minat:** Tiga minat teratas hasil perhitungan jawaban Tes Minat yang ditampilkan kepada Kader sebagai saran; Kader tetap bebas memilih minat aktif lain.
- **Fasilitator:** Anggota IMM berpengalaman yang mendampingi satu Kader pada minat tunggal dalam cakupan rumpunnya dan menjembatani Kader kepada Mentor; cakupan rumpunnya satu atau beberapa rumpun yang diatur Admin. Setiap rumpun wajib memiliki sedikitnya satu Fasilitator aktif.
- **Mentor:** Pakar/ahli di satu atau beberapa minat yang memiliki akun platform, menerima rujukan dari Fasilitator untuk siklus minat pada rumpun keahliannya, memberi arahan melalui catatan pertemuan, dan mencatat hasil. Cakupan rumpunnya diturunkan dari minat keahliannya; setiap rumpun wajib memiliki sedikitnya satu Mentor aktif.
- **Cakupan Rumpun:** Daftar rumpun yang menjadi wilayah pembinaan Fasilitator (disimpan eksplisit dan diatur Admin) atau wilayah keahlian Mentor (diturunkan dari minat keahliannya). Menjadi syarat pencocokan Kader–Fasilitator dan Fasilitator–Mentor.
- **Admin Perkaderan:** Pengelola operasional platform dari Bidang Perkaderan.
- **Pendampingan:** Hubungan kerja antara satu Kader dan satu Fasilitator.
- **Siklus Minat:** Satu siklus pengembangan untuk minat tunggal Kader di bawah pendampingan aktif; berisi rujukan Mentor, catatan pertemuan, asesmen, refleksi dan rencana aksi, serta status `aktif`, `selesai`, atau `diakhiri`. Siklus dapat berakhir lalu dimulai lagi untuk minat yang sama dengan asesmen awal baru.
- **Rencana Pengembangan:** Wadah 3 penugasan per Kader pada satu pendampingan.
- **Penugasan Kader:** Tugas yang diberikan Fasilitator kepada Kader; berisi judul, instruksi, hasil yang diharapkan, tenggat, status (`diberikan`, `dikumpulkan`, `revisi`, `diterima`), catatan Kader, tautan bukti, dan umpan balik Fasilitator. Tepat 3 penugasan per Kader dan tidak diulang saat siklus baru.
- **Rujukan Mentor:** Pencatatan oleh Fasilitator untuk menjembatani Kader kepada Mentor pada satu siklus minat, setelah 3 penugasan Kader diterima.
- **Catatan Pertemuan Mentor:** Catatan hasil pertemuan yang ditambahkan Mentor selama rujukan `diterima`; dapat lebih dari satu dan dapat dibaca Kader, Fasilitator, dan Admin.
- **Refleksi & Rencana Aksi:** Tulisan Kader setelah rujukan Mentor selesai, berisi refleksi dan 1–3 langkah tindak lanjut beserta tenggat; wajib terisi sebelum siklus minat ditutup.
- **Asesmen Awal / Akhir:** Penilaian diri kader terhadap kompetensi target minat pada awal dan akhir siklus minat.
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
| 20 Des 2026 | 0.7 | Mengubah pendaftaran Kader menjadi username dan password, biodata dilengkapi setelah masuk, dan login menggunakan username | Pemilik Produk |
| 20 Des 2026 | 0.8 | Opsi B: satu Kader satu Fasilitator lintas rumpun, kapasitas per Kader; Rencana Pengembangan menjadi tepat 3 penugasan per Kader sekali seumur siklus Kader; rujukan Mentor terbuka setelah 3 penugasan diterima; catatan pertemuan Mentor dapat lebih dari satu dan dibaca Kader; refleksi dan rencana aksi Kader; siklus minat hanya ditutup setelah rujukan Mentor selesai dan refleksi terisi; memperbarui tujuan, kebutuhan, asumsi, risiko, dan glosarium | Pemilik Produk |
| 23 Des 2026 | 0.9 | Menambahkan cakupan rumpun Fasilitator (satu atau beberapa rumpun, diatur Admin, setiap rumpun memiliki sedikitnya satu Fasilitator aktif); mengubah pencocokan Mentor menjadi per rumpun dengan prioritas minat keahlian persis dan kewajiban setiap rumpun memiliki sedikitnya satu Mentor aktif; memperbarui BR-003, BR-006, BR-008, ruang lingkup, asumsi, ketergantungan, risiko, jadwal peluncuran, dan glosarium | Pemilik Produk |
| 25 Des 2026 | 0.10 | Menambahkan Tes Minat wajib sebelum pemilihan minat (BR-013) dengan bank soal awal dari seeder, rekomendasi 3 minat sebagai saran, hasil dapat dilihat Kader/Fasilitator/Admin, dan pengelolaan bank soal oleh Admin sebagai rencana berikutnya; mengubah pemilihan minat Kader menjadi tepat 1 minat; memperbarui ringkasan, BR-002/BR-003, ruang lingkup, asumsi, ketergantungan, risiko, glosarium | Pemilik Produk |
