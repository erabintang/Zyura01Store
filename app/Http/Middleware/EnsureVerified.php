<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status === 'pending') {
            return redirect()->route('account.pending')
                ->with('warning', 'Akun Anda sedang menunggu verifikasi admin.');
        }

        if ($user && $user->status === 'suspended') {
            auth()->logout();
            return redirect()->route('login')
                ->with('error', 'Akun Anda ditangguhkan. Hubungi admin untuk informasi lebih lanjut.');
        }

        return $next($request);
    }
}
