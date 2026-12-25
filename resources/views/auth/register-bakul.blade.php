@extends('layouts.auth')

@section('title', 'Gabung Bakul Ingser')

@section('content')
    <h1 style="font-size:1.5rem;margin-bottom:4px;">Buat akun Bakul Ingser</h1>
    <p class="small muted">Akun Bakul dibuat di sini, bukan di menu daftar Pembeli.</p>

    <form method="POST" action="{{ route('bakul.register') }}">
        @csrf

        <div class="form-grid">
            <div class="field field--full">
                <label for="name">Nama lengkap</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name">
            </div>

            <div class="field field--full">
                <label for="store_name">Nama toko Bakul</label>
                <input id="store_name" type="text" name="store_name" value="{{ old('store_name') }}" placeholder="Contoh: Warung Bu Yati" required>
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
                <div class="field__hint">Mitra akan menghubungi nomor ini untuk verifikasi kemitraan.</div>
            </div>

            <div class="field">
                <label for="city">Kota / Kecamatan</label>
                <input id="city" type="text" name="city" value="{{ old('city', 'Brebes') }}">
            </div>

            <div class="field field--full">
                <label for="umkm_profile_id">Mitra tujuan (opsional)</label>
                <select id="umkm_profile_id" name="umkm_profile_id">
                    <option value="">Pilih nanti dari panel Bakul</option>
                    @foreach ($mitra ?? [] as $m)
                        <option value="{{ $m->id }}" @selected((string) old('umkm_profile_id') === (string) $m->id)>
                            {{ $m->business_name }}{{ $m->city ? ' — ' . $m->city : '' }}
                        </option>
                    @endforeach
                </select>
                <div class="field__hint">Permohonan kemitraan langsung dikirim ke Mitra pilihanmu.</div>
            </div>
        </div>

        <button class="btn btn--block btn--lg" type="submit">
            <i class="fa-solid fa-handshake"></i> Daftar sebagai Bakul
        </button>
    </form>

    @include('partials.google-button', ['role' => 'bakul'])

    <p class="small muted center mt-2 mb-0">
        Sudah punya akun? <a href="{{ route('login') }}" style="color:var(--brand-700);font-weight:700;">Masuk</a>
    </p>

    <p class="tiny muted center mt-1 mb-0">
        Hanya ingin berbelanja? <a href="{{ route('register') }}">Daftar sebagai Pembeli</a>
    </p>
@endsection
