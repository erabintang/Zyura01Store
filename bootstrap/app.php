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
        // Percayai header proxy (X-Forwarded-*) supaya skema https terdeteksi dengan
        // benar saat aplikasi berada di balik devtunnel / Cloudflare / nginx. Tanpa ini,
        // asset() dan redirect bisa menghasilkan skema http yang keliru (mixed-content).
        // '*' aman di sini karena trusted proxy IP-nya ditentukan secara global; ganti ke
        // daftar IP spesifik proxy Anda bila ingin ketat.
        $middleware->trustProxies(at: '*');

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
