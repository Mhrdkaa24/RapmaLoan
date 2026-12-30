<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Services\JwtService;
use App\Support\ActivityLogger;
use App\Support\JwtCookie;
use App\Support\PasswordPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(private JwtService $jwt) {}

    /**
     * Menampilkan profil user yang sedang login.
     * Admin/developer diarahkan ke halaman Akun Saya di panel.
     */
    public function show(Request $request): JsonResponse|View|RedirectResponse
    {
        $user = $request->user()->loadCount('loans');

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $user,
            ]);
        }

        if ($user->isAdmin()) {
            return redirect()->route('panel.akun.show');
        }

        $user->load([
            'loans' => fn ($query) => $query->latest(),
            'loans.details.item',
        ]);

        return view('profil', ['user' => $user]);
    }

    /**
     * Menampilkan halaman Akun Saya untuk admin/developer di panel.
     */
    public function showAccount(Request $request): View
    {
        return view('panel.akun', [
            'user' => $request->user()->loadCount('loans'),
        ]);
    }

    /**
     * Memperbarui profil dan/atau password user yang sedang login.
     */
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        [$user, $securityChanged] = $this->applyUpdate($request);

        if ($request->expectsJson()) {
            $response = response()->json([
                'message' => 'Profil berhasil diperbarui.',
                'data' => $user->fresh()->loadCount('loans'),
            ]);
        } else {
            $response = redirect()
                ->route('profil.show')
                ->with('status', 'Profil berhasil diperbarui.');
        }

        return $this->refreshTokensIfNeeded($response, $request, $securityChanged);
    }

    /**
     * Memperbarui akun admin/developer dari halaman Akun Saya panel.
     */
    public function updateAccount(Request $request): JsonResponse|RedirectResponse
    {
        [$user, $securityChanged] = $this->applyUpdate($request);

        if ($request->expectsJson()) {
            $response = response()->json([
                'message' => 'Akun berhasil diperbarui.',
                'data' => $user->fresh()->loadCount('loans'),
            ]);
        } else {
            $response = redirect()
                ->route('panel.akun.show')
                ->with('status', 'Akun berhasil diperbarui.');
        }

        return $this->refreshTokensIfNeeded($response, $request, $securityChanged);
    }

    /**
     * User menonaktifkan akunnya sendiri (butuh konfirmasi password).
     */
    public function deactivateSelf(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Password wajib diisi untuk menonaktifkan akun.',
        ]);

        $user = $request->user();

        if (! Hash::check((string) $request->input('password'), $user->password)) {
            throw ValidationException::withMessages(['password' => 'Password salah.']);
        }

        if ($user->role === 'developer' && User::where('role', 'developer')->where('is_active', true)->count() <= 1) {
            throw ValidationException::withMessages(['password' => 'Developer aktif terakhir tidak dapat menonaktifkan akunnya sendiri.']);
        }

        $user->forceFill([
            'is_active' => false,
            'deactivated_at' => now(),
            'deactivation_reason' => 'Dinonaktifkan sendiri oleh pengguna',
        ])->save();

        $this->jwt->revokeAllSessions($user, 'akun_dinonaktifkan_sendiri', true);
        ActivityLogger::catat('akun_dinonaktifkan_sendiri', 'Pengguna menonaktifkan akunnya sendiri', $user, ['is_active' => true], ['is_active' => false], 'berhasil', $user, $request);
        $this->kirimNotifikasi($user, 'Akun Anda telah dinonaktifkan', 'Akun Rapma FM Anda berhasil dinonaktifkan atas permintaan Anda sendiri. Hubungi admin untuk mengaktifkannya kembali.', $request);

        $response = redirect()->route('beranda')->with('status', 'Akun Anda telah dinonaktifkan.');
        JwtCookie::clear($response);

        return $response;
    }

    /**
     * Validasi lalu simpan perubahan profil dan password user login.
     *
     * @return array{0: User, 1: bool}
     */
    private function applyUpdate(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        $rules = [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'no_hp' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/^(?:\+62|62|0)8[1-9][0-9]{6,11}$/'],
        ];

        if ($request->filled('password')) {
            $rules['password_lama'] = ['required', 'string'];
            $rules['password'] = array_merge(
                ['confirmed'],
                PasswordPolicy::rules(),
                [PasswordPolicy::notSameAsCurrent($user->password)]
            );
        }

        $data = $request->validate($rules, array_merge(PasswordPolicy::messages(), [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'no_hp.regex' => 'Format nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'password_lama.required' => 'Password lama wajib diisi.',
        ]));

        if (isset($data['password'])) {
            if (! Hash::check((string) $request->input('password_lama'), $user->password)) {
                throw ValidationException::withMessages([
                    'password_lama' => 'Password lama salah.',
                ]);
            }
        }

        $oldEmail = $user->email;
        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
        ];

        unset($data['password_lama']);

        $passwordChanged = isset($data['password']);
        $emailChanged = isset($data['email']) && strcasecmp($data['email'], $oldEmail) !== 0;

        $user->fill($data);

        if ($passwordChanged) {
            $user->must_change_password = false;
            $user->password_changed_at = now();
        }

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable) {
                // Kegagalan email tidak membatalkan perubahan email.
            }

            $this->kirimNotifikasi($oldEmail, 'Email akun Rapma FM Anda telah diubah', 'Email akun Anda baru saja diubah. Jika ini bukan Anda, segera hubungi admin Rapma FM.', $request);
            $this->kirimNotifikasi($user, 'Email akun Anda telah diubah', 'Email akun Rapma FM Anda berhasil diubah. Silakan verifikasi email baru Anda untuk kembali dapat meminjam.', $request);
        }

        if ($passwordChanged) {
            $this->kirimNotifikasi($user, 'Password akun Anda telah diubah', 'Password akun Rapma FM Anda baru saja diubah dan seluruh sesi/perangkat lain telah dicabut.', $request);
        }

        $securityChanged = $emailChanged || $passwordChanged;

        if ($securityChanged) {
            $this->jwt->revokeAllSessions($user, 'perubahan_keamanan_akun', true);
        }

        ActivityLogger::catat(
            $passwordChanged ? 'ubah_password' : 'ubah_profil',
            $passwordChanged ? 'Pengguna mengganti password sendiri' : 'Pengguna memperbarui profil',
            $user,
            $oldValues,
            [
                'name' => $user->name,
                'email' => $user->email,
                'no_hp' => $user->no_hp,
                'email_berubah' => $emailChanged,
                'password_berubah' => $passwordChanged,
            ],
            'berhasil',
            $user,
            $request
        );

        return [$user, $securityChanged];
    }

    private function refreshTokensIfNeeded($response, Request $request, bool $securityChanged)
    {
        if ($securityChanged) {
            $request->user()->refresh();
            JwtCookie::attach($response, $this->jwt->issueTokenPair($request->user(), $request, true), $request);
        }

        return $response;
    }

    private function kirimNotifikasi(User|string $target, string $judul, string $pesan, Request $request): void
    {
        try {
            $notification = new AccountSecurityNotification($judul, $pesan, [
                'Waktu: '.now()->format('d M Y H:i:s'),
                'IP: '.($request->ip() ?? '-'),
            ]);

            if ($target instanceof User) {
                $target->notify($notification);
            } else {
                Notification::route('mail', $target)->notify($notification);
            }
        } catch (\Throwable) {
            // Kegagalan email tidak boleh menggagalkan perubahan akun.
        }
    }
}
