<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Services\LoanService;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ItemController extends Controller
{
    public function __construct(private LoanService $loanService) {}

    /**
     * Menampilkan semua daftar barang beserta kategorinya.
     */
    public function index(Request $request): JsonResponse
    {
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

        return response()->json([
            'data' => $items,
        ]);
    }

    /**
     * Menyimpan barang baru.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedItem($request);
        $gambar = $this->simpanGambar($request);

        if ($gambar) {
            $data['gambar'] = $gambar;
        }

        $item = Item::create($data);

        if ((int) $item->stok_tersedia > 0) {
            $this->loanService->catatMutasiStok(
                $item,
                'masuk',
                0,
                (int) $item->stok_tersedia,
                $request->user()?->id,
                null,
                'Stok awal barang baru'
            );
        }

        ActivityLogger::catat('tambah_barang', 'Menambahkan barang: '.$item->nama_barang, $item, [], [
            'kode_barang' => $item->kode_barang,
            'nama_barang' => $item->nama_barang,
            'stok_total' => $item->stok_total,
            'stok_tersedia' => $item->stok_tersedia,
        ], 'berhasil', $request->user(), $request);

        return response()->json([
            'message' => 'Barang berhasil ditambahkan.',
            'data' => $item->load('category'),
        ], 201);
    }

    /**
     * Menampilkan detail satu barang.
     */
    public function show(Item $item): JsonResponse
    {
        return response()->json([
            'data' => $item->load('category'),
        ]);
    }

    /**
     * Memperbarui data barang.
     */
    public function update(Request $request, Item $item): JsonResponse
    {
        $data = $this->validatedItem($request, $item);
        $gambarBaru = $this->simpanGambar($request);
        $stokTersediaSebelum = (int) $item->stok_tersedia;
        $oldValues = $item->only(['category_id', 'kode_barang', 'nama_barang', 'stok_total', 'stok_tersedia', 'kondisi', 'lokasi_penyimpanan']);

        if ($gambarBaru) {
            $this->hapusGambar($item->gambar);
            $data['gambar'] = $gambarBaru;
        }

        $item->update($data);

        if ((int) $item->stok_tersedia !== $stokTersediaSebelum) {
            $this->loanService->catatMutasiStok(
                $item,
                'penyesuaian',
                $stokTersediaSebelum,
                (int) $item->stok_tersedia,
                $request->user()?->id,
                null,
                'Penyesuaian data barang / stok opname'
            );
        }

        ActivityLogger::catat('ubah_barang', 'Memperbarui barang: '.$item->nama_barang, $item, $oldValues, $item->fresh()->only(array_keys($oldValues)), 'berhasil', $request->user(), $request);

        return response()->json([
            'message' => 'Barang berhasil diperbarui.',
            'data' => $item->fresh()->load('category'),
        ]);
    }

    /**
     * Menghapus barang.
     */
    public function destroy(Request $request, Item $item): JsonResponse
    {
        if ($item->loanDetails()->exists()) {
            return response()->json([
                'message' => 'Barang tidak dapat dihapus karena sudah memiliki riwayat peminjaman.',
            ], 422);
        }

        $snapshot = $item->only(['kode_barang', 'nama_barang', 'stok_total', 'stok_tersedia']);
        $this->hapusGambar($item->gambar);
        $item->delete();

        ActivityLogger::catat('hapus_barang', 'Menghapus barang: '.($snapshot['nama_barang'] ?? '-'), $item, $snapshot, [], 'berhasil', $request->user(), $request);

        return response()->json([
            'message' => 'Barang berhasil dihapus.',
        ]);
    }

    /**
     * Validasi data barang. Saat update, field yang tidak dikirim tidak diubah.
     */
    private function validatedItem(Request $request, ?Item $item = null): array
    {
        $required = $item ? 'sometimes' : 'required';

        $data = $request->validate([
            'category_id' => [$required, 'integer', Rule::exists('categories', 'id')],
            'kode_barang' => [
                $required,
                'string',
                'max:50',
                Rule::unique('items', 'kode_barang')->ignore($item?->id),
            ],
            'nama_barang' => [$required, 'string', 'max:150'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'ikon' => ['nullable', 'string', 'max:10'],
            'deskripsi' => ['nullable', 'string'],
            'stok_total' => [$required, 'integer', 'min:0'],
            'stok_tersedia' => [$required, 'integer', 'min:0'],
            'kondisi' => [$required, Rule::in(['baik', 'rusak_ringan', 'rusak_berat'])],
            'lokasi_penyimpanan' => ['nullable', 'string', 'max:255'],
        ], [
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori tidak ditemukan.',
            'kode_barang.required' => 'Kode barang wajib diisi.',
            'kode_barang.unique' => 'Kode barang sudah digunakan.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'gambar.image' => 'File gambar harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
            'stok_total.required' => 'Stok total wajib diisi.',
            'stok_total.min' => 'Stok total tidak boleh negatif.',
            'stok_tersedia.required' => 'Stok tersedia wajib diisi.',
            'stok_tersedia.min' => 'Stok tersedia tidak boleh negatif.',
            'kondisi.required' => 'Kondisi barang wajib diisi.',
            'kondisi.in' => 'Kondisi harus salah satu dari: baik, rusak_ringan, rusak_berat.',
        ]);

        unset($data['gambar']);

        $stokTotal = (int) ($data['stok_total'] ?? $item?->stok_total);
        $stokTersedia = (int) ($data['stok_tersedia'] ?? $item?->stok_tersedia);

        if ($stokTersedia > $stokTotal) {
            throw ValidationException::withMessages([
                'stok_tersedia' => 'Stok tersedia tidak boleh melebihi stok total.',
            ]);
        }

        return $data;
    }

    /**
     * Menyimpan file gambar barang ke public/uploads/barang.
     */
    private function simpanGambar(Request $request): ?string
    {
        if (! $request->hasFile('gambar')) {
            return null;
        }

        $file = $request->file('gambar');
        $dir = public_path('uploads/barang');

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = Str::random(24).'.'.strtolower($file->getClientOriginalExtension());
        $file->move($dir, $filename);

        return 'barang/'.$filename;
    }

    /**
     * Menghapus file gambar lama bila ada.
     */
    private function hapusGambar(?string $path): void
    {
        if (! $path) {
            return;
        }

        $full = public_path('uploads/'.$path);
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
