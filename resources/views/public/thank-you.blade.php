@extends('layouts.app')

@section('title', 'Konfirmasi Pembayaran ' . $order->order_number . ' — ZYURA01 Store')

@section('content')
    @php
        $canSubmit = $order->status === \App\Models\Order::PENDING_PAYMENT
            || ($confirmation && $confirmation->isRejected());
        $methods = config('zyura.payment_methods');
        // Variabel yang di-pass oleh PembayaranController::thankYou.
        $qrisImage = $sellerQrisImage ?? null;
        $qrisPayload = $sellerQrisPayload ?? null;
        $fields = [];
    @endphp

    <div class="wrap page">
        <div class="stepper">
            <div class="step done"><i class="fa-solid fa-check"></i><span class="lbl">Keranjang</span></div>
            <div class="bar done"></div>
            <div class="step done"><i class="fa-solid fa-check"></i><span class="lbl">Pengiriman</span></div>
            <div class="bar {{ $order->paid_at ? 'done' : '' }}"></div>
            <div class="step {{ $order->paid_at ? 'done' : 'active' }}"><i>{{ $order->paid_at ? '✓' : '3' }}</i><span class="lbl">Pembayaran</span></div>
        </div>

        <div class="card mb-2">
            <div class="card__body row row--between">
                <div>
                    <span class="badge badge--success"><i class="fa-solid fa-circle-check"></i> Pesanan berhasil dibuat</span>
                    <h1 class="mt-2 mb-1" style="font-size:1.5rem;">Terima kasih, {{ $order->buyer?->name }}!</h1>
                    <p class="small muted mb-0">
                        Nomor pesanan <strong>{{ $order->order_number }}</strong> · {{ tanggal_waktu_id($order->created_at) }}
                    </p>
                </div>
                <div class="right">
                    <div class="tiny muted">Status pesanan</div>
                    <x-badge :label="$order->statusLabel()" :tone="$order->statusColor()" />
                    <div class="tiny muted mt-1">{{ $instructions }}</div>
                </div>
            </div>
        </div>

        <div class="grid-side">
            <div>
                @if ($confirmation)
                    <div class="card mb-2">
                        <div class="card__head">
                            <h2>Status konfirmasi pembayaran</h2>
                            <x-badge :label="$confirmation->statusLabel()" :tone="$confirmation->statusColor()" />
                        </div>
                        <div class="card__body">
                            <div class="grid grid-2">
                                <div>
                                    <div class="tiny muted">Metode</div>
                                    <div class="strong">{{ $confirmation->methodLabel() }}</div>
                                    <div class="tiny muted mt-1">Tujuan</div>
                                    <div class="small">{{ $confirmation->payment_destination ?: '-' }}</div>
                                    <div class="small">{{ $confirmation->destinationNumber() }}</div>
                                </div>
                                <div>
                                    <div class="tiny muted">Nominal</div>
                                    <div class="strong" style="color:var(--brand-700);">{{ rupiah($confirmation->amount) }}</div>
                                    <div class="tiny muted mt-1">Dikirim</div>
                                    <div class="small">{{ tanggal_waktu_id($confirmation->submitted_at ?? $confirmation->created_at) }}</div>
                                </div>
                            </div>

                            @if ($confirmation->isRejected())
                                <div class="flash flash--error mt-2 mb-0">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <div>
                                        <strong>Bukti ditolak.</strong> {{ $confirmation->rejection_reason }}
                                        <div class="tiny">Silakan kirim ulang bukti transfer yang benar di form bawah.</div>
                                    </div>
                                </div>
                            @elseif ($confirmation->isPending())
                                <div class="flash flash--warning mt-2 mb-0">
                                    <i class="fa-solid fa-hourglass-half"></i>
                                    <div>
                                        <strong>Menunggu verifikasi toko.</strong>
                                        Status akan diperbarui otomatis dan dikirim ke email <strong>{{ mask_email($order->buyer?->email) }}</strong>.
                                    </div>
                                </div>
                            @else
                                <div class="flash flash--success mt-2 mb-0">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <div>Pembayaran terverifikasi. Pesanan sekarang diproses.</div>
                                </div>
                            @endif

                            @if ($confirmation->proofUrl())
                                <a href="{{ $confirmation->proofUrl() }}" target="_blank" rel="noopener" class="btn btn--sm btn--outline mt-2">
                                    <i class="fa-solid fa-paperclip"></i> Bukti transfer
                                </a>
                            @endif
                            @if ($confirmation->proofUrl2())
                                <a href="{{ $confirmation->proofUrl2() }}" target="_blank" rel="noopener" class="btn btn--sm btn--outline mt-2">
                                    <i class="fa-solid fa-camera"></i> Screenshot pembayaran
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($canSubmit)
                    <div class="card">
                        <div class="card__head">
                            <h2>Pembayaran pesanan</h2>
                            <span class="badge badge--warning">Total {{ rupiah($order->total) }}</span>
                        </div>
                        <div class="card__body">
                            <form method="POST" action="{{ route('payment.submit', $order->order_number) }}" enctype="multipart/form-data" data-async data-pay-wizard>
                                @csrf

                                <div class="stepper" style="margin-bottom:16px;">
                                    <div class="step active" data-step-dot="1"><i>1</i><span class="lbl">Metode</span></div>
                                    <div class="bar" data-step-bar="1"></div>
                                    <div class="step" data-step-dot="2"><i>2</i><span class="lbl">Bayar</span></div>
                                    <div class="bar" data-step-bar="2"></div>
                                    <div class="step" data-step-dot="3"><i>3</i><span class="lbl">Bukti</span></div>
                                </div>

                                {{-- STEP 1: pilih metode --}}
                                <div data-pay-step="1">
                                    <p class="small muted">Pilih cara pembayaran. Rekening bank atau barcode merchant muncul di langkah berikutnya.</p>

                                    <div class="grid grid-3" style="gap:10px;">
                                        @foreach ($methods as $key => $method)
                                            <label style="cursor:pointer;border:1px solid var(--line);border-radius:12px;padding:12px;display:block;">
                                                <span class="row" style="gap:10px;align-items:flex-start;">
                                                    <input type="radio" name="method" value="{{ $key }}" data-method-radio @checked($loop->first) style="accent-color:var(--brand);margin-top:3px;">
                                                    <span class="grow">
                                                        <span class="strong" style="display:block;">
                                                            <i class="fa-solid {{ $method['icon'] }}"></i> {{ $method['label'] }}
                                                        </span>
                                                        <span class="tiny muted">
                                                            @if ($key === 'bank_transfer')
                                                                Transfer ke rekening penjual.
                                                            @elseif ($key === 'qris')
                                                                Scan barcode/QRIS merchant.
                                                            @else
                                                                Virtual Account e-wallet.
                                                            @endif
                                                        </span>
                                                    </span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>

                                    <div class="row row--between mt-2">
                                        <a class="btn btn--outline" href="{{ route('buyer.orders.show', $order->order_number) }}">Bayar nanti</a>
                                        <button class="btn" type="button" data-step-next>Lanjut <i class="fa-solid fa-arrow-right"></i></button>
                                    </div>
                                </div>

                                {{-- STEP 2: instruksi pembayaran (rekening / barcode merchant / VA) --}}
                                <div data-pay-step="2" hidden>
                                    <div class="money-box mb-2">
                                        <div class="tiny muted">Nominal yang harus dibayar</div>
                                        <div class="money-row total"><span>Total</span><span>{{ rupiah($order->total) }}</span></div>
                                    </div>

                                    <div data-method-panel="bank_transfer">
                                        <h3 style="font-size:1rem;margin-bottom:8px;"><i class="fa-solid fa-building-columns"></i> Transfer Bank</h3>
                                        @if ($banks->isEmpty())
                                            <div class="flash flash--warning mb-0">
                                                <i class="fa-solid fa-circle-exclamation"></i>
                                                <div>Toko belum menambahkan rekening bank. Pilih QRIS/e-wallet atau hubungi toko.</div>
                                            </div>
                                        @else
                                            <div class="stack-sm">
                                                @foreach ($banks as $bank)
                                                    <label class="list-item" style="cursor:pointer;">
                                                        <input type="radio" name="bank_account_id" value="{{ $bank->id }}"
                                                               data-label="{{ $bank->bank_name }} · {{ $bank->account_number }} a.n. {{ $bank->account_holder }}"
                                                               @checked($loop->first) style="accent-color:var(--brand);">
                                                        <span class="grow">
                                                            <span class="strong">{{ $bank->bank_name }} · {{ $bank->account_number }}</span>
                                                            <span class="tiny muted" style="display:block;">a.n. {{ $bank->account_holder }}</span>
                                                        </span>
                                                        <button type="button" class="btn btn--xs btn--outline" data-copy="{{ $bank->account_number }}">Salin</button>
                                                    </label>
                                                @endforeach
                                            </div>
                                            <p class="tiny muted mt-1 mb-0">Transfer tepat sebesar nominal di atas, lalu lanjut untuk mengunggah bukti.</p>
                                        @endif
                                    </div>

                                    <div data-method-panel="qris" hidden>
                                        <h3 style="font-size:1rem;margin-bottom:8px;"><i class="fa-solid fa-qrcode"></i> QRIS Merchant</h3>

                                        @if ($qrisImage)
                                            <div class="mb-1">
                                                <div class="tiny muted mb-1">Barcode merchant {{ $order->bakulUser?->bakulProfile?->store_name }}</div>
                                                <img src="{{ asset('storage/' . $qrisImage) }}" alt="Barcode QRIS merchant"
                                                     style="width:220px;max-width:100%;border:1px solid var(--line);border-radius:12px;background:#fff;padding:8px;">
                                            </div>
                                        @endif

                                        @if ($qrisPayload)
                                            <div class="qris-box" data-qris="{{ $qrisPayload }}">
                                                <div class="qris-canvas" data-qris-canvas></div>
                                                <div class="row">
                                                    <button type="button" class="btn btn--sm btn--outline" data-qris-download data-name="qris-{{ $order->order_number }}.png">
                                                        <i class="fa-solid fa-download"></i> Unduh QRIS
                                                    </button>
                                                    <span class="badge badge--brand">Nominal {{ rupiah($order->total) }}</span>
                                                </div>
                                            </div>
                                        @endif

                                        @if (! $qrisImage && ! $qrisPayload)
                                            <div class="flash flash--warning mb-0">
                                                <i class="fa-solid fa-circle-exclamation"></i>
                                                <div>QRIS merchant belum diatur toko. Pilih transfer bank atau e-wallet.</div>
                                            </div>
                                        @endif

                                        <p class="tiny muted mt-1 mb-0">Scan barcode merchant dengan aplikasi bank/e-wallet, pastikan nominal {{ rupiah($order->total) }}.</p>
                                    </div>

                                    <div data-method-panel="ewallet" hidden>
                                        <h3 style="font-size:1rem;margin-bottom:8px;"><i class="fa-solid fa-wallet"></i> E-Wallet (Virtual Account)</h3>
                                        <div class="stack-sm">
                                            @foreach ($ewallets as $key => $wallet)
                                                <label class="list-item" style="cursor:pointer;">
                                                    <input type="radio" name="ewallet" value="{{ $key }}"
                                                           data-label="{{ $wallet['label'] }} · VA {{ $vaNumbers[$key] ?? '-' }}"
                                                           @checked($loop->first) style="accent-color:var(--brand);">
                                                    <span class="grow">
                                                        <span class="strong">{{ $wallet['label'] }}</span>
                                                        <span class="tiny muted" style="display:block;">VA {{ $vaNumbers[$key] ?? '-' }}</span>
                                                    </span>
                                                    <button type="button" class="btn btn--xs btn--outline" data-copy="{{ $vaNumbers[$key] ?? '' }}">Salin VA</button>
                                                </label>
                                            @endforeach
                                        </div>
                                        <p class="tiny muted mt-1 mb-0">Nomor HP toko diubah menjadi Virtual Account — bisa ditransfer lewat m-banking atau ATM.</p>
                                    </div>

                                    <div class="row row--between mt-2">
                                        <button class="btn btn--outline" type="button" data-step-prev><i class="fa-solid fa-arrow-left"></i> Kembali</button>
                                        <button class="btn" type="button" data-step-next>Lanjut konfirmasi bukti <i class="fa-solid fa-arrow-right"></i></button>
                                    </div>
                                </div>

                                {{-- STEP 3: konfirmasi bukti bayar + finish --}}
                                <div data-pay-step="3" hidden>
                                    <div class="card mb-2" style="box-shadow:none;">
                                        <div class="card__body">
                                            <div class="money-row"><span>Metode</span><strong data-summary-method>-</strong></div>
                                            <div class="money-row"><span>Tujuan</span><strong data-summary-destination>-</strong></div>
                                            <div class="money-row"><span>Produk (etalase)</span><strong>{{ rupiah($order->subtotal) }}</strong></div>
                                            <div class="money-row"><span>Ongkir ({{ $order->courier }})</span><strong>{{ rupiah($order->shipping_cost) }}</strong></div>
                                            <div class="money-row"><span>Biaya layanan admin</span><strong>{{ rupiah($order->platform_fee) }}</strong></div>
                                            <div class="money-row total"><span>Total dibayar</span><span>{{ rupiah($order->total) }}</span></div>
                                            <p class="tiny muted mb-0">Biaya layanan admin Rp 500–Rp 5.000, dihitung dari produk + ongkir. Tidak ada biaya lain di luar rincian ini.</p>
                                        </div>
                                    </div>

                                    <div class="form-grid">
                                        @foreach ($fields as $field)
                                            @continue($field['type'] === 'file')
                                            <div class="field {{ in_array($field['type'], ['textarea'], true) ? 'field--full' : '' }}">
                                                <label for="f-{{ $field['key'] }}">{{ $field['label'] }} @if ($field['required'])<span style="color:var(--red)">*</span>@endif</label>

                                                @if ($field['type'] === 'textarea')
                                                    <textarea id="f-{{ $field['key'] }}" name="{{ $field['key'] }}" @required($field['required'])>{{ old($field['key']) }}</textarea>
                                                @elseif ($field['type'] === 'number')
                                                    <input id="f-{{ $field['key'] }}" type="number" inputmode="numeric" name="{{ $field['key'] }}"
                                                           value="{{ old($field['key'], $field['key'] === 'amount' ? (int) $order->total : '') }}"
                                                           min="1" @required($field['required'])>
                                                @elseif ($field['type'] === 'select')
                                                    <select id="f-{{ $field['key'] }}" name="{{ $field['key'] }}">
                                                        <option value="">Pilih…</option>
                                                    </select>
                                                @else
                                                    <input id="f-{{ $field['key'] }}" type="{{ $field['type'] }}" name="{{ $field['key'] }}"
                                                           value="{{ old($field['key']) }}" @required($field['required'])>
                                                @endif
                                            </div>
                                        @endforeach

                                        <div class="field field--full">
                                            <label for="proof_file">Bukti transfer <span style="color:var(--red)">*</span></label>
                                            <input id="proof_file" type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf" required>
                                            <div class="field__hint">JPG, PNG, atau PDF maksimal 4 MB. Bukti harus asli dan tidak diedit.</div>
                                        </div>

                                        <div class="field field--full">
                                            <label for="proof_file_2">Screenshot setelah pembayaran <span style="color:var(--red)">*</span></label>
                                            <input id="proof_file_2" type="file" name="proof_file_2" accept=".jpg,.jpeg,.png,.pdf" required>
                                            <div class="field__hint">Unggah screenshot bukti transaksi dari aplikasi bank/e-wallet. Kedua bukti wajib ada agar bisa menyelesaikan pembayaran.</div>
                                        </div>
                                    </div>

                                    <div class="field field--full mt-1">
                                        <label for="buyer_statement">Pernyataan akhir <span style="color:var(--red)">*</span></label>
                                        <textarea id="buyer_statement" name="buyer_statement" required maxlength="500" placeholder="Contoh: Saya sudah mentransfer sesuai nominal dan bukti yang saya unggah adalah asli.">{{ old('buyer_statement') }}</textarea>
                                        <div class="field__hint">Wajib diisi. Data palsu atau manipulasi harga dapat melanggar hukum yang berlaku di Indonesia.</div>
                                    </div>

                                    <label class="check mt-2">
                                        <input type="checkbox" required>
                                        <span class="tiny">Saya menyatakan nominal, tujuan, dan kedua bukti pembayaran sudah benar. Saya memahami verifikasi dilakukan manual oleh penjual.</span>
                                    </label>

                                    <div class="row row--between mt-2">
                                        <button class="btn btn--outline" type="button" data-step-prev><i class="fa-solid fa-arrow-left"></i> Kembali</button>
                                        <button class="btn btn--lg" type="submit">
                                            <i class="fa-solid fa-flag-checkered"></i> Finish &amp; kirim konfirmasi
                                        </button>
                                    </div>

                                    <p class="tiny muted center mt-1 mb-0">
                                        Setelah finish, pembayaran menunggu verifikasi penjual. Pesanan belum bisa dikirim sampai pembayaran diverifikasi.
                                    </p>
                                </div>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="card">
                        <div class="card__body">
                            <div class="flash flash--success mb-0">
                                <i class="fa-solid fa-circle-check"></i>
                                <div>
                                    <strong>Pembayaran sudah diproses.</strong>
                                    Pantau status pesanan di <a href="{{ route('buyer.orders.show', $order->order_number) }}" style="text-decoration:underline;">detail pesanan</a>.
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <aside>
                <div class="card mb-2">
                    <div class="card__head"><h2 style="font-size:1rem;">Ringkasan pesanan</h2></div>
                    <div class="card__body">
                        <div class="money-row"><span>Subtotal</span><strong>{{ rupiah($order->subtotal) }}</strong></div>
                        <div class="money-row"><span>Ongkir ({{ $order->courier }})</span><strong>{{ rupiah($order->shipping_cost) }}</strong></div>
                        <div class="money-row"><span>Biaya layanan</span><strong>{{ rupiah($order->platform_fee) }}</strong></div>
                        <div class="money-row total"><span>Total</span><span>{{ rupiah($order->total) }}</span></div>

                        <div class="divider"></div>
                        <div class="tiny muted">Dikirim ke</div>
                        <div class="small strong">{{ $order->shipping_address['recipient_name'] ?? '-' }}</div>
                        <div class="tiny muted">{{ $order->shipping_address['phone'] ?? '' }}</div>
                        <div class="tiny muted">
                            {{ $order->shipping_address['address'] ?? '' }},
                            {{ $order->shipping_address['city'] ?? '' }}
                        </div>

                        <a href="{{ route('buyer.orders.show', $order->order_number) }}" class="btn btn--sm btn--outline btn--block mt-2">
                            Detail pesanan
                        </a>
                    </div>
                </div>

                <div class="card">
                    <div class="card__head"><h2 style="font-size:1rem;">Produk</h2></div>
                    <div class="card__body">
                        @foreach ($order->items as $item)
                            <div class="list-item mb-1">
                                <img class="thumb" src="{{ $item->product_image }}" alt="{{ $item->product_name }}" loading="lazy">
                                <div class="grow">
                                    <div class="small strong">{{ $item->product_name }}</div>
                                    <div class="tiny muted">{{ $item->quantity }} × {{ rupiah($item->sell_price_snapshot) }}</div>
                                </div>
                                <strong class="tiny">{{ rupiah($item->subtotal) }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-pay-wizard]').forEach(function (form) {
            var steps = form.querySelectorAll('[data-pay-step]');
            var dots = form.querySelectorAll('[data-step-dot]');
            var bars = form.querySelectorAll('[data-step-bar]');
            var panels = form.querySelectorAll('[data-method-panel]');
            var current = 1;

            function selectedMethod() {
                var radio = form.querySelector('input[name="method"]:checked');
                return radio ? radio.value : null;
            }

            function labelFor(name) {
                var radio = form.querySelector('input[name="' + name + '"]:checked');
                if (!radio) return '-';
                return radio.getAttribute('data-label') || radio.value;
            }

            function syncPanels() {
                var method = selectedMethod();
                panels.forEach(function (panel) {
                    panel.hidden = panel.getAttribute('data-method-panel') !== method;
                });
            }

            function syncSummary() {
                var method = selectedMethod();
                var names = { bank_transfer: 'Transfer Bank', qris: 'QRIS Merchant', ewallet: 'E-Wallet (VA)' };
                var destination = '-';

                if (method === 'bank_transfer') {
                    destination = labelFor('bank_account_id');
                } else if (method === 'qris') {
                    destination = 'Scan barcode/QRIS merchant';
                } else if (method === 'ewallet') {
                    destination = labelFor('ewallet');
                }

                var methodEl = form.querySelector('[data-summary-method]');
                var destEl = form.querySelector('[data-summary-destination]');
                if (methodEl) methodEl.textContent = names[method] || '-';
                if (destEl) destEl.textContent = destination;
            }

            function render() {
                steps.forEach(function (step) {
                    step.hidden = step.getAttribute('data-pay-step') !== String(current);
                });
                dots.forEach(function (dot) {
                    dot.classList.toggle('active', dot.getAttribute('data-step-dot') === String(current));
                    dot.classList.toggle('done', Number(dot.getAttribute('data-step-dot')) < current);
                });
                bars.forEach(function (bar) {
                    bar.classList.toggle('done', Number(bar.getAttribute('data-step-bar')) < current);
                });

                if (current === 2) syncPanels();
                if (current === 3) syncSummary();
            }

            form.querySelectorAll('[data-step-next]').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (current === 1 && !selectedMethod()) {
                        alert('Pilih metode pembayaran dulu.');
                        return;
                    }

                    if (current === 2) {
                        var method = selectedMethod();

                        if (method === 'bank_transfer') {
                            var bankRadios = form.querySelectorAll('input[name="bank_account_id"]');
                            if (bankRadios.length && !form.querySelector('input[name="bank_account_id"]:checked')) {
                                alert('Pilih rekening tujuan transfer dulu.');
                                return;
                            }
                            if (!bankRadios.length) {
                                alert('Toko belum menambahkan rekening bank. Pilih QRIS atau e-wallet.');
                                return;
                            }
                        }

                        if (method === 'qris' && !form.querySelector('[data-method-panel="qris"] [data-qris], [data-method-panel="qris"] img')) {
                            alert('QRIS merchant belum tersedia. Pilih transfer bank atau e-wallet.');
                            return;
                        }
                    }

                    if (current < 3) {
                        current += 1;
                        render();
                    }
                });
            });

            form.querySelectorAll('[data-step-prev]').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (current > 1) {
                        current -= 1;
                        render();
                    }
                });
            });

            form.addEventListener('change', function (event) {
                if (event.target.matches('[data-method-radio]') || event.target.name === 'bank_account_id' || event.target.name === 'ewallet') {
                    syncPanels();
                    syncSummary();
                }
            });

            syncPanels();
            syncSummary();
            render();
        });
    </script>
@endsection
