<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai header proxy (X-Forwarded-*) hanya dari koneksi lokal, tempat
        // Cloudflare Tunnel (cloudflared) meneruskan permintaan ke localhost:8001.
        // Dengan begitu skema https terdeteksi benar di domain tanpa mempercayai
        // header proxy dari alamat lain.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        $middleware->alias([
            'admin'   => \App\Http\Middleware\EnsureAdmin::class,
            'mitra'   => \App\Http\Middleware\EnsureMitra::class,
            'bakul'   => \App\Http\Middleware\EnsureBakul::class,
            'seller'  => \App\Http\Middleware\EnsureMitra::class, // alias lama
            'verified_account' => \App\Http\Middleware\EnsureVerified::class,
            'profile.complete' => \App\Http\Middleware\EnsureProfileComplete::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
