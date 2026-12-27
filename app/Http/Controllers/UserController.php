<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class UserController extends Controller
{
    public function __construct(private JwtService $jwt) {}

    /**
     * Menampilkan daftar user (khusus developer/admin).
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => User::latest()->paginate(15),
        ]);
    }

    /**
     * Form create (tidak dipakai pada API).
     */
    public function create()
    {
        //
    }

    /**
     * Registrasi user baru dengan role default "peminjam".
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'no_hp' => $validated['no_hp'] ?? null,
            'role' => 'peminjam',
        ]);

        return response()->json([
            'message' => 'Registrasi berhasil.',
        ] + $this->jwt->issueTokenPair($user), 201);
    }

    /**
     * Login dan menghasilkan access token + refresh token.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], 401);
        }

        return response()->json([
            'message' => 'Login berhasil.',
        ] + $this->jwt->issueTokenPair($user));
    }

    /**
     * Data user yang sedang login.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }

    /**
     * Memperbarui profil user yang sedang login.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['sometimes', 'required', 'confirmed', Password::min(8)],
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Logout: memasukkan access token (dan refresh token bila dikirim) ke blacklist.
     */
    public function logout(Request $request): JsonResponse
    {
        $claims = $request->attributes->get('jwt_claims');
        if ($claims) {
            $this->jwt->blacklistToken($claims);
        }

        if ($request->filled('refresh_token')) {
            try {
                $refreshClaims = $this->jwt->decodeToken((string) $request->input('refresh_token'), 'refresh');
                $this->jwt->blacklistToken($refreshClaims);
            } catch (RuntimeException) {
                // Refresh token sudah tidak valid, abaikan.
            }
        }

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * Menukar refresh token dengan pasangan token baru (rotasi token).
     */
    public function refresh(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'refresh_token' => ['required', 'string'],
        ]);

        try {
            $claims = $this->jwt->decodeToken($validated['refresh_token'], 'refresh');
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 401);
        }

        $user = User::find($claims->sub);

        if (! $user) {
            return response()->json([
                'message' => 'Pengguna tidak ditemukan.',
            ], 401);
        }

        // Rotasi: refresh token lama tidak bisa dipakai lagi.
        $this->jwt->blacklistToken($claims);

        return response()->json([
            'message' => 'Token berhasil diperbarui.',
        ] + $this->jwt->issueTokenPair($user));
    }

    /**
     * Membuat user baru (khusus developer/admin).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'role' => ['required', Rule::in(['developer', 'admin', 'peminjam'])],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ]);

        $user = User::create($validated);

        return response()->json([
            'message' => 'User berhasil dibuat.',
            'user' => $user,
        ], 201);
    }

    /**
     * Menampilkan detail user (khusus developer/admin).
     */
    public function show(User $user): JsonResponse
    {
        return response()->json([
            'user' => $user,
        ]);
    }

    /**
     * Form edit (tidak dipakai pada API).
     */
    public function edit(User $user)
    {
        //
    }

    /**
     * Memperbarui data user (khusus developer/admin).
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['sometimes', 'required', Password::min(8)],
            'role' => ['sometimes', 'required', Rule::in(['developer', 'admin', 'peminjam'])],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'User berhasil diperbarui.',
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Menghapus user (khusus developer/admin).
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun sendiri.',
            ], 422);
        }

        $user->delete();

        return response()->json([
            'message' => 'User berhasil dihapus.',
        ]);
    }
}
