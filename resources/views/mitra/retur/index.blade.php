@extends('layouts.panel')

@section('title', 'Retur Barang')
@section('heading', 'Retur Barang dari Bakul')

@section('content')
    <div class="flash flash--info mb-2">
        <i class="fa-solid fa-circle-info"></i>
        <div>
            Bakul dapat mengembalikan barang titip jual yang tidak laku atau rusak.
            Menyetujui retur berarti stok masuk kembali ke gudang Mitra dan stok etalase Bakul berkurang.
        </div>
    </div>

    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('mitra.returns.index')"
                :search-name="null"
                :fields="[
                    ['name' => 'status', 'label' => 'Status', 'options' => ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']],
                ]"
            />
        </div>
    </div>

    @if ($returns->isEmpty())
        <x-empty title="Belum ada pengajuan retur" text="Pengajuan retur dari Bakul akan muncul di sini." icon="fa-rotate-left" />
    @else
        <div class="card">
            <div class="card__body">
                @foreach ($returns as $return)
                    <div class="list-item mb-2" style="align-items:flex-start;">
                        <div class="grow">
                            <div class="small strong">{{ $return->product?->name ?? '-' }} · {{ $return->quantity }} pcs</div>
                            <div class="tiny muted">
                                {{ $return->partnership?->bakulUser?->bakulProfile?->store_name ?? $return->partnership?->bakulUser?->name }}
                                · {{ tanggal_waktu_id($return->created_at) }}
                                @if ($return->reason) · {{ $return->reason }} @endif
                            </div>
                            @if ($return->rejection_reason)
                                <div class="tiny" style="color:var(--red);">Alasan ditolak: {{ $return->rejection_reason }}</div>
                            @endif
                        </div>
                        <div class="right">
                            <x-badge :label="$return->statusLabel()" :tone="$return->statusColor()" />
                            @if ($return->isPending())
                                <div class="row mt-1" style="gap:4px;justify-content:flex-end;">
                                    <form method="POST" action="{{ route('mitra.returns.approve', $return->id) }}" data-async>
                                        @csrf
                                        <button class="btn btn--xs" type="submit">Setujui</button>
                                    </form>
                                    <form method="POST" action="{{ route('mitra.returns.reject', $return->id) }}" class="row" style="gap:4px;" data-async>
                                        @csrf
                                        <input type="text" name="reason" maxlength="300" placeholder="Alasan tolak" style="width:120px;padding:4px 6px;font-size:11px;">
                                        <button class="btn btn--xs btn--outline" type="submit">Tolak</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach

                {{ $returns->links() }}
            </div>
        </div>
    @endif
@endsection
