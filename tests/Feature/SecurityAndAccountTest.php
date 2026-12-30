<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AuthSession;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityAndAccountTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return app(JwtService::class)->issueTokenPair($user)['access_token'];
    }

    public function test_header_keamanan_selalu_dikirim(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');

        $this->assertStringContainsString(
            "form-action 'self' https://wa.me https://api.whatsapp.com",
            (string) $response->headers->get('Content-Security-Policy')
        );
    }

    public function test_password_lemah_ditolak_dan_password_kuat_diterima_saat_daftar(): void
    {
        Notification::fake();

        $this->from('/daftar')->post('/daftar', [
            'name' => 'Lemah',
            'email' => 'lemah@example.com',
            'no_hp' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/daftar')->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'lemah@example.com']);

        $this->post('/daftar', [
            'name' => 'Kuat',
            'email' => 'kuat@example.com',
            'no_hp' => '081234567890',
            'password' => 'KuatSekali!234',
            'password_confirmation' => 'KuatSekali!234',
        ])->assertRedirect(route('katalog'));

        $user = User::where('email', 'kuat@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, \Illuminate\Auth\Notifications\VerifyEmail::class);
    }

    public function test_tautan_verifikasi_email_menandai_email_terverifikasi(): void
    {
        $user = User::factory()->create([
            'role' => 'peminjam',
            'email' => 'verif@example.com',
            'email_verified_at' => null,
        ]);
        $category = Category::create(['nama_kategori' => 'Audio']);
        $item = Item::create([
            'category_id' => $category->id,
            'kode_barang' => 'RAPMA-V01',
            'nama_barang' => 'Speaker',
            'stok_total' => 2,
            'stok_tersedia' => 2,
            'kondisi' => 'baik',
        ]);
        $token = $this->tokenFor($user);

        // Verifikasi email tidak lagi menjadi syarat untuk mengajukan peminjaman.
        $this->withToken($token)->get(route('pinjam', $item->id))->assertOk();

        $this->withToken($token)->post(route('pinjam.kirim', $item->id), [
            'mulai' => now()->addDay()->toDateString(),
            'selesai' => now()->addDays(2)->toDateString(),
            'keperluan' => 'Uji tanpa verifikasi email',
            'items' => [
                ['item_id' => $item->id, 'jumlah' => 1],
            ],
        ])->assertRedirectContains('https://wa.me/');

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->withToken($token)->get($url)->assertRedirect(route('katalog'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'verifikasi_email', 'user_id' => $user->id]);

        $this->withToken($token)->get(route('pinjam', $item->id))->assertOk();
    }

    public function test_login_dikunci_sementara_setelah_percobaan_gagal_berulang(): void
    {
        User::factory()->create([
            'email' => 'kunci@example.com',
            'password' => 'PasswordBenar!234',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/masuk')->post('/masuk', [
                'email' => 'kunci@example.com',
                'password' => 'PasswordSalah!234',
            ])->assertRedirect('/masuk')->assertSessionHasErrors('email');
        }

        // Password benar pun tetap ditolak selama terkunci.
        $this->from('/masuk')->post('/masuk', [
            'email' => 'kunci@example.com',
            'password' => 'PasswordBenar!234',
        ])->assertSessionHasErrors('email')
            ->assertCookieMissing('access_token');

        $this->assertDatabaseHas('activity_logs', ['aksi' => 'login_dikunci', 'status' => 'gagal']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'login_gagal', 'status' => 'gagal']);
    }

    public function test_sesi_perangkat_dapat_dilihat_dan_dicabut_serta_logout_memblokir_token(): void
    {
        $user = User::factory()->create(['role' => 'peminjam']);
        $tokenA = $this->tokenFor($user);
        $tokenB = $this->tokenFor($user);

        $this->withToken($tokenA)->get(route('keamanan.sesi.index'))
            ->assertOk()
            ->assertSee('Sesi &amp; Perangkat', false)
            ->assertSee('Perangkat ini');

        $this->assertDatabaseCount('auth_sessions', 2);

        // Cabut semua sesi lain (token B).
        $this->withToken($tokenA)->post(route('keamanan.sesi.others'))
            ->assertRedirect();

        $this->withToken($tokenB)->getJson('/profil')->assertRedirect(route('masuk'));
        $this->withToken($tokenA)->getJson('/profil')->assertOk();

        // Logout: token masuk blacklist persisten.
        $this->withToken($tokenA)->post('/keluar')->assertRedirect(route('beranda'));
        $this->withToken($tokenA)->getJson('/profil')->assertRedirect(route('masuk'));
        $this->assertDatabaseCount('revoked_tokens', 4);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'logout']);
    }

    public function test_perubahan_password_mencabut_sesi_lama_dan_notifikasi_keamanan_dikirim(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => 'peminjam',
            'password' => 'PasswordLama!234',
        ]);
        $tokenLama = $this->tokenFor($user);
        $tokenLain = $this->tokenFor($user);

        $response = $this->withToken($tokenLama)->patchJson('/profil', [
            'password_lama' => 'PasswordLama!234',
            'password' => 'PasswordBaru!567',
            'password_confirmation' => 'PasswordBaru!567',
        ]);

        $response->assertOk();
        $tokenBaru = $response->getCookie('access_token')->getValue();
        $this->assertNotEmpty($tokenBaru);

        $user->refresh();
        $this->assertSame(2, $user->auth_version);
        $this->assertTrue(Hash::check('PasswordBaru!567', $user->password));

        // Token lama dan sesi lain dicabut, token baru dari respons tetap berlaku.
        $this->withToken($tokenLama)->getJson('/profil')->assertRedirect(route('masuk'));
        $this->withToken($tokenLain)->getJson('/profil')->assertRedirect(route('masuk'));
        $this->withToken($tokenBaru)->getJson('/profil')->assertOk();

        Notification::assertSentTo($user, AccountSecurityNotification::class);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_password', 'user_id' => $user->id]);
    }

    public function test_ubah_email_mereset_verifikasi_dan_mengirim_notifikasi(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => 'peminjam',
            'email' => 'lama@example.com',
        ]);
        $token = $this->tokenFor($user);

        $response = $this->withToken($token)->patchJson('/profil', [
            'email' => 'baru@example.com',
        ]);

        $response->assertOk()->assertJsonPath('data.email', 'baru@example.com');

        $user->refresh();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, AccountSecurityNotification::class);
        Notification::assertSentTo($user, \Illuminate\Auth\Notifications\VerifyEmail::class);
    }

    public function test_akun_nonaktif_tidak_dapat_login_dan_sesi_dicabut_saat_dinonaktifkan_admin(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'peminjam', 'email' => 'target@example.com']);
        $tokenTarget = $this->tokenFor($target);
        $tokenAdmin = $this->tokenFor($admin);

        $this->withToken($tokenAdmin)->putJson("/admin/user/{$target->id}", [
            'is_active' => false,
        ])->assertOk()->assertJsonPath('data.is_active', false);

        $this->withToken($tokenTarget)->getJson('/profil')->assertRedirect(route('masuk'));

        $this->from('/masuk')->post('/masuk', [
            'email' => 'target@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email')
            ->assertCookieMissing('access_token');

        Notification::assertSentTo($target, AccountSecurityNotification::class);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_user', 'status' => 'berhasil']);
    }

    public function test_akun_buatan_admin_wajib_mengganti_password_awal(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $tokenAdmin = $this->tokenFor($admin);

        $this->withToken($tokenAdmin)->postJson('/admin/user', [
            'name' => 'Petugas',
            'email' => 'petugas@example.com',
            'password' => 'AwalKuat!2345',
            'role' => 'admin',
        ])->assertCreated();

        $petugas = User::where('email', 'petugas@example.com')->firstOrFail();
        $this->assertTrue($petugas->must_change_password);
        $this->assertNull($petugas->email_verified_at);

        $this->withToken('')->post('/keluar');
        $login = $this->post('/admin/masuk', [
            'email' => 'petugas@example.com',
            'password' => 'AwalKuat!2345',
        ])->assertRedirect(route('password.force'));

        $access = $login->getCookie('access_token')->getValue();
        $refresh = $login->getCookie('refresh_token')->getValue();

        $this->withCookie('access_token', $access)
            ->withCookie('refresh_token', $refresh)
            ->get('/panel')
            ->assertRedirect(route('password.force'));
        $this->get('/ganti-password')->assertOk()->assertSee('Ganti Password Awal');

        $updated = $this->post('/ganti-password', [
            'password_lama' => 'AwalKuat!2345',
            'password' => 'PetugasBaru!567',
            'password_confirmation' => 'PetugasBaru!567',
        ])->assertRedirect(route('panel.index'));

        $newAccess = $updated->getCookie('access_token')->getValue();
        $this->withToken($newAccess)->getJson('/profil')->assertOk();

        $petugas->refresh();
        $this->assertFalse($petugas->must_change_password);
        $this->assertTrue(Hash::check('PetugasBaru!567', $petugas->password));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ganti_password_wajib']);
    }

    public function test_pengguna_dapat_menonaktifkan_akun_sendiri_dengan_konfirmasi_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => 'peminjam',
            'email' => 'self@example.com',
            'password' => 'PasswordKuat!234',
        ]);
        $token = $this->tokenFor($user);

        $this->withToken($token)->post('/profil/nonaktifkan', [
            'password' => 'salah',
        ])->assertSessionHasErrors('password');

        $this->withToken($token)->post('/profil/nonaktifkan', [
            'password' => 'PasswordKuat!234',
        ])->assertRedirect(route('beranda'))->assertCookieExpired('access_token');

        $user->refresh();
        $this->assertFalse($user->is_active);
        $this->assertNotNull($user->deactivated_at);

        $this->from('/masuk')->post('/masuk', [
            'email' => 'self@example.com',
            'password' => 'PasswordKuat!234',
        ])->assertSessionHasErrors('email');
    }

    public function test_halaman_log_aktivitas_hanya_untuk_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $peminjam = User::factory()->create(['role' => 'peminjam']);

        ActivityLog::create([
            'aksi' => 'tambah_barang',
            'deskripsi' => 'Menambahkan barang uji',
            'status' => 'berhasil',
            'actor_name' => $admin->name,
            'actor_email' => $admin->email,
        ]);

        $this->withToken($this->tokenFor($peminjam))
            ->get(route('panel.log.index'))
            ->assertForbidden();

        $this->withToken($this->tokenFor($admin))
            ->get(route('panel.log.index'))
            ->assertOk()
            ->assertSee('Log Aktivitas')
            ->assertSee('tambah_barang');
    }

    public function test_refresh_token_lama_yang_dipakai_ulang_mencabut_sesi(): void
    {
        $user = User::factory()->create(['role' => 'peminjam']);
        $tokens = app(JwtService::class)->issueTokenPair($user, null, true);
        $session = AuthSession::findOrFail($tokens['session_id']);

        // Rotasi normal pada sesi yang sama.
        $rotated = app(JwtService::class)->rotateSession($session, $user);
        $this->assertNotSame($tokens['refresh_token'], $rotated['refresh_token']);

        // Memakai refresh token lama (reuse) mencabut sesi.
        try {
            app(JwtService::class)->decodeToken($tokens['refresh_token'], 'refresh');
            $this->fail('Refresh token lama seharusnya ditolak.');
        } catch (\RuntimeException) {
            // diharapkan
        }

        $this->assertNotNull($session->fresh()->revoked_at);
        $this->withToken($rotated['access_token'])->getJson('/profil')->assertRedirect(route('masuk'));
    }
}


