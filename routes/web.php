<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LoanController;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $alat = Item::with('category')->orderBy('id')->take(3)->get();

    return view('beranda', ['alat' => $alat]);
})->name('beranda');

Route::get('/katalog', function (Request $request) {
    $alat = Item::with('category')
        ->when($request->filled('cari'), function ($q) use ($request) {
            $cari = $request->string('cari')->toString();
            $q->where(function ($q) use ($cari) {
                $q->where('nama_barang', 'like', '%'.$cari.'%')
                    ->orWhere('kode_barang', 'like', '%'.$cari.'%');
            });
        })
        ->when($request->filled('kategori'), function ($q) use ($request) {
            $kategori = $request->string('kategori')->toString();
            $q->whereHas('category', fn ($c) => $c->where('nama_kategori', $kategori));
        })
        ->orderBy('nama_barang')
        ->get();

    return view('katalog', [
        'alat' => $alat,
        'kategori' => Category::orderBy('nama_kategori')->pluck('nama_kategori'),
    ]);
})->name('katalog');

Route::get('/alat/{id}', function (int $id) {
    $a = Item::with('category')->findOrFail($id);

    return view('detail', ['a' => $a]);
})->whereNumber('id')->name('detail');

// Peminjaman: wajib access token JWT yang valid (cookie atau Bearer).
Route::middleware('jwt.web.auth')->group(function () {
    Route::get('/pinjam/{id}', [LoanController::class, 'create'])->whereNumber('id')->name('pinjam');
    Route::post('/pinjam/{id}', [LoanController::class, 'store'])->whereNumber('id')->name('pinjam.kirim');
});

// Daftar semua barang dapat dilihat umum tanpa login.
Route::get('/admin/barang', [ItemController::class, 'index'])->name('admin.barang.index');

// Manajemen barang, kategori, dan peminjaman: wajib JWT dan hanya admin/developer.
Route::middleware(['jwt.web.auth', 'jwt.web.role:admin,developer'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::post('/barang', [ItemController::class, 'store'])->name('barang.store');
        Route::get('/barang/{item}', [ItemController::class, 'show'])->name('barang.show');
        Route::match(['put', 'patch'], '/barang/{item}', [ItemController::class, 'update'])->name('barang.update');
        Route::delete('/barang/{item}', [ItemController::class, 'destroy'])->name('barang.destroy');

        Route::get('/kategori', [CategoryController::class, 'index'])->name('kategori.index');
        Route::post('/kategori', [CategoryController::class, 'store'])->name('kategori.store');
        Route::get('/kategori/{category}', [CategoryController::class, 'show'])->name('kategori.show');
        Route::match(['put', 'patch'], '/kategori/{category}', [CategoryController::class, 'update'])->name('kategori.update');
        Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('kategori.destroy');

        Route::get('/peminjaman', [LoanController::class, 'index'])->name('peminjaman.index');
        Route::get('/peminjaman/{loan}', [LoanController::class, 'show'])->name('peminjaman.show');
        Route::match(['put', 'patch'], '/peminjaman/{loan}', [LoanController::class, 'update'])->name('peminjaman.update');
        Route::delete('/peminjaman/{loan}', [LoanController::class, 'destroy'])->name('peminjaman.destroy');
    });

// Autentikasi peminjam berbasis JWT (cookie HttpOnly).
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('masuk');
Route::post('/masuk', [AuthController::class, 'login']);
Route::get('/daftar', [AuthController::class, 'showRegister'])->name('daftar');
Route::post('/daftar', [AuthController::class, 'register']);
Route::post('/keluar', [AuthController::class, 'logout'])->name('keluar');
