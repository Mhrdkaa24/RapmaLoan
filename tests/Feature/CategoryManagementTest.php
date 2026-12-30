<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return app(JwtService::class)->issueTokenPair($user)['access_token'];
    }

    public function test_tamu_tidak_dapat_mengakses_kategori(): void
    {
        $this->getJson('/admin/kategori')->assertRedirect(route('masuk'));
        $this->postJson('/admin/kategori', [])->assertRedirect(route('masuk'));
    }

    public function test_peminjam_tidak_diperbolehkan_mengelola_kategori(): void
    {
        $category = Category::create(['nama_kategori' => 'Audio']);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $token = $this->tokenFor($peminjam);

        $this->withToken($token)->getJson('/admin/kategori')->assertForbidden();
        $this->withToken($token)->getJson("/admin/kategori/{$category->id}")->assertForbidden();
        $this->withToken($token)->postJson('/admin/kategori', [])->assertForbidden();
        $this->withToken($token)->putJson("/admin/kategori/{$category->id}", [])->assertForbidden();
        $this->withToken($token)->deleteJson("/admin/kategori/{$category->id}")->assertForbidden();
    }

    public function test_admin_dapat_melihat_semua_kategori(): void
    {
        $audio = Category::create([
            'nama_kategori' => 'Audio',
            'deskripsi' => 'Peralatan audio.',
        ]);
        Category::create(['nama_kategori' => 'Kabel']);

        Item::create([
            'category_id' => $audio->id,
            'kode_barang' => 'RAPMA-001',
            'nama_barang' => 'Mic Wireless',
            'stok_total' => 1,
            'stok_tersedia' => 1,
            'kondisi' => 'baik',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        $this->withToken($token)
            ->getJson('/admin/kategori')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nama_kategori', 'Audio')
            ->assertJsonPath('data.0.items_count', 1)
            ->assertJsonPath('data.1.nama_kategori', 'Kabel')
            ->assertJsonPath('data.1.items_count', 0);

        $this->withToken($token)
            ->getJson('/admin/kategori?cari=Kab')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_kategori', 'Kabel');

        $this->withToken($token)
            ->getJson("/admin/kategori/{$audio->id}")
            ->assertOk()
            ->assertJsonPath('data.nama_kategori', 'Audio')
            ->assertJsonPath('data.items_count', 1)
            ->assertJsonPath('data.items.0.nama_barang', 'Mic Wireless');
    }

    public function test_admin_dapat_menambah_kategori_dan_validasi_nama_unik(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        $response = $this->withToken($token)->postJson('/admin/kategori', [
            'nama_kategori' => 'Dokumentasi',
            'deskripsi' => 'Peralatan dokumentasi.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Kategori berhasil ditambahkan.')
            ->assertJsonPath('data.nama_kategori', 'Dokumentasi');

        $this->assertDatabaseHas('categories', [
            'nama_kategori' => 'Dokumentasi',
            'deskripsi' => 'Peralatan dokumentasi.',
        ]);

        // Nama kategori duplikat.
        $this->withToken($token)->postJson('/admin/kategori', [
            'nama_kategori' => 'Dokumentasi',
        ])->assertUnprocessable()->assertJsonValidationErrors('nama_kategori');

        // Nama kategori kosong.
        $this->withToken($token)->postJson('/admin/kategori', [
            'nama_kategori' => '',
        ])->assertUnprocessable()->assertJsonValidationErrors('nama_kategori');
    }

    public function test_developer_dapat_mengubah_dan_menghapus_kategori(): void
    {
        $category = Category::create([
            'nama_kategori' => 'Acara',
            'deskripsi' => 'Lama.',
        ]);
        $developer = User::factory()->create(['role' => 'developer']);
        $token = $this->tokenFor($developer);

        $this->withToken($token)->putJson("/admin/kategori/{$category->id}", [
            'nama_kategori' => 'Acara & Perlengkapan',
            'deskripsi' => 'Baru.',
        ])->assertOk()
            ->assertJsonPath('message', 'Kategori berhasil diperbarui.')
            ->assertJsonPath('data.nama_kategori', 'Acara & Perlengkapan')
            ->assertJsonPath('data.deskripsi', 'Baru.');

        $this->withToken($token)
            ->deleteJson("/admin/kategori/{$category->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Kategori berhasil dihapus.');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_kategori_yang_masih_dipakai_barang_tidak_dapat_dihapus(): void
    {
        $category = Category::create(['nama_kategori' => 'Audio']);
        Item::create([
            'category_id' => $category->id,
            'kode_barang' => 'RAPMA-001',
            'nama_barang' => 'Mic Wireless',
            'stok_total' => 1,
            'stok_tersedia' => 1,
            'kondisi' => 'baik',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->withToken($this->tokenFor($admin))
            ->deleteJson("/admin/kategori/{$category->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kategori tidak dapat dihapus karena masih digunakan oleh barang.');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
