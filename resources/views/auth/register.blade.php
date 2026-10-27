@extends('layouts.app')

@section('title', 'Daftar Sekarang | SMEXPO Pertamina')

@section('content')
    <div class="auth-dark">
        <div class="auth-stack">
            <img src="{{ asset('assets/img/smexpo-logo.png') }}" alt="SMEXPO Pertamina" class="auth-logo">
            <h1 class="auth-title">Daftar</h1>

            <div class="auth-card-dark">
                @if (session('error'))
                    <div class="auth-alert"><i class="fa-solid fa-circle-exclamation me-1"></i>{{ session('error') }}</div>
                @endif

                <form method="POST" action="{{ route('register') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <input id="name" type="text" name="name" value="{{ old('name') }}"
                               class="form-control @error('name') is-invalid @enderror"
                               placeholder="Nama Lengkap" required autofocus autocomplete="name">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="row g-2">
                        <div class="col-md-7 mb-3">
                            <input id="email" type="email" name="email" value="{{ old('email') }}"
                                   class="form-control @error('email') is-invalid @enderror"
                                   placeholder="Email" required autocomplete="email">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5 mb-3">
                            <input id="phone" type="tel" name="phone" value="{{ old('phone') }}"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   placeholder="Nomor Telepon" autocomplete="tel">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <input id="password" type="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Password (min. 8 karakter)" required autocomplete="new-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <input id="password_confirmation" type="password" name="password_confirmation"
                               class="form-control" placeholder="Konfirmasi Password" required autocomplete="new-password">
                    </div>

                    <div class="mb-3">
                        <label class="d-flex gap-2 align-items-start" style="font-size:11.5px;color:#d3dce6;">
                            <input type="checkbox" name="terms" value="1" class="form-check-input mt-0" required @checked(old('terms'))>
                            <span>Saya menyetujui <a href="{{ route('pages.terms') }}" style="color:#ffd53f;font-weight:600;" target="_blank">Syarat &amp; Ketentuan</a> serta Kebijakan Privasi SMEXPO.</span>
                        </label>
                        @error('terms')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    @if ($turnstileEnabled)
                        <div class="mb-3">
                            <div class="cf-turnstile" data-sitekey="{{ $turnstileKey }}" data-theme="dark"></div>
                            @error('captcha')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    @else
                        <label class="d-flex align-items-center gap-2 mb-3" style="font-size:12px;color:#d3dce6;">
                            <input type="checkbox" name="captcha" value="1" required @checked(old('captcha')) class="form-check-input mt-0">
                            Saya bukan robot (captcha lokal)
                        </label>
                        @error('captcha')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @endif

                    <button type="submit" class="btn-masuk">Daftar Sekarang</button>
                </form>

                <div class="auth-divider-dark"><span>atau</span></div>

                <a href="{{ route('auth.google') }}" class="btn-google-dark">
                    <svg width="17" height="17" viewBox="0 0 48 48" aria-hidden="true">
                        <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.3 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.6 6.1 29.6 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.2-.1-2.4-.4-3.5z"/>
                        <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.6 6.1 29.6 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                        <path fill="#4CAF50" d="M24 44c5.5 0 10.4-2.1 14.1-5.5l-6.5-5.5C29.6 34.6 26.9 36 24 36c-5.3 0-9.7-3.3-11.3-8l-6.5 5C9.6 39.6 16.2 44 24 44z"/>
                        <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.1-4.1 5.5l6.5 5.5C41.7 35.4 44 30.1 44 24c0-1.2-.1-2.4-.4-3.5z"/>
                    </svg>
                    Daftar dengan Google
                </a>
            </div>

            <p class="auth-toggle mb-0">
                Sudah punya akun? <a href="{{ route('login') }}">Login di sini</a>
            </p>
        </div>
    </div>
@endsection

@push('scripts')
    @if ($turnstileEnabled)
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
@endpush
