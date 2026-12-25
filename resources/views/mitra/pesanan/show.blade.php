@extends('layouts.panel')

@section('title', 'Pesanan ' . $order->order_number)
@section('heading', 'Detail Pesanan')

@section('content')
    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>#{{ $order->order_number }}</h2>
                    <x-badge :label="$order->statusLabel()" :tone="$order->statusColor()" />
                </div>
                <div class="card__body">
                    <div class="grid grid-2 small">
                        <div>
                            <div class="tiny muted">Bakul penjual</div>
                            <div class="strong">{{ $order->bakulUser?->bakulProfile?->store_name ?? $order->bakulUser?->name }}</div>
                            <div class="tiny muted mt-1">Pembeli</div>
                            <div>{{ $order->buyer?->name }} · {{ $order->buyer?->phone }}</div>
                        </div>
                        <div>
                            <div class="tiny muted">Dibuat</div>
                            <div>{{ tanggal_waktu_id($order->created_at) }}</div>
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
                                <div class="tiny muted">{{ $item->quantity }} × {{ rupiah($item->sell_price_snapshot) }} · modal {{ rupiah($item->base_price_snapshot) }}</div>
                            </div>
                            <strong class="small">{{ rupiah($item->subtotal) }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Riwayat status</h2></div>
                <div class="card__body">
                    <div class="timeline">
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
        </div>

        <aside>
            <div class="card mb-2">
                <div class="card__head"><h2 style="font-size:1rem;">Ubah status</h2></div>
                <div class="card__body">
                    <form method="POST" action="{{ route('mitra.orders.advance', $order->order_number) }}" class="stack-sm" data-async>
                        @csrf
                        <div class="field mb-0">
                            <label for="status">Status baru</label>
                            <select id="status" name="status" required>
                                @foreach ($order->status === \App\Models\Order::PROCESSING ? ['shipped' => 'Dikirim', 'cancelled' => 'Dibatalkan'] : [] as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                                @if ($order->status === \App\Models\Order::SHIPPED)
                                    <option value="completed">Selesai</option>
                                @endif
                            </select>
                        </div>
                        <div class="field mb-0">
                            <label for="tracking_number">Nomor resi</label>
                            <input id="tracking_number" type="text" name="tracking_number" value="{{ $order->tracking_number }}">
                        </div>
                        <div class="field mb-0">
                            <label for="note">Catatan</label>
                            <input id="note" type="text" name="note" maxlength="300">
                        </div>
                        <button class="btn btn--sm" type="submit">Simpan status</button>
                        <p class="tiny muted mb-0">Pembeli otomatis menerima email & notifikasi.</p>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2 style="font-size:1rem;">Pembayaran</h2></div>
                <div class="card__body">
                    @forelse ($order->paymentConfirmations as $confirmation)
                        <div class="list-item mb-1">
                            <div class="grow">
                                <div class="small strong">{{ $confirmation->methodLabel() }}</div>
                                <div class="tiny muted">{{ rupiah($confirmation->amount) }} · {{ $confirmation->statusLabel() }}</div>
                            </div>
                            @if ($confirmation->proofUrl())
                                <a href="{{ $confirmation->proofUrl() }}" target="_blank" class="btn btn--xs btn--outline">Bukti</a>
                            @endif
                        </div>
                    @empty
                        <p class="small muted mb-0">Belum ada konfirmasi pembayaran.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
@endsection
