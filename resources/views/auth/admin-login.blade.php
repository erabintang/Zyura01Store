@extends('layouts.auth')

@section('title', 'Masuk Admin Web')

@section('content')
    <span class="badge badge--brand"><i class="fa-solid fa-shield-halved"></i> Khusus Admin Web</span>

    <h1 style="font-size:1.5rem;margin:8px 0 4px;">Masuk Admin Web</h1>
    <p class="small muted">
        Panel di atas Mitra UMKM, Bakul Ingser, dan Pembeli. Halaman ini hanya menerima akun admin —
        tidak ada login Google di sini.
    </p>

    <form method="POST" action="{{ route('admin.login') }}">
        @csrf

        <div class="field">
            <label for="email">Email admin</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="zyura01store@gmail.com">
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
            <i class="fa-solid fa-user-shield"></i> Masuk sebagai Admin
        </button>
    </form>

    <div class="card mt-2" style="box-shadow:none;background:var(--cream);">
        <div class="card__body small muted">
            <strong style="color:var(--cocoa);">Alur peran platform</strong>
            <div class="stack-sm mt-1">
                <div><i class="fa-solid fa-shield-halved" style="color:var(--brand)"></i> Admin Web mengelola dan memverifikasi Mitra UMKM.</div>
                <div><i class="fa-solid fa-store" style="color:var(--brand)"></i> Mitra UMKM adalah admin dari Bakul Ingser-nya.</div>
                <div><i class="fa-solid fa-people-carry-box" style="color:var(--brand)"></i> Bakul melayani Pembeli dan boleh bergabung ke Mitra mana pun setelah diverifikasi.</div>
            </div>
        </div>
    </div>

    <p class="small muted center mt-2 mb-0">
        Bukan admin? <a href="{{ route('login') }}" style="color:var(--brand-700);font-weight:700;">Masuk sebagai Mitra, Bakul, atau Pembeli</a>
    </p>
@endsection
