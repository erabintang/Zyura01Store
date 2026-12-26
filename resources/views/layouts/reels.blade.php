<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0d0a08">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Reels Bakul — ZYURA01 Store')</title>

    <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/zyura.css') }}?v={{ @filemtime(public_path('assets/css/zyura.css')) ?: '1' }}" rel="stylesheet">
</head>
<body class="reels-body">
    @yield('content')

    <script src="{{ asset('assets/js/reels.js') }}?v={{ @filemtime(public_path('assets/js/reels.js')) ?: '1' }}" defer></script>
</body>
</html>
