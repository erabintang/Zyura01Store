@extends('layouts.app')

@section('title', 'Pusat Bantuan | SMEXPO')

@section('content')
    <div class="container">
        <nav class="crumbs" aria-label="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Pusat Bantuan</span>
        </nav>

        <div class="page-head">
            <h1 class="page-title">Pusat Bantuan</h1>
            <p class="page-desc">Pertanyaan umum seputar belanja, pembayaran, dan berjualan di SMEXPO.</p>
        </div>

        <div class="row g-3 g-lg-4 mt-1">
            <div class="col-lg-8">
                <div class="accordion" id="faqAccordion">
                    @foreach ($faqs as $index => $faq)
                        <div class="accordion-item mb-2" style="border:1px solid var(--line);border-radius:10px;overflow:hidden;">
                            <h2 class="accordion-header" id="faqHeading{{ $index }}">
                                <button class="accordion-button {{ $index === 0 ? '' : 'collapsed' }}" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#faq{{ $index }}"
                                        aria-expanded="{{ $index === 0 ? 'true' : 'false' }}" aria-controls="faq{{ $index }}"
                                        style="font-size:13px;font-weight:700;color:var(--navy);background:#fff;">
                                    {{ $faq['question'] }}
                                </button>
                            </h2>
                            <div id="faq{{ $index }}" class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}"
                                 aria-labelledby="faqHeading{{ $index }}" data-bs-parent="#faqAccordion">
                                <div class="accordion-body" style="font-size:12.5px;color:#4a5663;line-height:1.8;">
                                    {{ $faq['answer'] }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="col-lg-4">
                <div class="panel mb-3">
                    <div class="panel-head"><h2 class="panel-title">Butuh bantuan lain?</h2></div>
                    <div class="panel-body">
                        <p class="text-muted-sm">Tim dukungan SMEXPO siap membantu pada hari kerja 08.00–17.00 WIB.</p>
                        <div class="d-flex align-items-center gap-2 mb-2" style="font-size:12.5px;">
                            <i class="fa-regular fa-envelope" style="color:var(--gold)"></i> bantuan@smexpo.pertamina.com
                        </div>
                        <div class="d-flex align-items-center gap-2 mb-2" style="font-size:12.5px;">
                            <i class="fa-solid fa-phone" style="color:var(--gold)"></i> 1500 000
                        </div>
                        <div class="d-flex align-items-center gap-2" style="font-size:12.5px;">
                            <i class="fa-regular fa-comments" style="color:var(--gold)"></i> Chat penjual via Kotak Masuk
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-head"><h2 class="panel-title">Pintasan</h2></div>
                    <div class="panel-body d-grid gap-2">
                        <a href="{{ route('account.orders.index') }}" class="btn btn-ghost btn-sm">Lacak Pesanan</a>
                        <a href="{{ route('account.addresses.index') }}" class="btn btn-ghost btn-sm">Kelola Alamat</a>
                        <a href="{{ route('pages.terms') }}" class="btn btn-ghost btn-sm">Syarat &amp; Ketentuan</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
