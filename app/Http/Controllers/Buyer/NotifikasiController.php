<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()
            ->when($request->get('filter') === 'belum', fn ($q) => $q->where('is_read', false))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('buyer.notifikasi', compact('notifications'));
    }

    public function count(Request $request)
    {
        return response()->json([
            'unread' => $request->user()?->unreadNotificationsCount() ?? 0,
        ]);
    }

    public function markRead(Request $request, Notification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->markAsRead();

        return $notification->link ? redirect($notification->link) : back();
    }

    public function markAllRead(Request $request)
    {
        $request->user()->notifications()->where('is_read', false)->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
