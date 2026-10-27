@extends('layouts.app')

@section('title', 'Daftar Toko Gratis | SMEXPO')

@section('content')
    <div class="container">
        <nav class="crumbs" aria-label="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Daftar Toko Gratis</span>
        </nav>

        <div class="row g-3 g-lg-4">
            <div class="col-lg-5">
                <div class="seller-hero mb-3">
                    <span class="badge-gold">100% GRATIS · TANPA BIAYA BULANAN</span>
                    <h1>Buka Toko Anda di SMEXPO</h1>
                    <p>Jangkau pembeli di seluruh Indonesia bersama marketplace UMKM binaan Pertamina.</p>
                </div>

                <div class="panel">
                    <div class="panel-body">
                        <div class="benefit">
                            <i class="fa-solid fa-store"></i>
                            <div>
                                <strong>Etalase online gratis</strong>
                                <span>Toko dan produk Anda tampil di katalog SMEXPO tanpa biaya pendaftaran.</span>
                            </div>
                        </div>
                        <div class="benefit">
                            <i class="fa-solid fa-chart-line"></i>
                            <div>
                                <strong>Jangkauan lebih luas</strong>
                                <span>Produk ditemukan lewat pencarian, kategori, dan rekomendasi toko.</span>
                            </div>
                        </div>
                        <div class="benefit">
                            <i class="fa-solid fa-comments"></i>
                            <div>
                                <strong>Chat langsung pembeli</strong>
                                <span>Jawab pertanyaan dan negosiasi tanpa perlu bertukar nomor pribadi.</span>
                            </div>
                        </div>
                        <div class="benefit">
                            <i class="fa-solid fa-truck-fast"></i>
                            <div>
                                <strong>Pilihan kurir lengkap</strong>
                                <span>Gojek, GrabExpress, Deliveree, dan JNE siap mengantar pesanan Anda.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="panel">
                    <div class="panel-head">
                        <h2 class="panel-title">Data Toko</h2>
                        <span class="text-muted-sm">Langkah 1 dari 1</span>
                    </div>
                    <div class="panel-body">
                        <form method="POST" action="{{ route('seller.store') }}" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label class="form-label" for="name">Nama Toko</label>
                                <input id="name" type="text" name="name" value="{{ old('name', auth()->user()->name) }}"
                                       class="form-control @error('name') is-invalid @enderror"
                                       placeholder="Contoh: Uwais Craft" required maxlength="80">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Nama ini akan tampil pada produk dan halaman toko Anda.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="description">Deskripsi Toko</label>
                                <textarea id="description" name="description" rows="3"
                                          class="form-control @error('description') is-invalid @enderror"
                                          placeholder="Ceritakan produk unggulan, bahan baku, dan keunikan toko Anda…" required minlength="20" maxlength="1000">{{ old('description') }}</textarea>
                                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="row g-2">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="phone">Nomor WhatsApp</label>
                                        <input id="phone" type="tel" name="phone" value="{{ old('phone', auth()->user()->phone) }}"
                                               class="form-control @error('phone') is-invalid @enderror"
                                               placeholder="08xxxxxxxxxx" required>
                                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="postal_code">Kode Pos</label>
                                        <input id="postal_code" type="text" name="postal_code" value="{{ old('postal_code') }}"
                                               class="form-control @error('postal_code') is-invalid @enderror"
                                               placeholder="40123" required inputmode="numeric" maxlength="6">
                                        @error('postal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row g-2">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="province">Provinsi</label>
                                        <select id="province" name="province" class="form-select @error('province') is-invalid @enderror"
                                                data-province-select required>
                                            <option value="">Pilih provinsi</option>
                                            @foreach (array_keys($provinces) as $province)
                                                <option value="{{ $province }}" @selected(old('province') === $province)>{{ $province }}</option>
                                            @endforeach
                                        </select>
                                        @error('province')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="city">Kabupaten / Kota</label>
                                        <select id="city" name="city" class="form-select @error('city') is-invalid @enderror"
                                                data-city-select required>
                                            <option value="">Pilih kabupaten/kota</option>
                                        </select>
                                        @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="address">Alamat Lengkap Toko</label>
                                <textarea id="address" name="address" rows="2"
                                          class="form-control @error('address') is-invalid @enderror"
                                          placeholder="Nama jalan, nomor, RT/RW, kelurahan, kecamatan" required minlength="10" maxlength="500">{{ old('address') }}</textarea>
                                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="alert alert-info">
                                <i class="fa-solid fa-circle-info me-1"></i>
                                Toko langsung aktif setelah formulir dikirim. Anda dapat mulai menambahkan produk dari halaman toko.
                            </div>

                            <button type="submit" class="btn btn-brand w-100 py-2">
                                <i class="fa-solid fa-store me-1"></i> Buka Toko Sekarang
                            </button>
                        </form>
                    </div>
                </div>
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
            var selected = @json(old('city'));

            function fill() {
                var list = window.SMEXPO_PROVINCES[province.value] || [];
                city.innerHTML = '<option value="">Pilih kabupaten/kota</option>';
                list.forEach(function (name) {
                    var option = document.createElement('option');
                    option.value = name;
                    option.textContent = name;
                    if (name === selected) option.selected = true;
                    city.appendChild(option);
                });
            }

            if (province.value) fill();
            province.addEventListener('change', function () { selected = null; fill(); });
        })();
    </script>
@endpush
