<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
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

    Route::get('/profil', [ProfileController::class, 'show'])->name('profil.show');
    Route::match(['put', 'patch'], '/profil', [ProfileController::class, 'update'])->name('profil.update');
});

// Daftar semua barang dapat dilihat umum tanpa login.
Route::get('/admin/barang', [ItemController::class, 'index'])->name('admin.barang.index');

// Manajemen barang, kategori, dan peminjaman: wajib JWT dan hanya admin/developer.
Route::middleware(['jwt.web.auth', 'jwt.web.role:admin,developer'])
    ->prefix('panel')
    ->name('panel.')
    ->group(function () {
        Route::get('/', fn () => redirect()->route('panel.barang.index'))->name('index');

        Route::get('/barang', function (Request $request) {
            $items = Item::with('category')
                ->when($request->filled('cari'), function ($query) use ($request) {
                    $cari = $request->string('cari')->toString();
                    $query->where(function ($q) use ($cari) {
                        $q->where('nama_barang', 'like', '%'.$cari.'%')
                            ->orWhere('kode_barang', 'like', '%'.$cari.'%');
                    });
                })
                ->orderBy('kode_barang')
                ->get();

            return view('panel.barang.index', ['items' => $items]);
        })->name('barang.index');

        Route::get('/barang/tambah', function () {
            $categories = Category::orderBy('nama_kategori')->get();

            return view('panel.barang.form', ['item' => null, 'categories' => $categories]);
        })->name('barang.create');

        Route::get('/barang/{item}/edit', function (Item $item) {
            $categories = Category::orderBy('nama_kategori')->get();

            return view('panel.barang.form', ['item' => $item, 'categories' => $categories]);
        })->name('barang.edit');

        Route::get('/kategori', function (Request $request) {
            $categories = Category::withCount('items')
                ->when($request->filled('cari'), function ($query) use ($request) {
                    $cari = $request->string('cari')->toString();
                    $query->where('nama_kategori', 'like', '%'.$cari.'%');
                })
                ->orderBy('nama_kategori')
                ->get();

            return view('panel.kategori.index', ['categories' => $categories]);
        })->name('kategori.index');

        Route::get('/kategori/tambah', fn () => view('panel.kategori.form', ['category' => null]))->name('kategori.create');

        Route::get('/kategori/{category}/edit', fn (Category $category) => view('panel.kategori.form', ['category' => $category]))->name('kategori.edit');
    });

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

        Route::get('/user', [UserController::class, 'index'])->name('user.index');
        Route::post('/user', [UserController::class, 'store'])->name('user.store');
        Route::get('/user/{user}', [UserController::class, 'show'])->name('user.show');
        Route::match(['put', 'patch'], '/user/{user}', [UserController::class, 'update'])->name('user.update');
        Route::delete('/user/{user}', [UserController::class, 'destroy'])->name('user.destroy');
    });

// Autentikasi peminjam berbasis JWT (cookie HttpOnly).
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('masuk');
Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/admin/masuk', [AuthController::class, 'showAdminLogin'])->name('admin.masuk');
Route::post('/admin/masuk', [AuthController::class, 'adminLogin'])->middleware('throttle:10,1');
Route::get('/daftar', [AuthController::class, 'showRegister'])->name('daftar');
Route::post('/daftar', [AuthController::class, 'register']);
Route::post('/keluar', [AuthController::class, 'logout'])->name('keluar');

// Lupa password (publik): kirim link reset via email dan simpan password baru.
Route::get('/lupa-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
Route::post('/lupa-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
