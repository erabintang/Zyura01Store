<?php

namespace App\Http\Middleware;

use App\Services\ProfileService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $profiles = app(ProfileService::class);
        $missing  = $profiles->missing($user);

        if ($missing === []) {
            return $next($request);
        }

        $target  = $profiles->completionUrl($user);
        $message = 'Lengkapi profil dulu: ' . implode(', ', $missing) . '. Data ini wajib sebelum melakukan transaksi penting.';

        if ($request->expectsJson() || $request->header('X-Async')) {
            return response()->json([
                'message'  => $message,
                'redirect' => $target,
            ]);
        }

        return redirect()->to($target)->with('warning', $message);
    }
}
