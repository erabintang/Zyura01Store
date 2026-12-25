@extends('layouts.panel')

@section('title', 'Menunggu Verifikasi')
@section('heading', 'Menunggu Verifikasi')

@section('content')
    <div class="card">
        <div class="card__body center" style="padding:40px 20px;">
            <div class="stat__icon" style="margin:0 auto 12px;width:52px;height:52px;font-size:22px;">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
            <h2>Akun sedang menunggu verifikasi</h2>
            <p class="muted" style="max-width:46ch;margin:0 auto 16px;">
                Admin akan memverifikasi akun kamu. Setelah aktif, kamu bisa mengakses pesanan, etalase, dan fitur lainnya.
            </p>
            <a href="{{ route('home') }}" class="btn">Kembali ke beranda</a>
        </div>
    </div>
@endsection
