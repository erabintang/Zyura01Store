@extends('layouts.app')

@section('title', $umkm->business_name . ' — Mitra UMKM ZYURA01')

@section('content')
    <div class="wrap page">
        <div class="card mb-3">
            <div class="card__body row" style="gap:16px;">
                @if ($umkm->logo)
                    <img class="avatar" style="width:64px;height:64px;border-radius:16px;" src="{{ asset('storage/' . $umkm->logo) }}" alt="{{ $umkm->business_name }}">
                @else
                    <span class="avatar" style="width:64px;height:64px;border-radius:16px;font-size:20px;">{{ initials($umkm->business_name) }}</span>
                @endif
                <div class="grow">
                    <span class="badge badge--success">Mitra UMKM Terverifikasi</span>
                    <h1 style="font-size:1.5rem;margin:6px 0 4px;">{{ $umkm->business_name }}</h1>
                    <div class="small muted">
                        <i class="fa-solid fa-location-dot"></i> {{ $umkm->city ?: 'Kabupaten Brebes' }}{{ $umkm->province ? ', ' . $umkm->province : '' }}
                        · {{ $bakulAktif->count() }} Bakul aktif
                        · {{ $products->total() }} produk
                    </div>
                </div>
                <form method="GET" action="{{ route('storefront.mitra', $umkm->slug) }}" class="row" style="gap:6px;">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari produk mitra…" style="width:190px;">
                    <button class="btn btn--sm btn--cocoa" type="submit">Cari</button>
                </form>
            </div>
        </div>

        @auth
            @if (auth()->user()->isPembeli())
                <div class="card mb-3">
                    <div class="card__body">
                        @if (! empty($pengajuan))
                            <div class="row">
                                <i class="fa-solid fa-hourglass-half" style="color:var(--brand-600);"></i>
                                <div class="grow">
                                    <div class="strong">Pengajuan menjadi Bakul sedang ditinjau</div>
                                    <div class="tiny muted">Status: {{ $pengajuan->statusLabel() }} di {{ $umkm->business_name }}. Kamu tetap bisa berbelanja sambil menunggu.</div>
                                </div>
                                <a href="{{ route('buyer.dashboard') }}" class="btn btn--sm btn--outline">Panel saya</a>
                            </div>
                        @else
                            <div class="strong">Ingin jadi Bakul Ingser {{ $umkm->business_name }}?</div>
                            <p class="tiny muted" style="max-width:70ch;">
                                Ajukan kemitraan. Setelah Mitra menyetujui, akunmu menjadi Bakul Ingser dan kamu menandatangani
                                perjanjian sebelum berjualan. Kalau ditolak tidak apa-apa — kamu tetap bisa membeli lewat Bakul lain.
                            </p>
                            <form method="POST" action="{{ route('storefront.apply-bakul', $umkm->slug) }}" class="row" style="gap:6px;">
                                @csrf
                                <input type="text" name="notes" maxlength="300" placeholder="Catatan untuk Mitra (opsional)" style="flex:1;min-width:180px;">
                                <button class="btn btn--sm" type="submit"><i class="fa-solid fa-handshake"></i> Ajukan jadi Bakul</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        @endauth

        @if ($umkm->description)
            <div class="card mb-3">
                <div class="card__body prose">{!! html_clean($umkm->description) !!}</div>
            </div>
        @endif

        @if ($banks->isNotEmpty() || $qrisImage)
            <div class="card mb-3">
                <div class="card__head"><h2 style="font-size:1.05rem;"><i class="fa-solid fa-building-columns"></i> Rekening &amp; pembayaran</h2></div>
                <div class="card__body">
                    @if ($banks->isNotEmpty())
                        <div class="stack-sm">
                            @foreach ($banks as $bank)
                                <div class="list-item">
                                    <span class="avatar" style="width:40px;height:40px;font-size:11px;">{{ strtoupper(substr($bank->bank_name, 0, 4)) }}</span>
                                    <span class="grow">
                                        <span class="strong">{{ $bank->bank_name }} · {{ $bank->account_number }}</span>
                                        <span class="tiny muted" style="display:block;">a.n. {{ $bank->account_holder }}</span>
                                    </span>
                                    <button type="button" class="btn btn--xs btn--outline" data-copy="{{ $bank->account_number }}">Salin</button>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="small muted mb-0">Mitra belum menambahkan rekening bank.</p>
                    @endif

                    @if ($qrisImage)
                        <div class="mt-2">
                            <div class="tiny muted mb-1">Barcode QRIS merchant</div>
                            <img src="{{ asset('storage/' . $qrisImage) }}" alt="QRIS {{ $umkm->business_name }}"
                                 style="width:180px;max-width:100%;border:1px solid var(--line);border-radius:10px;background:#fff;padding:6px;">
                        </div>
                    @endif

                    <p class="tiny muted mt-1 mb-0">Rekening dan barcode ini dipakai otomatis saat pembeli memilih pembayaran di halaman pesanan.</p>
                </div>
            </div>
        @endif

        <div class="section-head">
            <div><h2>Produk {{ $umkm->business_name }}</h2><p>Dijual melalui etalase Bakul Ingser.</p></div>
        </div>

        @if ($products->isEmpty())
            <x-empty title="Belum ada produk" text="Mitra ini belum mempublikasikan produk." icon="fa-box-open" />
        @else
            <div class="product-grid">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
            {{ $products->links() }}
        @endif

        @if ($bakulAktif->isNotEmpty())
            <section class="section">
                <div class="section-head"><div><h2>Bakul yang membawa produk ini</h2></div></div>
                <div class="grid grid-3">
                    @foreach ($bakulAktif as $partnership)
                        @php($bakul = $partnership->bakulUser?->bakulProfile)
                        @if ($bakul)
                            <a href="{{ route('storefront.bakul', $bakul->slug) }}" class="list-item">
                                <span class="avatar">{{ initials($bakul->store_name) }}</span>
                                <span class="grow">
                                    <span class="strong" style="display:block;">{{ $bakul->store_name }}</span>
                                    <span class="tiny muted">{{ $bakul->city ?: 'Kabupaten Brebes' }}</span>
                                </span>
                                <i class="fa-solid fa-chevron-right muted"></i>
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
