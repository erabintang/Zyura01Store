@extends('layouts.panel')

@section('title', 'Retur Barang')
@section('heading', 'Retur Barang ke Mitra')

@section('content')
    <div class="flash flash--info mb-2">
        <i class="fa-solid fa-circle-info"></i>
        <div>
            Model titip jual: barang yang tidak laku atau rusak bisa diretur ke Mitra.
            Stok etalase berkurang dan stok gudang Mitra bertambah setelah Mitra menyetujui.
        </div>
    </div>

    <div class="card mb-2">
        <div class="card__head"><h2 style="font-size:1rem;">Ajukan retur</h2></div>
        <div class="card__body">
            @if ($items->isEmpty())
                <p class="small muted mb-0">Belum ada stok etalase yang bisa diretur.</p>
            @else
                <form method="POST" action="{{ route('bakul.returns.store') }}" class="form-grid">
                    @csrf
                    <div class="field field--full">
                        <label for="reseller_product_id">Produk di etalase</label>
                        <select id="reseller_product_id" name="reseller_product_id" required>
                            <option value="">— pilih produk —</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}" @selected(old('reseller_product_id') == $item->id)>
                                    {{ $item->product?->name }} — {{ $item->partnership?->umkmProfile?->business_name }} (stok {{ $item->stock_available }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="quantity">Jumlah diretur</label>
                        <input id="quantity" type="number" name="quantity" min="1" max="100000" value="{{ old('quantity', 1) }}" required>
                    </div>
                    <div class="field field--full">
                        <label for="reason">Alasan (opsional)</label>
                        <input id="reason" type="text" name="reason" maxlength="300" value="{{ old('reason') }}" placeholder="Contoh: tidak laku / kemasan rusak">
                    </div>
                    <div class="field field--full">
                        <button class="btn" type="submit"><i class="fa-solid fa-rotate-left"></i> Kirim pengajuan retur</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card__head"><h2 style="font-size:1rem;">Riwayat retur</h2></div>
        <div class="card__body">
            @forelse ($returns as $return)
                <div class="list-item mb-1">
                    <div class="grow">
                        <div class="small strong">{{ $return->product?->name ?? '-' }} · {{ $return->quantity }} pcs</div>
                        <div class="tiny muted">
                            {{ $return->partnership?->umkmProfile?->business_name }} · {{ tanggal_waktu_id($return->created_at) }}
                            @if ($return->reason) · {{ $return->reason }} @endif
                        </div>
                        @if ($return->rejection_reason)
                            <div class="tiny" style="color:var(--red);">Alasan ditolak: {{ $return->rejection_reason }}</div>
                        @endif
                    </div>
                    <x-badge :label="$return->statusLabel()" :tone="$return->statusColor()" />
                </div>
            @empty
                <p class="small muted mb-0">Belum ada pengajuan retur.</p>
            @endforelse

            {{ $returns->links() }}
        </div>
    </div>
@endsection
