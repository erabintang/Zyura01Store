@extends('layouts.panel')

@section('title', 'Etalase Bakul')
@section('heading', 'Etalase Saya')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('bakul.etalase.index')"
                search-placeholder="Nama produk…"
                :fields="[
                    ['name' => 'status', 'label' => 'Tampil', 'options' => ['tampil' => 'Tampil di etalase', 'sembunyi' => 'Disembunyikan']],
                    ['name' => 'mitra', 'label' => 'Mitra', 'options' => $mitra->mapWithKeys(fn ($p) => [$p->umkmProfile?->slug => $p->umkmProfile?->business_name])->filter()->all()],
                ]"
            />
        </div>
    </div>

    @if ($items->isEmpty())
        <x-empty title="Etalase masih kosong" text="Ajukan kemitraan, minta distribusi stok, lalu aktifkan produk." icon="fa-store" :action="route('bakul.partnerships.create')" action-label="Cari Mitra" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Produk</th><th>Mitra</th><th class="num">Stok</th><th>Opsi harga</th><th>Tampil</th><th></th></tr></thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td>
                                <div class="row" style="gap:8px;">
                                    <img class="thumb" style="width:42px;height:42px;" src="{{ $item->product?->imageUrl() }}" alt="{{ $item->product?->name }}" loading="lazy">
                                    <div>
                                        <div class="strong">{{ Str::limit($item->product?->name, 40) }}</div>
                                        <div class="tiny muted">{{ $item->product?->category?->name }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="tiny">{{ $item->partnership?->umkmProfile?->business_name }}</td>
                            <td class="num">{{ $item->stock_available }}</td>
                            <td>
                                <form method="POST" action="{{ route('bakul.etalase.price', $item->id) }}" class="row" style="gap:4px;" data-async>
                                    @csrf
                                    @method('PUT')
                                    <select name="price_option_id" style="min-width:190px;padding:6px;font-size:12px;" aria-label="Opsi harga {{ $item->product?->name }}">
                                        @foreach ($item->product?->priceOptions?->where('is_active', true) ?? collect() as $option)
                                            <option value="{{ $option->id }}" @selected($item->price_option_id === $option->id)>
                                                {{ $option->label }} — {{ rupiah($option->sell_price) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn--xs btn--outline" type="submit">Simpan</button>
                                </form>
                                <div class="tiny muted mt-1">
                                    Harga jual sekarang: <strong>{{ rupiah($item->sellPrice()) }}</strong>
                                </div>
                            </td>
                            <td><x-badge :label="$item->is_listed ? 'Tampil' : 'Sembunyi'" :tone="$item->is_listed ? 'success' : 'muted'" /></td>
                            <td class="right">
                                <div class="stack-sm">
                                    <form method="POST" action="{{ route('bakul.etalase.toggle', $item->id) }}" data-async>
                                        @csrf
                                        <button class="btn btn--xs" type="submit">{{ $item->is_listed ? 'Sembunyikan' : 'Tampilkan' }}</button>
                                    </form>
                                    <a class="btn btn--xs btn--outline" href="{{ route('bakul.etalase.wa', $item->id) }}">
                                        <i class="fa-brands fa-whatsapp"></i> Status WA
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $items->links() }}
    @endif
@endsection
