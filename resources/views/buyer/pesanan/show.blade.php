@extends('layouts.panel')

@section('title', 'Pesanan ' . $order->order_number)
@section('heading', 'Detail Pesanan')

@section('content')
    @php($step = $order->progressStep())

    <div class="card mb-2">
        <div class="card__body">
            <div class="row row--between mb-2">
                <div>
                    <div class="badge badge--brand">#{{ $order->order_number }}</div>
                    <h2 style="font-size:1.3rem;margin:8px 0 2px;">{{ $order->statusLabel() }}</h2>
                    <div class="tiny muted">Dibuat {{ tanggal_waktu_id($order->created_at) }} · {{ $order->items->sum('quantity') }} barang</div>
                </div>
                <div class="right">
                    <div class="tiny muted">Total tagihan</div>
                    <div class="strong" style="font-size:1.2rem;color:var(--brand-700);">{{ rupiah($order->total) }}</div>
                    @if ($order->status === \App\Models\Order::PENDING_PAYMENT)
                        <a href="{{ route('payment.thank-you', $order->order_number) }}" class="btn btn--sm mt-1">Konfirmasi bayar</a>
                    @endif
                </div>
            </div>

            @if ($order->status !== \App\Models\Order::CANCELLED)
                <div class="stepper">
                    @foreach (['Dibuat', 'Dibayar', 'Dikirim', 'Selesai'] as $index => $label)
                        <div class="step {{ $step >= $index + 1 ? 'done' : '' }} {{ $step === $index + 1 ? 'active' : '' }}">
                            <i>{{ $step > $index + 1 ? '✓' : $index + 1 }}</i><span class="lbl">{{ $label }}</span>
                        </div>
                        @if (! $loop->last)<div class="bar {{ $step > $index + 1 ? 'done' : '' }}"></div>@endif
                    @endforeach
                </div>
            @endif

            @if ($order->tracking_number)
                <div class="money-box">
                    <div class="row row--between">
                        <div>
                            <div class="tiny muted">Nomor resi ({{ $order->courier }})</div>
                            <div class="copyline mt-1"><code>{{ $order->tracking_number }}</code>
                                <button class="btn btn--xs btn--outline" type="button" data-copy="{{ $order->tracking_number }}">Salin</button>
                            </div>
                        </div>
                        <div class="tiny muted">Paket {{ $order->shipped_at ? 'dikirim ' . tanggal_id($order->shipped_at) : 'menunggu dikirim' }}</div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head"><h2>Produk</h2><span class="tiny muted">{{ $order->bakulUser?->bakulProfile?->store_name }}</span></div>
                <div class="card__body">
                    @foreach ($order->items as $item)
                        <div class="list-item mb-1">
                            <img class="thumb" src="{{ $item->product_image }}" alt="{{ $item->product_name }}" loading="lazy">
                            <div class="grow">
                                <div class="small strong">{{ $item->product_name }}</div>
                                <div class="tiny muted">{{ $item->quantity }} × {{ rupiah($item->sell_price_snapshot) }}</div>
                            </div>
                            <div class="right">
                                <strong class="small">{{ rupiah($item->subtotal) }}</strong>
                                @if ($order->canReview())
                                    <details class="reveal mt-1">
                                        <summary class="tiny">Beri ulasan</summary>
                                        <form method="POST" action="{{ route('buyer.orders.review', $order->order_number) }}" class="stack-sm">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $item->product_id }}">
                                            <select name="rating" aria-label="Rating">
                                                @for ($i = 5; $i >= 1; $i--)
                                                    <option value="{{ $i }}">{{ $i }} bintang</option>
                                                @endfor
                                            </select>
                                            <textarea name="comment" placeholder="Ceritakan rasa & pengalamanmu…" style="min-height:60px;"></textarea>
                                            <button class="btn btn--xs btn--cocoa" type="submit">Kirim</button>
                                        </form>
                                    </details>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card mb-2">
                <div class="card__head"><h2>Riwayat status</h2></div>
                <div class="card__body">
                    <div class="timeline">
                        @foreach ($order->histories as $history)
                            <div class="timeline__item {{ $loop->first ? '' : 'is-muted' }}">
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

            <div class="card">
                <div class="card__head"><h2>Konfirmasi pembayaran</h2></div>
                <div class="card__body">
                    @forelse ($order->paymentConfirmations as $confirmation)
                        <div class="list-item mb-1">
                            <i class="fa-solid {{ config('zyura.payment_methods.' . $confirmation->payment_method . '.icon', 'fa-receipt') }}" style="color:var(--brand)"></i>
                            <div class="grow">
                                <div class="small strong">{{ $confirmation->methodLabel() }} · {{ rupiah($confirmation->amount) }}</div>
                                <div class="tiny muted">
                                    {{ $confirmation->payment_destination }} {{ $confirmation->destinationNumber() }}
                                    · {{ tanggal_waktu_id($confirmation->submitted_at ?? $confirmation->created_at) }}
                                </div>
                                @if ($confirmation->rejection_reason)
                                    <div class="tiny" style="color:var(--red)">{{ $confirmation->rejection_reason }}</div>
                                @endif
                            </div>
                            <div class="right">
                                <x-badge :label="$confirmation->statusLabel()" :tone="$confirmation->statusColor()" />
                                @if ($confirmation->proofUrl())
                                    <a href="{{ $confirmation->proofUrl() }}" target="_blank" class="tiny" style="display:block;margin-top:4px;">Lihat bukti</a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="small muted mb-0">Belum ada bukti pembayaran.
                            <a href="{{ route('payment.thank-you', $order->order_number) }}" style="color:var(--brand-700);font-weight:700;">Kirim sekarang</a>.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>

        <aside>
            <div class="card mb-2">
                <div class="card__head"><h2 style="font-size:1rem;">Ringkasan</h2></div>
                <div class="card__body">
                    <div class="money-row"><span>Subtotal</span><strong>{{ rupiah($order->subtotal) }}</strong></div>
                    <div class="money-row"><span>Ongkir</span><strong>{{ rupiah($order->shipping_cost) }}</strong></div>
                    <div class="money-row"><span>Biaya layanan</span><strong>{{ rupiah($order->platform_fee) }}</strong></div>
                    <div class="money-row total"><span>Total</span><span>{{ rupiah($order->total) }}</span></div>
                </div>
            </div>

            <div class="card mb-2">
                <div class="card__head"><h2 style="font-size:1rem;">Pengiriman</h2></div>
                <div class="card__body small">
                    <div class="strong">{{ $order->shipping_address['recipient_name'] ?? '-' }}</div>
                    <div class="tiny muted">{{ $order->shipping_address['phone'] ?? '' }}</div>
                    <div class="tiny muted">{{ $order->shipping_address['address'] ?? '' }}</div>
                    <div class="tiny muted">
                        {{ $order->shipping_address['district'] ?? '' }} {{ $order->shipping_address['city'] ?? '' }}
                        {{ $order->shipping_address['postal_code'] ?? '' }}
                    </div>
                    <hr>
                    <div class="tiny muted">Mitra: {{ $order->umkmProfile?->business_name }}</div>
                </div>
            </div>

            <div class="card">
                <div class="card__body stack-sm">
                    @if ($order->canBuyerCancel())
                        <form method="POST" action="{{ route('buyer.orders.cancel', $order->order_number) }}" data-async data-confirm="Batalkan pesanan ini?">
                            @csrf
                            <input type="hidden" name="reason" value="Dibatalkan pembeli">
                            <button class="btn btn--sm btn--outline btn--block" type="submit">Batalkan pesanan</button>
                        </form>
                    @endif

                    @if ($order->status === \App\Models\Order::SHIPPED)
                        <form method="POST" action="{{ route('buyer.orders.complete', $order->order_number) }}" data-async data-confirm="Tandai pesanan sudah diterima?">
                            @csrf
                            <button class="btn btn--sm btn--success btn--block" type="submit">Pesanan sudah diterima</button>
                        </form>
                    @endif

                    <a href="{{ route('catalog.index') }}" class="btn btn--sm btn--outline btn--block">Belanja lagi</a>
                </div>
            </div>
        </aside>
    </div>
@endsection
