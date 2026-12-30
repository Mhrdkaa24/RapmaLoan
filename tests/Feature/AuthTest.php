<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function buatBarang(int $stok = 3): Item
    {
        $category = Category::create(['nama_kategori' => 'Audio']);

        return Item::create([
            'category_id' => $category->id,
            'kode_barang' => 'RAPMA-001',
            'nama_barang' => 'Speaker',
            'stok_total' => $stok,
            'stok_tersedia' => $stok,
            'kondisi' => 'baik',
        ]);
    }

    public function test_halaman_login_dan_register_dapat_ditampilkan(): void
    {
        $this->get('/masuk')->assertOk()->assertSee('Masuk');
        $this->get('/daftar')->assertOk()->assertSee('Daftar');
    }

    public function test_peminjam_baru_dapat_mendaftar_dan_mendapat_token_jwt(): void
    {
        $item = $this->buatBarang();

        $response = $this->post('/daftar', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'no_hp' => '081234567890',
            'password' => 'PasswordKuat!234',
            'password_confirmation' => 'PasswordKuat!234',
            'lanjut' => $item->id,
        ]);

        $response->assertRedirect(route('pinjam', $item->id))
            ->assertCookie('access_token')
            ->assertCookie('refresh_token');

        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'role' => 'peminjam',
        ]);

        $access = $response->getCookie('access_token')->getValue();
        $refresh = $response->getCookie('refresh_token')->getValue();

        $claims = app(JwtService::class)->decodeToken($access, 'access');
        $this->assertSame('peminjam', $claims->role);
        app(JwtService::class)->decodeToken($refresh, 'refresh');

        // Email belum terverifikasi tetap dapat mengakses dan mengajukan peminjaman.
        $this->assertNull(User::where('email', 'budi@example.com')->value('email_verified_at'));

        $this->withCookie('access_token', $access)
            ->withCookie('refresh_token', $refresh)
            ->get(route('pinjam', $item->id))
            ->assertOk()
            ->assertSee('Hai, Budi Santoso')
            ->assertSee('Speaker')
            ->assertDontSee('belum terverifikasi');

        $this->assertDatabaseHas('activity_logs', ['aksi' => 'daftar_akun']);
        $this->assertDatabaseHas('auth_sessions', ['user_id' => User::where('email', 'budi@example.com')->value('id')]);
    }

    public function test_peminjam_belum_verifikasi_tidak_mendapat_popup_peringatan_saat_login(): void
    {
        User::factory()->create([
            'name' => 'Belum Verifikasi',
            'email' => 'belum@example.com',
            'password' => 'PasswordKuat!234',
            'role' => 'peminjam',
            'email_verified_at' => null,
        ]);

        $response = $this->post('/masuk', [
            'email' => 'belum@example.com',
            'password' => 'PasswordKuat!234',
        ]);

        $response->assertRedirect(route('katalog'));

        $this->withCookie('access_token', $response->getCookie('access_token')->getValue())
            ->withCookie('refresh_token', $response->getCookie('refresh_token')->getValue())
            ->get(route('katalog'))
            ->assertOk()
            ->assertDontSee('belum terverifikasi');
    }

    public function test_peminjam_dapat_masuk_dan_keluar_dengan_jwt(): void
    {
        $user = User::factory()->create([
            'name' => 'Sari Dewi',
            'email' => 'sari@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/masuk', [
            'email' => 'sari@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('katalog'))
            ->assertCookie('access_token')
            ->assertCookie('refresh_token');

        $access = $response->getCookie('access_token')->getValue();
        $refresh = $response->getCookie('refresh_token')->getValue();

        $this->withCookie('access_token', $access)
            ->withCookie('refresh_token', $refresh)
            ->get(route('katalog'))
            ->assertOk()
            ->assertSee('Hai, '.$user->name);

        $this->post('/keluar')
            ->assertRedirect(route('beranda'))
            ->assertCookieExpired('access_token')
            ->assertCookieExpired('refresh_token');

        // Token yang sudah logout masuk blacklist sehingga tidak berlaku lagi.
        $this->withCookie('access_token', $access)
            ->withCookie('refresh_token', $refresh)
            ->get(route('pinjam', 1))
            ->assertRedirect(route('masuk', ['lanjut' => 1]));
    }

    public function test_login_dengan_password_salah_tidak_menerbitkan_token(): void
    {
        User::factory()->create([
            'email' => 'sari@example.com',
            'password' => 'password123',
        ]);

        $this->from('/masuk')
            ->post('/masuk', [
                'email' => 'sari@example.com',
                'password' => 'salah-password',
            ])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors('email')
            ->assertCookieMissing('access_token')
            ->assertCookieMissing('refresh_token');
    }

    public function test_refresh_token_menerbitkan_pasangan_token_baru(): void
    {
        $user = User::factory()->create([
            'name' => 'Rina Putri',
            'email' => 'rina@example.com',
        ]);

        $oldTokens = app(JwtService::class)->issueTokenPair($user);

        // Hanya kirim refresh token (seolah access token sudah kedaluwarsa).
        $response = $this->withCookie('refresh_token', $oldTokens['refresh_token'])
            ->get(route('katalog'));

        $response->assertOk()
            ->assertSee('Hai, '.$user->name)
            ->assertCookie('access_token')
            ->assertCookie('refresh_token');

        $newAccess = $response->getCookie('access_token')->getValue();
        $newRefresh = $response->getCookie('refresh_token')->getValue();

        $this->assertNotSame($oldTokens['refresh_token'], $newRefresh);
        app(JwtService::class)->decodeToken($newAccess, 'access');

        // Refresh token lama sudah dirotasi dan tidak bisa dipakai lagi.
        $this->withCookie('refresh_token', $oldTokens['refresh_token'])
            ->get(route('pinjam', 1))
            ->assertRedirect(route('masuk', ['lanjut' => 1]));
    }

    public function test_tamu_yang_ingin_meminjam_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('pinjam', 1))->assertRedirect(route('masuk', ['lanjut' => 1]));
        $this->post(route('pinjam.kirim', 1))->assertRedirect(route('masuk', ['lanjut' => 1]));
    }

    public function test_peminjam_dengan_jwt_dapat_mengirim_pengajuan_pinjam(): void
    {
        config(['rapma.admin_wa' => '628123456789']);
        $item = $this->buatBarang(3);

        $user = User::factory()->create([
            'name' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'no_hp' => '081298765432',
        ]);
        $tokens = app(JwtService::class)->issueTokenPair($user);

        $response = $this->withCookie('access_token', $tokens['access_token'])
            ->post(route('pinjam.kirim', $item->id), [
                'mulai' => now()->addDay()->toDateString(),
                'selesai' => now()->addDays(2)->toDateString(),
                'jumlah' => 2,
                'keperluan' => 'Acara kampus',
            ]);

        $response->assertRedirectContains('https://wa.me/628123456789?text=');
        $location = $response->headers->get('Location');

        $this->assertStringContainsString(
            rawurlencode('Andi Wijaya (andi@example.com, 081298765432)'),
            $location
        );
        $this->assertStringContainsString(rawurlencode('Speaker (RAPMA-001) x2'), $location);

        $this->assertDatabaseHas('loans', [
            'user_id' => $user->id,
            'status' => 'pending',
            'keperluan' => 'Acara kampus',
        ]);
        $this->assertDatabaseHas('loan_details', [
            'item_id' => $item->id,
            'jumlah_pinjam' => 2,
            'kondisi_awal' => 'baik',
        ]);
        $this->assertSame(1, $item->fresh()->stok_tersedia);
    }
}
