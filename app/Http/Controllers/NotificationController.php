<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Menampilkan daftar notifikasi milik user yang sedang login.
     */
    public function index(Request $request): View
    {
        return view('notifikasi.index', [
            'notifications' => $request->user()->notifications()->latest()->paginate(10),
        ]);
    }

    /**
     * Menandai satu notifikasi sebagai sudah dibaca lalu membuka tautannya.
     */
    public function markRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        return $url ? redirect()->to($url) : redirect()->route('notifikasi.index');
    }

    /**
     * Menandai semua notifikasi user sebagai sudah dibaca.
     */
    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'Semua notifikasi telah ditandai sudah dibaca.');
    }
}
