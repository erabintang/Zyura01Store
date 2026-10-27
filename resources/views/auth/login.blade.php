@extends('layouts.app')

@section('title', 'Login dan Mulai Belanja | SMEXPO')

@section('content')
    <div class="auth-dark">
        <div class="auth-stack">
            <img src="{{ asset('assets/img/smexpo-logo.png') }}" alt="SMEXPO Pertamina" class="auth-logo">
            <h1 class="auth-title">Login</h1>

            <div class="auth-card-dark">
                @if (session('error'))
                    <div class="auth-alert"><i class="fa-solid fa-circle-exclamation me-1"></i>{{ session('error') }}</div>
                @endif
                @if (session('status'))
                    <div class="auth-success"><i class="fa-solid fa-circle-check me-1"></i>{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <input id="email" type="email" name="email" value="{{ old('email') }}"
                               class="form-control @error('email') is-invalid @enderror"
                               placeholder="Email" required autofocus autocomplete="email">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <div class="position-relative">
                            <input id="password" type="password" name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Password" required autocomplete="current-password" style="padding-right:42px;">
                            <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y"
                                    data-toggle-password="#password" aria-label="Tampilkan password"
                                    style="font-size:13px;color:#8b96a3;">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <label class="d-flex align-items-center gap-2" style="font-size:12px;color:#d3dce6;">
                            <input type="checkbox" name="remember" value="1" class="form-check-input mt-0" @checked(old('remember'))>
                            Ingat saya
                        </label>
                        <a href="{{ route('pages.help') }}" class="link-all" style="font-size:12px;color:#ffd53f;">Lupa Password?</a>
                    </div>

                    {{-- Cloudflare Turnstile / captcha --}}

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

                    <button type="submit" class="btn-masuk">Masuk</button>
                </form>

                <div class="auth-divider-dark"><span>atau</span></div>

                <a href="{{ route('auth.google') }}" class="btn-google-dark">
                    <svg width="17" height="17" viewBox="0 0 48 48" aria-hidden="true">
                        <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.3 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.6 6.1 29.6 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.2-.1-2.4-.4-3.5z"/>
                        <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.6 6.1 29.6 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                        <path fill="#4CAF50" d="M24 44c5.5 0 10.4-2.1 14.1-5.5l-6.5-5.5C29.6 34.6 26.9 36 24 36c-5.3 0-9.7-3.3-11.3-8l-6.5 5C9.6 39.6 16.2 44 24 44z"/>
                        <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.1-4.1 5.5l6.5 5.5C41.7 35.4 44 30.1 44 24c0-1.2-.1-2.4-.4-3.5z"/>
                    </svg>
                    Login dengan Google
                </a>

                <p class="auth-legal mb-0">
                    Dengan masuk, Anda menyetujui
                    <a href="{{ route('pages.terms') }}">Syarat &amp; Ketentuan</a> SMEXPO.
                </p>
            </div>

            <p class="auth-toggle mb-0">
                Belum punya akun? <a href="{{ route('register') }}">Daftar Sekarang</a>
            </p>
        </div>
    </div>
@endsection

@push('scripts')
    @if ($turnstileEnabled)
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.querySelector(btn.getAttribute('data-toggle-password'));
                if (!input) return;
                input.type = input.type === 'password' ? 'text' : 'password';
                btn.innerHTML = input.type === 'password'
                    ? '<i class="fa-regular fa-eye"></i>'
                    : '<i class="fa-regular fa-eye-slash"></i>';
            });
        });
    </script>
@endpush
