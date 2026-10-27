<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSeller
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isSeller()) {
            return redirect()->route('seller.create')
                ->with('error', 'Anda harus membuka toko terlebih dahulu untuk mengelola produk dan pesanan.');
        }

        return $next($request);
    }
}
