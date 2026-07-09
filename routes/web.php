<?php

use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CatatanKerjaController;
use App\Http\Controllers\KasbonController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Controllers\RekapSuratJalanController;
use App\Http\Controllers\KontakController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return auth()->check()
        ? redirect('/dashboard')
        : redirect('/login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Modul Stok Barang
    Route::get('/barang/export',   [BarangController::class, 'export'])->name('barang.export');
    Route::get('/barang/template', [BarangController::class, 'template'])->name('barang.template');
    Route::post('/barang/import',  [BarangController::class, 'import'])->name('barang.import');
    Route::get('/barang',          [BarangController::class, 'index'])->name('barang.index');
    Route::post('/barang',         [BarangController::class, 'store'])->name('barang.store');
    Route::put('/barang/{barang}',    [BarangController::class, 'update'])->name('barang.update');
    Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])->name('barang.destroy');

    // Modul Kontak (Supplier & Buyer)
    Route::get('/kontak/export',   [KontakController::class, 'export'])->name('kontak.export');
    Route::get('/kontak/template', [KontakController::class, 'template'])->name('kontak.template');
    Route::post('/kontak/import',  [KontakController::class, 'import'])->name('kontak.import');
    Route::get('/kontak',          [KontakController::class, 'index'])->name('kontak.index');
    Route::post('/kontak',         [KontakController::class, 'store'])->name('kontak.store');
    Route::put('/kontak/{kontak}',    [KontakController::class, 'update'])->name('kontak.update');
    Route::delete('/kontak/{kontak}', [KontakController::class, 'destroy'])->name('kontak.destroy');

    // Modul Pengeluaran
    Route::get('/pengeluaran/export',          [PengeluaranController::class, 'export'])->name('pengeluaran.export');
    Route::get('/pengeluaran',                 [PengeluaranController::class, 'index'])->name('pengeluaran.index');
    Route::post('/pengeluaran',                [PengeluaranController::class, 'store'])->name('pengeluaran.store');
    Route::put('/pengeluaran/{pengeluaran}',   [PengeluaranController::class, 'update'])->name('pengeluaran.update');
    Route::delete('/pengeluaran/{pengeluaran}',[PengeluaranController::class, 'destroy'])->name('pengeluaran.destroy');

    // Modul Catatan Kerja
    Route::get('/catatan-kerja/export',              [CatatanKerjaController::class, 'export'])->name('catatan-kerja.export');
    Route::get('/catatan-kerja',                     [CatatanKerjaController::class, 'index'])->name('catatan-kerja.index');
    Route::post('/catatan-kerja',                    [CatatanKerjaController::class, 'store'])->name('catatan-kerja.store');
    Route::put('/catatan-kerja/{catatanKerja}',      [CatatanKerjaController::class, 'update'])->name('catatan-kerja.update');
    Route::delete('/catatan-kerja/{catatanKerja}',   [CatatanKerjaController::class, 'destroy'])->name('catatan-kerja.destroy');

    // Modul Penjualan
    Route::get('/penjualan/export',                    [PenjualanController::class, 'export'])->name('penjualan.export');
    Route::get('/penjualan',                           [PenjualanController::class, 'index'])->name('penjualan.index');
    Route::post('/penjualan',                          [PenjualanController::class, 'store'])->name('penjualan.store');
    Route::post('/penjualan/{penjualan}/lunasi-dp',    [PenjualanController::class, 'lunasiDp'])->name('penjualan.lunasi-dp');
    Route::delete('/penjualan/{penjualan}',            [PenjualanController::class, 'destroy'])->name('penjualan.destroy');

    // Modul Pembelian
    Route::get('/pembelian/export',         [PembelianController::class, 'export'])->name('pembelian.export');
    Route::get('/pembelian',                [PembelianController::class, 'index'])->name('pembelian.index');
    Route::post('/pembelian',               [PembelianController::class, 'store'])->name('pembelian.store');
    Route::delete('/pembelian/{pembelian}', [PembelianController::class, 'destroy'])->name('pembelian.destroy');

    // Modul Kasbon
    Route::get('/kasbon/export',            [KasbonController::class, 'export'])->name('kasbon.export');
    Route::get('/kasbon/template',          [KasbonController::class, 'template'])->name('kasbon.template');
    Route::post('/kasbon/import',           [KasbonController::class, 'import'])->name('kasbon.import');
    Route::get('/kasbon',                   [KasbonController::class, 'index'])->name('kasbon.index');
    Route::post('/kasbon',                  [KasbonController::class, 'store'])->name('kasbon.store');
    Route::post('/kasbon/{kasbon}/bayar',   [KasbonController::class, 'bayar'])->name('kasbon.bayar');
    Route::put('/kasbon/{kasbon}',          [KasbonController::class, 'update'])->name('kasbon.update');
    Route::delete('/kasbon/{kasbon}',       [KasbonController::class, 'destroy'])->name('kasbon.destroy');

    // Modul Rekap Surat Jalan
    Route::get('/rekap-surat-jalan/export',            [RekapSuratJalanController::class, 'export'])->name('rekap-surat-jalan.export');
    Route::get('/rekap-surat-jalan/template',          [RekapSuratJalanController::class, 'template'])->name('rekap-surat-jalan.template');
    Route::post('/rekap-surat-jalan/import',           [RekapSuratJalanController::class, 'import'])->name('rekap-surat-jalan.import');
    Route::get('/rekap-surat-jalan',                    [RekapSuratJalanController::class, 'index'])->name('rekap-surat-jalan.index');
    Route::get('/rekap-surat-jalan/create',             [RekapSuratJalanController::class, 'create'])->name('rekap-surat-jalan.create');
    Route::post('/rekap-surat-jalan',                   [RekapSuratJalanController::class, 'store'])->name('rekap-surat-jalan.store');
    Route::get('/rekap-surat-jalan/{rekapSuratJalan}/edit', [RekapSuratJalanController::class, 'edit'])->name('rekap-surat-jalan.edit');
    Route::put('/rekap-surat-jalan/{rekapSuratJalan}',  [RekapSuratJalanController::class, 'update'])->name('rekap-surat-jalan.update');
    Route::delete('/rekap-surat-jalan/{rekapSuratJalan}', [RekapSuratJalanController::class, 'destroy'])->name('rekap-surat-jalan.destroy');
});

// Manajemen User (admin only)
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/users',           [UserController::class, 'index'])->name('users.index');
    Route::post('/users',          [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}',    [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});

require __DIR__.'/auth.php';
