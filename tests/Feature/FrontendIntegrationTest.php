<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\loan;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return app(JwtService::class)->issueTokenPair($user)['access_token'];
    }

    private function buatPeminjaman(User $peminjam): loan
    {
        $category = Category::create(['nama_kategori' => 'Audio']);
        $item = Item::create([
            'category_id' => $category->id,
            'kode_barang' => 'RAPMA-001',
            'nama_barang' => 'Speaker',
            'stok_total' => 3,
            'stok_tersedia' => 1,
            'kondisi' => 'baik',
        ]);

        $loan = loan::create([
            'user_id' => $peminjam->id,
            'tanggal_pinjam' => now(),
            'tanggal_kembali_rencana' => now()->addDays(2),
            'status' => 'pending',
            'keperluan' => 'Acara kampus',
        ]);

        $loan->details()->create([
            'item_id' => $item->id,
            'jumlah_pinjam' => 2,
            'kondisi_awal' => 'baik',
        ]);

        return $loan;
    }

    public function test_admin_dapat_membuka_halaman_panel_peminjaman_dan_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $peminjam = User::factory()->create(['role' => 'peminjam', 'name' => 'Andi Wijaya']);
        $loan = $this->buatPeminjaman($peminjam);
        $token = $this->tokenFor($admin);

        $this->withToken($token)->get(route('panel.index'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Total Barang')
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('Andi Wijaya');

        $this->withToken($token)->get(route('panel.peminjaman.index'))
            ->assertOk()
            ->assertSee('Andi Wijaya')
            ->assertSee('Speaker');
        $this->withToken($token)->get(route('panel.peminjaman.show', $loan->id))
            ->assertOk()
            ->assertSee('Kelola Peminjaman')
            ->assertSee('Acara kampus');

        $this->withToken($token)->get(route('panel.user.index'))
            ->assertOk()
            ->assertSee('Andi Wijaya')
            ->assertSee('1 peminjaman');
        $this->withToken($token)->get(route('panel.user.create'))
            ->assertOk()
            ->assertSee('Tambah User');
        $this->withToken($token)->get(route('panel.user.show', $peminjam->id))
            ->assertOk()
            ->assertSee('Detail User')
            ->assertSee('Andi Wijaya')
            ->assertSee('Riwayat Peminjaman User')
            ->assertSee('Speaker');
        $this->withToken($token)->get(route('panel.user.edit', $peminjam->id))
            ->assertOk()
            ->assertSee('Edit User');
        $this->withToken($token)->get(route('panel.user.edit', $admin->id))
            ->assertOk()
            ->assertSee('Anda tidak dapat mengubah role akun sendiri.');
    }

    public function test_admin_dan_developer_tidak_melihat_beranda_dan_memakai_akun_saya_di_panel(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'Admin Satu',
            'email' => 'admin.satu@example.com',
        ]);
        $developer = User::factory()->create(['role' => 'developer']);
        $token = $this->tokenFor($admin);

        // Beranda dan profil peminjam tidak ditampilkan untuk pengelola.
        $this->withToken($token)->get('/')->assertRedirect(route('panel.index'));
        $this->withToken($this->tokenFor($developer))->get('/')->assertRedirect(route('panel.index'));
        $this->withToken($token)->get(route('profil.show'))->assertRedirect(route('panel.akun.show'));

        $berandaHref = 'href="'.route('beranda').'"';

        $this->withToken($token)->get(route('panel.akun.show'))
            ->assertOk()
            ->assertSee('Akun Saya')
            ->assertSee('Data Akun')
            ->assertSee('Ganti Password')
            ->assertDontSee($berandaHref, false);

        $this->withToken($token)->get(route('panel.index'))
            ->assertOk()
            ->assertDontSee($berandaHref, false);

        // Katalog tetap bisa dilihat admin dalam mode read-only.
        $this->withToken($token)->get(route('katalog'))
            ->assertOk()
            ->assertSee('Katalog Alat')
            ->assertDontSee($berandaHref, false);

        $this->withToken($token)->put(route('panel.akun.update'), [
            'name' => 'Admin Diubah',
            'email' => 'admin.baru@example.com',
            'no_hp' => '081299999999',
        ])->assertRedirect(route('panel.akun.show'))
            ->assertSessionHas('status', 'Akun berhasil diperbarui.');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'name' => 'Admin Diubah',
            'email' => 'admin.baru@example.com',
            'no_hp' => '081299999999',
        ]);
    }

    public function test_panel_memakai_pagination(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['nama_kategori' => 'Audio']);

        for ($i = 1; $i <= 12; $i++) {
            Item::create([
                'category_id' => $category->id,
                'kode_barang' => sprintf('RAPMA-%03d', $i),
                'nama_barang' => 'Barang '.$i,
                'stok_total' => 1,
                'stok_tersedia' => 1,
                'kondisi' => 'baik',
            ]);
        }

        for ($i = 1; $i <= 12; $i++) {
            User::factory()->create(['role' => 'peminjam', 'name' => sprintf('Peminjam %02d', $i)]);
        }

        $token = $this->tokenFor($admin);

        $this->withToken($token)->get(route('panel.barang.index'))
            ->assertOk()
            ->assertSee('RAPMA-001')
            ->assertDontSee('RAPMA-012')
            ->assertSee('Berikutnya');

        $this->withToken($token)->get(route('panel.barang.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('RAPMA-012')
            ->assertDontSee('RAPMA-001');

        $this->withToken($token)->get(route('panel.user.index'))
            ->assertOk()
            ->assertSee('Berikutnya');

        $this->withToken($token)->get(route('panel.user.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Sebelumnya');
    }

    public function test_peminjam_ditolak_dari_halaman_panel_peminjaman_dan_user(): void
    {
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $token = $this->tokenFor($peminjam);

        $this->withToken($token)->get(route('panel.peminjaman.index'))
            ->assertForbidden()
            ->assertSee('Akses Ditolak');
        $this->withToken($token)->get(route('panel.user.index'))->assertForbidden();
    }

    public function test_profil_menampilkan_riwayat_peminjaman(): void
    {
        $peminjam = User::factory()->create(['role' => 'peminjam', 'name' => 'Andi Wijaya']);
        $this->buatPeminjaman($peminjam);

        $this->withToken($this->tokenFor($peminjam))->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Riwayat Peminjaman')
            ->assertSee('Acara kampus')
            ->assertSee('Speaker');
    }
}
