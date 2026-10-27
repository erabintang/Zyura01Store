@extends('layouts.account')

@section('title', 'Detail Pesanan '.$order->order_number.' | SMEXPO')
@section('account_title', 'Detail Pesanan')

@section('account_content')
    <div class="panel mb-3">
        <div class="panel-head">
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h2 class="panel-title">{{ $order->order_number }}</h2>
                    <span class="badge bg-{{ $order->statusColor() }}">{{ $order->statusLabel() }}</span>
                </div>
                <div class="text-muted-sm mt-1">Dibuat {{ tanggal_id($order->created_at, true) }}</div>
            </div>
            <a href="{{ route('account.orders.index') }}" class="link-all"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</a>
        </div>

        <div class="panel-body">
            <div class="order-timeline">
                @foreach ($timeline as $step)
                    <div class="tl {{ $step['done'] ? 'done' : '' }} {{ $step['active'] ? 'active' : '' }}">
                        {{ $step['label'] }}
                    </div>
                @endforeach
            </div>

            @if ($order->status === \App\Models\Order::CANCELLED)
                <div class="alert alert-danger mt-3 mb-0">
                    <i class="fa-solid fa-circle-xmark me-1"></i>
                    Pesanan ini dibatalkan. {{ $order->cancel_reason }}
                </div>
            @endif
        </div>
    </div>

    @if ($order->status === \App\Models\Order::PENDING_PAYMENT)
        <div class="panel mb-3">
            <div class="panel-head">
                <h2 class="panel-title"><i class="fa-solid fa-building-columns me-2" style="color:var(--gold)"></i>Pembayaran</h2>
                <span class="badge bg-warning text-dark">{{ $order->payment_method }}</span>
            </div>
            <div class="panel-body">
                @include('partials.payment-panel', ['order' => $order])

                <div class="d-flex gap-2 flex-wrap mt-3">
                    <form method="POST" action="{{ route('account.orders.cancel', $order) }}">
                        @csrf
                        <button class="btn btn-ghost btn-sm text-danger" type="submit" onclick="return confirm('Batalkan pesanan ini?')">
                            Batalkan Pesanan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($order->status === \App\Models\Order::SHIPPED)
        <div class="panel mb-3">
            <div class="panel-body d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <strong style="font-size:13px;"><i class="fa-solid fa-truck me-1" style="color:var(--blue-truck)"></i> Paket sedang dikirim</strong>
                    <div class="text-muted-sm">Kurir {{ $order->courier }} · {{ $order->courier_service }}. Konfirmasi setelah paket diterima.</div>
                </div>
                <form method="POST" action="{{ route('account.orders.complete', $order) }}">
                    @csrf
                    <button class="btn btn-brand btn-sm" type="submit">Pesanan Diterima</button>
                </form>
            </div>
        </div>
    @endif

    <div class="panel mb-3">
        <div class="panel-head">
            <h2 class="panel-title">Produk Dipesan</h2>
            <span class="text-muted-sm">{{ $order->items->sum('quantity') }} barang</span>
        </div>
        <div class="panel-body">
            @foreach ($order->items as $item)
                <div class="d-flex gap-2 align-items-center py-2 {{ ! $loop->last ? 'border-bottom' : '' }}" style="border-color:var(--line) !important;">
                    <img src="{{ asset($item->product_image ?: 'assets/img/products/p01.jpg') }}" alt="{{ $item->product_name }}"
                         style="width:56px;height:56px;border-radius:8px;object-fit:cover;border:1px solid var(--line);">
                    <div class="flex-grow-1 min-w-0">
                        <div class="text-truncate" style="font-size:12.5px;font-weight:600;">{{ $item->product_name }}</div>
                        <div class="text-muted-sm">{{ $item->quantity }} x {{ rupiah($item->price) }}</div>
                    </div>
                    <strong style="font-size:12.5px;">{{ rupiah($item->subtotal) }}</strong>
                </div>

                @if ($order->status === \App\Models\Order::COMPLETED && $item->product)
                    <div class="pb-3" id="ulasan">
                        <button class="btn btn-outline-navy btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#review-{{ $item->id }}">
                            <i class="fa-regular fa-star me-1"></i> Beri Ulasan
                        </button>
                        <div class="collapse mt-2" id="review-{{ $item->id }}">
                            <form method="POST" action="{{ route('account.orders.review', $order) }}" class="row g-2"
                                  style="background:#f8f9fa;border-radius:10px;padding:12px;">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $item->product_id }}">
                                <div class="col-md-3">
                                    <label class="form-label">Rating</label>
                                    <select name="rating" class="form-select form-select-sm" required>
                                        <option value="5">★★★★★ (5)</option>
                                        <option value="4">★★★★☆ (4)</option>
                                        <option value="3">★★★☆☆ (3)</option>
                                        <option value="2">★★☆☆☆ (2)</option>
                                        <option value="1">★☆☆☆☆ (1)</option>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label">Ulasan</label>
                                    <input type="text" name="comment" class="form-control form-control-sm"
                                           placeholder="Ceritakan pengalaman Anda" maxlength="1000">
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button class="btn btn-navy btn-sm w-100" type="submit">Kirim</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            @endforeach

            <div class="summary-line mt-3"><span>Subtotal produk</span><strong>{{ rupiah($order->subtotal) }}</strong></div>
            <div class="summary-line"><span>Ongkos kirim ({{ $order->courier }} {{ $order->courier_service }})</span><strong>{{ rupiah($order->shipping_cost) }}</strong></div>
            @if ((float) $order->discount > 0)
                <div class="summary-line"><span>Diskon</span><strong class="text-success">-{{ rupiah($order->discount) }}</strong></div>
            @endif
            <div class="summary-total"><span>Total bayar</span><span>{{ rupiah($order->total) }}</span></div>
        </div>
    </div>

    <div class="row g-2 g-md-3">
        <div class="col-md-6">
            <div class="panel h-100">
                <div class="panel-head"><h2 class="panel-title">Alamat Pengiriman</h2></div>
                <div class="panel-body">
                    <strong style="font-size:12.5px;">{{ $order->shipping_address['recipient_name'] ?? '-' }}</strong>
                    <div class="text-muted-sm">{{ $order->shipping_address['phone'] ?? '' }}</div>
                    <div class="text-muted-sm mt-1">
                        {{ $order->shipping_address['address'] ?? '' }},
                        {{ $order->shipping_address['district'] ?? '' }},
                        {{ $order->shipping_address['city'] ?? '' }},
                        {{ $order->shipping_address['province'] ?? '' }}
                        {{ $order->shipping_address['postal_code'] ?? '' }}
                    </div>
                    @if ($order->notes)
                        <div class="divider"></div>
                        <div class="text-muted-sm">Catatan: {{ $order->notes }}</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel h-100">
                <div class="panel-head"><h2 class="panel-title">Riwayat Status</h2></div>
                <div class="panel-body">
                    @foreach ($order->histories as $history)
                        <div class="d-flex gap-2 mb-2">
                            <i class="fa-solid fa-circle-check mt-1" style="font-size:10px;color:var(--gold)"></i>
                            <div>
                                <strong style="font-size:12px;">{{ $history->label() }}</strong>
                                <div class="text-muted-sm">{{ tanggal_id($history->created_at, true) }}</div>
                                @if ($history->note)<div class="text-muted-sm">{{ $history->note }}</div>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
