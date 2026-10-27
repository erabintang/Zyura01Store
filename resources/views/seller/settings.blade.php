@extends('layouts.panel')

@section('title', 'Pengaturan Toko | SMEXPO')
@section('panel_title', 'Pengaturan Toko')
@section('panel_sidebar')
    @include('partials.seller-sidebar')
@endsection

@section('panel_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-sliders me-2 text-warning"></i>Pengaturan Toko {{ $store->name }}</h2>
        </div>
        <div class="panel-body">
            <form method="POST" action="{{ route('seller.settings.update') }}" enctype="multipart/form-data" novalidate>
                @csrf @method('PUT')

                <div class="row g-2">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="name">Nama Toko</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $store->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="80">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="phone">Nomor WhatsApp</label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone', $store->phone) }}" class="form-control @error('phone') is-invalid @enderror" required>
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label" for="description">Deskripsi Toko</label>
                        <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror" required maxlength="1000">{{ old('description', $store->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="province">Provinsi</label>
                        <select id="province" name="province" class="form-select @error('province') is-invalid @enderror" required>
                            @foreach ($provinces as $province => $cities)
                                <option value="{{ $province }}" @selected(old('province', $store->province) === $province)>{{ $province }}</option>
                            @endforeach
                        </select>
                        @error('province')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="city">Kabupaten / Kota</label>
                        <input id="city" type="text" name="city" value="{{ old('city', $store->city) }}" class="form-control @error('city') is-invalid @enderror" required>
                        @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="postal_code">Kode Pos</label>
                        <input id="postal_code" type="text" name="postal_code" value="{{ old('postal_code', $store->postal_code) }}" class="form-control @error('postal_code') is-invalid @enderror" required>
                        @error('postal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label" for="address">Alamat Toko</label>
                        <input id="address" type="text" name="address" value="{{ old('address', $store->address) }}" class="form-control @error('address') is-invalid @enderror" required minlength="10">
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="logo">Logo Toko (JPG/PNG/WEBP maks 1 MB)</label>
                        <input id="logo" type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/*" class="form-control @error('logo') is-invalid @enderror">
                        @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($store->logo)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($store->logo) }}" alt="Logo" class="mt-2 rounded border" style="width:70px;height:70px;object-fit:cover;">
                        @endif
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="banner">Banner Toko (JPG/PNG/WEBP maks 2 MB)</label>
                        <input id="banner" type="file" name="banner" accept=".jpg,.jpeg,.png,.webp,image/*" class="form-control @error('banner') is-invalid @enderror">
                        @error('banner')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($store->banner)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($store->banner) }}" alt="Banner" class="mt-2 rounded border" style="width:140px;height:60px;object-fit:cover;">
                        @endif
                    </div>
                </div>

                <button class="btn btn-brand px-4"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan Pengaturan</button>
            </form>
        </div>
    </div>
@endsection
