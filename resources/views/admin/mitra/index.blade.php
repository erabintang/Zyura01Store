@extends('layouts.panel')

@section('title', 'Mitra UMKM')
@section('heading', 'Mitra UMKM')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('admin.mitra.index')"
                search-placeholder="Nama usaha, kota, atau email…"
                :fields="[['name' => 'status', 'label' => 'Status', 'options' => ['active' => 'Aktif', 'pending' => 'Menunggu', 'suspended' => 'Ditangguhkan']]]"
            />
        </div>
    </div>

    <div class="grid-side">
        <div>
            @if ($mitra->isEmpty())
                <x-empty title="Belum ada Mitra" text="Buat akun Mitra baru lewat panel di samping." icon="fa-store" />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Usaha</th><th>Pemilik</th><th class="num">Produk</th><th class="num">Kemitraan</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($mitra as $row)
                                <tr>
                                    <td>
                                        <a class="strong" href="{{ route('storefront.mitra', $row->slug) }}" target="_blank" rel="noopener">{{ $row->business_name }}</a>
                                        <div class="tiny muted">{{ $row->city ?: '-' }} · /{{ $row->slug }}</div>
                                    </td>
                                    <td class="tiny">{{ $row->user?->name }}<div class="muted">{{ $row->user?->email }}</div></td>
                                    <td class="num">{{ $row->products_count }}</td>
                                    <td class="num">{{ $row->partnerships_count }}</td>
                                    <td>
                                        <x-badge :label="ucfirst($row->status)" :tone="$row->status === 'active' ? 'success' : ($row->status === 'pending' ? 'warning' : 'danger')" />
                                    </td>
                                    <td class="right">
                                        <form method="POST" action="{{ route('admin.mitra.status', $row->id) }}" data-async>
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" style="width:auto;padding:4px 6px;font-size:11px;" onchange="this.form.requestSubmit()">
                                                <option value="active" @selected($row->status === 'active')>Aktif</option>
                                                <option value="pending" @selected($row->status === 'pending')>Menunggu</option>
                                                <option value="suspended" @selected($row->status === 'suspended')>Tangguhkan</option>
                                            </select>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $mitra->links() }}
            @endif
        </div>

        <aside class="card">
            <div class="card__head"><h2 style="font-size:1rem;">Buat akun Mitra</h2></div>
            <div class="card__body">
                <form method="POST" action="{{ route('admin.mitra.store') }}" class="stack-sm" data-async>
                    @csrf
                    <div class="field mb-0"><label for="business_name">Nama usaha</label><input id="business_name" type="text" name="business_name" required></div>
                    <div class="field mb-0"><label for="name">Nama pemilik</label><input id="name" type="text" name="name" required></div>
                    <div class="field mb-0"><label for="email">Email</label><input id="email" type="email" name="email" required></div>
                    <div class="field mb-0"><label for="password">Password awal</label><input id="password" type="text" name="password" value="{{ Str::random(10) }}" required></div>
                    <div class="field mb-0"><label for="phone">No. HP</label><input id="phone" type="tel" name="phone"></div>
                    <div class="field mb-0"><label for="city">Kota</label><input id="city" type="text" name="city" value="Kabupaten Brebes"></div>
                    <button class="btn btn--sm" type="submit">Buat akun Mitra</button>
                </form>
            </div>
        </aside>
    </div>
@endsection
