@extends('layouts.panel')

@section('title', 'Bakul Ingser')
@section('heading', 'Bakul Ingser')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('admin.bakul.index')"
                search-placeholder="Nama toko, kota, atau email…"
                :fields="[['name' => 'status', 'label' => 'Status', 'options' => ['active' => 'Aktif', 'pending' => 'Menunggu', 'suspended' => 'Ditangguhkan']]]"
            />
        </div>
    </div>

    <p class="small muted">
        Admin memverifikasi akun Bakul yang mendaftar mandiri, lalu memasukkannya ke Mitra tujuan.
        Kemitraan tetap menunggu persetujuan Mitra sebelum aktif.
    </p>

    @if ($bakul->isEmpty())
        <x-empty title="Belum ada Bakul Ingser" text="Bakul bisa mendaftar sendiri lewat halaman Gabung Bakul." icon="fa-people-carry-box" />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Toko</th><th>Pemilik</th><th>Mitra</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach ($bakul as $row)
                        <tr>
                            <td>
                                <a class="strong" href="{{ route('storefront.bakul', $row->slug) }}" target="_blank" rel="noopener">{{ $row->store_name }}</a>
                                <div class="tiny muted">{{ $row->city ?: '-' }} · /{{ $row->slug }}</div>
                            </td>
                            <td class="tiny">
                                {{ $row->user?->name }}
                                <div class="muted">{{ $row->user?->email }}</div>
                            </td>
                            <td class="tiny">
                                @forelse ($row->partnerships as $partnership)
                                    <div>{{ $partnership->umkmProfile?->business_name }}
                                        <x-badge :label="$partnership->statusLabel()" :tone="$partnership->statusColor()" />
                                    </div>
                                @empty
                                    <span class="muted">Belum bergabung</span>
                                @endforelse
                            </td>
                            <td>
                                <x-badge :label="$row->status === 'active' ? 'Aktif' : ($row->status === 'pending' ? 'Menunggu' : 'Ditangguhkan')"
                                         :tone="$row->status === 'active' ? 'success' : ($row->status === 'pending' ? 'warning' : 'danger')" />
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.bakul.status', $row->user_id) }}" data-async>
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" style="width:auto;padding:4px 6px;font-size:11px;" onchange="this.form.requestSubmit()">
                                        <option value="active" @selected($row->status === 'active')>Aktif</option>
                                        <option value="pending" @selected($row->status === 'pending')>Menunggu</option>
                                        <option value="suspended" @selected($row->status === 'suspended')>Tangguhkan</option>
                                    </select>
                                </form>

                                <form method="POST" action="{{ route('admin.bakul.attach') }}" class="row mt-1" style="gap:4px;" data-async>
                                    @csrf
                                    <input type="hidden" name="bakul_user_id" value="{{ $row->user_id }}">
                                    <select name="umkm_profile_id" required style="width:auto;padding:4px 6px;font-size:11px;">
                                        <option value="">— ke Mitra —</option>
                                        @foreach ($mitra as $m)
                                            <option value="{{ $m->id }}">{{ $m->business_name }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn--xs btn--outline" type="submit">Hubungkan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $bakul->links() }}
    @endif
@endsection
