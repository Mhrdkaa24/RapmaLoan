<?php

namespace Tests\Feature;

use App\Models\loan;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return app(JwtService::class)->issueTokenPair($user)['access_token'];
    }

    public function test_tamu_dan_peminjam_tidak_dapat_mengakses_manajemen_user(): void
    {
        $target = User::factory()->create();
        $peminjam = User::factory()->create(['role' => 'peminjam']);
        $token = $this->tokenFor($peminjam);

        $this->getJson('/admin/user')->assertRedirect(route('masuk'));
        $this->getJson('/profil')->assertRedirect(route('masuk'));

        $this->withToken($token)->getJson('/admin/user')->assertForbidden();
        $this->withToken($token)->getJson("/admin/user/{$target->id}")->assertForbidden();
        $this->withToken($token)->postJson('/admin/user', [])->assertForbidden();
        $this->withToken($token)->putJson("/admin/user/{$target->id}", [])->assertForbidden();
        $this->withToken($token)->deleteJson("/admin/user/{$target->id}")->assertForbidden();
    }

    public function test_admin_dapat_melihat_daftar_dan_detail_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Utama']);
        $budi = User::factory()->create(['role' => 'peminjam', 'name' => 'Budi Santoso']);
        User::factory()->create(['role' => 'peminjam', 'name' => 'Sari Dewi']);

        loan::create([
            'user_id' => $budi->id,
            'tanggal_pinjam' => now(),
            'tanggal_kembali_rencana' => now()->addDay(),
            'keperluan' => 'Acara kampus',
        ]);

        $token = $this->tokenFor($admin);

        $this->withToken($token)
            ->getJson('/admin/user')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonMissingPath('data.0.password');

        $this->withToken($token)
            ->getJson('/admin/user?role=peminjam')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->withToken($token)
            ->getJson('/admin/user?cari=Budi')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Budi Santoso')
            ->assertJsonPath('data.0.loans_count', 1);

        $this->withToken($token)
            ->getJson("/admin/user/{$budi->id}")
            ->assertOk()
            ->assertJsonPath('data.email', $budi->email)
            ->assertJsonPath('data.loans_count', 1);
    }

    public function test_admin_dapat_menambah_user_dan_validasi_input(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $this->tokenFor($admin);

        $response = $this->withToken($token)->postJson('/admin/user', [
            'name' => 'Petugas Baru',
            'email' => 'petugas@example.com',
            'no_hp' => '081234567890',
            'password' => 'RahasiaKuat!234',
            'role' => 'admin',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'User berhasil ditambahkan.')
            ->assertJsonPath('data.email', 'petugas@example.com')
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonMissingPath('data.password');

        $user = User::where('email', 'petugas@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('RahasiaKuat!234', $user->password));

        // Email duplikat.
        $this->withToken($token)->postJson('/admin/user', [
            'name' => 'Duplikat',
            'email' => 'petugas@example.com',
            'password' => 'RahasiaKuat!234',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        // Password terlalu pendek.
        $this->withToken($token)->postJson('/admin/user', [
            'name' => 'Password Pendek',
            'email' => 'pendek@example.com',
            'password' => '123',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_admin_dapat_memperbarui_user_termasuk_role_dan_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create([
            'role' => 'peminjam',
            'name' => 'Nama Lama',
            'email' => 'lama@example.com',
        ]);
        $token = $this->tokenFor($admin);

        $this->withToken($token)->putJson("/admin/user/{$target->id}", [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'no_hp' => '089999999999',
            'role' => 'admin',
            'password' => 'PasswordBaru!234',
        ])->assertOk()
            ->assertJsonPath('message', 'User berhasil diperbarui.')
            ->assertJsonPath('data.name', 'Nama Baru')
            ->assertJsonPath('data.email', 'baru@example.com')
            ->assertJsonPath('data.role', 'admin');

        $target->refresh();
        $this->assertSame('Nama Baru', $target->name);
        $this->assertSame('admin', $target->role);
        $this->assertTrue(Hash::check('PasswordBaru!234', $target->password));
    }

    public function test_admin_tidak_dapat_mengubah_role_sendiri_atau_menurunkan_developer_terakhir(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $developer = User::factory()->create(['role' => 'developer']);
        $token = $this->tokenFor($admin);

        // Admin tidak dapat menurunkan role akun sendiri.
        $this->withToken($token)
            ->putJson("/admin/user/{$admin->id}", ['role' => 'peminjam'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        // Developer terakhir tidak dapat diturunkan oleh admin.
        $this->withToken($token)
            ->putJson("/admin/user/{$developer->id}", ['role' => 'peminjam'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertSame('developer', $developer->fresh()->role);

        // Admin tetap dapat mengubah nama/email sendiri tanpa mengubah role.
        $this->withToken($token)
            ->putJson("/admin/user/{$admin->id}", ['name' => 'Admin Diperbarui'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Admin Diperbarui');
    }

    public function test_aturan_penghapusan_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $developer = User::factory()->create(['role' => 'developer']);
        $peminjamDenganRiwayat = User::factory()->create(['role' => 'peminjam']);
        $peminjamBiasa = User::factory()->create(['role' => 'peminjam']);
        $token = $this->tokenFor($admin);

        loan::create([
            'user_id' => $peminjamDenganRiwayat->id,
            'tanggal_pinjam' => now(),
            'tanggal_kembali_rencana' => now()->addDay(),
            'keperluan' => 'Acara',
        ]);

        // Tidak dapat menghapus diri sendiri.
        $this->withToken($token)
            ->deleteJson("/admin/user/{$admin->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Anda tidak dapat menghapus akun sendiri.');

        // Developer terakhir tidak dapat dihapus.
        $this->withToken($token)
            ->deleteJson("/admin/user/{$developer->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Developer terakhir tidak dapat dihapus.');

        // User dengan riwayat peminjaman tidak dapat dihapus.
        $this->withToken($token)
            ->deleteJson("/admin/user/{$peminjamDenganRiwayat->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'User tidak dapat dihapus karena memiliki riwayat peminjaman.');

        // User biasa dapat dihapus.
        $this->withToken($token)
            ->deleteJson("/admin/user/{$peminjamBiasa->id}")
            ->assertOk()
            ->assertJsonPath('message', 'User berhasil dihapus.');

        $this->assertDatabaseMissing('users', ['id' => $peminjamBiasa->id]);
    }

    public function test_user_dapat_melihat_dan_memperbarui_profil_sendiri(): void
    {
        $user = User::factory()->create([
            'role' => 'peminjam',
            'name' => 'Profil Lama',
            'email' => 'profil@example.com',
            'password' => 'passwordlama',
        ]);
        $token = $this->tokenFor($user);

        $this->withToken($token)
            ->getJson('/profil')
            ->assertOk()
            ->assertJsonPath('data.email', 'profil@example.com');

        $this->withToken($token)->patchJson('/profil', [
            'name' => 'Profil Baru',
            'email' => 'profilbaru@example.com',
            'no_hp' => '087777777777',
            'role' => 'admin',
        ])->assertOk()
            ->assertJsonPath('message', 'Profil berhasil diperbarui.')
            ->assertJsonPath('data.name', 'Profil Baru')
            ->assertJsonPath('data.email', 'profilbaru@example.com')
            ->assertJsonPath('data.role', 'peminjam');

        $user->refresh();
        $this->assertSame('peminjam', $user->role);
        $this->assertSame('087777777777', $user->no_hp);
    }

    public function test_user_dapat_mengganti_password_dengan_password_lama_yang_benar(): void
    {
        $user = User::factory()->create(['password' => 'passwordlama']);
        $token = $this->tokenFor($user);

        // Password lama salah.
        $this->withToken($token)->patchJson('/profil', [
            'password_lama' => 'salah',
            'password' => 'PasswordBaru!234',
            'password_confirmation' => 'PasswordBaru!234',
        ])->assertUnprocessable()->assertJsonValidationErrors('password_lama');

        $this->assertTrue(Hash::check('passwordlama', $user->fresh()->password));

        // Password lama benar.
        $this->withToken($token)->patchJson('/profil', [
            'password_lama' => 'passwordlama',
            'password' => 'PasswordBaru!234',
            'password_confirmation' => 'PasswordBaru!234',
        ])->assertOk();

        $this->assertTrue(Hash::check('PasswordBaru!234', $user->fresh()->password));
    }
}
