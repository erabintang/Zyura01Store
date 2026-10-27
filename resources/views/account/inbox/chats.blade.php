@extends('layouts.account')

@section('title', 'Kotak Masuk — Chat | SMEXPO')
@section('account_title', 'Kotak Masuk')

@section('account_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-regular fa-comments me-2" style="color:var(--gold)"></i>Chat dengan Penjual</h2>
            <a href="{{ route('account.inbox.reviews') }}" class="link-all">Ulasan Saya <i class="fa-solid fa-chevron-right"></i></a>
        </div>

        @forelse ($conversations as $conversation)
            @php $last = $conversation->lastMessage(); @endphp
            <a href="{{ route('account.inbox.chat', $conversation) }}" class="d-flex gap-2 align-items-center p-3"
               style="border-bottom:1px solid var(--line);">
                <img src="{{ asset($conversation->store?->logo ?: 'assets/img/products/p01.jpg') }}"
                     alt="{{ $conversation->store?->name }}" style="width:42px;height:42px;border-radius:10px;object-fit:cover;">
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex justify-content-between gap-2">
                        <strong style="font-size:12.5px;">{{ $conversation->store?->name }}</strong>
                        <span class="text-muted-sm">{{ $last ? $last->created_at->diffForHumans() : '' }}</span>
                    </div>
                    <div class="text-muted-sm text-truncate">
                        @if ($last)
                            {{ $last->sender_id === auth()->id() ? 'Anda: ' : '' }}{{ $last->body }}
                        @else
                            Belum ada pesan
                        @endif
                    </div>
                    @if ($conversation->product)
                        <div class="text-muted-sm text-truncate" style="font-size:10px;">
                            <i class="fa-solid fa-box me-1"></i>{{ $conversation->product->name }}
                        </div>
                    @endif
                </div>
                @if ($last && ! $last->is_read && $last->sender_id !== auth()->id())
                    <span class="badge bg-danger">Baru</span>
                @endif
            </a>
        @empty
            <div class="empty-state">
                <div class="icon"><i class="fa-regular fa-comments"></i></div>
                <h4>Belum ada percakapan</h4>
                <p>Buka halaman produk lalu tekan "Hubungi Penjual" untuk memulai chat.</p>
                <a href="{{ route('products.index') }}" class="btn btn-brand btn-sm">Jelajahi Produk</a>
            </div>
        @endforelse
    </div>
@endsection
