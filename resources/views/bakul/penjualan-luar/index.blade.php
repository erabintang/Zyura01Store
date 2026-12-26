@extends('layouts.panel')

@section('title', 'Penjualan Luar Website')
@section('heading', 'Penjualan WhatsApp / Tunai')

@section('content')
    <div class="stats mb-2">
        <x-stat label="Total penjualan luar" :value="rupiah($totalSale)" icon="fa-basket-shopping" />
        <x-stat label="Kewajiban ke Mitra" :value="rupiah($totalDue)" icon="fa-hand-holding-dollar" hint="Masuk ke setoran" />
    </div>

    <div class="flash flash--info mb-2">
        <i class="fa-solid fa-mobile-screen-button"></i>
        <div>
            Catat penjualan yang terjadi lewat WhatsApp atau tunai. Stok etalase langsung berkurang,
            dan kewajiban harga dasar ke Mitra otomatis masuk ke tagihan setoran.
        </div>
    </div>

    <div class="card mb-2">
        <div class="card__head"><h2 style="font-size:1rem;">Catat penjualan baru</h2></div>
        <div class="card__body">
            @if ($items->isEmpty())
                <p class="small muted mb-0">Belum ada stok etalase yang bisa dijual. Ajukan restock ke Mitra dulu.</p>
            @else
                <form method="POST" action="{{ route('bakul.offline-sales.store') }}" class="form-grid">
                    @csrf
                    <div class="field field--full">
                        <label for="reseller_product_id">Produk</label>
                        <select id="reseller_product_id" name="reseller_product_id" required>
                            <option value="">— pilih produk —</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}"
                                        data-price="{{ (int) round($item->sellPrice()) }}"
                                        data-stock="{{ $item->stock_available }}"
                                        @selected(old('reseller_product_id') == $item->id)>
                                    {{ $item->product?->name }} — {{ $item->partnership?->umkmProfile?->business_name }} (stok {{ $item->stock_available }}, harga {{ rupiah($item->sellPrice()) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="quantity">Jumlah</label>
                        <input id="quantity" type="number" name="quantity" min="1" value="{{ old('quantity', 1) }}" required>
                    </div>
                    <div class="field">
                        <label for="sell_price">Harga jual per unit (Rp)</label>
                        <input id="sell_price" type="number" name="sell_price" min="1" value="{{ old('sell_price') }}" required>
                    </div>
                    <div class="field">
                        <label for="channel">Cara jual</label>
                        <select id="channel" name="channel" required>
                            <option value="whatsapp" @selected(old('channel') === 'whatsapp')>WhatsApp</option>
                            <option value="tunai" @selected(old('channel') === 'tunai')>Tunai</option>
                            <option value="lainnya" @selected(old('channel') === 'lainnya')>Lainnya</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="buyer_name">Nama pembeli (opsional)</label>
                        <input id="buyer_name" type="text" name="buyer_name" maxlength="120" value="{{ old('buyer_name') }}">
                    </div>
                    <div class="field">
                        <label for="sold_at">Tanggal jual (opsional)</label>
                        <input id="sold_at" type="date" name="sold_at" value="{{ old('sold_at', now()->format('Y-m-d')) }}">
                    </div>
                    <div class="field field--full">
                        <label for="notes">Catatan (opsional)</label>
                        <input id="notes" type="text" name="notes" maxlength="300" value="{{ old('notes') }}">
                    </div>
                    <div class="field field--full">
                        <button class="btn" type="submit"><i class="fa-solid fa-plus"></i> Simpan penjualan</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card__head"><h2 style="font-size:1rem;">Riwayat penjualan luar website</h2></div>
        <div class="card__body">
            @forelse ($sales as $sale)
                <div class="list-item mb-1">
                    <div class="grow">
                        <div class="small strong">{{ $sale->product?->name ?? '-' }} · {{ $sale->quantity }} pcs</div>
                        <div class="tiny muted">
                            {{ $sale->channelLabel() }} · {{ $sale->umkmProfile?->business_name }} · {{ tanggal_waktu_id($sale->sold_at) }}
                            @if ($sale->buyer_name) · {{ $sale->buyer_name }} @endif
                        </div>
                    </div>
                    <div class="right">
                        <div class="small strong">{{ rupiah($sale->total_sale) }}</div>
                        <div class="tiny muted">Setor {{ rupiah($sale->total_base) }}</div>
                    </div>
                </div>
            @empty
                <p class="small muted mb-0">Belum ada penjualan luar website.</p>
            @endforelse

            {{ $sales->links() }}
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var select = document.getElementById('reseller_product_id');
            var price = document.getElementById('sell_price');
            if (!select || !price) return;
            select.addEventListener('change', function () {
                var opt = select.options[select.selectedIndex];
                if (opt && opt.dataset.price) price.value = opt.dataset.price;
            });
        })();
    </script>
@endpush
