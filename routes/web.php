<?php

use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EkskulController as AdminEkskulController;
use App\Http\Controllers\Admin\GuruController as AdminGuruController;
use App\Http\Controllers\Admin\InformasiController as AdminInformasiController;
use App\Http\Controllers\Admin\JadwalController as AdminJadwalController;
use App\Http\Controllers\Admin\KelasSiswaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Guru\AbsenGuruController;
use App\Http\Controllers\Guru\AbsensiSiswaController;
use App\Http\Controllers\Guru\CatatanKegiatanController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\EkskulController as GuruEkskulController;
use App\Http\Controllers\InformasiViewController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\SimDateController;
use App\Http\Controllers\Wali\MonitoringController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/ganti-sandi', [AuthController::class, 'showForcePassword'])->name('password.force.show');
    Route::post('/ganti-sandi', [AuthController::class, 'updateForcePassword'])->name('password.force.update');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active', 'role:admin'])
    ->group(function () {
        Route::post('/sim-date', [SimDateController::class, 'update'])->name('sim-date.update');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/kelas-siswa', [KelasSiswaController::class, 'index'])->name('kelas-siswa.index');
        Route::post('/kelas', [KelasSiswaController::class, 'storeKelas'])->name('kelas.store');
        Route::post('/siswa', [KelasSiswaController::class, 'storeSiswa'])->name('siswa.store');
        Route::put('/siswa/{siswa}', [KelasSiswaController::class, 'updateSiswa'])->name('siswa.update');

        Route::get('/guru', [AdminGuruController::class, 'index'])->name('guru.index');
        Route::post('/guru', [AdminGuruController::class, 'store'])->name('guru.store');
        Route::put('/guru/{guru}', [AdminGuruController::class, 'update'])->name('guru.update');
        Route::post('/guru/{guru}/koreksi-absen', [AdminGuruController::class, 'koreksiAbsen'])->name('guru.koreksi-absen');

        Route::get('/ekskul', [AdminEkskulController::class, 'index'])->name('ekskul.index');
        Route::post('/ekskul', [AdminEkskulController::class, 'store'])->name('ekskul.store');
        Route::put('/ekskul/{ekskul}', [AdminEkskulController::class, 'update'])->name('ekskul.update');
        Route::delete('/ekskul/{ekskul}', [AdminEkskulController::class, 'destroy'])->name('ekskul.destroy');
        Route::post('/ekskul/{ekskul}/catat', [GuruEkskulController::class, 'catat'])->name('ekskul.catat');

        Route::get('/akun', [AkunController::class, 'index'])->name('akun.index');
        Route::post('/akun', [AkunController::class, 'store'])->name('akun.store');
        Route::patch('/akun/{user}/toggle', [AkunController::class, 'toggleActive'])->name('akun.toggle');
        Route::post('/akun/{user}/reset-password', [AkunController::class, 'resetPassword'])->name('akun.reset');

        Route::get('/jadwal', [AdminJadwalController::class, 'index'])->name('jadwal.index');
        Route::post('/jadwal', [AdminJadwalController::class, 'store'])->name('jadwal.store');
        Route::put('/jadwal/{jadwal}', [AdminJadwalController::class, 'update'])->name('jadwal.update');
        Route::patch('/jadwal/{jadwal}/toggle-auto', [AdminJadwalController::class, 'toggleAuto'])->name('jadwal.toggle-auto');
        Route::delete('/jadwal/{jadwal}', [AdminJadwalController::class, 'destroy'])->name('jadwal.destroy');

        Route::get('/informasi', [InformasiViewController::class, 'index'])->name('informasi.index');
        Route::post('/informasi', [AdminInformasiController::class, 'store'])->name('informasi.store');
        Route::put('/informasi/{informasi}', [AdminInformasiController::class, 'update'])->name('informasi.update');
        Route::patch('/informasi/{informasi}/toggle-auto', [AdminInformasiController::class, 'toggleAuto'])->name('informasi.toggle-auto');
        Route::delete('/informasi/{informasi}', [AdminInformasiController::class, 'destroy'])->name('informasi.destroy');

        Route::get('/rekap', [RekapController::class, 'index'])->name('rekap.index');
        Route::get('/rekap/export', [RekapController::class, 'export'])->name('rekap.export');
    });

Route::prefix('guru')
    ->name('guru.')
    ->middleware(['auth', 'active', 'role:guru'])
    ->group(function () {
        Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');
        Route::get('/absen-saya', [AbsenGuruController::class, 'index'])->name('absen-saya.index');
        Route::post('/absen-saya', [AbsenGuruController::class, 'store'])->name('absen-saya.store');

        Route::get('/absensi-siswa', [AbsensiSiswaController::class, 'index'])->name('absensi-siswa.index');
        Route::post('/absensi-siswa', [AbsensiSiswaController::class, 'store'])->name('absensi-siswa.store');
        Route::post('/pengajuan-izin/{izin}/apply', [AbsensiSiswaController::class, 'applyIzin'])->name('pengajuan-izin.apply');
        Route::post('/pengajuan-izin/{izin}/reject', [AbsensiSiswaController::class, 'rejectIzin'])->name('pengajuan-izin.reject');

        Route::get('/kegiatan', [CatatanKegiatanController::class, 'index'])->name('kegiatan.index');
        Route::post('/kegiatan/batch', [CatatanKegiatanController::class, 'storeBatch'])->name('kegiatan.batch');

        Route::get('/ekskul', [GuruEkskulController::class, 'index'])->name('ekskul.index');
        Route::post('/ekskul/{ekskul}/catat', [GuruEkskulController::class, 'catat'])->name('ekskul.catat');

        Route::get('/informasi', [InformasiViewController::class, 'index'])->name('informasi.index');
        Route::get('/rekap', [RekapController::class, 'index'])->name('rekap.index');
        Route::get('/rekap/export', [RekapController::class, 'export'])->name('rekap.export');
    });

Route::prefix('wali')
    ->name('wali.')
    ->middleware(['auth', 'active', 'role:wali'])
    ->group(function () {
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring');
        Route::get('/anak/{siswa}', [MonitoringController::class, 'showAnak'])->name('anak.show');
        Route::post('/pengajuan-izin', [MonitoringController::class, 'storeIzin'])->name('pengajuan-izin.store');
        Route::get('/informasi', [InformasiViewController::class, 'index'])->name('informasi.index');
    });
