@extends('layouts.panel')

@section('title', 'Buat Akun | Admin SMEXPO')
@section('panel_title', 'Buat Akun Pengguna')
@section('panel_sidebar')
    @include('partials.admin-sidebar')
@endsection

@section('panel_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-user-plus me-2 text-warning"></i>Buat Akun Pengguna</h2>
            <a href="{{ route('admin.users.index') }}" class="link-all">Kembali <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.users.store') }}" novalidate data-seller-fields>
                @csrf

                <div class="row g-2">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="name">Nama Lengkap</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required maxlength="100">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input id="password" type="text" name="password" value="{{ old('password') }}" class="form-control @error('password') is-invalid @enderror" required minlength="6">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="role">Peran</label>
                        <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" data-role-select>
                            <option value="customer" @selected(old('role') === 'customer')>Pembeli</option>
                            <option value="seller" @selected(old('role') === 'seller')>Penjual (dengan toko)</option>
                            <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                        </select>
                        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                {{-- Bagian toko — tampil hanya saat peran penjual --}}
                <div class="panel mb-3" data-seller-box @style(['display' => old('role') !== 'seller'])>
                    <div class="panel-head">
                        <h3 class="panel-title">Informasi Toko</h3>
                    </div>
                    <div class="panel-body">
                        <div class="row g-2">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="store_name">Nama Toko</label>
                                <input id="store_name" type="text" name="store_name" value="{{ old('store_name') }}" class="form-control @error('store_name') is-invalid @enderror">
                                @error('store_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="store_phone">Nomor WhatsApp</label>
                                <input id="store_phone" type="tel" name="store_phone" value="{{ old('store_phone') }}" class="form-control @error('store_phone') is-invalid @enderror" placeholder="08xxxxxxxxxx">
                                @error('store_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="store_province">Provinsi</label>
                                <select id="store_province" name="store_province" class="form-select @error('store_province') is-invalid @enderror">
                                    <option value="">— Pilih provinsi —</option>
                                    @foreach ($provinces as $province => $cities)
                                        <option value="{{ $province }}" @selected(old('store_province') === $province)>{{ $province }}</option>
                                    @endforeach
                                </select>
                                @error('store_province')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="store_city">Kabupaten / Kota</label>
                                <input id="store_city" type="text" name="store_city" value="{{ old('store_city') }}" class="form-control @error('store_city') is-invalid @enderror" list="city-list">
                                <datalist id="city-list">
                                    @foreach ($provinces as $cities)
                                        @foreach ($cities as $city)<option value="{{ $city }}">@endforeach
                                    @endforeach
                                </datalist>
                                @error('store_city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-8 mb-3">
                                <label class="form-label" for="store_address">Alamat Toko</label>
                                <input id="store_address" type="text" name="store_address" value="{{ old('store_address') }}" class="form-control @error('store_address') is-invalid @enderror" minlength="10">
                                @error('store_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="store_postal_code">Kode Pos</label>
                                <input id="store_postal_code" type="text" name="store_postal_code" value="{{ old('store_postal_code') }}" class="form-control @error('store_postal_code') is-invalid @enderror">
                                @error('store_postal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <button class="btn btn-brand px-4"><i class="fa-solid fa-user-plus me-1"></i>Buat Akun</button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var select = document.querySelector('[data-role-select]');
            var box = document.querySelector('[data-seller-box]');
            if (!select || !box) return;
            function sync() { box.style.display = select.value === 'seller' ? '' : 'none'; }
            select.addEventListener('change', sync);
            sync();
        })();
    </script>
@endpush
