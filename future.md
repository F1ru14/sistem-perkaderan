# Future Improvements

Catatan temuan **Nice to have** dari review kode fitur cakupan rumpun Fasilitator dan pencocokan Mentor per rumpun (23 Desember 2026). Tidak menghambat fungsi saat ini.

## 1. Kurangi tiga query hitung Kader aktif per Fasilitator pada daftar kandidat

**Lokasi:**
- `backend/app/Services/PencocokanService.php:62-65`
- `backend/app/Services/PencocokanService.php:160-183`
- `backend/app/Http/Controllers/Api/KaderController.php:31-43`

**Masalah:**
Satu panggilan `GET /api/kader/fasilitator-tersedia` menjalankan `COUNT(*)` pendampingan aktif per kandidat tiga kali:
1. Di `memenuhiSyarat()` saat filter kandidat.
2. Di `sortBy()` saat mengurutkan berdasarkan beban aktif.
3. Di `KaderController::fasilitatorTersedia()` saat menyusun respons.

Dengan 50 Fasilitator, satu pemuatan halaman Orientasi Minat menjalankan sekitar 150 query `COUNT(*)` ditambah query profil. Pada skala percontohan ini masih kecil, tetapi pekerjaan berulang dan bertambah linear seiring jumlah Fasilitator.

**Usulan perbaikan:**
Muat jumlah pendampingan aktif sekali per kandidat, misalnya dengan `withCount(['pendampinganSebagaiFasilitator as beban_aktif' => fn ($q) => $q->where('status', 'aktif')])`, lalu gunakan nilai tersebut untuk kelayakan kapasitas, pengurutan, dan field respons `beban_aktif`.

**Manfaat:** Mengurangi sekitar 150 query menjadi satu query agregat untuk 50 Fasilitator. Perlu dicek ulang test kandidat dan kapasitas setelah perubahan.

---

## 2. Samakan janji DESIGN S-019 dengan Profil Mentor yang sebenarnya

**Lokasi:**
- `DESIGN.md:125` (S-019)
- `backend/app/Http/Resources/UserResource.php:39-48`
- `frontend/src/pages/ProfilPage.tsx:101-113`

**Masalah:**
`DESIGN.md` S-019 menyebut halaman Profil menampilkan **cakupan rumpun untuk Mentor**. Saat ini `UserResource` hanya mengirim `minat_keahlian` untuk Mentor, dan `ProfilPage` hanya merender lencana minat keahlian. Ringkasan cakupan rumpun baru tampil di halaman Admin Mentor dan dasbor Admin, belum di Profil milik Mentor sendiri.

**Usulan perbaikan (pilih salah satu):**
- **Tampilkan di aplikasi:** tambahkan `rumpun` pada branch Mentor di `UserResource` (diturunkan dari `minatMentor`) dan render ringkasan cakupan rumpun di `ProfilPage`.
- **Selaraskan dokumen:** hapus frasa `cakupan rumpun untuk Mentor` dari `DESIGN.md` S-019 jika ringkasan tersebut memang hanya dibutuhkan di halaman Admin.

**Manfaat:** Menghilangkan ketidaksesuaian antara dokumen desain dan perilaku aplikasi.
