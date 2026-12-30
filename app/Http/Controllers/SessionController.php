<?php

namespace App\Http\Controllers;

use App\Models\AuthSession;
use App\Services\JwtService;
use App\Support\ActivityLogger;
use App\Support\JwtCookie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function __construct(private JwtService $jwt) {}

    /**
     * Menampilkan daftar sesi/perangkat aktif milik user.
     */
    public function index(Request $request): View
    {
        $currentSessionId = $request->attributes->get('jwt_claims')?->sid;

        $sessions = AuthSession::where('user_id', $request->user()->id)
            ->whereNull('revoked_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest('last_active_at')
            ->get();

        return view('keamanan.sesi', [
            'sessions' => $sessions,
            'currentSessionId' => $currentSessionId,
        ]);
    }

    /**
     * Mencabut satu sesi/perangkat milik user.
     */
    public function destroy(Request $request, string $session): RedirectResponse
    {
        $authSession = AuthSession::where('id', $session)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $isCurrent = $request->attributes->get('jwt_claims')?->sid === $authSession->id;

        $this->jwt->revokeSession($authSession, 'dicabut_pengguna');
        ActivityLogger::catat('sesi_dicabut', 'Mencabut sesi perangkat', $authSession, [], ['session_id' => $authSession->id, 'device' => $authSession->device_label], 'berhasil', $request->user(), $request);

        if ($isCurrent) {
            $response = redirect()->route('masuk')->with('status', 'Sesi perangkat ini telah dikeluarkan.');
            JwtCookie::clear($response);

            return $response;
        }

        return back()->with('status', 'Sesi perangkat berhasil dicabut.');
    }

    /**
     * Mencabut semua sesi lain selain perangkat yang sedang digunakan.
     */
    public function destroyOthers(Request $request): RedirectResponse
    {
        $currentSessionId = $request->attributes->get('jwt_claims')?->sid;

        $sessions = AuthSession::where('user_id', $request->user()->id)
            ->whereNull('revoked_at')
            ->when($currentSessionId, fn ($q) => $q->where('id', '!=', $currentSessionId))
            ->get();

        foreach ($sessions as $session) {
            $this->jwt->revokeSession($session, 'dicabut_pengguna');
        }

        ActivityLogger::catat('sesi_lain_dicabut', 'Mencabut semua sesi lain', null, [], ['jumlah' => $sessions->count()], 'berhasil', $request->user(), $request);

        return back()->with('status', $sessions->count().' sesi perangkat lain berhasil dicabut.');
    }
}
