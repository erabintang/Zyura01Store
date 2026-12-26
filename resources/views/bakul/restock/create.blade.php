@extends('layouts.panel')

@section('title', 'Minta Restock')
@section('heading', 'Form Permintaan Restock')

@section('content')
    <div class="card" style="max-width:760px;">
        <div class="card__head">
            <div>
                <h2 style="font-size:1rem;margin:0;">Minta stok ke Mitra</h2>
                <span class="tiny muted">Mitra mengirim barang setelah permintaan disetujui.</span>
            </div>
            <a href="{{ route('bakul.restock.index') }}" class="btn btn--sm btn--outline">Kembali</a>
        </div>

        <div class="card__body">
            @if ($errors->any())
                <div class="flash flash--danger mb-2">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('bakul.restock.store') }}" id="restock-form">
                @csrf

                <div class="field">
                    <label for="partnership_id">Mitra pemasok</label>
                    <select id="partnership_id" name="partnership_id" required>
                        <option value="">— pilih Mitra —</option>
                        @foreach ($partnerships as $p)
                            <option value="{{ $p->id }}" @selected(old('partnership_id') == $p->id)>
                                {{ $p->umkmProfile?->business_name }}
                                @if (($due[$p->id] ?? 0) > 0)
                                    (setoran belum lunas: {{ rupiah($due[$p->id]) }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="product_id">Produk</label>
                    <select id="product_id" name="product_id" required disabled>
                        <option value="">— pilih Mitra dulu —</option>
                    </select>
                </div>

                <div class="field">
                    <label for="price_option_id">Opsi harga dari Mitra</label>
                    <select id="price_option_id" name="price_option_id" disabled>
                        <option value="">— pilih produk dulu —</option>
                    </select>
                    <span class="tiny muted">Harga jual yang boleh kamu pakai di etalase.</span>
                </div>

                <div class="field">
                    <label for="quantity">Jumlah yang diminta</label>
                    <input id="quantity" type="number" name="quantity" min="1" max="100000" value="{{ old('quantity', 1) }}" required>
                </div>

                <div class="field">
                    <label for="notes">Catatan untuk Mitra (opsional)</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="300" placeholder="Contoh: minta dikirim minggu ini">{{ old('notes') }}</textarea>
                </div>

                <div class="flash flash--info mb-2" id="cost-note">
                    <i class="fa-solid fa-calculator"></i>
                    <div>
                        Model titip jual: tidak ada pembayaran di muka. Nilai dasar yang disetor hanya untuk barang yang terjual: <strong id="cost-value">Rp 0</strong>
                    </div>
                </div>

                <button class="btn" type="submit"><i class="fa-solid fa-paper-plane"></i> Kirim permintaan</button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
        const ITEMS = @json($items);
        const partnershipSelect = document.getElementById('partnership_id');
        const productSelect = document.getElementById('product_id');
        const optionSelect = document.getElementById('price_option_id');
        const qtyInput = document.getElementById('quantity');
        const costValue = document.getElementById('cost-value');
        let currentItem = null;

        function rupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        }

        function updateCost() {
            const qty = Number(qtyInput.value || 0);
            costValue.textContent = rupiah((currentItem?.cost || 0) * qty);
        }

        function fillProducts() {
            const partnershipId = Number(partnershipSelect.value || 0);
            productSelect.innerHTML = '<option value="">— pilih produk —</option>';
            optionSelect.innerHTML = '<option value="">— pilih produk dulu —</option>';
            optionSelect.disabled = true;
            currentItem = null;
            updateCost();

            const products = ITEMS.filter(item => item.partnership_id === partnershipId);

            productSelect.disabled = products.length === 0;
            if (products.length === 0) {
                productSelect.innerHTML = '<option value="">Tidak ada produk tersedia</option>';
                return;
            }

            products.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = `${item.name} — stok Mitra ${item.stock_mitra} pcs`;
                productSelect.appendChild(option);
            });
        }

        function fillOptions() {
            const productId = Number(productSelect.value || 0);
            currentItem = ITEMS.find(item => item.id === productId) || null;

            optionSelect.innerHTML = '<option value="">— pilih opsi harga —</option>';
            optionSelect.disabled = !currentItem;

            currentItem?.options.forEach(opt => {
                const option = document.createElement('option');
                option.value = opt.id;
                option.textContent = `${opt.label} — ${rupiah(opt.sell_price)}`;
                optionSelect.appendChild(option);
            });

            if (currentItem?.options.length === 1) {
                optionSelect.value = currentItem.options[0].id;
            }

            updateCost();
        }

        partnershipSelect.addEventListener('change', fillProducts);
        productSelect.addEventListener('change', fillOptions);
        qtyInput.addEventListener('input', updateCost);
        })();
    </script>
@endpush
