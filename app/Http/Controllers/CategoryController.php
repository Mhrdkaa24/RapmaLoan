<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /**
     * Menampilkan semua kategori beserta jumlah barangnya.
     */
    public function index(Request $request): JsonResponse
    {
        $categories = Category::withCount('items')
            ->when($request->filled('cari'), function ($query) use ($request) {
                $cari = $request->string('cari')->toString();
                $query->where('nama_kategori', 'like', '%'.$cari.'%');
            })
            ->orderBy('nama_kategori')
            ->get();

        return response()->json([
            'data' => $categories,
        ]);
    }

    /**
     * Menyimpan kategori baru.
     */
    public function store(Request $request): JsonResponse
    {
        $category = Category::create($this->validatedCategory($request));
        ActivityLogger::catat('tambah_kategori', 'Menambahkan kategori: '.$category->nama_kategori, $category, [], $category->only(['nama_kategori', 'deskripsi']), 'berhasil', $request->user(), $request);

        return response()->json([
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => $category,
        ], 201);
    }

    /**
     * Menampilkan detail satu kategori beserta barang di dalamnya.
     */
    public function show(Category $category): JsonResponse
    {
        return response()->json([
            'data' => $category->loadCount('items')->load('items'),
        ]);
    }

    /**
     * Memperbarui data kategori.
     */
    public function update(Request $request, Category $category): JsonResponse
    {
        $oldValues = $category->only(['nama_kategori', 'deskripsi']);
        $category->update($this->validatedCategory($request, $category));
        ActivityLogger::catat('ubah_kategori', 'Memperbarui kategori: '.$category->nama_kategori, $category, $oldValues, $category->fresh()->only(['nama_kategori', 'deskripsi']), 'berhasil', $request->user(), $request);

        return response()->json([
            'message' => 'Kategori berhasil diperbarui.',
            'data' => $category->fresh()->loadCount('items'),
        ]);
    }

    /**
     * Menghapus kategori bila belum dipakai barang.
     */
    public function destroy(Request $request, Category $category): JsonResponse
    {
        if ($category->items()->exists()) {
            return response()->json([
                'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh barang.',
            ], 422);
        }

        $snapshot = $category->only(['nama_kategori', 'deskripsi']);
        $category->delete();
        ActivityLogger::catat('hapus_kategori', 'Menghapus kategori: '.($snapshot['nama_kategori'] ?? '-'), $category, $snapshot, [], 'berhasil', $request->user(), $request);

        return response()->json([
            'message' => 'Kategori berhasil dihapus.',
        ]);
    }

    /**
     * Validasi data kategori. Saat update, field yang tidak dikirim tidak diubah.
     */
    private function validatedCategory(Request $request, ?Category $category = null): array
    {
        $required = $category ? 'sometimes' : 'required';

        return $request->validate([
            'nama_kategori' => [
                $required,
                'string',
                'max:100',
                Rule::unique('categories', 'nama_kategori')->ignore($category?->id),
            ],
            'deskripsi' => ['nullable', 'string'],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.unique' => 'Nama kategori sudah ada.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
        ]);
    }
}
