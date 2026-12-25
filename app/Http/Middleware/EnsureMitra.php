<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMitra
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->isMitra()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak.'], 403);
            }
            abort(403, 'Halaman ini hanya untuk Mitra UMKM.');
        }

        if (! $user->isActive()) {
            return redirect()->route('home')
                ->with('error', 'Akun Mitra Anda sedang ditangguhkan. Hubungi admin.');
        }

        return $next($request);
    }
}
