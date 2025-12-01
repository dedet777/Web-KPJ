<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KpjController;
use App\Http\Controllers\TernakController; 
use App\Http\Controllers\LasikController;// <-- Tambah ini

// --- KPJ Routes ---
Route::get('/kpj', [KpjController::class, 'index'])->name('kpj.index');
Route::post('/kpj/upload', [KpjController::class, 'upload'])->name('kpj.upload');
Route::post('/kpj/open', [KpjController::class, 'openSipp'])->name('kpj.open');
Route::post('/kpj/process', [KpjController::class, 'process'])->name('kpj.process');
Route::get('/kpj/progress', [KpjController::class, 'progress'])->name('kpj.progress');
Route::get('/kpj/download', [KpjController::class, 'download'])->name('kpj.download');

Route::get('/kpj/partial', [KpjController::class, 'partial'])->name('kpj.partial');

Route::post('/kpj/manual', [KpjController::class, 'manual'])->name('kpj.manual');



Route::get('/kpj/process-ajax', [KpjController::class, 'processAjax'])->name('kpj.process.ajax');

// --- Kelola Ternak (Resource Controller) ---
Route::resource('ternak', TernakController::class);

// --- Dummy menu Lasik & DPT ---
Route::get('/lasik', function () {
    return view('lasik.index');
})->name('lasik.index');

Route::get('/dpt', function () {
    return view('dpt.index');
})->name('dpt.index');
// DPT

use App\Http\Controllers\DptController;

Route::get('/dpt/show', [DptController::class, 'show'])->name('dpt.show');
Route::get('/dpt', [DptController::class, 'index'])->name('dpt.index');
Route::post('/dpt/upload', [DptController::class, 'upload'])->name('dpt.upload');
Route::post('/dpt/process', [DptController::class, 'process'])->name('dpt.process');
Route::get('/dpt/result', [DptController::class, 'result'])->name('dpt.result');
Route::get('/dpt', [DptController::class, 'index'])->name('dpt.index');
Route::get('/dpt/open', [DptController::class, 'open'])->name('dpt.open');
Route::get('/dpt/run', [DptController::class, 'run'])->name('dpt.run');
Route::get('/dpt/download', [DptController::class, 'download'])->name('dpt.download');
Route::get('/dpt/progress', [DptController::class, 'progress'])->name('dpt.progress');
Route::post('/dpt/upload-manual', [DptController::class, 'uploadManual'])->name('dpt.uploadManual');
Route::get('/dpt/result', function () {
    $results = session('results', []);
    return view('dpt.result', compact('results'));
})->name('dpt.result');





/*
|--------------------------------------------------------------------------
| ROUTE TERNAK (FINAL & TERSUSUN)
|--------------------------------------------------------------------------
| Urutan penting agar tidak terjadi bentrok dengan route dinamis seperti /ternak/{id}
*/


Route::get('/ternak/{id}/lihat-file', [TernakController::class, 'lihatFile'])->name('ternak.lihat');



Route::resource('ternak', TernakController::class);
Route::post('/ternak/import', [TernakController::class, 'import'])->name('ternak.import');

// Tambahan aman untuk lihat data per file
Route::get('/ternak/show/{id}', [TernakController::class, 'show'])->name('ternak.show');

// Edit & update per baris
Route::get('/ternak/edit/{id}', [TernakController::class, 'edit'])->name('ternak.edit');
Route::put('/ternak/update/{id}', [TernakController::class, 'update'])->name('ternak.update');

// Hapus baris
Route::delete('/ternak/{id}', [TernakController::class, 'destroy'])->name('ternak.destroy');


Route::get('/ternak/{id}/lihat-file', [TernakController::class, 'lihatFile'])->name('ternak.lihatFile');



// Route untuk menghapus file
Route::delete('/ternak/{id}', [TernakController::class, 'destroy'])->name('ternak.delete');

Route::get('/ternak', [TernakController::class, 'index'])->name('ternak.index');
Route::get('/ternak/create', [TernakController::class, 'create'])->name('ternak.create');
Route::post('/ternak/store', [TernakController::class, 'store'])->name('ternak.store');
Route::get('/ternak/{id}/show', [TernakController::class, 'show'])->name('ternak.show');
Route::get('/ternak/{id}/delete', [TernakController::class, 'delete'])->name('ternak.delete');

Route::get('/ternak', [TernakController::class, 'index'])->name('ternak.index');
Route::get('/ternak/create', [TernakController::class, 'create'])->name('ternak.create');
Route::post('/ternak/import', [TernakController::class, 'import'])->name('ternak.import');
Route::get('/ternak/{id}/lihat-file', [TernakController::class, 'lihatFile'])->name('ternak.lihat'); // 👈 ini penting
Route::delete('/ternak/{id}/delete', [TernakController::class, 'destroy'])->name('ternak.delete');


// routes/web.php



Route::get('/lasik', [LasikController::class, 'index'])->name('lasik.index');
Route::post('/lasik/upload', [LasikController::class, 'uploadManual'])->name('lasik.upload');
Route::get('/lasik/open', [LasikController::class, 'open'])->name('lasik.open'); // preview file yg sudah ada
Route::post('/lasik/run', [LasikController::class, 'run'])->name('lasik.run'); // jalankan pengecekan (Selenium)
Route::get('/lasik/download', [LasikController::class, 'download'])->name('lasik.download');
