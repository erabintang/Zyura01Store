@extends('layouts.auth')

@section('title', 'Pilih Mode Masuk')

@section('content')
    <h1 style="font-size:1.5rem;margin-bottom:4px;">Masuk sebagai siapa?</h1>
    <p class="small muted">
        Akun <strong>{{ $user->name }}</strong> terdaftar sebagai Bakul Ingser sekaligus bisa berbelanja sebagai Pembeli.
        Pilih mode untuk sesi ini.
    </p>

    <div class="grid grid-2 mt-2" style="gap:10px;">
        <form method="POST" action="{{ route('role.choose.store') }}">
            @csrf
            <input type="hidden" name="role" value="bakul">
            <button class="btn btn--block btn--lg" type="submit">
                <i class="fa-solid fa-store"></i> Bakul Ingser
            </button>
            <p class="tiny muted center mt-1 mb-0">Kelola etalase, restock, pesanan, dan setoran.</p>
        </form>

        <form method="POST" action="{{ route('role.choose.store') }}">
            @csrf
            <input type="hidden" name="role" value="pembeli">
            <button class="btn btn--block btn--lg btn--outline" type="submit">
                <i class="fa-solid fa-basket-shopping"></i> Pembeli
            </button>
            <p class="tiny muted center mt-1 mb-0">Belanja dan pantau pesanan pribadi.</p>
        </form>
    </div>

    <p class="tiny muted center mt-2 mb-0">
        @if ($current === 'bakul')
            Sekarang aktif sebagai <strong>Bakul Ingser</strong>.
        @elseif ($current === 'pembeli')
            Sekarang aktif sebagai <strong>Pembeli</strong>.
        @else
            Belum memilih — akun tetap berjalan sebagai Pembeli.
        @endif
    </p>
@endsection
