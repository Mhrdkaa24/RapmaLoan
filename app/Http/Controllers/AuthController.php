<?php

namespace App\Http\Controllers;

use App\Models\AuthSession;
use App\Models\User;
use App\Services\JwtService;
use App\Services\LoginService;
use App\Services\LoginThrottle;
use App\Support\ActivityLogger;
use App\Support\JwtCookie;
use App\Support\PasswordPolicy;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use RuntimeException;

class AuthController extends Controller
{
    public function __construct(
        private JwtService $jwt,
        private LoginService $loginService,
        private LoginThrottle $throttle
    ) {}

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
                ? redirect()->route('panel.index')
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

        return $this->prosesLogin($request, false);
    }

    /**
     * Memproses login khusus admin/developer dan mengarahkan ke Panel Admin.
     */
    public function adminLogin(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('panel.index')
                : redirect()->route('beranda');
        }

        return $this->prosesLogin($request, true);
    }

    private function prosesLogin(Request $request, bool $admin): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $email = strtolower(trim($credentials['email']));
        $ip = $request->ip();

        if (($detik = $this->throttle->lockedSeconds($email, $ip)) !== null) {
            ActivityLogger::catat('login_dikunci', 'Percobaan login saat akun terkunci sementara', null, [], ['email' => $email], 'gagal', null, $request);

            return back()
                ->withErrors(['email' => 'Terlalu banyak percobaan login gagal. Coba lagi dalam '.ceil($detik / 60).' menit.'])
                ->onlyInput('email', 'lanjut');
        }

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            $this->throttle->recordFailure($email, $ip);
            ActivityLogger::catat('login_gagal', 'Email atau password salah', null, [], ['email' => $email], 'gagal', $user, $request);

            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email', 'lanjut');
        }

        if (! $user->isActive()) {
            ActivityLogger::catat('login_ditolak', 'Akun nonaktif mencoba login', $user, [], ['email' => $email], 'gagal', $user, $request);

            return back()
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Hubungi admin Rapma FM.'])
                ->onlyInput('email', 'lanjut');
        }

        if ($admin && ! $user->isAdmin()) {
            return back()
                ->withErrors(['email' => 'Akun ini tidak memiliki akses ke panel admin.'])
                ->onlyInput('email');
        }

        if (! $admin && $user->isAdmin()) {
            return back()
                ->withErrors(['email' => 'Akun admin silakan masuk melalui halaman login admin.'])
                ->onlyInput('email', 'lanjut');
        }

        $this->throttle->clear($email, $ip);
        $remember = $request->boolean('ingat');
        $lanjut = $request->integer('lanjut') ?: null;

        return $this->loginService->complete($request, $user, $remember, $admin, $lanjut);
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
     * Mendaftarkan akun peminjam baru, mengirim email verifikasi, lalu login.
     */
    public function register(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('beranda');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^(?:\+62|62|0)8[1-9][0-9]{6,11}$/'],
            'password' => array_merge(['confirmed'], PasswordPolicy::rules()),
        ], array_merge(PasswordPolicy::messages(), [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk.',
            'no_hp.required' => 'Nomor WhatsApp wajib diisi.',
            'no_hp.regex' => 'Format nomor WhatsApp tidak valid. Contoh: 081234567890.',
        ]));

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'],
            'password' => $validated['password'],
            'role' => 'peminjam',
        ]);

        event(new Registered($user));
        ActivityLogger::catat('daftar_akun', 'Pendaftaran akun peminjam baru', $user, [], ['email' => $user->email], 'berhasil', $user, $request);

        $lanjut = $request->integer('lanjut') ?: null;
        $response = ($lanjut ? redirect()->route('pinjam', $lanjut) : redirect()->route('katalog'))
            ->with('status', 'Akun berhasil dibuat.');
        JwtCookie::attach($response, $this->jwt->issueTokenPair($user, $request, $request->boolean('ingat')), $request);

        return $response;
    }

    /**
     * Keluar: cabut sesi perangkat ini, blacklist token JWT, lalu hapus cookie-nya.
     */
    public function logout(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $accessToken = $request->bearerToken() ?: $request->cookie(JwtCookie::ACCESS);

        if (is_string($accessToken) && $accessToken !== '') {
            try {
                $claims = $this->jwt->decodeToken($accessToken, 'access');

                if (isset($claims->sid)) {
                    $session = AuthSession::find($claims->sid);
                    if ($session) {
                        $this->jwt->revokeSession($session, 'logout');
                    }
                }

                $this->jwt->blacklistToken($claims, 'logout');
            } catch (RuntimeException) {
                // Token sudah kedaluwarsa atau tidak valid, abaikan.
            }
        }

        $refreshToken = $request->cookie(JwtCookie::REFRESH);

        if (is_string($refreshToken) && $refreshToken !== '') {
            try {
                $refreshClaims = $this->jwt->decodeToken($refreshToken, 'refresh');
                $this->jwt->blacklistToken($refreshClaims, 'logout');
            } catch (RuntimeException) {
                // Refresh token sudah tidak berlaku, abaikan.
            }
        }

        if ($actor) {
            ActivityLogger::catat('logout', 'Logout dari perangkat ini', $actor, [], [], 'berhasil', $actor, $request);
        }

        Auth::guard('web')->forgetUser();
        $request->session()->regenerateToken();

        $response = redirect()->route('beranda');
        JwtCookie::clear($response);

        return $response;
    }
}
