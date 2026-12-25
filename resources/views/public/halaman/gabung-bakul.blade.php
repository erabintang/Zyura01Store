@extends('layouts.app')

@section('title', 'Gabung Bakul Ingser — ZYURA01 Store')

@section('content')
    <div class="wrap page">
        <div class="grid-side">
            <div>
                <span class="badge badge--brand">Kemitraan reseller</span>
                <h1 class="mt-2">Jadi Bakul Ingser, bawa produk UMKM Brebes.</h1>
                <p class="muted">
                    Bakul memasarkan produk Mitra lewat etalase sendiri, memilih opsi harga yang sudah disediakan,
                    dan menyetor hasil penjualan sesuai perjanjian. Pendaftaran Bakul ada di halaman ini,
                    terpisah dari pendaftaran Pembeli biasa.
                </p>

                <div class="grid grid-3 mt-2">
                    <div class="card"><div class="card__body"><div class="stat__icon"><i class="fa-solid fa-store"></i></div><h3 style="font-size:1rem;">Etalase sendiri</h3><p class="tiny muted mb-0">Toko dengan slug unik dan katalog siap dibagikan.</p></div></div>
                    <div class="card"><div class="card__body"><div class="stat__icon"><i class="fa-solid fa-tags"></i></div><h3 style="font-size:1rem;">Harga transparan</h3><p class="tiny muted mb-0">Pilih opsi margin dari Mitra, bukan menebak harga.</p></div></div>
                    <div class="card"><div class="card__body"><div class="stat__icon"><i class="fa-solid fa-money-check-dollar"></i></div><h3 style="font-size:1rem;">Verifikasi cepat</h3><p class="tiny muted mb-0">Bukti bayar pembeli diverifikasi satu klik.</p></div></div>
                </div>

                <div class="card mt-3">
                    <div class="card__head"><h2>Mitra UMKM yang menerima Bakul</h2><span class="tiny muted">{{ $mitra->count() }} mitra</span></div>
                    <div class="card__body">
                        @if ($mitra->isEmpty())
                            <x-empty title="Belum ada Mitra aktif" text="Coba lagi nanti atau hubungi admin." icon="fa-store" />
                        @else
                            <div class="panel-list">
                                @foreach ($mitra as $row)
                                    <div class="list-item">
                                        <span class="avatar">{{ initials($row->business_name) }}</span>
                                        <div class="grow">
                                            <div class="strong">{{ $row->business_name }}</div>
                                            <div class="tiny muted">{{ $row->city ?: 'Kabupaten Brebes' }} · {{ $row->products_count }} produk</div>
                                        </div>
                                        @auth
                                            @if (auth()->user()->isBakul())
                                                <a href="{{ route('bakul.partnerships.create') }}" class="btn btn--xs">Ajukan</a>
                                            @elseif (auth()->user()->isPembeli())
                                                <form method="POST" action="{{ route('pages.join-bakul.apply') }}" class="row" style="gap:6px;">
                                                    @csrf
                                                    <input type="hidden" name="umkm_profile_id" value="{{ $row->id }}">
                                                    <button class="btn btn--xs" type="submit">Ajukan jadi Bakul</button>
                                                </form>
                                            @else
                                                <span class="badge">Khusus Bakul</span>
                                            @endif
                                        @else
                                            <a href="{{ route('bakul.register') }}" class="btn btn--xs">Daftar</a>
                                        @endauth
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <aside>
                <div class="card">
                    <div class="card__body">
                        <h2 style="font-size:1.05rem;">Mulai dalam 3 langkah</h2>
                        <ol class="small muted" style="padding-left:18px;">
                            <li>Buat akun Bakul Ingser.</li>
                            <li>Pilih Mitra lalu kirim permohonan.</li>
                            <li>Setujui perjanjian dan buka etalase.</li>
                        </ol>

                        @guest
                            <a href="{{ route('bakul.register') }}" class="btn btn--block mt-1">Daftar sebagai Bakul</a>
                            <p class="tiny muted mt-1 mb-0">
                                Sudah punya akun Pembeli? <a href="{{ route('login') }}">Masuk</a> lalu ajukan kemitraan dari halaman ini.
                            </p>
                        @else
                            @if (auth()->user()->isBakul())
                                <a href="{{ route('bakul.partnerships.create') }}" class="btn btn--block mt-1">Ajukan kemitraan</a>
                            @elseif (auth()->user()->isPembeli())
                                <a href="{{ route('buyer.dashboard') }}" class="btn btn--block mt-1">Buka panel Pembeli</a>
                                <p class="tiny muted mt-1 mb-0">Ajukan ke salah satu Mitra di samping. Setelah disetujui, akunmu bisa masuk sebagai Bakul atau Pembeli.</p>
                            @else
                                <a href="{{ user_role_dashboard() }}" class="btn btn--block mt-1">Buka panel saya</a>
                            @endif
                        @endguest

                        <p class="tiny muted mt-1 mb-0">
                            Perlu akun Mitra UMKM? <a href="{{ route('mitra.register') }}">Daftar di halaman Mitra</a>.
                        </p>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
