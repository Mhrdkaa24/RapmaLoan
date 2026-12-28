<?php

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

Route::get('/pinjam/{id}', function (int $id) use ($cari) {
    $a = $cari($id);
    abort_if($a['stok'] < 1, 404);
    if (! session('peminjam')) {
        return redirect()->route('daftar', ['lanjut' => $id]);
    }

    return view('pinjam', ['a' => $a]);
})->whereNumber('id')->name('pinjam');

Route::post('/pinjam/{id}', function (Request $request, int $id) use ($cari) {
    $a = $cari($id);
    $user = session('peminjam');
    if (! $user) {
        return redirect()->route('daftar', ['lanjut' => $id]);
    }
    $data = $request->validate([
        'mulai' => 'required|date|after_or_equal:today',
        'selesai' => 'required|date|after_or_equal:mulai',
        'jumlah' => 'required|integer|min:1|max:'.$a['stok'],
        'keperluan' => 'required|string|max:500',
    ]);
    $pesan = "Halo Admin Rapma FM, saya {$user['nama']} ({$user['email']}, {$user['wa']}) mengajukan peminjaman {$a['nama']} "
        ."sebanyak {$data['jumlah']} untuk tanggal {$data['mulai']} sampai {$data['selesai']}. Keperluan: {$data['keperluan']}";

    return redirect()->away('https://wa.me/'.config('rapma.admin_wa').'?text='.rawurlencode($pesan));
})->whereNumber('id')->name('pinjam.kirim');

// Sementara untuk tes. Daftar/login asli dikerjakan Harizz.
Route::get('/daftar', fn () => view('daftar'))->name('daftar');

Route::post('/daftar', function (Request $request) {
    session(['peminjam' => $request->validate([
        'nama' => 'required|string|max:100',
        'email' => 'required|email',
        'wa' => 'required|string|max:20',
    ])]);
    $id = $request->integer('lanjut');

    return $id ? redirect()->route('pinjam', $id) : redirect()->route('katalog');
});
