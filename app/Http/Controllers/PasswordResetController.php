<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Services\JwtService;
use App\Support\ActivityLogger;
use App\Support\PasswordPolicy;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function __construct(private JwtService $jwt) {}

    /**
     * Menampilkan form permintaan link reset password.
     */
    public function showForgotForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('beranda');
        }

        return view('auth.forgot-password');
    }

    /**
     * Mengirim link reset password ke email bila terdaftar.
     * Respons selalu sama agar tidak membocorkan apakah email terdaftar.
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $user = User::where('email', $request->input('email'))->first();
        $status = PasswordBroker::sendResetLink($request->only('email'));

        ActivityLogger::catat(
            'permintaan_reset_password',
            $status === PasswordBroker::RESET_LINK_SENT ? 'Link reset password dikirim' : 'Permintaan reset password untuk email tidak terdaftar/dibatasi',
            $user,
            [],
            ['email' => $request->input('email')],
            $status === PasswordBroker::RESET_LINK_SENT ? 'berhasil' : 'gagal',
            $user,
            $request
        );

        return back()->with(
            'status',
            'Jika email terdaftar, kami telah mengirimkan link untuk mengatur ulang password. Periksa kotak masuk atau folder spam.'
        );
    }

    /**
     * Menampilkan form password baru dari tautan email.
     */
    public function showResetForm(Request $request, string $token): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('beranda');
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    /**
     * Menyimpan password baru bila token reset valid, lalu mencabut semua sesi lama.
     */
    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => array_merge(['confirmed'], PasswordPolicy::rules()),
        ], array_merge(PasswordPolicy::messages(), [
            'token.required' => 'Token reset password tidak valid.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]));

        $status = PasswordBroker::reset(
            $request->only('email', 'token', 'password', 'password_confirmation'),
            function (User $user, string $password) use ($request) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    'must_change_password' => false,
                    'password_changed_at' => now(),
                ])->save();

                $this->jwt->revokeAllSessions($user, 'reset_password', true);

                try {
                    $user->notify(new AccountSecurityNotification(
                        'Password akun Anda telah direset',
                        'Password akun Rapma FM Anda berhasil diatur ulang. Seluruh sesi/perangkat lama telah dicabut.',
                        [
                            'Waktu: '.now()->format('d M Y H:i:s'),
                            'IP: '.($request->ip() ?? '-'),
                        ]
                    ));
                } catch (\Throwable) {
                    // Email notifikasi tidak boleh menggagalkan reset password.
                }

                ActivityLogger::catat('reset_password', 'Password berhasil direset melalui tautan email', $user, [], [], 'berhasil', $user, $request);
                event(new PasswordReset($user));
            }
        );

        if ($status === PasswordBroker::PASSWORD_RESET) {
            return redirect()->route('masuk')
                ->with('status', 'Password berhasil diubah. Silakan masuk dengan password baru.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Link reset password tidak valid atau sudah kedaluwarsa.']);
    }
}
