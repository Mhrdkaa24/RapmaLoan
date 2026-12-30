<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_lupa_password_dan_reset_password_dapat_ditampilkan(): void
    {
        $this->get('/masuk')->assertOk()->assertSee('Lupa password?')->assertSee(route('password.request'));
        $this->get('/lupa-password')->assertOk()->assertSee('Lupa Password')->assertSee('Kirim Link Reset');
        $this->get('/reset-password/token-contoh?email=andi@example.com')
            ->assertOk()
            ->assertSee('Atur Ulang Password')
            ->assertSee('Simpan Password Baru')
            ->assertSee('andi@example.com')
            ->assertSee('token-contoh');
    }

    public function test_email_reset_password_dikirim_ke_user_terdaftar(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'andi@example.com']);

        $this->from('/lupa-password')
            ->post('/lupa-password', ['email' => 'andi@example.com'])
            ->assertRedirect('/lupa-password')
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'andi@example.com']);
    }

    public function test_email_tidak_terdaftar_tetap_mendapat_respons_yang_sama(): void
    {
        Notification::fake();

        $this->from('/lupa-password')
            ->post('/lupa-password', ['email' => 'tidakada@example.com'])
            ->assertRedirect('/lupa-password')
            ->assertSessionHas('status');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_email_tidak_valid_ditolak_validasi(): void
    {
        $this->from('/lupa-password')
            ->post('/lupa-password', ['email' => 'bukan-email'])
            ->assertRedirect('/lupa-password')
            ->assertSessionHasErrors('email');
    }

    public function test_notifikasi_reset_password_memuat_tautan_yang_benar(): void
    {
        $user = User::factory()->create(['name' => 'Andi Wijaya', 'email' => 'andi@example.com']);

        $notification = new ResetPasswordNotification('token-rahasia');
        $mail = $notification->toMail($user);

        $this->assertSame('Atur Ulang Password - Rapma FM', $mail->subject);
        $this->assertSame(
            route('password.reset', ['token' => 'token-rahasia', 'email' => 'andi@example.com']),
            $mail->actionUrl
        );
        $this->assertSame('Halo, Andi Wijaya!', $mail->greeting);
    }

    public function test_password_dapat_diubah_dengan_token_valid_lalu_login_memakai_password_baru(): void
    {
        $user = User::factory()->create([
            'email' => 'andi@example.com',
            'password' => 'passwordlama',
        ]);
        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Atur Ulang Password');

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'andi@example.com',
            'password' => 'PasswordBaru!234',
            'password_confirmation' => 'PasswordBaru!234',
        ])->assertRedirect(route('masuk'))
            ->assertSessionHas('status', 'Password berhasil diubah. Silakan masuk dengan password baru.');

        $this->assertTrue(Hash::check('PasswordBaru!234', $user->fresh()->password));
        $this->assertFalse(Hash::check('passwordlama', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'andi@example.com']);

        $this->post('/masuk', [
            'email' => 'andi@example.com',
            'password' => 'PasswordBaru!234',
        ])->assertRedirect(route('katalog'))
            ->assertCookie('access_token')
            ->assertCookie('refresh_token');
    }

    public function test_token_reset_yang_salah_atau_kedaluwarsa_ditolak(): void
    {
        $user = User::factory()->create([
            'email' => 'andi@example.com',
            'password' => 'passwordlama',
        ]);
        Password::broker()->createToken($user);

        $this->from('/reset-password/token-salah')
            ->post('/reset-password', [
                'token' => 'token-salah',
                'email' => 'andi@example.com',
                'password' => 'PasswordBaru!234',
                'password_confirmation' => 'PasswordBaru!234',
            ])->assertRedirect('/reset-password/token-salah')
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('passwordlama', $user->fresh()->password));
    }

    public function test_konfirmasi_password_tidak_cocok_ditolak(): void
    {
        $user = User::factory()->create([
            'email' => 'andi@example.com',
            'password' => 'passwordlama',
        ]);
        $token = Password::broker()->createToken($user);

        $this->from('/reset-password/'.$token)
            ->post('/reset-password', [
                'token' => $token,
                'email' => 'andi@example.com',
                'password' => 'PasswordBaru!234',
                'password_confirmation' => 'BerbedaKuat!234',
            ])->assertRedirect('/reset-password/'.$token)
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('passwordlama', $user->fresh()->password));
    }
}
