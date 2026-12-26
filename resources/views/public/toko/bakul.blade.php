@extends('layouts.app')

@section('title', $bakul->store_name . ' — Toko Bakul ZYURA01')

@section('content')
    <div class="wrap page">
        <div class="card mb-3">
            <div class="card__body row" style="gap:16px;">
                @if ($bakul->logo)
                    <img class="avatar" style="width:64px;height:64px;border-radius:16px;" src="{{ asset('storage/' . $bakul->logo) }}" alt="{{ $bakul->store_name }}">
                @else
                    <span class="avatar" style="width:64px;height:64px;border-radius:16px;font-size:20px;">{{ initials($bakul->store_name) }}</span>
                @endif
                <div class="grow">
                    <span class="badge badge--brand">Bakul Ingser</span>
                    <h1 style="font-size:1.5rem;margin:6px 0 4px;">{{ $bakul->store_name }}</h1>
                    <div class="small muted">
                        <i class="fa-solid fa-location-dot"></i> {{ $bakul->city ?: 'Kabupaten Brebes' }}
                        · {{ $etalase->total() }} produk tampil
                    </div>
                </div>
                <form method="GET" action="{{ route('storefront.bakul', $bakul->slug) }}" class="row" style="gap:6px;">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari di toko ini…" style="width:190px;">
                    <button class="btn btn--sm btn--cocoa" type="submit">Cari</button>
                </form>
            </div>
        </div>

        @if ($bakul->description)
            <div class="card mb-3"><div class="card__body prose">{!! html_clean($bakul->description) !!}</div></div>
        @endif

        @if (($reels ?? collect())->isNotEmpty())
            <div class="card mb-3">
                <div class="card__head">
                    <h2 style="font-size:1.05rem;"><i class="fa-solid fa-clapperboard" style="color:var(--brand);margin-right:6px;"></i>Reels promosi toko</h2>
                    <a href="{{ route('reels.index') }}" class="btn btn--xs btn--outline">Semua reels</a>
                </div>
                <div class="card__body">
                    <div class="grid grid-4">
                        @foreach ($reels as $reel)
                            <a href="{{ route('reels.index') }}#reel-{{ $reel->id }}" class="reel-card" data-no-instant>
                                <video src="{{ $reel->videoUrl() }}" muted playsinline preload="metadata"></video>
                                <span class="reel-card__play"><i class="fa-solid fa-play"></i></span>
                                <span class="reel-card__body">
                                    <span class="reel-card__desc">{{ \Illuminate\Support\Str::limit($reel->description, 70) }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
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
                        <p class="small muted mb-0">Bakul belum menambahkan rekening bank.</p>
                    @endif

                    @if ($qrisImage)
                        <div class="mt-2">
                            <div class="tiny muted mb-1">Barcode QRIS merchant</div>
                            <img src="{{ asset('storage/' . $qrisImage) }}" alt="QRIS {{ $bakul->store_name }}"
                                 style="width:180px;max-width:100%;border:1px solid var(--line);border-radius:10px;background:#fff;padding:6px;">
                        </div>
                    @endif

                    <p class="tiny muted mt-1 mb-0">Rekening dan barcode ini dipakai otomatis saat pembeli memilih pembayaran di halaman pesanan.</p>
                </div>
            </div>
        @endif

        @if ($etalase->isEmpty())
            <x-empty title="Etalase masih kosong" text="Bakul ini belum membuka produk untuk dijual." icon="fa-store-slash" :action="route('catalog.index')" action-label="Lihat katalog lain" />
        @else
            <div class="product-grid">
                @foreach ($etalase as $item)
                    <x-product-card :product="$item->product" :etalase="$item" />
                @endforeach
            </div>
            {{ $etalase->links() }}
        @endif
    </div>
@endsection
