<?php

namespace App\Http\Controllers;

use App\Notifications\AccountSecurityNotification;
use App\Services\JwtService;
use App\Support\ActivityLogger;
use App\Support\JwtCookie;
use App\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ForcePasswordController extends Controller
{
    public function __construct(private JwtService $jwt) {}

    /**
     * Menampilkan form wajib ganti password.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->must_change_password) {
            return redirect()->route($user->isAdmin() ? 'panel.index' : 'katalog');
        }

        return view('auth.force-password', ['user' => $user]);
    }

    /**
     * Menyimpan password baru dan mencabut seluruh sesi lama.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->must_change_password) {
            return redirect()->route($user->isAdmin() ? 'panel.index' : 'katalog');
        }

        $validated = $request->validate([
            'password_lama' => ['required', 'string'],
            'password' => array_merge(
                ['confirmed'],
                PasswordPolicy::rules(),
                [PasswordPolicy::notSameAsCurrent($user->password)]
            ),
        ], array_merge(PasswordPolicy::messages(), [
            'password_lama.required' => 'Password lama wajib diisi.',
        ]));

        if (! Hash::check($validated['password_lama'], $user->password)) {
            throw ValidationException::withMessages(['password_lama' => 'Password lama salah.']);
        }

        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        $this->jwt->revokeAllSessions($user, 'ganti_password_wajib', true);
        $user->refresh();

        ActivityLogger::catat('ganti_password_wajib', 'Password awal berhasil diganti', $user, [], [], 'berhasil', $user, $request);
        $this->kirimNotifikasi($user, 'Password akun Anda telah diganti', 'Password awal akun Anda berhasil diganti dan seluruh sesi lama telah dicabut.');

        $response = redirect()
            ->route($user->isAdmin() ? 'panel.index' : 'katalog')
            ->with('status', 'Password berhasil diperbarui. Gunakan password baru untuk login berikutnya.');
        JwtCookie::attach($response, $this->jwt->issueTokenPair($user, $request, true), $request);

        return $response;
    }

    private function kirimNotifikasi($user, string $judul, string $pesan): void
    {
        try {
            $user->notify(new AccountSecurityNotification($judul, $pesan, [
                'Waktu: '.now()->format('d M Y H:i:s'),
                'IP: '.(request()->ip() ?? '-'),
            ]));
        } catch (\Throwable) {
            // Pengiriman email tidak boleh menggagalkan perubahan password.
        }
    }
}
