<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\loan;
use App\Models\loan_detail;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemManagementTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return app(JwtService::class)->issueTokenPair($user)['access_token'];
    }

    private function buatKategori(string $nama = 'Audio'): Category
    {
        return Category::create([
            'nama_kategori' => $nama,
            'deskripsi' => 'Kategori '.$nama,
        ]);
    }

    private function buatBarang(Category $category, array $override = []): Item
    {
        return Item::create($override + [
            'category_id' => $category->id,
            'kode_barang' => 'RAPMA-001',
            'nama_barang' => 'Mic Wireless',
            'ikon' => '🎤',
            'deskripsi' => 'Mic wireless milik Rapma FM.',
            'stok_total' => 2,
            'stok_tersedia' => 2,
            'kondisi' => 'baik',
            'lokasi_penyimpanan' => 'Ruang Peralatan',
        ]);
    }

    public function test_tamu_dapat_melihat_daftar_barang_tetapi_tidak_dapat_mengelola(): void
    {
        $category = $this->buatKategori();
        $this->buatBarang($category);

        $this->getJson('/admin/barang')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_barang', 'Mic Wireless');

        $this->postJson('/admin/barang', [])->assertRedirect(route('masuk'));
    }

    public function test_peminjam_dapat_melihat_daftar_barang_tetapi_tidak_dapat_mengelola(): void
    {
        $category = $this->buatKategori();
        $item = $this->buatBarang($category);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $token = $this->tokenFor($peminjam);

        $this->withToken($token)->getJson('/admin/barang')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($token)->getJson("/admin/barang/{$item->id}")->assertForbidden();
        $this->withToken($token)->postJson('/admin/barang', [])->assertForbidden();
        $this->withToken($token)->putJson("/admin/barang/{$item->id}", [])->assertForbidden();
        $this->withToken($token)->deleteJson("/admin/barang/{$item->id}")->assertForbidden();
    }

    public function test_admin_dapat_melihat_semua_daftar_barang(): void
    {
        $category = $this->buatKategori();
        $this->buatBarang($category);
        $this->buatBarang($category, [
            'kode_barang' => 'RAPMA-002',
            'nama_barang' => 'Speaker',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->withToken($this->tokenFor($admin))
            ->getJson('/admin/barang')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nama_barang', 'Mic Wireless')
            ->assertJsonPath('data.0.category.nama_kategori', 'Audio')
            ->assertJsonPath('data.1.nama_barang', 'Speaker');

        $this->withToken($this->tokenFor($admin))
            ->getJson('/admin/barang?cari=Speaker')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_barang', 'RAPMA-002');
    }

    public function test_admin_dapat_menambah_dan_melihat_detail_barang(): void
    {
        $category = $this->buatKategori();
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        $response = $this->withToken($token)->postJson('/admin/barang', [
            'category_id' => $category->id,
            'kode_barang' => 'RAPMA-010',
            'nama_barang' => 'Proyektor',
            'ikon' => '📽️',
            'deskripsi' => 'Proyektor untuk acara.',
            'stok_total' => 3,
            'stok_tersedia' => 2,
            'kondisi' => 'baik',
            'lokasi_penyimpanan' => 'Gudang',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Barang berhasil ditambahkan.')
            ->assertJsonPath('data.kode_barang', 'RAPMA-010')
            ->assertJsonPath('data.category.nama_kategori', 'Audio');

        $itemId = $response->json('data.id');

        $this->assertDatabaseHas('items', [
            'id' => $itemId,
            'nama_barang' => 'Proyektor',
            'stok_total' => 3,
            'stok_tersedia' => 2,
        ]);

        $this->withToken($token)
            ->getJson("/admin/barang/{$itemId}")
            ->assertOk()
            ->assertJsonPath('data.nama_barang', 'Proyektor');
    }

    public function test_validasi_penambahan_barang(): void
    {
        $category = $this->buatKategori();
        $this->buatBarang($category);
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        // Kode barang duplikat.
        $this->withToken($token)->postJson('/admin/barang', [
            'category_id' => $category->id,
            'kode_barang' => 'RAPMA-001',
            'nama_barang' => 'Barang Lain',
            'stok_total' => 1,
            'stok_tersedia' => 1,
            'kondisi' => 'baik',
        ])->assertUnprocessable()->assertJsonValidationErrors('kode_barang');

        // Stok tersedia melebihi stok total.
        $this->withToken($token)->postJson('/admin/barang', [
            'category_id' => $category->id,
            'kode_barang' => 'RAPMA-099',
            'nama_barang' => 'Barang Baru',
            'stok_total' => 1,
            'stok_tersedia' => 5,
            'kondisi' => 'baik',
        ])->assertUnprocessable()->assertJsonValidationErrors('stok_tersedia');
    }

    public function test_developer_dapat_mengubah_dan_menghapus_barang(): void
    {
        $category = $this->buatKategori();
        $item = $this->buatBarang($category);
        $developer = User::factory()->create(['role' => 'developer']);
        $token = $this->tokenFor($developer);

        $this->withToken($token)->putJson("/admin/barang/{$item->id}", [
            'nama_barang' => 'Mic Wireless Baru',
            'stok_total' => 4,
            'stok_tersedia' => 3,
            'kondisi' => 'rusak_ringan',
        ])->assertOk()
            ->assertJsonPath('message', 'Barang berhasil diperbarui.')
            ->assertJsonPath('data.nama_barang', 'Mic Wireless Baru')
            ->assertJsonPath('data.kode_barang', 'RAPMA-001')
            ->assertJsonPath('data.stok_total', 4)
            ->assertJsonPath('data.kondisi', 'rusak_ringan');

        $this->withToken($token)
            ->deleteJson("/admin/barang/{$item->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Barang berhasil dihapus.');

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
    }

    public function test_barang_dengan_riwayat_peminjaman_tidak_dapat_dihapus(): void
    {
        $category = $this->buatKategori();
        $item = $this->buatBarang($category);
        $admin = User::factory()->create(['role' => 'admin']);

        $loan = loan::create([
            'user_id' => $admin->id,
            'tanggal_pinjam' => now(),
            'tanggal_kembali_rencana' => now()->addDay(),
            'keperluan' => 'Acara kampus',
        ]);

        loan_detail::create([
            'loan_id' => $loan->id,
            'item_id' => $item->id,
            'jumlah_pinjam' => 1,
        ]);

        $this->withToken($this->tokenFor($admin))
            ->deleteJson("/admin/barang/{$item->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Barang tidak dapat dihapus karena sudah memiliki riwayat peminjaman.');

        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }
}
