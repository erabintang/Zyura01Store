@extends('layouts.account')

@section('title', 'Chat dengan '.$conversation->store?->name.' | SMEXPO')
@section('account_title', 'Chat')

@section('account_content')
    <div class="chat-layout">
        <div class="chat-list">
            @foreach ($conversations as $item)
                @php $last = $item->lastMessage(); @endphp
                <a href="{{ route('account.inbox.chat', $item) }}" class="{{ $item->id === $conversation->id ? 'active' : '' }}">
                    <img src="{{ asset($item->store?->logo ?: 'assets/img/products/p01.jpg') }}" alt="{{ $item->store?->name }}">
                    <div class="min-w-0 flex-grow-1">
                        <strong>{{ $item->store?->name }}</strong>
                        <small>
                            @if ($last)
                                {{ $last->sender_id === auth()->id() ? 'Anda: ' : '' }}{{ $last->body }}
                            @else
                                Belum ada pesan
                            @endif
                        </small>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="chat-window">
            <div class="chat-top">
                <img src="{{ asset($conversation->store?->logo ?: 'assets/img/products/p01.jpg') }}" alt="{{ $conversation->store?->name }}">
                <div class="flex-grow-1">
                    <strong>{{ $conversation->store?->name }}</strong>
                    <small>
                        <i class="fa-solid fa-circle" style="font-size:5px;color:var(--success)"></i>
                        {{ $conversation->store?->location() }}
                    </small>
                </div>
                <a href="{{ route('stores.show', $conversation->store) }}" class="btn btn-ghost btn-sm">Kunjungi Toko</a>
            </div>

            @if ($conversation->product)
                <div class="d-flex align-items-center gap-2 p-2" style="background:#fffdf6;border-bottom:1px solid var(--line);">
                    <img src="{{ asset($conversation->product->images->first()->path ?? 'assets/img/products/p01.jpg') }}"
                         alt="{{ $conversation->product->name }}" style="width:34px;height:34px;border-radius:6px;object-fit:cover;">
                    <div class="flex-grow-1 min-w-0">
                        <div class="text-truncate" style="font-size:11.5px;font-weight:600;">{{ $conversation->product->name }}</div>
                        <div class="text-muted-sm">{{ $conversation->product->priceLabel() }}</div>
                    </div>
                    <a href="{{ route('products.show', $conversation->product) }}" class="link-all" style="font-size:10.5px;">Lihat</a>
                </div>
            @endif

            <div class="chat-body" id="chat-body">
                @forelse ($conversation->messages as $message)
                    <div class="bubble {{ $message->sender_id === auth()->id() ? 'mine' : '' }}">
                        {{ $message->body }}
                        <time>{{ $message->created_at->format('H:i') }} · {{ $message->created_at->isToday() ? 'Hari ini' : tanggal_id($message->created_at) }}</time>
                    </div>
                @empty
                    <div class="text-center text-muted-sm py-4">Belum ada pesan. Mulai percakapan dengan penjual.</div>
                @endforelse
            </div>

            <form class="chat-form" method="POST" action="{{ route('account.inbox.chat.send', $conversation) }}">
                @csrf
                <input type="text" name="body" class="form-control form-control-sm" placeholder="Tulis pesan…"
                       maxlength="1000" required autocomplete="off">
                <button class="btn btn-brand btn-sm px-3" type="submit" aria-label="Kirim"><i class="fa-regular fa-paper-plane"></i></button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var body = document.getElementById('chat-body');
            if (body) body.scrollTop = body.scrollHeight;
        })();
    </script>
@endpush
