<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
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
     * Menambah user baru (khusus admin/developer).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', Password::min(8)],
            'role' => ['sometimes', 'required', Rule::in(['developer', 'admin', 'peminjam'])],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'role.in' => 'Role harus salah satu dari: developer, admin, peminjam.',
        ]);

        $data['role'] = $data['role'] ?? 'peminjam';

        $user = User::create($data);

        return response()->json([
            'message' => 'User berhasil ditambahkan.',
            'data' => $user,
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
     * Memperbarui data user (khusus admin/developer).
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
            'no_hp' => ['sometimes', 'nullable', 'string', 'max:20'],
            'role' => ['sometimes', 'required', Rule::in(['developer', 'admin', 'peminjam'])],
        ];

        if ($request->filled('password')) {
            $rules['password'] = ['required', 'string', Password::min(8)];
        }

        $data = $request->validate($rules, [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.min' => 'Password minimal 8 karakter.',
            'role.in' => 'Role harus salah satu dari: developer, admin, peminjam.',
        ]);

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
            && User::where('role', 'developer')->count() <= 1) {
            throw ValidationException::withMessages([
                'role' => 'Developer terakhir tidak dapat diturunkan role-nya.',
            ]);
        }

        $user->update($data);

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

        if ($user->role === 'developer' && User::where('role', 'developer')->count() <= 1) {
            return response()->json([
                'message' => 'Developer terakhir tidak dapat dihapus.',
            ], 422);
        }

        if ($user->loans()->exists()) {
            return response()->json([
                'message' => 'User tidak dapat dihapus karena memiliki riwayat peminjaman.',
            ], 422);
        }

        $user->delete();

        return response()->json([
            'message' => 'User berhasil dihapus.',
        ]);
    }
}
