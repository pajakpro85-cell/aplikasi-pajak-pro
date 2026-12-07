<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\TaxObjectController;
use App\Http\Controllers\EksporLaporanController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\ProfilPerusahaanController;
use App\Http\Controllers\RekapitulasiController;
use App\Models\Invoice;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.process');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/rekapitulasi', [RekapitulasiController::class, 'objekPajak'])->name('rekapitulasi.objek-pajak');
Route::get('/rekapitulasi/klaster-pph', [RekapitulasiController::class, 'klasterPph'])->name('rekapitulasi.klaster-pph');
Route::get('/rekapitulasi/lawan-transaksi', [RekapitulasiController::class, 'lawanTransaksi'])->name('rekapitulasi.lawan-transaksi');

Route::get('/hitung-tagihan', function () {
    return view('hitung-tagihan.index');
})->name('hitung-tagihan');

Route::post('/simpan-tagihan', [InvoiceController::class, 'store'])
    ->name('tagihan.store');

Route::get('/daftar-tagihan', [InvoiceController::class, 'index'])->name('daftar-tagihan');
Route::get('/daftar-tagihan/export-xml', [InvoiceController::class, 'exportXml'])->name('daftar-tagihan.export-xml');
Route::get('/cetak-slip/{id}', function ($id) {
    $invoice = Invoice::with(['vendor', 'taxObject.taxCluster'])
        ->find($id);

    return view('cetak-slip.index', compact('id', 'invoice'));
})->name('cetak-slip.show');

Route::delete('/daftar-tagihan/{invoice}', [InvoiceController::class, 'destroy'])
    ->name('tagihan.destroy');
Route::put('/daftar-tagihan/{invoice}', [InvoiceController::class, 'update'])
    ->name('tagihan.update');


Route::get('/rekapitulasi', [RekapitulasiController::class, 'objekPajak'])->name('rekapitulasi.objek-pajak');
Route::get('/rekapitulasi/klaster-pph', [RekapitulasiController::class, 'klasterPph'])->name('rekapitulasi.klaster-pph');
Route::get('/rekapitulasi/lawan-transaksi', [RekapitulasiController::class, 'lawanTransaksi'])->name('rekapitulasi.lawan-transaksi');

Route::get('/ekspor-laporan', [EksporLaporanController::class, 'index'])->name('ekspor-laporan.index');
Route::get('/ekspor-laporan/cetak', [EksporLaporanController::class, 'cetak'])->name('ekspor-laporan.cetak');
Route::get('/ekspor-laporan/xml', [EksporLaporanController::class, 'exportXml'])->name('ekspor-laporan.xml');

Route::get('/pengaturan/pemotong-pajak', [ProfilPerusahaanController::class, 'index'])->name('pengaturan.pemotong-pajak');
Route::post('/pengaturan/pemotong-pajak', [ProfilPerusahaanController::class, 'store'])->name('pengaturan.pemotong-pajak.store');
Route::put('/pengaturan/pemotong-pajak/{profil}', [ProfilPerusahaanController::class, 'update'])->name('pengaturan.pemotong-pajak.update');
Route::delete('/pengaturan/pemotong-pajak/{profil}', [ProfilPerusahaanController::class, 'destroy'])->name('pengaturan.pemotong-pajak.destroy');

Route::get('/pengaturan/vendor', [VendorController::class, 'index'])->name('pengaturan.vendor');
Route::post('/pengaturan/vendor', [VendorController::class, 'store'])->name('pengaturan.vendor.store');
Route::put('/pengaturan/vendor/{vendor}', [VendorController::class, 'update'])->name('pengaturan.vendor.update');
Route::delete('/pengaturan/vendor/{vendor}', [VendorController::class, 'destroy'])->name('pengaturan.vendor.destroy');

Route::get('/pengaturan/master-kop', [TaxObjectController::class, 'index'])->name('master-kop.index');
Route::put('/pengaturan/master-kop/{taxObject}/tarif', [TaxObjectController::class, 'updateTarif'])->name('master-kop.update-tarif');
Route::post('/pengaturan/master-kop/reset', [TaxObjectController::class, 'resetDefault'])->name('master-kop.reset');