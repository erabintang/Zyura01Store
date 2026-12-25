@extends('layouts.panel')

@section('title', 'Pesanan ' . $order->order_number)
@section('heading', 'Pesanan #' . $order->order_number)

@section('content')
    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>Detail pesanan</h2>
                    <x-badge :label="$order->statusLabel()" :tone="$order->statusColor()" />
                </div>
                <div class="card__body">
                    <div class="grid grid-2 small">
                        <div>
                            <div class="tiny muted">Pembeli</div>
                            <div class="strong">{{ $order->buyer?->name }}</div>
                            <div class="tiny muted">{{ $order->buyer?->phone }} · {{ $order->buyer?->email }}</div>
                            <div class="tiny muted mt-1">Alamat</div>
                            <div class="small">
                                {{ $order->shipping_address['recipient_name'] ?? '' }}<br>
                                {{ $order->shipping_address['address'] ?? '' }}<br>
                                {{ $order->shipping_address['district'] ?? '' }} {{ $order->shipping_address['city'] ?? '' }}
                            </div>
                        </div>
                        <div>
                            <div class="tiny muted">Mitra sumber</div>
                            <div class="strong">{{ $order->umkmProfile?->business_name }}</div>
                            <div class="tiny muted mt-1">Kurir</div>
                            <div>{{ $order->courier }} {{ $order->courier_service }}</div>
                            <div class="tiny muted mt-1">Resi</div>
                            <div>{{ $order->tracking_number ?? 'Belum ada' }}</div>
                            <div class="tiny muted mt-1">Total</div>
                            <div class="strong">{{ rupiah($order->total) }}</div>
                        </div>
                    </div>

                    <hr>

                    @foreach ($order->items as $item)
                        <div class="list-item mb-1">
                            <img class="thumb" src="{{ $item->product_image }}" alt="{{ $item->product_name }}" loading="lazy">
                            <div class="grow">
                                <div class="small strong">{{ $item->product_name }}</div>
                                <div class="tiny muted">{{ $item->quantity }} × {{ rupiah($item->sell_price_snapshot) }}</div>
                            </div>
                            <strong class="small">{{ rupiah($item->subtotal) }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Riwayat & konfirmasi</h2></div>
                <div class="card__body">
                    <div class="timeline mb-2">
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

                    @foreach ($order->paymentConfirmations as $confirmation)
                        <div class="list-item">
                            <div class="grow">
                                <div class="small strong">{{ $confirmation->methodLabel() }} · {{ rupiah($confirmation->amount) }}</div>
                                <div class="tiny muted">{{ $confirmation->payment_destination }} {{ $confirmation->destinationNumber() }}</div>
                            </div>
                            <x-badge :label="$confirmation->statusLabel()" :tone="$confirmation->statusColor()" />
                            @if ($confirmation->proofUrl())
                                <a href="{{ $confirmation->proofUrl() }}" target="_blank" class="btn btn--xs btn--outline">Bukti</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <aside>
            <div class="card mb-2">
                <div class="card__head"><h2 style="font-size:1rem;">Proses pesanan</h2></div>
                <div class="card__body">
                    @if (in_array($order->status, [\App\Models\Order::PROCESSING, \App\Models\Order::SHIPPED], true))
                        <form method="POST" action="{{ route('bakul.orders.advance', $order->order_number) }}" class="stack-sm" data-async>
                            @csrf
                            <div class="field mb-0">
                                <label for="status">Aksi</label>
                                <select id="status" name="status" required>
                                    @if ($order->status === \App\Models\Order::PROCESSING)
                                        <option value="shipped">Kirim pesanan</option>
                                    @endif
                                    @if ($order->status === \App\Models\Order::SHIPPED)
                                        <option value="completed">Tandai selesai</option>
                                    @endif
                                </select>
                            </div>
                            <div class="field mb-0">
                                <label for="tracking_number">Nomor resi</label>
                                <input id="tracking_number" type="text" name="tracking_number" value="{{ $order->tracking_number }}" placeholder="JNE123456789">
                            </div>
                            <div class="field mb-0">
                                <label for="note">Catatan</label>
                                <input id="note" type="text" name="note" maxlength="300" placeholder="Dikirim hari ini">
                            </div>
                            <button class="btn btn--sm" type="submit">Simpan & kabari pembeli</button>
                        </form>
                    @else
                        <p class="small muted mb-0">
                            @if ($order->status === \App\Models\Order::WAITING_CONFIRMATION)
                                Verifikasi bukti pembayaran dulu agar pesanan otomatis Diproses.
                            @elseif ($order->status === \App\Models\Order::PENDING_PAYMENT)
                                Menunggu pembeli melakukan pembayaran dan konfirmasi.
                            @else
                                Pesanan {{ $order->statusLabel() }}.
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2 style="font-size:1rem;">Rincian biaya</h2></div>
                <div class="card__body">
                    <div class="money-row"><span>Subtotal</span><strong>{{ rupiah($order->subtotal) }}</strong></div>
                    <div class="money-row"><span>Ongkir</span><strong>{{ rupiah($order->shipping_cost) }}</strong></div>
                    <div class="money-row"><span>Biaya layanan</span><strong>{{ rupiah($order->platform_fee) }}</strong></div>
                    <div class="money-row total"><span>Total</span><span>{{ rupiah($order->total) }}</span></div>
                </div>
            </div>
        </aside>
    </div>
@endsection
