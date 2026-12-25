@extends('layouts.panel')

@section('title', 'Alamat Pengiriman')
@section('heading', 'Alamat Pengiriman')

@section('content')
    <div class="grid-side">
        <div>
            @forelse ($addresses as $address)
                <div class="card mb-2">
                    <div class="card__head">
                        <div class="row">
                            <h2 style="font-size:1rem;">{{ $address->label }}</h2>
                            @if ($address->is_primary)
                                <span class="badge badge--brand">Utama</span>
                            @endif
                        </div>
                        <div class="row">
                            @unless ($address->is_primary)
                                <form method="POST" action="{{ route('buyer.addresses.primary', $address->id) }}" data-async>
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn--xs btn--outline" type="submit">Jadikan utama</button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('buyer.addresses.destroy', $address->id) }}" data-async data-confirm="Hapus alamat ini?">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn--xs btn--ghost" type="submit">Hapus</button>
                            </form>
                        </div>
                    </div>
                    <div class="card__body">
                        <div class="small strong">{{ $address->recipient_name }} · {{ $address->phone }}</div>
                        <div class="small muted">{{ $address->fullAddress() }}</div>

                        <details class="reveal mt-2">
                            <summary>Ubah alamat</summary>
                            <form method="POST" action="{{ route('buyer.addresses.update', $address->id) }}" class="form-grid" data-async>
                                @csrf
                                @method('PUT')
                                @include('buyer.partials.alamat-fields', ['address' => $address, 'regions' => $regions])
                                <div class="field field--full">
                                    <button class="btn btn--sm" type="submit">Simpan perubahan</button>
                                </div>
                            </form>
                        </details>
                    </div>
                </div>
            @empty
                <x-empty title="Belum ada alamat" text="Tambahkan alamat pertama agar bisa checkout." icon="fa-location-dot" />
            @endforelse
        </div>

        <aside>
            <div class="card">
                <div class="card__head"><h2 style="font-size:1rem;">Tambah alamat</h2></div>
                <div class="card__body">
                    <form method="POST" action="{{ route('buyer.addresses.store') }}" class="form-grid" data-async>
                        @csrf
                        @include('buyer.partials.alamat-fields', ['address' => null, 'regions' => $regions])
                        <div class="field field--full">
                            <label class="check">
                                <input type="checkbox" name="is_primary" value="1">
                                <span>Jadikan alamat utama</span>
                            </label>
                        </div>
                        <div class="field field--full">
                            <button class="btn btn--block" type="submit"><i class="fa-solid fa-plus"></i> Simpan alamat</button>
                        </div>
                    </form>
                </div>
            </div>
        </aside>
    </div>
@endsection
