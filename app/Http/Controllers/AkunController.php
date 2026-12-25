<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\Request;

/**
 * Pengaturan akun yang dipakai semua peran (Mitra dan Bakul).
 * Pembeli memakai Buyer\ProfilController yang sudah ada.
 */
class AkunController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Cast `hashed` pada model User meng-hash password otomatis.
        $request->user()->update(['password' => $data['password']]);

        $this->notifications->passwordChanged($request->user());

        return back()->with('success', 'Password diubah. Notifikasi keamanan sudah dikirim ke email kamu.');
    }
}
