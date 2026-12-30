<?php

namespace App\Services;

use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\JwtCookie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LoginService
{
    public function __construct(private JwtService $jwt) {}

    /**
     * Menyelesaikan login: menerbitkan token, mencatat login terakhir + audit log,
     * lalu mengarahkan ke halaman yang sesuai.
     */
    public function complete(Request $request, User $user, bool $remember, bool $admin, ?int $lanjut): RedirectResponse
    {
        $tokens = $this->jwt->issueTokenPair($user, $request, $remember);

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->saveQuietly();

        ActivityLogger::catat(
            $admin ? 'login_admin' : 'login',
            'Login berhasil sebagai '.$user->role,
            $user,
            [],
            ['ip' => $request->ip(), 'ingat' => $remember],
            'berhasil',
            $user,
            $request
        );

        $target = $this->redirectTarget($user, $admin, $lanjut);
        JwtCookie::attach($target, $tokens, $request);

        return $target;
    }

    public function redirectTarget(User $user, bool $admin, ?int $lanjut): RedirectResponse
    {
        if ($user->must_change_password) {
            return redirect()->route('password.force')
                ->with('status', 'Demi keamanan, ganti password awal Anda terlebih dahulu.');
        }

        if ($admin || $user->isAdmin()) {
            return redirect()->route('panel.index');
        }

        if ($lanjut) {
            return redirect()->route('pinjam', $lanjut);
        }

        return redirect()->route('katalog');
    }
}
