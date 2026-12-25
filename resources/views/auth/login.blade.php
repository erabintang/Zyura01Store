@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <h1 style="font-size:1.5rem;margin-bottom:4px;">Masuk ke akun</h1>
    <p class="small muted">Gunakan email atau username akun kamu.</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf
        @if (! empty($redirect))
            <input type="hidden" name="redirect" value="{{ $redirect }}">
        @endif

        <div class="field">
            <label for="login">Email atau username</label>
            <input id="login" type="text" name="login" value="{{ old('login') }}" required autofocus autocomplete="username" placeholder="nama@email.com atau username">
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
        </div>

        <label class="check mb-2">
            <input type="checkbox" name="remember" value="1">
            <span>Ingat saya di perangkat ini</span>
        </label>

        <button class="btn btn--block btn--lg" type="submit">
            <i class="fa-solid fa-right-to-bracket"></i> Masuk
        </button>
    </form>

    @include('partials.google-button', ['role' => 'pembeli'])

    <p class="small muted center mt-2 mb-0">
        Belum punya akun? <a href="{{ route('register') }}" style="color:var(--brand-700);font-weight:700;">Daftar sebagai Pembeli</a>
    </p>

    <p class="tiny muted center mt-1 mb-0">
        <a href="{{ route('bakul.register') }}">Gabung Bakul Ingser</a> ·
        <a href="{{ route('mitra.register') }}">Daftar Mitra UMKM</a>
    </p>

    <p class="tiny muted center mt-2 mb-0" style="border-top:1px solid var(--line);padding-top:10px;">
        <i class="fa-solid fa-shield-halved"></i> Admin Web?
        <a href="{{ route('admin.login') }}" style="font-weight:700;">Masuk lewat halaman login admin</a> (tanpa Google).
    </p>
@endsection
