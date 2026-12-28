<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ItemController extends Controller
{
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
        $item = Item::create($this->validatedItem($request));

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
        $item->update($this->validatedItem($request, $item));

        return response()->json([
            'message' => 'Barang berhasil diperbarui.',
            'data' => $item->fresh()->load('category'),
        ]);
    }

    /**
     * Menghapus barang.
     */
    public function destroy(Item $item): JsonResponse
    {
        if ($item->loanDetails()->exists()) {
            return response()->json([
                'message' => 'Barang tidak dapat dihapus karena sudah memiliki riwayat peminjaman.',
            ], 422);
        }

        $item->delete();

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
            'stok_total.required' => 'Stok total wajib diisi.',
            'stok_total.min' => 'Stok total tidak boleh negatif.',
            'stok_tersedia.required' => 'Stok tersedia wajib diisi.',
            'stok_tersedia.min' => 'Stok tersedia tidak boleh negatif.',
            'kondisi.required' => 'Kondisi barang wajib diisi.',
            'kondisi.in' => 'Kondisi harus salah satu dari: baik, rusak_ringan, rusak_berat.',
        ]);

        $stokTotal = (int) ($data['stok_total'] ?? $item?->stok_total);
        $stokTersedia = (int) ($data['stok_tersedia'] ?? $item?->stok_tersedia);

        if ($stokTersedia > $stokTotal) {
            throw ValidationException::withMessages([
                'stok_tersedia' => 'Stok tersedia tidak boleh melebihi stok total.',
            ]);
        }

        return $data;
    }
}
