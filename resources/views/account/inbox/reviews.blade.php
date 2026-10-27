@extends('layouts.account')

@section('title', 'Ulasan Saya | SMEXPO')
@section('account_title', 'Ulasan Saya')

@section('account_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-regular fa-star me-2" style="color:var(--gold)"></i>Ulasan Saya</h2>
            <a href="{{ route('account.inbox.chats') }}" class="link-all">Chat <i class="fa-solid fa-chevron-right"></i></a>
        </div>

        <div class="panel-body">
            @forelse ($reviews as $review)
                <div class="review-item">
                    <div class="d-flex gap-2">
                        <img src="{{ asset($review->product?->images->first()->path ?? 'assets/img/products/p01.jpg') }}"
                             alt="{{ $review->product?->name }}" style="width:50px;height:50px;border-radius:8px;object-fit:cover;border:1px solid var(--line);">
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="min-w-0">
                                    <a href="{{ $review->product ? route('products.show', $review->product) : '#' }}" class="fw-semibold d-block text-truncate" style="font-size:12.5px;">
                                        {{ $review->product?->name ?? 'Produk dihapus' }}
                                    </a>
                                    <div class="text-muted-sm">{{ $review->product?->store?->name }}</div>
                                </div>
                                <span class="text-muted-sm text-nowrap">{{ tanggal_id($review->created_at) }}</span>
                            </div>
                            <div style="color:#f0a500;font-size:11px;margin-top:2px;">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="fa-{{ $i <= $review->rating ? 'solid' : 'regular' }} fa-star"></i>
                                @endfor
                            </div>
                            @if ($review->comment)
                                <p class="mb-1 mt-1" style="font-size:12.5px;color:#3c4653;">{{ $review->comment }}</p>
                            @endif
                            @if ($review->reply)
                                <div style="background:#f8f9fa;border-radius:8px;padding:7px 9px;font-size:11.5px;">
                                    <strong style="color:var(--gold)">Balasan Penjual:</strong> {{ $review->reply }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty-state">
                    <div class="icon"><i class="fa-regular fa-star"></i></div>
                    <h4>Belum ada ulasan</h4>
                    <p>Ulasan dapat diberikan setelah pesanan berstatus selesai.</p>
                    <a href="{{ route('account.orders.index', ['status' => 'completed']) }}" class="btn btn-brand btn-sm">Lihat Pesanan Selesai</a>
                </div>
            @endforelse

            @if ($reviews->hasPages())
                <div class="mt-3">{{ $reviews->links() }}</div>
            @endif
        </div>
    </div>
@endsection
