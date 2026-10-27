@php
    $prefix = $prefix ?? 'addr';
    $value = fn (string $field, $default = null) => old($field, $address?->{$field} ?? $default);
    $selectedProvince = $value('province');
    $selectedCity = $value('city');
    $editCities = $selectedProvince ? (config('smexpo.provinces')[$selectedProvince] ?? []) : [];
@endphp

<div class="col-md-3">
    <label class="form-label" for="{{ $prefix }}-label">Label</label>
    <input id="{{ $prefix }}-label" type="text" name="label" value="{{ $value('label', 'Rumah') }}"
           class="form-control form-control-sm @error('label') is-invalid @enderror" placeholder="Rumah / Kantor" required maxlength="30">
    @error('label')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-4">
    <label class="form-label" for="{{ $prefix }}-recipient">Nama Penerima</label>
    <input id="{{ $prefix }}-recipient" type="text" name="recipient_name" value="{{ $value('recipient_name') }}"
           class="form-control form-control-sm @error('recipient_name') is-invalid @enderror" required maxlength="100">
    @error('recipient_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-5">
    <label class="form-label" for="{{ $prefix }}-phone">Nomor Telepon</label>
    <input id="{{ $prefix }}-phone" type="tel" name="phone" value="{{ $value('phone') }}"
           class="form-control form-control-sm @error('phone') is-invalid @enderror" placeholder="08xxxxxxxxxx" required inputmode="numeric">
    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="{{ $prefix }}-province">Provinsi</label>
    <select id="{{ $prefix }}-province" name="province" class="form-select form-select-sm @error('province') is-invalid @enderror"
            data-province-select required>
        <option value="">Pilih provinsi</option>
        @foreach (array_keys(config('smexpo.provinces')) as $province)
            <option value="{{ $province }}" @selected($selectedProvince === $province)>{{ $province }}</option>
        @endforeach
    </select>
    @error('province')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="{{ $prefix }}-city">Kabupaten / Kota</label>
    <select id="{{ $prefix }}-city" name="city" class="form-select form-select-sm @error('city') is-invalid @enderror"
            data-city-select data-selected="{{ $selectedCity }}" required>
        <option value="">Pilih kabupaten/kota</option>
        @foreach ($editCities as $city)
            <option value="{{ $city }}" @selected($selectedCity === $city)>{{ $city }}</option>
        @endforeach
    </select>
    @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-4">
    <label class="form-label" for="{{ $prefix }}-district">Kecamatan</label>
    <input id="{{ $prefix }}-district" type="text" name="district" value="{{ $value('district') }}"
           class="form-control form-control-sm @error('district') is-invalid @enderror" placeholder="Kecamatan" maxlength="80">
    @error('district')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-2">
    <label class="form-label" for="{{ $prefix }}-postal">Kode Pos</label>
    <input id="{{ $prefix }}-postal" type="text" name="postal_code" value="{{ $value('postal_code') }}"
           class="form-control form-control-sm @error('postal_code') is-invalid @enderror" placeholder="40123" required inputmode="numeric" maxlength="6">
    @error('postal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="{{ $prefix }}-address">Alamat Lengkap</label>
    <textarea id="{{ $prefix }}-address" name="address" rows="2"
              class="form-control form-control-sm @error('address') is-invalid @enderror"
              placeholder="Jalan, nomor, RT/RW, kelurahan" required minlength="10" maxlength="500">{{ $value('address') }}</textarea>
    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
