@extends('layouts.app')

@php
    $query = request()->query();
    $activeCategory = $activeCategory ?? null;
    $activeSub = $filters['sub'] ?? null;
@endphp

@section('title', ($activeCategory ? $activeCategory->name.' — ' : '').'Katalog Produk | SMEXPO')

@section('content')
    <div class="container">
        <nav class="crumbs" aria-label="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <i class="fa-solid fa-chevron-right"></i>
            <a href="{{ route('products.index') }}">Produk</a>
            @if ($activeCategory)
                <i class="fa-solid fa-chevron-right"></i>
                <span>{{ $activeCategory->name }}</span>
            @endif
        </nav>

        <div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
            <div>
                <h1 class="page-title">
                    @if (request('q'))
                        Hasil pencarian "{{ request('q') }}"
                    @elseif ($activeCategory)
                        {{ $activeCategory->name }}
                    @elseif (! empty($filters['hampers']))
                        Hampers Lebaran
                    @else
                        Semua Produk UMKM
                    @endif
                </h1>
                <p class="page-desc">Temukan produk asli Indonesia dari UMKM binaan Pertamina.</p>
            </div>
            <span class="result-count">{{ number_format($products->total(), 0, ',', '.') }} produk ditemukan</span>
        </div>

        <div class="row g-3 g-lg-4 mt-1">
            {{-- ======================= FILTER ======================= --}}
            <aside class="col-lg-3">
                <div class="filter-card mb-3">
                    <div class="filter-title">
                        Kategori
                        @if (request('category') || request('sub'))
                            <a href="{{ route('products.index', $query === [] ? [] : array_diff_key($query, ['category' => 1, 'sub' => 1, 'page' => 1])) }}"
                               class="text-muted-sm" style="font-weight:500;">Reset</a>
                        @endif
                    </div>
                    <ul class="filter-list">
                        <li>
                            <a href="{{ route('products.index', array_diff_key($query, ['category' => 1, 'sub' => 1, 'page' => 1])) }}"
                               class="{{ ! request('category') ? 'active' : '' }}">
                                Semua Kategori
                            </a>
                        </li>
                        @foreach ($categories as $category)
                            <li>
                                <a href="{{ route('products.index', array_merge($query, ['category' => $category->slug, 'sub' => null, 'page' => null])) }}"
                                   class="{{ request('category') === $category->slug && ! $activeSub ? 'active' : '' }}">
                                    {{ $category->name }}
                                    <span>{{ $category->products_count }}</span>
                                </a>
                            </li>
                            @if ($activeCategory && $activeCategory->id === $category->id)
                                @foreach ($category->children as $child)
                                    <li>
                                        <a href="{{ route('products.index', array_merge($query, ['category' => $category->slug, 'sub' => $child->slug, 'page' => null])) }}"
                                           class="child {{ $activeSub === $child->slug ? 'active' : '' }}">
                                            {{ $child->name }}
                                            <span>{{ $child->products_count }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            @endif
                        @endforeach
                    </ul>
                </div>

                <div class="filter-card mb-3">
                    <div class="filter-title">Lokasi</div>
                    <form method="GET" action="{{ route('products.index') }}">
                        @foreach (array_diff_key($query, ['province' => 1, 'city' => 1, 'page' => 1]) as $key => $value)
                            @if (! is_array($value))
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endif
                        @endforeach
                        <label class="form-label">Provinsi</label>
                        <select name="province" class="form-select form-select-sm mb-2" data-province-select>
                            <option value="">Semua Provinsi</option>
                            @foreach (array_keys($provinces) as $province)
                                <option value="{{ $province }}" @selected(request('province') === $province)>{{ $province }}</option>
                            @endforeach
                        </select>
                        <label class="form-label">Kabupaten / Kota</label>
                        <select name="city" class="form-select form-select-sm mb-2" data-city-select>
                            <option value="">Semua Kabupaten/Kota</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city }}" @selected(request('city') === $city)>{{ $city }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-navy btn-sm w-100" type="submit">Terapkan Lokasi</button>
                    </form>
                </div>

                <div class="filter-card mb-3">
                    <div class="filter-title">Rentang Harga</div>
                    <form method="GET" action="{{ route('products.index') }}">
                        @foreach (array_diff_key($query, ['min' => 1, 'max' => 1, 'page' => 1]) as $key => $value)
                            @if (! is_array($value))
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endif
                        @endforeach
                        <div class="d-flex gap-2 align-items-center mb-2">
                            <input type="number" name="min" min="0" step="1000" class="form-control form-control-sm" placeholder="Min" value="{{ request('min') }}">
                            <span class="text-muted-sm">—</span>
                            <input type="number" name="max" min="0" step="1000" class="form-control form-control-sm" placeholder="Max" value="{{ request('max') }}">
                        </div>
                        <button class="btn btn-outline-navy btn-sm w-100" type="submit">Terapkan Harga</button>
                    </form>
                </div>

                <div class="filter-card">
                    <label class="d-flex align-items-center gap-2 mb-0" style="font-size:12.5px;font-weight:600;">
                        <input type="checkbox" class="form-check-input mt-0" onchange="window.location.href=this.checked ? '{{ route('products.index', array_merge($query, ['hampers' => 1, 'page' => null])) }}' : '{{ route('products.index', array_diff_key($query, ['hampers' => 1, 'page' => 1])) }}'"
                               @checked(request('hampers'))>
                        Hanya tampilkan Hampers Lebaran
                    </label>
                </div>
            </aside>

            {{-- ======================= HASIL ======================= --}}
            <div class="col-lg-9">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="sort-bar">
                        @php
                            $sorts = [
                                'relevance' => 'Relevan',
                                'popular' => 'Terlaris',
                                'newest' => 'Terbaru',
                                'price_low' => 'Harga Terendah',
                                'price_high' => 'Harga Tertinggi',
                            ];
                            $activeSort = request('sort', 'relevance');
                        @endphp
                        @foreach ($sorts as $key => $label)
                            <a href="{{ route('products.index', array_merge($query, ['sort' => $key, 'page' => null])) }}"
                               class="sort-chip {{ $activeSort === $key ? 'active' : '' }}">{{ $label }}</a>
                        @endforeach
                    </div>

                    @if (request()->except('page') !== [])
                        <a href="{{ route('products.index') }}" class="link-all" style="color:var(--muted);">
                            <i class="fa-solid fa-xmark"></i> Reset filter
                        </a>
                    @endif
                </div>

                @if ($products->isEmpty())
                    <div class="panel">
                        <div class="empty-state">
                            <div class="icon"><i class="fa-solid fa-magnifying-glass"></i></div>
                            <h4>Produk tidak ditemukan</h4>
                            <p>Coba ubah kata kunci, kategori, atau filter lokasi Anda.</p>
                            <a href="{{ route('products.index') }}" class="btn btn-navy btn-sm">Lihat Semua Produk</a>
                        </div>
                    </div>
                @else
                    <div class="product-grid cols-4">
                        @foreach ($products as $product)
                            @include('partials.product-card', ['product' => $product])
                        @endforeach
                    </div>

                    <div class="mt-4">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.SMEXPO_PROVINCES = @json($provinces);
    </script>
    <script>
        (function () {
            var province = document.querySelector('[data-province-select]');
            var city = document.querySelector('[data-city-select]');
            if (!province || !city) return;
            var selectedCity = @json(request('city'));

            province.addEventListener('change', function () {
                var list = window.SMEXPO_PROVINCES[province.value] || [];
                city.innerHTML = '<option value="">Semua Kabupaten/Kota</option>';
                list.forEach(function (name) {
                    var option = document.createElement('option');
                    option.value = name;
                    option.textContent = name;
                    if (name === selectedCity) option.selected = true;
                    city.appendChild(option);
                });
            });
        })();
    </script>
@endpush
