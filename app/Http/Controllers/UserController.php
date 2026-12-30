<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Services\JwtService;
use App\Support\ActivityLogger;
use App\Support\PasswordPolicy;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct(private JwtService $jwt) {}

    /**
     * Menampilkan semua user (khusus admin/developer).
     */
    public function index(Request $request): JsonResponse
    {
        $users = User::withCount('loans')
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->string('role')->toString()))
            ->when($request->filled('cari'), function ($q) use ($request) {
                $cari = $request->string('cari')->toString();
                $q->where(function ($query) use ($cari) {
                    $query->where('name', 'like', '%'.$cari.'%')
                        ->orWhere('email', 'like', '%'.$cari.'%')
                        ->orWhere('no_hp', 'like', '%'.$cari.'%');
                });
            })
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $users,
        ]);
    }

    /**
     * Menambah user baru (khusus admin/developer). User wajib ganti password saat login pertama.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^(?:\+62|62|0)8[1-9][0-9]{6,11}$/'],
            'password' => PasswordPolicy::rules(),
            'role' => ['sometimes', 'required', Rule::in(['developer', 'admin', 'peminjam'])],
        ], array_merge(PasswordPolicy::messages(), [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'no_hp.regex' => 'Format nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'role.in' => 'Role harus salah satu dari: developer, admin, peminjam.',
        ]));

        $data['role'] = $data['role'] ?? 'peminjam';

        $user = User::create($data);
        $user->forceFill([
            'must_change_password' => true,
            'email_verified_at' => null,
            'password_changed_at' => now(),
        ])->save();

        try {
            event(new Registered($user));
        } catch (\Throwable) {
            // Pengiriman email verifikasi tidak boleh menggagalkan pembuatan user.
        }

        ActivityLogger::catat('tambah_user', 'Admin menambahkan user baru: '.$user->email, $user, [], [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ], 'berhasil', $request->user(), $request);

        return response()->json([
            'message' => 'User berhasil ditambahkan.',
            'data' => $user->fresh(),
        ], 201);
    }

    /**
     * Menampilkan detail satu user (khusus admin/developer).
     */
    public function show(User $user): JsonResponse
    {
        return response()->json([
            'data' => $user->loadCount('loans'),
        ]);
    }

    /**
     * Memperbarui data user (khusus admin/developer), termasuk status aktif dan reset password.
     */
    public function update(Request $request, User $user): JsonResponse
    {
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
            'role' => ['sometimes', 'required', Rule::in(['developer', 'admin', 'peminjam'])],
            'is_active' => ['sometimes', 'boolean'],
        ];

        if ($request->filled('password')) {
            $rules['password'] = PasswordPolicy::rules();
        }

        $data = $request->validate($rules, array_merge(PasswordPolicy::messages(), [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'no_hp.regex' => 'Format nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'role.in' => 'Role harus salah satu dari: developer, admin, peminjam.',
        ]));

        if ($user->id === $request->user()->id
            && array_key_exists('role', $data)
            && $data['role'] !== $user->role) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat mengubah role akun sendiri.',
            ]);
        }

        if ($user->role === 'developer'
            && array_key_exists('role', $data)
            && $data['role'] !== 'developer'
            && User::where('role', 'developer')->where('is_active', true)->count() <= 1) {
            throw ValidationException::withMessages([
                'role' => 'Developer terakhir tidak dapat diturunkan role-nya.',
            ]);
        }

        $newRole = $data['role'] ?? $user->role;
        $newActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $user->is_active;

        if ($user->id === $request->user()->id && ! $newActive) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat menonaktifkan akun sendiri dari halaman ini.',
            ]);
        }

        if ($user->role === 'developer'
            && $user->is_active
            && (! $newActive || $newRole !== 'developer')
            && User::where('role', 'developer')->where('is_active', true)->count() <= 1) {
            throw ValidationException::withMessages([
                'is_active' => 'Developer aktif terakhir tidak dapat dinonaktifkan atau diturunkan.',
            ]);
        }

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
            'role' => $user->role,
            'is_active' => $user->is_active,
        ];

        $emailChanged = array_key_exists('email', $data) && strcasecmp($data['email'], $user->email) !== 0;
        $passwordChanged = isset($data['password']);
        $roleChanged = array_key_exists('role', $data) && $data['role'] !== $user->role;
        $statusChanged = array_key_exists('is_active', $data) && (bool) $data['is_active'] !== (bool) $user->is_active;

        $user->fill($data);
        $user->is_active = $newActive;

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        if ($passwordChanged) {
            $user->must_change_password = true;
            $user->password_changed_at = now();
        }

        if ($statusChanged) {
            if ($newActive) {
                $user->deactivated_at = null;
                $user->deactivation_reason = null;
            } else {
                $user->deactivated_at = now();
                $user->deactivation_reason = 'Dinonaktifkan oleh admin';
            }
        }

        $user->save();

        $securityChanged = $emailChanged || $passwordChanged || $roleChanged || $statusChanged;

        if ($securityChanged) {
            $this->jwt->revokeAllSessions($user, 'perubahan_akun_oleh_admin', true);
        }

        if ($emailChanged) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable) {
                // Abaikan kegagalan email.
            }
        }

        if ($passwordChanged) {
            $this->kirimNotifikasi($user, 'Password akun Anda telah direset admin', 'Admin Rapma FM telah mereset password akun Anda. Gunakan password baru dari admin lalu ganti saat login berikutnya.');
        }

        if ($emailChanged) {
            $this->kirimNotifikasi($user, 'Email akun Anda telah diubah admin', 'Admin Rapma FM telah mengubah email akun Anda. Silakan verifikasi email baru Anda.');
        }

        if ($roleChanged) {
            $this->kirimNotifikasi($user, 'Role akun Anda telah diubah', 'Role akun Rapma FM Anda diubah menjadi '.$user->role.'.');
        }

        if ($statusChanged) {
            $this->kirimNotifikasi(
                $user,
                $newActive ? 'Akun Anda telah diaktifkan kembali' : 'Akun Anda telah dinonaktifkan',
                $newActive
                    ? 'Akun Rapma FM Anda telah diaktifkan kembali oleh admin. Silakan masuk kembali.'
                    : 'Akun Rapma FM Anda dinonaktifkan oleh admin. Hubungi admin untuk informasi lebih lanjut.'
            );
        }

        ActivityLogger::catat('ubah_user', 'Admin memperbarui data user: '.$user->email, $user, $oldValues, [
            'name' => $user->name,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
            'role' => $user->role,
            'is_active' => $user->is_active,
            'email_berubah' => $emailChanged,
            'password_direset' => $passwordChanged,
            'role_berubah' => $roleChanged,
            'status_berubah' => $statusChanged,
        ], 'berhasil', $request->user(), $request);

        return response()->json([
            'message' => 'User berhasil diperbarui.',
            'data' => $user->fresh()->loadCount('loans'),
        ]);
    }

    /**
     * Menghapus user bila tidak melanggar aturan (khusus admin/developer).
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun sendiri.',
            ], 422);
        }

        if ($user->role === 'developer' && User::where('role', 'developer')->where('is_active', true)->count() <= 1) {
            return response()->json([
                'message' => 'Developer terakhir tidak dapat dihapus.',
            ], 422);
        }

        if ($user->loans()->exists()) {
            return response()->json([
                'message' => 'User tidak dapat dihapus karena memiliki riwayat peminjaman.',
            ], 422);
        }

        $snapshot = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role];
        $this->jwt->revokeAllSessions($user, 'akun_dihapus', true);
        $user->delete();

        ActivityLogger::catat('hapus_user', 'Admin menghapus user: '.$snapshot['email'], $user, $snapshot, [], 'berhasil', $request->user(), $request);

        return response()->json([
            'message' => 'User berhasil dihapus.',
        ]);
    }

    private function kirimNotifikasi(User $user, string $judul, string $pesan): void
    {
        try {
            $user->notify(new AccountSecurityNotification($judul, $pesan, [
                'Waktu: '.now()->format('d M Y H:i:s'),
                'Oleh: '.(request()->user()?->name ?? 'Admin'),
            ]));
        } catch (\Throwable) {
            // Kegagalan email tidak boleh menggagalkan perubahan data.
        }
    }
}
