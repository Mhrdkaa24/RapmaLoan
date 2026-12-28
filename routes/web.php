<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ItemController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$cari = fn (int $id) => collect(config('alat'))->firstWhere('id', $id) ?? abort(404);

Route::get('/', fn () => view('beranda', ['alat' => array_slice(config('alat'), 0, 3)]))->name('beranda');

Route::get('/katalog', function (Request $request) {
    $semua = collect(config('alat'));
    $alat = $semua
        ->when($request->query('cari'), fn ($c, $q) => $c->filter(fn ($a) => str_contains(strtolower($a['nama']), strtolower($q))))
        ->when($request->query('kategori'), fn ($c, $k) => $c->where('kategori', $k));

    return view('katalog', ['alat' => $alat, 'kategori' => $semua->pluck('kategori')->unique()]);
})->name('katalog');

Route::get('/alat/{id}', fn (int $id) => view('detail', ['a' => $cari($id)]))->whereNumber('id')->name('detail');

// Peminjaman: wajib access token JWT yang valid (cookie atau Bearer).
Route::middleware('jwt.web.auth')->group(function () use ($cari) {
    Route::get('/pinjam/{id}', function (int $id) use ($cari) {
        $a = $cari($id);
        abort_if($a['stok'] < 1, 404);

        return view('pinjam', ['a' => $a]);
    })->whereNumber('id')->name('pinjam');

    Route::post('/pinjam/{id}', function (Request $request, int $id) use ($cari) {
        $a = $cari($id);
        $user = $request->user();
        $data = $request->validate([
            'mulai' => 'required|date|after_or_equal:today',
            'selesai' => 'required|date|after_or_equal:mulai',
            'jumlah' => 'required|integer|min:1|max:'.$a['stok'],
            'keperluan' => 'required|string|max:500',
        ]);
        $pesan = "Halo Admin Rapma FM, saya {$user->name} ({$user->email}, {$user->no_hp}) mengajukan peminjaman {$a['nama']} "
            ."sebanyak {$data['jumlah']} untuk tanggal {$data['mulai']} sampai {$data['selesai']}. Keperluan: {$data['keperluan']}";

        return redirect()->away('https://wa.me/'.config('rapma.admin_wa').'?text='.rawurlencode($pesan));
    })->whereNumber('id')->name('pinjam.kirim');
});

// Daftar semua barang dapat dilihat umum tanpa login.
Route::get('/admin/barang', [ItemController::class, 'index'])->name('admin.barang.index');

// Manajemen barang (backend): wajib JWT dan hanya admin/developer.
Route::middleware(['jwt.web.auth', 'jwt.web.role:admin,developer'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::post('/barang', [ItemController::class, 'store'])->name('barang.store');
        Route::get('/barang/{item}', [ItemController::class, 'show'])->name('barang.show');
        Route::match(['put', 'patch'], '/barang/{item}', [ItemController::class, 'update'])->name('barang.update');
        Route::delete('/barang/{item}', [ItemController::class, 'destroy'])->name('barang.destroy');
    });

// Autentikasi peminjam berbasis JWT (cookie HttpOnly).
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('masuk');
Route::post('/masuk', [AuthController::class, 'login']);
Route::get('/daftar', [AuthController::class, 'showRegister'])->name('daftar');
Route::post('/daftar', [AuthController::class, 'register']);
Route::post('/keluar', [AuthController::class, 'logout'])->name('keluar');
