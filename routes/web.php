<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\ForcePasswordController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\UserController;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Models\loan;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if ($request->user()?->isAdmin()) {
        return redirect()->route('panel.index');
    }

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

// Peminjaman: wajib access token JWT yang valid (cookie atau Bearer) dan hanya role peminjam.
Route::middleware('jwt.web.auth')->group(function () {
    // Wajib ganti password awal (akun buatan admin/demo).
    Route::get('/ganti-password', [ForcePasswordController::class, 'show'])->name('password.force');
    Route::post('/ganti-password', [ForcePasswordController::class, 'update'])->name('password.force.update');

    // Verifikasi email.
    Route::get('/email/verifikasi', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verifikasi/kirim', [EmailVerificationController::class, 'send'])->name('verification.send');

    // Keamanan akun: sesi/perangkat.
    Route::get('/keamanan/sesi', [SessionController::class, 'index'])->name('keamanan.sesi.index');
    Route::post('/keamanan/sesi/cabut-lain', [SessionController::class, 'destroyOthers'])->name('keamanan.sesi.others');
    Route::delete('/keamanan/sesi/{session}', [SessionController::class, 'destroy'])->name('keamanan.sesi.destroy');

    Route::middleware(['jwt.web.password', 'jwt.web.role:peminjam', 'jwt.web.verified'])->group(function () {
        Route::get('/pinjam/{id}', [LoanController::class, 'create'])->whereNumber('id')->name('pinjam');
        Route::post('/pinjam/{id}', [LoanController::class, 'store'])->whereNumber('id')->name('pinjam.kirim');
        Route::get('/profil/peminjaman/{loan}', [LoanController::class, 'showForBorrower'])->name('profil.peminjaman.show');
        Route::post('/profil/peminjaman/{loan}/batal', [LoanController::class, 'cancel'])->name('profil.peminjaman.cancel');
        Route::post('/profil/peminjaman/{loan}/kembalikan', [LoanController::class, 'requestReturn'])->name('profil.peminjaman.kembalikan');
        Route::post('/profil/peminjaman/{loan}/perpanjang', [LoanController::class, 'requestExtension'])->name('profil.peminjaman.perpanjang');
    });

    Route::middleware('jwt.web.password')->group(function () {
        Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
        Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifikasi.baca-semua');
        Route::post('/notifikasi/{id}/baca', [NotificationController::class, 'markRead'])->name('notifikasi.baca');

        Route::get('/profil', [ProfileController::class, 'show'])->name('profil.show');
        Route::match(['put', 'patch'], '/profil', [ProfileController::class, 'update'])->name('profil.update');
        Route::post('/profil/nonaktifkan', [ProfileController::class, 'deactivateSelf'])->name('profil.nonaktifkan');
    });
});

// Verifikasi email via tautan bertanda tangan (bisa dibuka dari perangkat mana pun).
Route::get('/email/verifikasi/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('signed')
    ->whereNumber('id')
    ->name('verification.verify');

// Daftar semua barang dapat dilihat umum tanpa login.
Route::get('/admin/barang', [ItemController::class, 'index'])->name('admin.barang.index');

// Manajemen barang, kategori, dan peminjaman: wajib JWT dan hanya admin/developer.
Route::middleware(['jwt.web.auth', 'jwt.web.password', 'jwt.web.role:admin,developer'])
    ->prefix('panel')
    ->name('panel.')
    ->group(function () {
        Route::get('/', function () {
            $hariIni = now()->startOfDay();

            $bulanMulai = now()->subMonths(5)->startOfMonth();
            $bulanLabels = [];
            $bulanCounts = [];
            for ($i = 0; $i < 6; $i++) {
                $tanggal = now()->subMonths(5 - $i)->startOfMonth();
                $key = $tanggal->format('Y-m');
                $bulanLabels[$key] = $tanggal->format('M Y');
                $bulanCounts[$key] = 0;
            }

            foreach (loan::where('created_at', '>=', $bulanMulai)->pluck('created_at') as $createdAt) {
                $key = $createdAt->format('Y-m');
                if (array_key_exists($key, $bulanCounts)) {
                    $bulanCounts[$key]++;
                }
            }

            $topItems = \Illuminate\Support\Facades\DB::table('loan_details')
                ->join('items', 'items.id', '=', 'loan_details.item_id')
                ->selectRaw('items.nama_barang, SUM(loan_details.jumlah_pinjam) as total')
                ->groupBy('items.id', 'items.nama_barang')
                ->orderByDesc('total')
                ->take(5)
                ->get();

            $topBorrowers = \Illuminate\Support\Facades\DB::table('loans')
                ->join('users', 'users.id', '=', 'loans.user_id')
                ->selectRaw('users.name, COUNT(loans.id) as total')
                ->groupBy('users.id', 'users.name')
                ->orderByDesc('total')
                ->take(5)
                ->get();

            return view('panel.dashboard', [
                'stats' => [
                    'barang' => Item::count(),
                    'kategori' => Category::count(),
                    'user' => User::count(),
                    'peminjaman' => loan::count(),
                    'pending' => loan::where('status', 'pending')->count(),
                    'disetujui' => loan::where('status', 'disetujui')->count(),
                    'terlambat' => loan::whereIn('status', ['pending', 'disetujui'])
                        ->where('tanggal_kembali_rencana', '<', $hariIni)
                        ->count(),
                    'stok_habis' => Item::where('stok_tersedia', '<=', 0)->count(),
                ],
                'recentLoans' => loan::with(['user', 'details.item'])->latest()->take(5)->get(),
                'stokHabis' => Item::with('category')
                    ->where('stok_tersedia', '<=', 0)
                    ->orderBy('nama_barang')
                    ->take(5)
                    ->get(),
                'bulanLabels' => $bulanLabels,
                'bulanCounts' => $bulanCounts,
                'topItems' => $topItems,
                'topBorrowers' => $topBorrowers,
            ]);
        })->name('index');

        Route::get('/akun', [ProfileController::class, 'showAccount'])->name('akun.show');
        Route::match(['put', 'patch'], '/akun', [ProfileController::class, 'updateAccount'])->name('akun.update');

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
                ->paginate(10)
                ->withQueryString();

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
                ->paginate(10)
                ->withQueryString();

            return view('panel.kategori.index', ['categories' => $categories]);
        })->name('kategori.index');

        Route::get('/kategori/tambah', fn () => view('panel.kategori.form', ['category' => null]))->name('kategori.create');

        Route::get('/kategori/{category}/edit', fn (Category $category) => view('panel.kategori.form', ['category' => $category]))->name('kategori.edit');

        Route::get('/stok/riwayat', function (Request $request) {
            $movements = StockMovement::with(['item', 'user', 'loan'])
                ->when($request->filled('item'), fn ($q) => $q->where('item_id', $request->integer('item')))
                ->when($request->filled('tipe'), fn ($q) => $q->where('tipe', $request->string('tipe')->toString()))
                ->when($request->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('dari')->toString()))
                ->when($request->filled('sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('sampai')->toString()))
                ->latest()
                ->paginate(15)
                ->withQueryString();

            return view('panel.stok.index', [
                'movements' => $movements,
                'items' => Item::orderBy('nama_barang')->get(),
            ]);
        })->name('stok.index');

        Route::get('/peminjaman', function (Request $request) {
            $loans = loan::with(['user', 'details.item'])
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
                ->when($request->filled('cari'), function ($q) use ($request) {
                    $cari = $request->string('cari')->toString();
                    $q->whereHas('user', function ($userQuery) use ($cari) {
                        $userQuery->where('name', 'like', '%'.$cari.'%')
                            ->orWhere('email', 'like', '%'.$cari.'%');
                    });
                })
                ->when($request->filled('dari'), fn ($q) => $q->whereDate('tanggal_pinjam', '>=', $request->string('dari')->toString()))
                ->when($request->filled('sampai'), fn ($q) => $q->whereDate('tanggal_pinjam', '<=', $request->string('sampai')->toString()))
                ->when($request->filled('terlambat'), function ($q) {
                    $q->whereIn('status', ['pending', 'disetujui'])
                        ->where('tanggal_kembali_rencana', '<', now()->startOfDay());
                })
                ->when($request->filled('barang'), function ($q) use ($request) {
                    $itemId = $request->integer('barang');
                    $q->whereHas('details', fn ($detailQuery) => $detailQuery->where('item_id', $itemId));
                })
                ->latest()
                ->paginate(10)
                ->withQueryString();

            return view('panel.peminjaman.index', [
                'loans' => $loans,
                'items' => Item::orderBy('nama_barang')->get(),
            ]);
        })->name('peminjaman.index');

        Route::get('/peminjaman/export', [LoanController::class, 'export'])->name('peminjaman.export');
        Route::get('/peminjaman/laporan', [LoanController::class, 'report'])->name('peminjaman.report');

        Route::get('/peminjaman/{loan}', function (loan $loan) {
            return view('panel.peminjaman.show', [
                'loan' => $loan->load(['user', 'details.item']),
            ]);
        })->name('peminjaman.show');

        Route::get('/user/export', function (Request $request) {
            $users = User::withCount('loans')
                ->when($request->filled('role'), fn ($q) => $q->where('role', $request->string('role')->toString()))
                ->when($request->filled('cari'), function ($q) use ($request) {
                    $cari = $request->string('cari')->toString();
                    $q->where(function ($query) use ($cari) {
                        $query->where('name', 'like', '%'.$cari.'%')
                            ->orWhere('email', 'like', '%'.$cari.'%')
                            ->orWhere('no_hp', 'like', '%'.$cari.'%');
                    });
                })
                ->orderBy('name')
                ->get();

            $filename = 'user-rapma-'.now()->format('Ymd-His').'.csv';

            return response()->streamDownload(function () use ($users) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['ID', 'Nama', 'Email', 'No HP', 'Role', 'Total Peminjaman', 'Terdaftar Pada']);

                foreach ($users as $user) {
                    fputcsv($out, [
                        $user->id,
                        $user->name,
                        $user->email,
                        $user->no_hp ?? '-',
                        $user->role,
                        $user->loans_count,
                        $user->created_at?->format('Y-m-d H:i') ?? '-',
                    ]);
                }

                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        })->name('user.export');

        Route::get('/user', function (Request $request) {
            $users = User::withCount('loans')
                ->when($request->filled('role'), fn ($q) => $q->where('role', $request->string('role')->toString()))
                ->when($request->filled('cari'), function ($q) use ($request) {
                    $cari = $request->string('cari')->toString();
                    $q->where(function ($query) use ($cari) {
                        $query->where('name', 'like', '%'.$cari.'%')
                            ->orWhere('email', 'like', '%'.$cari.'%')
                            ->orWhere('no_hp', 'like', '%'.$cari.'%');
                    });
                })
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString();

            return view('panel.user.index', ['users' => $users]);
        })->name('user.index');

        Route::get('/user/tambah', fn () => view('panel.user.form', ['user' => null]))->name('user.create');

        Route::get('/user/{user}', function (User $user) {
            return view('panel.user.show', [
                'user' => $user->loadCount('loans')->load([
                    'loans' => fn ($query) => $query->latest(),
                    'loans.details.item',
                ]),
            ]);
        })->name('user.show');

        Route::get('/user/{user}/edit', fn (User $user) => view('panel.user.form', ['user' => $user]))->name('user.edit');

        Route::get('/log-aktivitas', function (Request $request) {
            $logs = ActivityLog::with('user')
                ->when($request->filled('aksi'), fn ($q) => $q->where('aksi', 'like', '%'.$request->string('aksi')->toString().'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
                ->when($request->filled('cari'), function ($q) use ($request) {
                    $cari = $request->string('cari')->toString();
                    $q->where(function ($query) use ($cari) {
                        $query->where('actor_name', 'like', '%'.$cari.'%')
                            ->orWhere('actor_email', 'like', '%'.$cari.'%')
                            ->orWhere('deskripsi', 'like', '%'.$cari.'%')
                            ->orWhere('ip_address', 'like', '%'.$cari.'%');
                    });
                })
                ->when($request->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('dari')->toString()))
                ->when($request->filled('sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('sampai')->toString()))
                ->latest()
                ->paginate(15)
                ->withQueryString();

            return view('panel.log.index', ['logs' => $logs]);
        })->name('log.index');
    });

// Manajemen barang, kategori, dan peminjaman: wajib JWT dan hanya admin/developer.
Route::middleware(['jwt.web.auth', 'jwt.web.password', 'jwt.web.role:admin,developer', 'throttle:120,1'])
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
Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('/keluar', [AuthController::class, 'logout'])->name('keluar');

// Lupa password (publik): kirim link reset via email dan simpan password baru.
Route::get('/lupa-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
Route::post('/lupa-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
