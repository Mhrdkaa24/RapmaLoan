<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    /**
     * Data alat diambil dari config/alat.php agar sama dengan katalog.
     */
    public function run(): void
    {
        foreach (config('alat', []) as $alat) {
            $category = Category::where('nama_kategori', $alat['kategori'])->first();

            Item::updateOrCreate(
                ['kode_barang' => 'RAPMA-'.str_pad((string) $alat['id'], 3, '0', STR_PAD_LEFT)],
                [
                    'category_id' => $category?->id,
                    'nama_barang' => $alat['nama'],
                    'ikon' => $alat['ikon'],
                    'deskripsi' => $alat['deskripsi'],
                    'stok_total' => $alat['stok'],
                    'stok_tersedia' => $alat['stok'],
                    'kondisi' => strtolower($alat['kondisi']),
                    'lokasi_penyimpanan' => 'Ruang Peralatan Rapma FM',
                ]
            );
        }
    }
}
