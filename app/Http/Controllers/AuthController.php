<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\JwtService;
use App\Support\JwtCookie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;

class AuthController extends Controller
{
    public function __construct(private JwtService $jwt) {}

    /**
     * Menampilkan halaman login.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('beranda');
        }

        return view('auth.login');
    }

    /**
     * Menampilkan halaman login khusus admin dan developer.
     */
    public function showAdminLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('panel.barang.index')
                : redirect()->route('beranda');
        }

        return view('auth.admin-login');
    }

    /**
     * Memproses login peminjam dan menerbitkan pasangan token JWT.
     */
    public function login(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('beranda');
        }

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email', 'lanjut');
        }

        if ($user->isAdmin()) {
            return back()
                ->withErrors(['email' => 'Akun admin silakan masuk melalui halaman login admin.'])
                ->onlyInput('email', 'lanjut');
        }

        $response = $this->lanjutkanSetelahMasuk($request);
        JwtCookie::attach($response, $this->jwt->issueTokenPair($user), $request);

        return $response;
    }

    /**
     * Memproses login khusus admin/developer dan mengarahkan ke Panel Admin.
     */
    public function adminLogin(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('panel.barang.index')
                : redirect()->route('beranda');
        }

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email');
        }

        if (! $user->isAdmin()) {
            return back()
                ->withErrors(['email' => 'Akun ini tidak memiliki akses ke panel admin.'])
                ->onlyInput('email');
        }

        $response = redirect()->route('panel.barang.index');
        JwtCookie::attach($response, $this->jwt->issueTokenPair($user), $request);

        return $response;
    }

    /**
     * Menampilkan halaman pendaftaran.
     */
    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('beranda');
        }

        return view('auth.register');
    }

    /**
     * Mendaftarkan akun peminjam baru lalu langsung menerbitkan token JWT.
     */
    public function register(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('beranda');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk.',
            'no_hp.required' => 'Nomor WhatsApp wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'],
            'password' => $validated['password'],
            'role' => 'peminjam',
        ]);

        $response = $this->lanjutkanSetelahMasuk($request);
        JwtCookie::attach($response, $this->jwt->issueTokenPair($user), $request);

        return $response;
    }

    /**
     * Keluar: blacklist token JWT lalu hapus cookie-nya.
     */
    public function logout(Request $request): RedirectResponse
    {
        $accessToken = $request->bearerToken() ?: $request->cookie(JwtCookie::ACCESS);

        if (is_string($accessToken) && $accessToken !== '') {
            try {
                $this->jwt->blacklistToken($this->jwt->decodeToken($accessToken, 'access'));
            } catch (RuntimeException) {
                // Token sudah kedaluwarsa atau tidak valid, abaikan.
            }
        }

        $refreshToken = $request->cookie(JwtCookie::REFRESH);

        if (is_string($refreshToken) && $refreshToken !== '') {
            try {
                $this->jwt->blacklistToken($this->jwt->decodeToken($refreshToken, 'refresh'));
            } catch (RuntimeException) {
                // Refresh token sudah tidak berlaku, abaikan.
            }
        }

        Auth::guard('web')->forgetUser();
        $request->session()->regenerateToken();

        $response = redirect()->route('beranda');
        JwtCookie::clear($response);

        return $response;
    }

    /**
     * Arahkan kembali ke halaman pinjam bila ada, atau ke katalog.
     */
    private function lanjutkanSetelahMasuk(Request $request): RedirectResponse
    {
        $id = $request->integer('lanjut');

        return $id ? redirect()->route('pinjam', $id) : redirect()->route('katalog');
    }
}
