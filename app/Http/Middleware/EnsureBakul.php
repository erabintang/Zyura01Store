<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBakul
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->isBakul()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak.'], 403);
            }
            abort(403, 'Halaman ini hanya untuk Bakul Ingser.');
        }

        if (! $user->isActive()) {
            return redirect()->route('home')
                ->with('error', 'Akun Bakul Ingser Anda sedang dalam verifikasi atau ditangguhkan.');
        }

        // Akun dengan dua peran harus memilih mode Bakul dulu.
        if (! $request->session()->has('active_role')) {
            return redirect()->route('role.choose');
        }

        if ($request->session()->get('active_role') !== 'bakul') {
            return redirect()->route('role.choose')
                ->with('warning', 'Pilih mode Bakul Ingser untuk membuka panel ini.');
        }

        return $next($request);
    }
}
