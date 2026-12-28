<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\loan;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanManagementTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return app(JwtService::class)->issueTokenPair($user)['access_token'];
    }

    private function buatBarang(int $stok = 5, string $nama = 'Speaker', string $kode = 'RAPMA-001'): Item
    {
        $category = Category::firstOrCreate(['nama_kategori' => 'Audio']);

        return Item::create([
            'category_id' => $category->id,
            'kode_barang' => $kode,
            'nama_barang' => $nama,
            'ikon' => '🔊',
            'deskripsi' => 'Deskripsi '.$nama,
            'stok_total' => $stok,
            'stok_tersedia' => $stok,
            'kondisi' => 'baik',
        ]);
    }

    private function dataPinjam(int $jumlah = 2): array
    {
        return [
            'mulai' => now()->addDay()->toDateString(),
            'selesai' => now()->addDays(3)->toDateString(),
            'jumlah' => $jumlah,
            'keperluan' => 'Acara kampus',
        ];
    }

    public function test_katalog_dan_detail_menggunakan_data_dari_database(): void
    {
        $item = $this->buatBarang();
        $itemLain = $this->buatBarang(2, 'Proyektor', 'RAPMA-002');

        $this->get('/')->assertOk()->assertSee('Speaker');
        $this->get('/katalog')->assertOk()->assertSee('Speaker')->assertSee('Proyektor');
        $this->get('/katalog?cari=Proyektor')->assertOk()->assertSee('Proyektor')->assertDontSee('RAPMA-001');
        $this->get('/katalog?kategori=Audio')->assertOk()->assertSee('Proyektor');
        $this->get(route('detail', $itemLain->id))->assertOk()->assertSee('Proyektor')->assertSee('RAPMA-002');
    }

    public function test_tamu_harus_login_sebelum_mengisi_form_pinjam(): void
    {
        $item = $this->buatBarang();

        $this->get(route('pinjam', $item->id))->assertRedirect(route('masuk', ['lanjut' => $item->id]));
        $this->post(route('pinjam.kirim', $item->id), $this->dataPinjam())
            ->assertRedirect(route('masuk', ['lanjut' => $item->id]));
    }

    public function test_peminjam_dapat_menyimpan_pengajuan_dan_diarahkan_ke_whatsapp(): void
    {
        config(['rapma.admin_wa' => '081234567890']);
        $item = $this->buatBarang(5);
        $user = User::factory()->create([
            'role' => 'peminjam',
            'name' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'no_hp' => '081298765432',
        ]);

        $response = $this->withToken($this->tokenFor($user))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(2));

        $response->assertRedirectContains('https://wa.me/6281234567890?text=');
        $location = $response->headers->get('Location');

        $this->assertStringContainsString(rawurlencode('Andi Wijaya (andi@example.com, 081298765432)'), $location);
        $this->assertStringContainsString(rawurlencode('Speaker (RAPMA-001) x2'), $location);
        $this->assertStringContainsString(rawurlencode('Keperluan: Acara kampus'), $location);
        $this->assertStringContainsString(rawurlencode(now()->addDay()->toDateString()), $location);

        $loan = loan::with('details')->first();
        $this->assertNotNull($loan);
        $this->assertSame($user->id, $loan->user_id);
        $this->assertSame('pending', $loan->status);
        $this->assertSame('Acara kampus', $loan->keperluan);
        $this->assertCount(1, $loan->details);
        $this->assertSame($item->id, $loan->details->first()->item_id);
        $this->assertSame(2, $loan->details->first()->jumlah_pinjam);
        $this->assertSame('baik', $loan->details->first()->kondisi_awal);
        $this->assertSame(3, $item->fresh()->stok_tersedia);
    }

    public function test_pengajuan_ditolak_bila_stok_tidak_cukup_atau_tanggal_salah(): void
    {
        $item = $this->buatBarang(2);
        $user = User::factory()->create(['role' => 'peminjam']);
        $token = $this->tokenFor($user);

        $this->withToken($token)
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(5))
            ->assertSessionHasErrors('jumlah');

        $this->withToken($token)
            ->post(route('pinjam.kirim', $item->id), [
                'mulai' => now()->addDays(3)->toDateString(),
                'selesai' => now()->addDay()->toDateString(),
                'jumlah' => 1,
                'keperluan' => 'Acara',
            ])
            ->assertSessionHasErrors('selesai');

        $this->assertDatabaseCount('loans', 0);
        $this->assertSame(2, $item->fresh()->stok_tersedia);
    }

    public function test_admin_dapat_melihat_semua_dan_detail_peminjaman(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create([
            'role' => 'peminjam',
            'name' => 'Budi Santoso',
        ]);
        $this->withToken($this->tokenFor($peminjam))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(2));

        $loan = loan::first();
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        $this->withToken($token)
            ->getJson('/admin/peminjaman')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Budi Santoso')
            ->assertJsonPath('data.0.details.0.item.nama_barang', 'Speaker')
            ->assertJsonPath('data.0.status', 'pending');

        $this->withToken($token)
            ->getJson('/admin/peminjaman?status=selesai')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withToken($token)
            ->getJson("/admin/peminjaman/{$loan->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $loan->id)
            ->assertJsonPath('data.keperluan', 'Acara kampus');
    }

    public function test_peminjam_tidak_boleh_mengakses_manajemen_peminjaman(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $token = $this->tokenFor($peminjam);

        $this->withToken($token)->post(route('pinjam.kirim', $item->id), $this->dataPinjam(1));
        $loan = loan::first();

        $this->withToken($token)->getJson('/admin/peminjaman')->assertForbidden();
        $this->withToken($token)->getJson("/admin/peminjaman/{$loan->id}")->assertForbidden();
        $this->withToken($token)->putJson("/admin/peminjaman/{$loan->id}", ['status' => 'disetujui'])->assertForbidden();
        $this->withToken($token)->deleteJson("/admin/peminjaman/{$loan->id}")->assertForbidden();
    }

    public function test_admin_dapat_memperbarui_status_dan_stok_barang_menyesuaikan(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $this->withToken($this->tokenFor($peminjam))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(2));

        $loan = loan::first();
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        $this->assertSame(3, $item->fresh()->stok_tersedia);

        // pending -> disetujui: stok tetap dikurangi.
        $this->withToken($token)
            ->putJson("/admin/peminjaman/{$loan->id}", ['status' => 'disetujui'])
            ->assertOk()
            ->assertJsonPath('data.status', 'disetujui');
        $this->assertSame(3, $item->fresh()->stok_tersedia);

        // disetujui -> selesai: barang kembali, stok pulih dan tanggal aktual terisi.
        $this->withToken($token)
            ->putJson("/admin/peminjaman/{$loan->id}", [
                'status' => 'selesai',
                'catatan_admin' => 'Sudah dikembalikan lengkap.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai')
            ->assertJsonPath('data.catatan_admin', 'Sudah dikembalikan lengkap.');
        $this->assertSame(5, $item->fresh()->stok_tersedia);
        $this->assertNotNull($loan->fresh()->tanggal_kembali_aktual);

        // selesai -> ditolak: stok tetap.
        $this->withToken($token)
            ->putJson("/admin/peminjaman/{$loan->id}", ['status' => 'ditolak'])
            ->assertOk();
        $this->assertSame(5, $item->fresh()->stok_tersedia);
    }

    public function test_admin_tidak_dapat_mengaktifkan_kembali_peminjaman_bila_stok_tidak_cukup(): void
    {
        $item = $this->buatBarang(1);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $this->withToken($this->tokenFor($peminjam))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(1));
        $loan = loan::first();

        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        // Selesaikan peminjaman pertama -> stok kembali 1.
        $this->withToken($token)
            ->putJson("/admin/peminjaman/{$loan->id}", ['status' => 'selesai'])
            ->assertOk();

        // Peminjam lain memakai stok tersebut.
        $peminjam2 = User::factory()->create(['role' => 'peminjam']);
        $this->withToken($this->tokenFor($peminjam2))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(1));
        $this->assertSame(0, $item->fresh()->stok_tersedia);

        // Peminjaman pertama tidak bisa diaktifkan kembali karena stok habis.
        $this->withToken($token)
            ->putJson("/admin/peminjaman/{$loan->id}", ['status' => 'pending'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->assertSame(0, $item->fresh()->stok_tersedia);
    }

    public function test_admin_dapat_menghapus_peminjaman_dan_stok_kembali(): void
    {
        $item = $this->buatBarang(5);
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $this->withToken($this->tokenFor($peminjam))
            ->post(route('pinjam.kirim', $item->id), $this->dataPinjam(2));

        $loan = loan::first();
        $this->assertSame(3, $item->fresh()->stok_tersedia);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->withToken($this->tokenFor($admin))
            ->deleteJson("/admin/peminjaman/{$loan->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Peminjaman berhasil dihapus.');

        $this->assertDatabaseMissing('loans', ['id' => $loan->id]);
        $this->assertDatabaseCount('loan_details', 0);
        $this->assertSame(5, $item->fresh()->stok_tersedia);
    }
}
