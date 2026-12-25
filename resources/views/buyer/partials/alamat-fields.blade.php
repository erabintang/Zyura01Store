@php($isEdit = $address !== null)

<div class="field">
    <label>Label alamat</label>
    <input type="text" name="label" value="{{ old('label', $address?->label ?? 'Rumah') }}" required>
</div>
<div class="field">
    <label>Nama penerima</label>
    <input type="text" name="recipient_name" value="{{ old('recipient_name', $address?->recipient_name ?? auth()->user()->name) }}" required>
</div>
<div class="field">
    <label>No. HP penerima</label>
    <input type="tel" name="phone" value="{{ old('phone', $address?->phone ?? auth()->user()->phone) }}" required>
</div>
<div class="field">
    <label>Kode pos</label>
    <input type="text" name="postal_code" value="{{ old('postal_code', $address?->postal_code) }}" required maxlength="10">
</div>
<div class="field">
    <label>Provinsi</label>
    <select name="province" required>
        @foreach (array_keys($regions) as $province)
            <option value="{{ $province }}" @selected(old('province', $address?->province) === $province)>{{ $province }}</option>
        @endforeach
        <option value="Jawa Tengah" @selected(old('province', $address?->province) === 'Jawa Tengah')>Jawa Tengah</option>
    </select>
</div>
<div class="field">
    <label>Kota / Kabupaten</label>
    <input type="text" name="city" value="{{ old('city', $address?->city ?? 'Kabupaten Brebes') }}" required>
</div>
<div class="field">
    <label>Kecamatan</label>
    <input type="text" name="district" value="{{ old('district', $address?->district) }}">
</div>
<div class="field field--full">
    <label>Alamat lengkap</label>
    <textarea name="address" required placeholder="Jalan, nomor rumah, RT/RW, patokan.">{{ old('address', $address?->address) }}</textarea>
</div>
