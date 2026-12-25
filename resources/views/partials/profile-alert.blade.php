@php
    $missingItems = $profileMissing ?? [];
    $percent      = $profilePercent ?? 100;
@endphp

@if (! empty($missingItems))
    <div class="card mb-2" style="border-color:#F3C46B;background:#FFF8E8;">
        <div class="card__body">
            <div class="row" style="align-items:flex-start;gap:12px;">
                <i class="fa-solid fa-circle-exclamation" style="color:#B7791F;font-size:1.4rem;margin-top:2px;" aria-hidden="true"></i>
                <div class="grow">
                    <div class="row row--between" style="gap:8px;">
                        <strong>Lengkapi profil kamu — {{ $percent }}% selesai</strong>
                        <span class="badge badge--warning">Wajib</span>
                    </div>
                    <p class="small muted mt-1 mb-1">
                        Yang belum diisi: <strong>{{ implode(', ', $missingItems) }}</strong>.
                        Profil lengkap diperlukan untuk transaksi penting seperti checkout, mengajukan kemitraan, dan menjual produk.
                    </p>
                    <a class="btn btn--sm" href="{{ $profileCompletionUrl ?? route('home') }}">
                        <i class="fa-solid fa-user-pen"></i> Lengkapi sekarang
                    </a>
                </div>
            </div>
        </div>
    </div>
@endif
