<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    /**
     * Menampilkan halaman pemberitahuan verifikasi email.
     */
    public function notice(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->isAdmin() ? 'panel.index' : 'katalog');
        }

        return view('auth.verify-email', ['user' => $user]);
    }

    /**
     * Memverifikasi email dari tautan bertanda tangan.
     */
    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403, 'Tautan verifikasi email tidak valid.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));

            ActivityLogger::catat(
                'verifikasi_email',
                'Email berhasil diverifikasi',
                $user,
                ['email_verified_at' => null],
                ['email_verified_at' => $user->email_verified_at?->toDateTimeString()],
                'berhasil',
                $user,
                $request
            );
        }

        if (! $request->user() || $request->user()->id !== $user->id) {
            return redirect()->route('masuk')
                ->with('status', 'Email berhasil diverifikasi. Silakan masuk ke akun Anda.');
        }

        if ($user->must_change_password) {
            return redirect()->route('password.force')
                ->with('status', 'Email berhasil diverifikasi. Ganti password awal Anda terlebih dahulu.');
        }

        return redirect()->route($user->isAdmin() ? 'panel.index' : 'katalog')
            ->with('status', 'Email berhasil diverifikasi.');
    }

    /**
     * Mengirim ulang email verifikasi.
     */
    public function send(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return back()->with('status', 'Email Anda sudah terverifikasi.');
        }

        $user->sendEmailVerificationNotification();
        ActivityLogger::catat('kirim_verifikasi_email', 'Mengirim ulang email verifikasi', $user, [], [], 'berhasil', $user, $request);

        return back()->with('status', 'Link verifikasi baru telah dikirim ke email Anda.');
    }
}
