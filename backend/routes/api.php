<?php

use App\Http\Controllers\Api\Admin\EksporController as AdminEksporController;
use App\Http\Controllers\Api\Admin\FasilitatorController as AdminFasilitatorController;
use App\Http\Controllers\Api\Admin\MentorController as AdminMentorController;
use App\Http\Controllers\Api\Admin\MinatController as AdminMinatController;
use App\Http\Controllers\Api\Admin\PendampinganController as AdminPendampinganController;
use App\Http\Controllers\Api\Admin\PenggunaController as AdminPenggunaController;
use App\Http\Controllers\Api\Admin\SemesterController as AdminSemesterController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BeritaController;
use App\Http\Controllers\Api\DasborController;
use App\Http\Controllers\Api\KaderController;
use App\Http\Controllers\Api\KatalogController;
use App\Http\Controllers\Api\NotifikasiController;
use App\Http\Controllers\Api\PendampinganController;
use App\Http\Controllers\Api\RencanaController;
use App\Http\Controllers\Api\RujukanController;
use App\Http\Controllers\Api\SesiController;
use App\Http\Controllers\Api\TinjauanController;
use Illuminate\Support\Facades\Route;

Route::get('/berita', [BeritaController::class, 'index'])->name('api.berita');

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,60')->name('api.register');
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware(['auth:sanctum', 'password.changed', 'throttle.writes'])->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('api.change-password');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::get('/minat', [KatalogController::class, 'minat'])->name('api.minat');

    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('api.notifikasi.index');
    Route::get('/notifikasi/ringkasan', [NotifikasiController::class, 'ringkasan'])->name('api.notifikasi.ringkasan');
    Route::post('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'baca'])->name('api.notifikasi.baca');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('api.notifikasi.baca-semua');

    Route::get('/dasbor', [DasborController::class, 'index'])->middleware('role:kader,fasilitator,mentor')->name('api.dasbor');

    Route::get('/pendampingan', [PendampinganController::class, 'index'])->middleware('role:kader,fasilitator,admin')->name('api.pendampingan.index');
    Route::get('/pendampingan/{pendampingan}', [PendampinganController::class, 'show'])->name('api.pendampingan.show');

    Route::get('/rujukan/{rujukan}', [RujukanController::class, 'show'])->name('api.rujukan.show');

    Route::middleware('role:kader,fasilitator')->group(function () {
        Route::post('/pendampingan/{pendampingan}/rencana/tujuan', [RencanaController::class, 'tambahTujuan'])->name('api.rencana.tujuan.tambah');
        Route::patch('/tujuan/{tujuan}', [RencanaController::class, 'ubahTujuan'])->name('api.tujuan.ubah');
        Route::delete('/tujuan/{tujuan}', [RencanaController::class, 'hapusTujuan'])->name('api.tujuan.hapus');
        Route::post('/rencana/{rencana}/terbitkan', [RencanaController::class, 'terbitkan'])->name('api.rencana.terbitkan');
    });

    Route::middleware('role:kader')->group(function () {
        Route::get('/kader/fasilitator-tersedia', [KaderController::class, 'fasilitatorTersedia'])->name('api.kader.fasilitator-tersedia');
        Route::post('/kader/permintaan-minat', [KaderController::class, 'permintaanMinat'])->name('api.kader.permintaan-minat');
        Route::post('/pendampingan/{pendampingan}/batalkan', [KaderController::class, 'batalkan'])->name('api.pendampingan.batalkan');
        Route::put('/sesi/{sesi}/refleksi', [KaderController::class, 'refleksiSesi'])->name('api.sesi.refleksi');
        Route::put('/rujukan/{rujukan}/refleksi', [KaderController::class, 'refleksiRujukan'])->name('api.rujukan.refleksi');
        Route::post('/pendampingan/{pendampingan}/asesmen/{jenis}', [KaderController::class, 'storeAsesmen'])->name('api.asesmen.store');
        Route::patch('/asesmen/{asesmen}', [KaderController::class, 'updateAsesmen'])->name('api.asesmen.update');
    });

    Route::middleware('role:fasilitator')->group(function () {
        Route::post('/pendampingan/{pendampingan}/terima', [PendampinganController::class, 'terima'])->name('api.pendampingan.terima');
        Route::post('/pendampingan/{pendampingan}/tolak', [PendampinganController::class, 'tolak'])->name('api.pendampingan.tolak');
        Route::post('/pendampingan/{pendampingan}/sesi', [SesiController::class, 'store'])->name('api.sesi.store');
        Route::patch('/sesi/{sesi}', [SesiController::class, 'update'])->name('api.sesi.update');
        Route::post('/pendampingan/{pendampingan}/rujukan', [RujukanController::class, 'store'])->name('api.rujukan.store');
        Route::post('/rujukan/{rujukan}/batal', [RujukanController::class, 'batal'])->name('api.rujukan.batal');
        Route::post('/pendampingan/{pendampingan}/tinjauan/buka', [TinjauanController::class, 'buka'])->name('api.tinjauan.buka');
        Route::post('/pendampingan/{pendampingan}/tinjauan/tutup', [TinjauanController::class, 'tutup'])->name('api.tinjauan.tutup');
    });

    Route::middleware('role:mentor')->group(function () {
        Route::get('/rujukan', [RujukanController::class, 'index'])->name('api.rujukan.index');
        Route::post('/rujukan/{rujukan}/terima', [RujukanController::class, 'terima'])->name('api.rujukan.terima');
        Route::post('/rujukan/{rujukan}/tolak', [RujukanController::class, 'tolak'])->name('api.rujukan.tolak');
        Route::patch('/rujukan/{rujukan}/catatan', [RujukanController::class, 'catatan'])->name('api.rujukan.catatan');
        Route::post('/rujukan/{rujukan}/selesai', [RujukanController::class, 'selesai'])->name('api.rujukan.selesai');
    });

    Route::prefix('admin')->middleware('role:admin')->name('api.admin.')->group(function () {
        Route::get('/minat', [AdminMinatController::class, 'index'])->name('minat.index');
        Route::post('/minat', [AdminMinatController::class, 'store'])->name('minat.store');
        Route::patch('/minat/{minat}', [AdminMinatController::class, 'update'])->name('minat.update');

        Route::get('/pengguna', [AdminPenggunaController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna', [AdminPenggunaController::class, 'store'])->name('pengguna.store');
        Route::patch('/pengguna/{user}', [AdminPenggunaController::class, 'update'])->name('pengguna.update');
        Route::post('/pengguna/{user}/reset-sandi', [AdminPenggunaController::class, 'resetSandi'])->name('pengguna.reset');
        Route::post('/pengguna/{user}/status', [AdminPenggunaController::class, 'status'])->name('pengguna.status');

        Route::get('/akun-dorman', [AdminPenggunaController::class, 'akunDorman'])->name('dorman.index');
        Route::post('/akun-dorman/{user}/keputusan', [AdminPenggunaController::class, 'keputusanDorman'])->name('dorman.keputusan');

        Route::patch('/fasilitator/{user}', [AdminFasilitatorController::class, 'update'])->name('fasilitator.update');
        Route::patch('/mentor/{user}', [AdminMentorController::class, 'update'])->name('mentor.update');

        Route::get('/semester', [AdminSemesterController::class, 'index'])->name('semester.index');
        Route::post('/semester', [AdminSemesterController::class, 'store'])->name('semester.store');
        Route::patch('/semester/{semester}', [AdminSemesterController::class, 'update'])->name('semester.update');
        Route::post('/semester/{semester}/aktifkan', [AdminSemesterController::class, 'aktifkan'])->name('semester.aktifkan');

        Route::post('/pendampingan/{pendampingan}/tugaskan', [AdminPendampinganController::class, 'tugaskan'])->name('pendampingan.tugaskan');
        Route::post('/pendampingan/{pendampingan}/alihkan', [AdminPendampinganController::class, 'alihkan'])->name('pendampingan.alihkan');
        Route::post('/pendampingan/{pendampingan}/batalkan', [AdminPendampinganController::class, 'batalkan'])->name('pendampingan.batalkan');
        Route::post('/pendampingan/{pendampingan}/akhiri', [AdminPendampinganController::class, 'akhiri'])->name('pendampingan.akhiri');

        Route::get('/dasbor', [DasborController::class, 'adminDasbor'])->name('dasbor');
        Route::get('/ringkasan-bulanan', [DasborController::class, 'ringkasanBulanan'])->name('ringkasan');
        Route::get('/ekspor/{dataset}', [AdminEksporController::class, 'unduh'])->middleware('throttle:10,60')->name('ekspor');
    });
});
