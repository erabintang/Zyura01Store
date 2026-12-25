@extends('layouts.auth')

@section('title', 'Daftar Mitra UMKM')

@section('content')
    <h1 style="font-size:1.5rem;margin-bottom:4px;">Daftar Mitra UMKM</h1>
    <p class="small muted">Pemilik usaha yang memasok produk dan mengelola Bakul Ingser.</p>

    <form method="POST" action="{{ route('mitra.register') }}">
        @csrf

        <div class="form-grid">
            <div class="field field--full">
                <label for="business_name">Nama usaha / UMKM</label>
                <input id="business_name" type="text" name="business_name" value="{{ old('business_name') }}" required>
            </div>

            <div class="field field--full">
                <label for="name">Nama pemilik</label>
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

            <div class="field">
                <label for="phone">No. WhatsApp (wajib)</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxx" required>
                <div class="field__hint">Dipakai Admin Web untuk verifikasi usaha.</div>
            </div>

            <div class="field">
                <label for="city">Kota / Kecamatan</label>
                <input id="city" type="text" name="city" value="{{ old('city', 'Brebes') }}">
            </div>

            <div class="field field--full">
                <label for="address">Alamat usaha</label>
                <input id="address" type="text" name="address" value="{{ old('address') }}" placeholder="Jl. Raya Brebes No. 10">
            </div>
        </div>

        <p class="tiny muted">Profil usaha diverifikasi Admin Web sebelum tampil di katalog publik.</p>

        <button class="btn btn--block btn--lg" type="submit">
            <i class="fa-solid fa-store"></i> Daftar sebagai Mitra
        </button>
    </form>

    @include('partials.google-button', ['role' => 'mitra'])

    <p class="small muted center mt-2 mb-0">
        Sudah punya akun? <a href="{{ route('login') }}" style="color:var(--brand-700);font-weight:700;">Masuk</a>
    </p>
@endsection
