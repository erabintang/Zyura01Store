@extends('layouts.panel')

@section('title', 'Pesanan ' . $order->order_number)
@section('heading', 'Pesanan #' . $order->order_number)

@section('content')
    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>Ringkasan</h2>
                    <x-badge :label="$order->statusLabel()" :tone="$order->statusColor()" />
                </div>
                <div class="card__body">
                    <div class="grid grid-2 small">
                        <div>
                            <div class="tiny muted">Pembeli</div>
                            <div class="strong">{{ $order->buyer?->name }}</div>
                            <div class="tiny muted">{{ $order->buyer?->email }} · {{ $order->buyer?->phone }}</div>
                            <div class="tiny muted mt-1">Bakul / Mitra</div>
                            <div>{{ $order->bakulUser?->bakulProfile?->store_name }} → {{ $order->umkmProfile?->business_name }}</div>
                        </div>
                        <div>
                            <div class="tiny muted">Dibuat</div>
                            <div>{{ tanggal_waktu_id($order->created_at) }}</div>
                            <div class="tiny muted mt-1">Kurir / Resi</div>
                            <div>{{ $order->courier }} {{ $order->courier_service }} · {{ $order->tracking_number ?? '-' }}</div>
                            <div class="tiny muted mt-1">Alamat kirim</div>
                            <div class="small">{{ $order->shipping_address['address'] ?? '-' }}, {{ $order->shipping_address['district'] ?? '' }}</div>
                        </div>
                    </div>

                    <hr>

                    <div class="table-wrap" style="border:0;">
                        <table class="table" style="min-width:0;">
                            <thead><tr><th>Produk</th><th class="num">Qty</th><th class="num">Modal</th><th class="num">Jual</th><th class="num">Subtotal</th></tr></thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td class="small">{{ $item->product_name }}</td>
                                        <td class="num">{{ $item->quantity }}</td>
                                        <td class="num">{{ rupiah($item->base_price_snapshot) }}</td>
                                        <td class="num">{{ rupiah($item->sell_price_snapshot) }}</td>
                                        <td class="num">{{ rupiah($item->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="money-row"><span>Subtotal</span><strong>{{ rupiah($order->subtotal) }}</strong></div>
                    <div class="money-row"><span>Ongkir</span><strong>{{ rupiah($order->shipping_cost) }}</strong></div>
                    <div class="money-row"><span>Biaya layanan (snapshot)</span><strong>{{ rupiah($order->platform_fee) }}</strong></div>
                    <div class="money-row total"><span>Total</span><span>{{ rupiah($order->total) }}</span></div>
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Riwayat & catatan</h2></div>
                <div class="card__body timeline">
                    @foreach ($order->histories as $history)
                        <div class="timeline__item">
                            <div class="timeline__dot"></div>
                            <div>
                                <div class="small strong">{{ \App\Models\Order::LABELS[$history->status] ?? $history->status }}</div>
                                <div class="tiny muted">{{ tanggal_waktu_id($history->created_at) }} · {{ $history->note }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <aside>
            <div class="card mb-2">
                <div class="card__head"><h2 style="font-size:1rem;">Konfirmasi pembayaran</h2></div>
                <div class="card__body">
                    @forelse ($order->paymentConfirmations as $confirmation)
                        <div class="mb-2">
                            <div class="row row--between">
                                <strong class="small">{{ $confirmation->methodLabel() }}</strong>
                                <x-badge :label="$confirmation->statusLabel()" :tone="$confirmation->statusColor()" />
                            </div>
                            <div class="tiny muted">{{ rupiah($confirmation->amount) }} → {{ $confirmation->payment_destination }} {{ $confirmation->destinationNumber() }}</div>
                            <div class="tiny muted">{{ $confirmation->sender_name }} · {{ $confirmation->buyer_email }}</div>
                            @if ($confirmation->proofUrl())
                                <a href="{{ route('admin.payments.file', $confirmation->id) }}" target="_blank" rel="noopener" class="tiny">Lihat bukti</a>
                            @endif
                            @if ($confirmation->isPending())
                                <form method="POST" action="{{ route('admin.payments.verify', $confirmation->id) }}" data-async class="mt-1">
                                    @csrf
                                    <button class="btn btn--xs btn--success" type="submit">Verifikasi</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="small muted mb-0">Belum ada konfirmasi.</p>
                    @endforelse
                </div>
            </div>

        </aside>
    </div>
@endsection
