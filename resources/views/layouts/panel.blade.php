<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#3E2415">
    @auth
        <meta name="user-id" content="{{ auth()->id() }}">
    @endauth
    <title>@yield('title', 'Panel') — {{ $brandName }}</title>

    <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/zyura.css') }}?v={{ @filemtime(public_path('assets/css/zyura.css')) ?: '1' }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <div class="panel-shell">
        <div class="side-scrim" aria-hidden="true"></div>

        <aside class="side" aria-label="Navigasi panel">
            <a href="{{ route('home') }}" class="brand" data-no-instant>
                @include('partials.brand-mark', ['size' => 34])
                <span>
                    <span class="brand__text">ZYURA<span>01</span></span>
                    <span class="brand__tag">Store Panel</span>
                </span>
            </a>

            <div class="side__role">
                {{ $panelUser?->activeRoleLabel() ?? 'Panel' }}
                @if ($panelUser?->hasBakulAccess() && ! $panelUser->isMitra() && ! $panelUser->isSuperAdmin())
                    <a href="{{ route('role.choose') }}" style="color:#F6E4CE;text-decoration:underline;margin-left:6px;font-weight:600;">ganti</a>
                @endif
            </div>

            @include('partials.sidebar')

            <div class="side__foot">
                <div class="truncate" style="font-weight:700;color:#fff;">{{ $panelUser?->name }}</div>
                <div class="truncate">{{ $panelUser?->email }}</div>
                <form method="POST" action="{{ route('logout') }}" class="mt-1" data-no-instant>
                    @csrf
                    <button class="btn btn--sm btn--outline" style="width:100%;background:transparent;color:#F6E4CE;border-color:rgba(255,255,255,.25);">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i> Keluar
                    </button>
                </form>
            </div>
        </aside>

        <div class="panel-main">
            <header class="panel-top">
                <button class="icon-btn side-toggle" type="button" data-side-toggle aria-label="Buka menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h1>@yield('heading', 'Dasbor')</h1>

                <div class="row" style="margin-left:auto;gap:6px;">
                    <button class="icon-btn" type="button" data-tour-start title="Panduan penggunaan" aria-label="Buka panduan penggunaan">
                        <i class="fa-solid fa-circle-question"></i>
                    </button>
                    <a href="{{ route('home') }}" class="icon-btn" title="Lihat toko" aria-label="Lihat toko">
                        <i class="fa-solid fa-store"></i>
                    </a>
                    <a href="{{ route('buyer.notifications.index') }}" class="icon-btn" title="Notifikasi" aria-label="Notifikasi">
                        <i class="fa-regular fa-bell"></i>
                        <span class="bubble" data-notif-count @if (($notifCount ?? 0) <= 0) style="display:none" @endif>{{ $notifCount ?? 0 }}</span>
                    </a>
                    <span class="avatar" title="{{ $panelUser?->name }}">{{ initials($panelUser?->name) }}</span>
                </div>
            </header>

            <div class="panel-body">
                @include('partials.flash')
                @include('partials.profile-alert')
                @yield('content')
            </div>
        </div>
    </div>

    @include('partials.cs-whatsapp')

    <script src="{{ asset('assets/js/wysiwyg.js') }}?v={{ @filemtime(public_path('assets/js/wysiwyg.js')) ?: '1' }}" defer></script>
    <script src="{{ asset('assets/js/vendor/sweetalert2.all.min.js') }}?v={{ @filemtime(public_path('assets/js/vendor/sweetalert2.all.min.js')) ?: '1' }}" defer></script>
    <script src="{{ asset('assets/js/unggah-berkas.js') }}?v={{ @filemtime(public_path('assets/js/unggah-berkas.js')) ?: '1' }}" defer></script>
    <script src="{{ asset('assets/js/zyura.js') }}?v={{ @filemtime(public_path('assets/js/zyura.js')) ?: '1' }}" defer></script>
    @include('partials.ai-assistant')
    @stack('scripts')
</body>
</html>
