@extends('layouts.auth')

@section('title', 'Daftar Akun Pembeli')

@section('content')
    <h1 style="font-size:1.5rem;margin-bottom:4px;">Buat akun Pembeli</h1>
    <p class="small muted">Akun ini untuk berbelanja di etalase Bakul Ingser.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="form-grid">
            <div class="field field--full">
                <label for="name">Nama lengkap</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name">
            </div>

            <div class="field field--full">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
            </div>

            <div class="field">
                <label for="password_confirmation">Ulangi password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>

            <div class="field field--full">
                <label for="phone">No. HP / WhatsApp</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxx">
                <div class="field__hint">Dipakai kurir dan penjual untuk menghubungi kamu. Bisa dilengkapi nanti di Profil.</div>
            </div>
        </div>

        <button class="btn btn--block btn--lg" type="submit">
            <i class="fa-solid fa-user-plus"></i> Daftar sebagai Pembeli
        </button>
    </form>

    @include('partials.google-button', ['role' => 'pembeli'])

    <p class="small muted center mt-2 mb-0">
        Sudah punya akun? <a href="{{ route('login') }}" style="color:var(--brand-700);font-weight:700;">Masuk</a>
    </p>

    <p class="tiny muted center mt-1 mb-0">
        Mau berjualan? <a href="{{ route('bakul.register') }}">Gabung Bakul Ingser</a> ·
        <a href="{{ route('mitra.register') }}">Daftar Mitra UMKM</a>
    </p>
@endsection
