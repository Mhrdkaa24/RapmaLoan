<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Kategori alat Rapma FM.
     */
    public function run(): void
    {
        $categories = [
            'Audio' => 'Peralatan audio seperti microphone, speaker, dan soundcard.',
            'Komunikasi' => 'Peralatan komunikasi seperti HT.',
            'Dokumentasi' => 'Peralatan dokumentasi seperti kamera dan tripod.',
            'Acara' => 'Perlengkapan acara seperti proyektor, layar, dan alat musik.',
            'Kabel' => 'Kabel dan perlengkapan pendukung.',
            'Lainnya' => 'Perlengkapan lain yang tidak termasuk kategori di atas.',
        ];

        foreach ($categories as $nama => $deskripsi) {
            Category::updateOrCreate(
                ['nama_kategori' => $nama],
                ['deskripsi' => $deskripsi]
            );
        }
    }
}
