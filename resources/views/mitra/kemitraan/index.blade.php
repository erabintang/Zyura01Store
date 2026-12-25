@extends('layouts.panel')

@section('title', 'Kemitraan')
@section('heading', 'Kemitraan Bakul')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('mitra.partnerships.index')"
                search-placeholder="Nama atau email Bakul…"
                :fields="[['name' => 'status', 'label' => 'Status', 'options' => $statuses]]"
            />
        </div>
    </div>

    <div class="grid-side">
        <div>
            @if ($partnerships->isEmpty())
                <x-empty title="Belum ada kemitraan" text="Bakul bisa mengajukan lewat katalog, atau kamu bisa mengundang langsung." icon="fa-handshake" />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Bakul</th><th>Status</th><th class="num">Produk</th><th>Diajukan</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($partnerships as $partnership)
                                <tr>
                                    <td>
                                        <strong>{{ $partnership->bakulUser?->bakulProfile?->store_name ?? $partnership->bakulUser?->name }}</strong>
                                        @if ($partnership->bakulUser?->isPembeli())
                                            <x-badge label="Calon Bakul" tone="warning" />
                                        @endif
                                        <div class="tiny muted">{{ $partnership->bakulUser?->email }}</div>
                                    </td>
                                    <td><x-badge :label="$partnership->statusLabel()" :tone="$partnership->statusColor()" /></td>
                                    <td class="num">{{ $partnership->reseller_products_count }}</td>
                                    <td class="tiny">{{ tanggal_id($partnership->created_at) }}</td>
                                    <td class="right nowrap">
                                        @if ($partnership->isPending() && ! $partnership->bakulUser?->isPembeli())
                                            <form method="POST" action="{{ route('mitra.partnerships.approve', $partnership->id) }}" data-async style="display:inline;">
                                                @csrf
                                                <button class="btn btn--xs btn--success" type="submit">Setujui</button>
                                            </form>
                                        @endif
                                        <a href="{{ route('mitra.partnerships.show', $partnership->id) }}" class="btn btn--xs btn--outline">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $partnerships->links() }}
            @endif
        </div>

        <aside>
            <div class="card">
                <div class="card__head"><h2 style="font-size:1rem;">Undang Bakul langsung</h2></div>
                <div class="card__body">
                    <form method="POST" action="{{ route('mitra.partnerships.invite') }}" class="stack-sm" data-async>
                        @csrf
                        <div class="field mb-0">
                            <label for="invite-name">Nama Bakul</label>
                            <input id="invite-name" type="text" name="name" required>
                        </div>
                        <div class="field mb-0">
                            <label for="invite-email">Email</label>
                            <input id="invite-email" type="email" name="email" required>
                        </div>
                        <div class="field mb-0">
                            <label for="invite-store">Nama toko</label>
                            <input id="invite-store" type="text" name="store_name" required>
                        </div>
                        <div class="field mb-0">
                            <label for="invite-phone">No. HP</label>
                            <input id="invite-phone" type="tel" name="phone">
                        </div>
                        <button class="btn btn--sm" type="submit"><i class="fa-solid fa-user-plus"></i> Buat akun & undang</button>
                        <p class="tiny muted mb-0">Akun langsung aktif dan terhubung ke kemitraanmu. Password sementara dikirim ke email.</p>
                    </form>
                </div>
            </div>
        </aside>
    </div>
@endsection
