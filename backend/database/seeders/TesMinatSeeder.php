<?php

namespace Database\Seeders;

use App\Models\Minat;
use App\Models\TesMinatOpsi;
use App\Models\TesMinatSoal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TesMinatSeeder extends Seeder
{
    public function run(): void
    {
        $kode = [
            'E1' => 'Kewirausahaan Sosial',
            'E2' => 'Bisnis Digital & Pemasaran',
            'E3' => 'Manajemen Keuangan & Pembukuan Usaha',
            'E4' => 'Pengembangan Produk & Inovasi',
            'E5' => 'Kemandirian Ekonomi & Koperasi Mahasiswa',
            'P1' => 'Kebijakan Publik & Analisis Isu',
            'P2' => 'Advokasi & Hak Mahasiswa',
            'P3' => 'Kepemimpinan Organisasi',
            'P4' => 'Komunikasi Publik & Debat',
            'P5' => 'Literasi Hukum & Tata Kelola Organisasi',
            'A1' => 'Penulisan Ilmiah & Publikasi',
            'A2' => 'Metodologi Penelitian',
            'A3' => 'Literasi Data & Statistik',
            'A4' => 'Kajian Keislaman & Pemikiran Islam',
            'A5' => 'Bahasa Asing untuk Kajian Akademik',
            'S1' => 'Dakwah & Komunikasi Islami',
            'S2' => 'Pengabdian Masyarakat & Pemberdayaan',
            'S3' => 'Filantropi & Manajemen Amal Usaha',
            'S4' => 'Kaderisasi & Pembinaan Anggota',
            'S5' => 'Resolusi Konflik & Mediasi',
        ];

        $minatId = Minat::whereIn('nama', array_values($kode))->pluck('id', 'nama')->all();
        $hilang = array_diff(array_values($kode), array_keys($minatId));
        if ($hilang !== []) {
            throw new RuntimeException('Katalog minat belum lengkap untuk TesMinatSeeder: '.implode(', ', $hilang));
        }

        DB::transaction(function () use ($kode, $minatId) {
            foreach ($this->soal() as $i => [$teksSoal, $opsi]) {
                $soal = TesMinatSoal::updateOrCreate(
                    ['urutan' => $i + 1],
                    ['teks' => $teksSoal, 'status' => 'aktif'],
                );

                foreach ($opsi as $j => [$teksOpsi, $bobot]) {
                    $baris = TesMinatOpsi::updateOrCreate(
                        ['soal_id' => $soal->id, 'urutan' => $j + 1],
                        ['teks' => $teksOpsi],
                    );
                    DB::table('tes_minat_opsi_bobot')->where('opsi_id', $baris->id)->delete();
                    $isi = [];
                    foreach ($bobot as $k => $nilai) {
                        $isi[] = [
                            'opsi_id' => $baris->id,
                            'minat_id' => $minatId[$kode[$k]],
                            'bobot' => $nilai,
                        ];
                    }
                    DB::table('tes_minat_opsi_bobot')->insert($isi);
                }
            }
        });
    }

    /** @return array<int, array{0: string, 1: array<int, array{0: string, 1: array<string, int>}>}> */
    private function soal(): array
    {
        return [
            [
                'Ketika melihat masalah di lingkungan sekitar, langkah pertama yang paling menarik bagimu adalah',
                [
                    ['Merancang usaha sosial yang dapat membantu penyelesaian masalah', ['E1' => 5, 'E5' => 2]],
                    ['Menelusuri akar masalah dan kebijakan yang terkait', ['P1' => 5, 'A2' => 2]],
                    ['Mengumpulkan data dan menelaah literatur', ['A2' => 5, 'A3' => 3]],
                    ['Mengajak warga berdiskusi mencari solusi bersama', ['S2' => 5, 'S4' => 2]],
                ],
            ],
            [
                'Kegiatan kampus yang paling kamu nikmati adalah',
                [
                    ['Membuat konten dan kampanye untuk produk', ['E2' => 5, 'P4' => 2]],
                    ['Berdebat dan menyampaikan pendapat di forum', ['P4' => 5, 'P2' => 2]],
                    ['Menulis artikel ilmiah dan menelaah sumber', ['A1' => 5, 'A5' => 2]],
                    ['Mendampingi anggota baru mengenal organisasi', ['S4' => 5, 'S1' => 2]],
                ],
            ],
            [
                'Saat diberi kepercayaan mengelola dana kegiatan, kamu paling suka',
                [
                    ['Menyusun anggaran dan pembukuan yang rapi', ['E3' => 5, 'P5' => 2]],
                    ['Menyusun proposal kegiatan yang berdampak', ['P1' => 5, 'S3' => 2]],
                    ['Menghitung capaian kegiatan dengan data statistik', ['A3' => 5, 'A1' => 2]],
                    ['Membuat laporan yang transparan dan amanah', ['S3' => 5, 'P5' => 2]],
                ],
            ],
            [
                'Peran yang paling cocok untukmu dalam sebuah tim adalah',
                [
                    ['Penggagas produk atau layanan baru', ['E4' => 5, 'E1' => 2]],
                    ['Pemimpin rapat dan pengambil keputusan', ['P3' => 5, 'P4' => 2]],
                    ['Penulis laporan dan penyusun dokumen', ['A1' => 5, 'P5' => 2]],
                    ['Penengah ketika terjadi perbedaan pendapat', ['S5' => 5, 'S4' => 2]],
                ],
            ],
            [
                'Cara paling nyaman bagimu menyampaikan gagasan adalah',
                [
                    ['Promosi melalui media digital', ['E2' => 5, 'S1' => 2]],
                    ['Pidato atau orasi di depan forum', ['P4' => 5, 'P3' => 2]],
                    ['Presentasi hasil kajian yang sistematis', ['A1' => 5, 'A5' => 2]],
                    ['Dialog empatik dan ceramah yang menyejukkan', ['S1' => 5, 'S4' => 2]],
                ],
            ],
            [
                'Masalah yang paling ingin kamu selesaikan adalah',
                [
                    ['Kemiskinan melalui usaha bersama', ['E5' => 5, 'E1' => 2]],
                    ['Aturan atau kebijakan yang tidak adil', ['P2' => 5, 'P5' => 2]],
                    ['Minimnya kajian keislaman yang kontekstual', ['A4' => 5, 'A1' => 2]],
                    ['Konflik yang terjadi di tengah masyarakat', ['S5' => 5, 'S2' => 2]],
                ],
            ],
            [
                'Data dan angka paling berguna bagimu untuk',
                [
                    ['Menghitung harga jual dan laba usaha', ['E3' => 5, 'A3' => 2]],
                    ['Menjadi bukti dalam advokasi kebijakan', ['P1' => 5, 'P2' => 2]],
                    ['Menjadi bahan utama sebuah penelitian', ['A3' => 5, 'A2' => 2]],
                    ['Menilai dampak program pengabdian', ['S2' => 5, 'E1' => 2]],
                ],
            ],
            [
                'Kegiatan sukarela yang paling kamu sukai adalah',
                [
                    ['Membantu pengelolaan koperasi mahasiswa', ['E5' => 5, 'E3' => 2]],
                    ['Mengorganisasi advokasi hak mahasiswa', ['P2' => 5, 'P3' => 2]],
                    ['Mengkaji teks klasik dan pemikiran Islam bersama', ['A4' => 5, 'A5' => 2]],
                    ['Terjun langsung memberdayakan masyarakat', ['S2' => 5, 'S3' => 2]],
                ],
            ],
            [
                'Ketika produk atau kegiatanmu kurang diminati, kamu cenderung',
                [
                    ['Menguji ulang ide dan menyempurnakan produk', ['E4' => 5, 'E2' => 2]],
                    ['Mendengarkan masukan publik dan memperbaiki pesan', ['P4' => 5, 'P1' => 2]],
                    ['Memperbaiki metodologi dan instrumen', ['A2' => 5, 'A3' => 2]],
                    ['Mengevaluasi pendampingan bersama warga', ['S2' => 5, 'S4' => 2]],
                ],
            ],
            [
                'Keterampilan yang paling ingin kamu kuasai adalah',
                [
                    ['Negosiasi bisnis dan kemitraan', ['E2' => 5, 'E5' => 2]],
                    ['Bernegosiasi dan berargumentasi di ruang publik', ['P4' => 5, 'P2' => 2]],
                    ['Membaca sumber berbahasa asing untuk kajian', ['A5' => 5, 'A4' => 2]],
                    ['Memfasilitasi musyawarah dan mediasi', ['S5' => 5, 'S4' => 2]],
                ],
            ],
            [
                'Cara kamu paling suka mempelajari hal baru adalah',
                [
                    ['Mencoba langsung peluang usaha kecil', ['E1' => 5, 'E4' => 2]],
                    ['Membaca peraturan dan AD/ART organisasi', ['P5' => 5, 'P3' => 2]],
                    ['Menelaah jurnal dan buku ilmiah', ['A1' => 5, 'A4' => 2]],
                    ['Berdiskusi dan belajar bersama warga', ['S2' => 5, 'S1' => 2]],
                ],
            ],
            [
                'Acara yang paling ingin kamu ikuti adalah',
                [
                    ['Pameran usaha mahasiswa', ['E5' => 5, 'E2' => 2]],
                    ['Simposium kebijakan publik', ['P1' => 5, 'P4' => 2]],
                    ['Konferensi akademik dan publikasi', ['A1' => 5, 'A5' => 2]],
                    ['Pelatihan kaderisasi dan pembinaan anggota', ['S4' => 5, 'S1' => 2]],
                ],
            ],
            [
                'Saat menghadapi perbedaan pandangan yang tajam, kamu memilih',
                [
                    ['Menjaga usaha tetap beretika dan bermanfaat', ['E1' => 5, 'E3' => 2]],
                    ['Memperjuangkan hak dengan data yang kuat', ['P2' => 5, 'P1' => 2]],
                    ['Merujuk pada kajian keislaman dan sumber terpercaya', ['A4' => 5, 'A5' => 2]],
                    ['Mengajak berdialog untuk mencari jalan damai', ['S5' => 5, 'S1' => 2]],
                ],
            ],
            [
                'Kemampuan mengatur jalannya organisasi paling menarik pada bidang',
                [
                    ['Pengelolaan usaha bersama', ['E5' => 5, 'E3' => 2]],
                    ['Visi organisasi dan keputusan musyawarah', ['P3' => 5, 'P5' => 2]],
                    ['Penyusunan instrumen dan laporan penelitian', ['A2' => 5, 'A1' => 2]],
                    ['Program amal usaha dan kegiatan sosial', ['S3' => 5, 'S2' => 2]],
                ],
            ],
            [
                'Cara yang paling kamu inginkan untuk memberi dampak adalah',
                [
                    ['Menciptakan lapangan kerja dan usaha berkelanjutan', ['E1' => 5, 'E3' => 2]],
                    ['Memperbaiki kebijakan yang merugikan mahasiswa', ['P1' => 5, 'P2' => 2]],
                    ['Menghasilkan karya ilmiah yang bermanfaat', ['A1' => 5, 'A2' => 2]],
                    ['Memberdayakan masyarakat melalui program pendampingan', ['S2' => 5, 'S3' => 2]],
                ],
            ],
            [
                'Media yang paling ingin kamu kembangkan adalah',
                [
                    ['Kanal penjualan digital dan pemasaran', ['E2' => 5, 'E4' => 2]],
                    ['Media opini dan rilis pers', ['P4' => 5, 'P1' => 2]],
                    ['Jurnal dan publikasi ilmiah', ['A1' => 5, 'A5' => 2]],
                    ['Media dakwah dan edukasi warga', ['S1' => 5, 'S3' => 2]],
                ],
            ],
            [
                'Tantangan yang paling memotivasimu adalah',
                [
                    ['Merintis usaha dari nol', ['E4' => 5, 'E1' => 2]],
                    ['Menegakkan tata kelola organisasi yang adil', ['P5' => 5, 'P3' => 2]],
                    ['Memahami data dan analisis yang rumit', ['A3' => 5, 'A2' => 2]],
                    ['Mendampingi warga hingga berdaya', ['S2' => 5, 'S4' => 2]],
                ],
            ],
            [
                'Dalam diskusi kelompok, kamu cenderung',
                [
                    ['Mengusulkan ide bisnis atau inovasi', ['E2' => 5, 'E4' => 2]],
                    ['Merangkum dan memimpin pengambilan keputusan', ['P3' => 5, 'P4' => 2]],
                    ['Menanyakan metodologi dan sumber rujukan', ['A2' => 5, 'A4' => 2]],
                    ['Memastikan semua orang didengar', ['S5' => 5, 'S1' => 2]],
                ],
            ],
            [
                'Warisan yang ingin kamu tinggalkan adalah',
                [
                    ['Usaha sosial yang berkelanjutan', ['E1' => 5, 'E5' => 2]],
                    ['Kebijakan yang berpihak kepada mahasiswa', ['P2' => 5, 'P1' => 2]],
                    ['Karya tulis dan riset yang bermanfaat', ['A1' => 5, 'A3' => 2]],
                    ['Komunitas yang terorganisir dan berdaya', ['S4' => 5, 'S2' => 2]],
                ],
            ],
            [
                'Waktu luang yang paling bermakna bagimu digunakan untuk',
                [
                    ['Mengembangkan usaha kecil', ['E3' => 5, 'E5' => 2]],
                    ['Berdiskusi tentang isu publik', ['P1' => 5, 'P4' => 2]],
                    ['Belajar bahasa asing dan kajian keislaman', ['A5' => 5, 'A4' => 2]],
                    ['Kegiatan sosial dan filantropi', ['S3' => 5, 'S5' => 2]],
                ],
            ],
        ];
    }
}
