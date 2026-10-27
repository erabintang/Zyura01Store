@extends('layouts.account')

@section('title', 'Daftar Alamat | SMEXPO')
@section('account_title', 'Daftar alamat')

@section('account_content')
    <div class="panel mb-3">
        <div class="panel-head">
            <h2 class="panel-title">Daftar Alamat</h2>
            <button class="btn btn-brand btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#address-form">
                <i class="fa-solid fa-plus me-1"></i> Tambah Alamat
            </button>
        </div>
        <div class="panel-body">
            @forelse ($addresses as $address)
                <div class="py-3" style="border-bottom:1px solid var(--line);">
                    <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <strong style="font-size:13px;">{{ $address->label }}</strong>
                                @if ($address->is_primary)
                                    <span class="badge bg-warning text-dark">Utama</span>
                                @endif
                            </div>
                            <div style="font-size:12.5px;font-weight:600;">{{ $address->recipient_name }} · {{ $address->phone }}</div>
                            <div class="text-muted-sm" style="max-width:520px;">{{ $address->fullAddress() }}</div>
                        </div>
                        <div class="d-flex gap-1 flex-wrap">
                            @unless ($address->is_primary)
                                <form method="POST" action="{{ route('account.addresses.primary', $address) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-ghost btn-sm" type="submit">Jadikan Utama</button>
                                </form>
                            @endunless
                            <button class="btn btn-ghost btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#edit-{{ $address->id }}">
                                <i class="fa-regular fa-pen-to-square"></i> Ubah
                            </button>
                            <form method="POST" action="{{ route('account.addresses.destroy', $address) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-ghost btn-sm text-danger" type="submit" onclick="return confirm('Hapus alamat ini?')">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="collapse mt-3" id="edit-{{ $address->id }}">
                        <div style="background:#f8f9fa;border-radius:10px;padding:12px;">
                            <form method="POST" action="{{ route('account.addresses.update', $address) }}" class="row g-2">
                                @csrf
                                @method('PUT')
                                @include('account.partials.address-fields', ['address' => $address, 'prefix' => 'edit-'.$address->id])
                                <div class="col-12 d-flex gap-2">
                                    <button type="submit" class="btn btn-navy btn-sm">Simpan Perubahan</button>
                                    <label class="d-flex align-items-center gap-2 text-muted-sm">
                                        <input type="checkbox" name="is_primary" value="1" class="form-check-input mt-0" @checked($address->is_primary)>
                                        Jadikan alamat utama
                                    </label>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty-state py-4">
                    <div class="icon"><i class="fa-solid fa-location-dot"></i></div>
                    <h4>Belum ada alamat</h4>
                    <p>Tambahkan alamat agar pesanan dapat dikirim dengan tepat.</p>
                </div>
            @endforelse
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title">Tambah Alamat Baru</h2>
        </div>
        <div class="panel-body">
            <div class="collapse show" id="address-form">
                <form method="POST" action="{{ route('account.addresses.store') }}" class="row g-2" novalidate
                      data-address-form>
                    @csrf
                    <input type="hidden" name="__form" value="new">
                    @include('account.partials.address-fields', ['address' => null, 'prefix' => 'new'])
                    <div class="col-12 d-flex gap-2 align-items-center">
                        <button type="submit" class="btn btn-brand px-4"><i class="fa-solid fa-plus me-1"></i> Simpan Alamat</button>
                        <label class="d-flex align-items-center gap-2 text-muted-sm">
                            <input type="checkbox" name="is_primary" value="1" class="form-check-input mt-0">
                            Jadikan alamat utama
                        </label>
                    </div>
                </form>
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
            var data = window.SMEXPO_PROVINCES;
            var newProvince = document.querySelector('#address-form [data-province-select]');
            var newCity = document.querySelector('#address-form [data-city-select]');
            var initialCity = @json(old('city'));

            function fill(province, city, selected) {
                if (!province || !city) return;
                var list = data[province.value] || [];
                city.innerHTML = '<option value="">Pilih kabupaten/kota</option>';
                list.forEach(function (name) {
                    var option = document.createElement('option');
                    option.value = name;
                    option.textContent = name;
                    if (name === selected) option.selected = true;
                    city.appendChild(option);
                });
            }

            if (newProvince && newCity) {
                if (newProvince.value) fill(newProvince, newCity, initialCity);
                newProvince.addEventListener('change', function () { fill(newProvince, newCity, null); });
            }

            document.querySelectorAll('[id^="edit-"] form').forEach(function (form) {
                var province = form.querySelector('[data-province-select]');
                var city = form.querySelector('[data-city-select]');
                if (!province || !city) return;
                var current = city.getAttribute('data-selected') || city.value;
                fill(province, city, current);
                province.addEventListener('change', function () { fill(province, city, null); });
            });
        })();
    </script>
@endpush
