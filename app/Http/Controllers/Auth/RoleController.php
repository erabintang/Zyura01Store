<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Pemilihan mode masuk untuk akun yang punya dua peran (Pembeli + Bakul).
 */
class RoleController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        if (! $user->hasBakulAccess() || $user->isMitra() || $user->isSuperAdmin()) {
            return redirect()->to(user_role_dashboard());
        }

        return view('auth.pilih-peran', [
            'user'    => $user,
            'current' => $request->session()->get('active_role'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'role' => ['required', 'in:bakul,pembeli'],
        ]);

        $user = $request->user();

        if ($data['role'] === User::ROLE_BAKUL && ! $user->hasBakulAccess()) {
            abort(403, 'Akun ini tidak memiliki akses Bakul.');
        }

        $request->session()->put('active_role', $data['role']);

        return redirect()->to($data['role'] === User::ROLE_BAKUL ? route('bakul.dashboard') : route('buyer.dashboard'))
            ->with('success', $data['role'] === User::ROLE_BAKUL
                ? 'Masuk sebagai Bakul Ingser.'
                : 'Masuk sebagai Pembeli.');
    }
}
