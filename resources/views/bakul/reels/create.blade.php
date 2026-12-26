@extends('layouts.panel')

@section('title', 'Buat Reels')
@section('heading', 'Buat Reels Promosi')

@section('content')
    <div class="grid-side">
        <div>
            <div class="card">
                <div class="card__head">
                    <h2>Video reels baru</h2>
                    <a href="{{ route('bakul.reels.index') }}" class="btn btn--xs btn--outline"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
                </div>
                <div class="card__body">
                    @if ($products->isEmpty())
                        <div class="flash flash--warning" style="margin-top:0;">
                            <i class="fa-solid fa-circle-info"></i>
                            <div>
                                <strong>Belum ada produk untuk ditandai.</strong>
                                Pastikan kamu punya kemitraan aktif dan produk di etalase dulu.
                            </div>
                        </div>
                    @else
                        <form method="POST" enctype="multipart/form-data" data-async
                              action="{{ route('bakul.reels.store') }}">
                            @csrf

                            <div class="field">
                                <label for="video">Video reels (MP4 atau WebM, maks. 80 MB) <span style="color:var(--red)">*</span></label>
                                <input id="video" type="file" name="video"
                                       accept="video/mp4,video/webm"
                                       required
                                       data-chunk-upload
                                       data-upload-purpose="video"
                                       data-upload-name="uploaded_video"
                                       data-upload-max-kb="81920"
                                       data-upload-max-files="1">
                                <div class="field__hint">
                                    Video diunggah per potongan kecil (512 KB) supaya ringan dan tidak memutus koneksi.
                                    Disarankan video vertikal 9:16, durasi 15–60 detik.
                                </div>
                                <div data-upload-status></div>
                            </div>

                            <div class="field">
                                <label for="description">Deskripsi reels <span style="color:var(--red)">*</span></label>
                                <textarea id="description" name="description" required maxlength="2000"
                                          placeholder="Ceritakan keunggulan produkmu, rasa, harga, promo, atau cara pesan...">{{ old('description') }}</textarea>
                                <div class="field__hint">Wajib diisi. Maksimal 2.000 karakter. Tulis singkat dan menarik.</div>
                            </div>

                            <div class="field">
                                <label>Tandai produk milikmu (pilih 1–6) <span style="color:var(--red)">*</span></label>
                                <div class="stack-sm" style="max-height:320px;overflow:auto;padding-right:4px;">
                                    @foreach ($products as $rp)
                                        @continue(! $rp->product)
                                        <label class="check reel-product-pick">
                                            <input type="checkbox" name="products[]" value="{{ $rp->id }}"
                                                   @checked(in_array($rp->id, (array) old('products', [])))>
                                            <img src="{{ $rp->product->imageUrl() }}" alt="{{ $rp->product->name }}"
                                                 style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid var(--line);flex:0 0 auto;">
                                            <span class="grow">
                                                <span class="strong" style="display:block;">{{ $rp->product->name }}</span>
                                                <span class="tiny muted">
                                                    {{ rupiah($rp->sellPrice()) }} · stok {{ $rp->stock_available }}
                                                    @if (! $rp->is_listed) · belum tampil di etalase @endif
                                                </span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="field__hint">Hanya produk dari kemitraan aktifmu sendiri yang bisa ditandai.</div>
                            </div>

                            <div class="row">
                                <button class="btn" type="submit"><i class="fa-solid fa-upload"></i> Terbitkan Reels</button>
                                <a href="{{ route('bakul.reels.index') }}" class="btn btn--ghost">Batal</a>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <aside>
            <div class="card mb-2">
                <div class="card__head"><h2 style="font-size:1rem;">Tips reels menarik</h2></div>
                <div class="card__body">
                    <ul class="small muted" style="padding-left:18px;margin:0;display:grid;gap:8px;">
                        <li>Rekam video vertikal (9:16) dengan cahaya cukup.</li>
                        <li>Tunjukkan produk saat dibuka, dicicipi, atau dikemas.</li>
                        <li>Tulis deskripsi yang jelas: rasa, harga, dan cara pesan.</li>
                        <li>Tandai produk agar pembeli langsung bisa membuka katalog.</li>
                        <li>Gunakan suara asli atau musik yang kamu punya haknya.</li>
                    </ul>
                </div>
            </div>
            <div class="card">
                <div class="card__body">
                    <p class="small muted mb-0">
                        Reels yang kamu terbitkan tampil di <a href="{{ route('reels.index') }}" target="_blank" rel="noopener" class="strong">halaman Reels</a>,
                        beranda, dan halaman tokomu.
                    </p>
                </div>
            </div>
        </aside>
    </div>
@endsection
