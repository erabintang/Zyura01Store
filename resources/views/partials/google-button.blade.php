@php($googleRole = $role ?? 'pembeli')

<div class="mt-2">
    <div class="row" style="gap:10px;margin-bottom:10px;">
        <span style="height:1px;background:var(--line);flex:1;"></span>
        <span class="tiny muted">atau</span>
        <span style="height:1px;background:var(--line);flex:1;"></span>
    </div>

    <a href="{{ route('auth.google', ['role' => $googleRole]) }}" class="btn btn--block btn--outline" data-no-instant>
        <i class="fa-brands fa-google" style="color:#DB4437;"></i> Lanjut dengan Google
    </a>

    <p class="tiny muted center mt-1 mb-0">
        Google hanya untuk Mitra UMKM, Bakul Ingser, dan Pembeli. Admin Web masuk lewat halaman login admin.
    </p>
</div>
