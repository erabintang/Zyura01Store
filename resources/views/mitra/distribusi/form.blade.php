@extends('layouts.panel')

@section('title', 'Catat Distribusi')
@section('heading', 'Catat Distribusi Stok')

@section('content')
    <div class="grid-side">
        <div class="card">
            <div class="card__head"><h2>Penyerahan stok ke Bakul</h2></div>
            <div class="card__body">
                <form method="POST" action="{{ route('mitra.distributions.store') }}" data-async>
                    @csrf

                    <div class="field">
                        <label for="partnership_id">Bakul tujuan</label>
                        <select id="partnership_id" name="partnership_id" required>
                            <option value="">Pilih Bakul aktif</option>
                            @foreach ($partnerships as $partnership)
                                <option value="{{ $partnership->id }}" @selected(old('partnership_id') == $partnership->id)>
                                    {{ $partnership->bakulUser?->bakulProfile?->store_name ?? $partnership->bakulUser?->name }}
                                </option>
                            @endforeach
                        </select>
                        @if ($partnerships->isEmpty())
                            <div class="field__hint">Belum ada kemitraan aktif. Setujui permohonan dan tunggu Bakul menandatangani perjanjian.</div>
                        @endif
                    </div>

                    <div class="field">
                        <label for="product_id">Produk</label>
                        <select id="product_id" name="product_id" required
                                data-price-product="{{ url('/mitra/distribusi/opsi-harga') }}">
                            <option value="">Pilih produk</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>
                                    {{ $product->name }} — stok {{ $product->stock_mitra }}
                                </option>
                            @endforeach
                        </select>
                        <div class="field__hint" data-price-stock></div>
                    </div>

                    <div class="field">
                        <label for="price_option_id">Opsi harga yang ditetapkan</label>
                        <select id="price_option_id" name="price_option_id" required data-price-target>
                            <option value="">Pilih produk dulu</option>
                        </select>
                        <div class="field__hint">Bakul hanya bisa menjual dengan salah satu opsi ini.</div>
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="quantity">Jumlah diserahkan</label>
                            <input id="quantity" type="number" name="quantity" min="1" value="{{ old('quantity', 1) }}" required>
                        </div>
                        <div class="field">
                            <label for="notes">Catatan</label>
                            <input id="notes" type="text" name="notes" value="{{ old('notes') }}" maxlength="300">
                        </div>
                    </div>

                    <button class="btn" type="submit"><i class="fa-solid fa-truck-ramp-box"></i> Simpan distribusi</button>
                </form>
            </div>
        </div>

        <aside>
            <div class="card">
                <div class="card__body">
                    <h3 style="font-size:1rem;">Bagaimana stok dihitung?</h3>
                    <ul class="small muted" style="padding-left:18px;">
                        <li>Stok Mitra berkurang sejumlah distribusi.</li>
                        <li>Stok Bakul bertambah dan tercatat di etalase.</li>
                        <li>Setiap mutasi masuk ke <code>stock_movements</code>.</li>
                        <li>Stok tidak boleh minus — transaksi dibatalkan jika tidak cukup.</li>
                    </ul>
                </div>
            </div>
        </aside>
    </div>
@endsection
