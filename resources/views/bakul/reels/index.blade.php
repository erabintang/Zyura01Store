@extends('layouts.panel')

@section('title', 'Reels Promosi')
@section('heading', 'Reels Promosi Toko')

@section('content')
    <div class="card mb-2">
        <div class="card__body row row--between">
            <div>
                <h2 style="margin:0 0 4px;font-size:1.15rem;"><i class="fa-solid fa-clapperboard" style="color:var(--brand);margin-right:6px;"></i>Video promosi ala media sosial</h2>
                <p class="small muted mb-0">
                    Unggah video pendek berisi deskripsi dan tandai beberapa produkmu sendiri.
                    Pembeli melihatnya di halaman <a href="{{ route('reels.index') }}" target="_blank" rel="noopener" class="strong">Reels</a>.
                </p>
            </div>
            <a href="{{ route('bakul.reels.create') }}" class="btn">
                <i class="fa-solid fa-plus"></i> Buat Reels
            </a>
        </div>
    </div>

    @if ($reels->isEmpty())
        <x-empty title="Belum ada reels" text="Buat video pendek pertama untuk menarik pembeli ke etalase tokomu." icon="fa-clapperboard" :action="route('bakul.reels.create')" action-label="Buat Reels" />
    @else
        <div class="grid grid-3">
            @foreach ($reels as $reel)
                <div class="card">
                    <video class="reel-preview" src="{{ $reel->videoUrl() }}" muted playsinline preload="metadata" controls></video>
                    <div class="card__body">
                        <div class="row row--between mb-1">
                            <x-badge :label="$reel->is_active ? 'Tampil' : 'Disembunyi'" :tone="$reel->is_active ? 'success' : 'muted'" />
                            <span class="tiny muted">{{ $reel->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        <p class="small mb-1" style="white-space:pre-line;">{{ \Illuminate\Support\Str::limit($reel->description, 140) }}</p>

                        @if ($reel->resellerProducts->isNotEmpty())
                            <div class="row" style="gap:6px;">
                                @foreach ($reel->resellerProducts as $rp)
                                    @if ($rp->product)
                                        <span class="badge"><i class="fa-solid fa-tag"></i> {{ \Illuminate\Support\Str::limit($rp->product->name, 22) }}</span>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        <div class="row mt-2">
                            <form method="POST" action="{{ route('bakul.reels.toggle', $reel) }}" data-async>
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn--xs btn--outline">
                                    <i class="fa-solid {{ $reel->is_active ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                                    {{ $reel->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('bakul.reels.destroy', $reel) }}" data-async data-confirm="Hapus reels ini? Video tidak bisa dikembalikan.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--xs btn--danger">
                                    <i class="fa-solid fa-trash"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{ $reels->links() }}
    @endif
@endsection
