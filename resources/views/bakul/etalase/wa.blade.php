@extends('layouts.panel')

@section('title', 'Status WA')
@section('heading', 'Buat Status WhatsApp')

@section('content')
    <div class="card" style="max-width:760px;">
        <div class="card__head">
            <div>
                <h2 style="font-size:1rem;margin:0;">{{ $product?->name }}</h2>
                <span class="tiny muted">Foto, harga, dan teks siap dibagikan ke Status WhatsApp</span>
            </div>
            <a href="{{ route('bakul.etalase.index') }}" class="btn btn--sm btn--outline">Kembali</a>
        </div>

        <div class="card__body">
            <div class="grid grid-2" style="gap:18px;align-items:start;">
                <div>
                    <img src="{{ $imageUrl }}" alt="{{ $product?->name }}" style="width:100%;border-radius:14px;border:1px solid var(--line);aspect-ratio:1/1;object-fit:cover;">
                    <a class="btn btn--sm btn--outline mt-2" href="{{ $imageUrl }}" download target="_blank" rel="noopener">
                        <i class="fa-solid fa-download"></i> Unduh foto produk
                    </a>
                </div>

                <div>
                    <div class="money-box mb-2">
                        <div class="tiny muted">Harga jual</div>
                        <div class="money-row total"><span>Harga</span><span>{{ rupiah($item->sellPrice()) }}</span></div>
                        <div class="tiny muted">Stok tersedia: {{ $item->stock_available }} pcs · {{ $store }}</div>
                    </div>

                    <label for="wa-caption" class="small strong">Teks status</label>
                    <textarea id="wa-caption" rows="8" readonly style="width:100%;margin-top:6px;font-size:13px;">{{ $caption }}</textarea>

                    <div class="row mt-2" style="gap:8px;flex-wrap:wrap;">
                        <button class="btn btn--sm" type="button" data-copy="{{ $caption }}">
                            <i class="fa-solid fa-copy"></i> Salin teks
                        </button>
                        <a class="btn btn--sm btn--success" href="{{ $shareUrl }}" target="_blank" rel="noopener">
                            <i class="fa-brands fa-whatsapp"></i> Bagikan ke WhatsApp
                        </a>
                    </div>
                    <p class="tiny muted mt-2 mb-0">
                        Tanpa WhatsApp Business API: unduh foto, bagikan atau salin teks, lalu unggah foto dan tempel teks di Status WhatsApp.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
