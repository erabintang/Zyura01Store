@extends('layouts.panel')

@section('title', 'Notifikasi')
@section('heading', 'Notifikasi')

@section('content')
    <div class="card mb-2">
        <div class="card__body row row--between">
            <div class="tabs">
                <a href="{{ route('buyer.notifications.index') }}" class="{{ ! request('filter') ? 'active' : '' }}">Semua</a>
                <a href="{{ route('buyer.notifications.index', ['filter' => 'belum']) }}" class="{{ request('filter') === 'belum' ? 'active' : '' }}">Belum dibaca</a>
            </div>
            <form method="POST" action="{{ route('buyer.notifications.read-all') }}" data-async>
                @csrf
                <button class="btn btn--sm btn--outline" type="submit">Tandai semua dibaca</button>
            </form>
        </div>
    </div>

    @if ($notifications->isEmpty())
        <x-empty title="Belum ada notifikasi" text="Update pesanan, pembayaran, dan kemitraan akan muncul di sini." icon="fa-bell" />
    @else
        <div class="card">
            <div class="card__body">
                @foreach ($notifications as $notification)
                    <div class="list-item mb-1" style="{{ $notification->is_read ? '' : 'border-color:var(--brand);background:var(--brand-50);' }}">
                        <i class="fa-solid {{ $notification->iconClass() }}" style="color:var(--brand)"></i>
                        <div class="grow">
                            <div class="small strong">{{ $notification->title }}</div>
                            <div class="tiny muted">{{ $notification->body }}</div>
                            <div class="tiny muted" style="margin-top:2px;">{{ tanggal_waktu_id($notification->created_at) }}</div>
                        </div>
                        @if ($notification->link)
                            <form method="POST" action="{{ route('buyer.notifications.read', $notification->id) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn--xs btn--outline" type="submit">Buka</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{ $notifications->links() }}
    @endif
@endsection
