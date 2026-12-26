{{-- Chatbot tampil untuk semua pengunjung, baik yang sudah masuk maupun belum. --}}
<div id="zyura-ai" class="zyura-ai" aria-live="polite">
    <button type="button" class="zyura-ai__fab" id="zyura-ai-fab" aria-label="Buka asisten AI">
        <i class="fa-solid fa-robot"></i>
    </button>

    <div class="zyura-ai__panel" id="zyura-ai-panel" hidden>
        <div class="zyura-ai__head">
            <strong>Asisten ZYURA01</strong>
            <button type="button" class="zyura-ai__close" id="zyura-ai-close" aria-label="Tutup">&times;</button>
        </div>
        <div class="zyura-ai__messages" id="zyura-ai-messages"></div>
        <div class="zyura-ai__input">
            <button type="button" id="zyura-ai-mic" class="zyura-ai__icon" title="Bicara (STT)" aria-label="Bicara">
                <i class="fa-solid fa-microphone"></i>
            </button>
            <input type="text" id="zyura-ai-text" placeholder="Tanya apa saja..." autocomplete="off">
            <button type="button" id="zyura-ai-send" class="zyura-ai__icon" aria-label="Kirim">
                <i class="fa-solid fa-paper-plane"></i>
            </button>
        </div>
        <label class="zyura-ai__tts">
            <input type="checkbox" id="zyura-ai-tts"> Dengarkan jawaban (TTS)
        </label>
    </div>
</div>

@auth
@php
    // Peran yang dipakai untuk langkah panduan (Bakul bisa sedang mode Pembeli).
    $tourUser = auth()->user();
    $tourRole = $tourUser?->isBakul() && session('active_role') === 'pembeli'
        ? 'pembeli'
        : ($tourUser?->role ?? 'pembeli');
@endphp

<div id="zyura-tour" class="ztour" role="dialog" aria-modal="true" aria-labelledby="ztour-title"
     data-role="{{ $tourRole }}" data-user="{{ $tourUser?->id }}" hidden>
    <div class="ztour__spot" data-tour-spot aria-hidden="true"></div>

    <div class="ztour__card" data-tour-card>
        <div class="ztour__step" data-tour-step>Langkah 1</div>
        <h3 id="ztour-title" data-tour-title>Panduan ZYURA01 Store</h3>
        <p data-tour-text>Ikuti langkah singkat ini untuk mengenal menu panel kamu.</p>

        <div class="ztour__actions">
            <button type="button" class="btn btn--sm btn--ghost" data-tour-skip>Lewati</button>
            <div class="ztour__nav">
                <button type="button" class="btn btn--sm btn--outline" data-tour-prev>Sebelumnya</button>
                <button type="button" class="btn btn--sm" data-tour-next>Lanjut</button>
            </div>
        </div>
    </div>
</div>

@endauth

<style>
.zyura-ai { position: fixed; right: 18px; bottom: 78px; z-index: 9990; font-family: inherit; }
/* Di layar kecil tombol AI & customer service dinaikkan agar tidak menutupi konten/dock. */
@media (max-width: 880px) {
    .zyura-ai { right: 12px; bottom: calc(136px + env(safe-area-inset-bottom)); }
    .has-dock .zyura-ai { bottom: calc(136px + env(safe-area-inset-bottom)); }
    .zyura-ai__fab { width: 46px; height: 46px; font-size: 1.05rem; }
    .zyura-ai__panel { position: fixed; left: 12px; right: 12px; bottom: calc(190px + env(safe-area-inset-bottom)); width: auto; max-width: none; }
    .zyura-ai__messages { height: 38vh; min-height: 160px; }
}
.zyura-ai__fab { width: 52px; height: 52px; border-radius: 50%; border: none; background: #F7941D; color: #fff; font-size: 1.2rem; box-shadow: 0 6px 18px rgba(0,0,0,.25); cursor: pointer; }
.zyura-ai__panel { position: absolute; right: 0; bottom: 64px; width: 320px; max-width: 90vw; background: #fff; border-radius: 12px; box-shadow: 0 12px 32px rgba(0,0,0,.25); overflow: hidden; display: flex; flex-direction: column; }
.zyura-ai__panel[hidden] { display: none; }
.zyura-ai__head { display: flex; justify-content: space-between; align-items: center; padding: 10px 12px; background: #3E2415; color: #fff; }
.zyura-ai__close { background: none; border: none; color: #fff; font-size: 1.4rem; cursor: pointer; }
.zyura-ai__messages { height: 260px; overflow-y: auto; padding: 10px; font-size: .85rem; }
.zyura-ai__msg { margin-bottom: 8px; padding: 8px 10px; border-radius: 8px; max-width: 90%; white-space: pre-wrap; overflow-wrap: anywhere; line-height: 1.45; }
.zyura-ai__msg.user { background: #F7941D; color: #fff; margin-left: auto; }
.zyura-ai__msg.bot { background: #f3e9dc; color: #2b1a0f; }
.zyura-ai__input { display: flex; gap: 6px; padding: 8px; border-top: 1px solid #eee; }
.zyura-ai__input input { flex: 1; border: 1px solid #ddd; border-radius: 8px; padding: 6px 8px; }
.zyura-ai__icon { background: #3E2415; color: #fff; border: none; border-radius: 8px; width: 34px; height: 34px; cursor: pointer; }
.zyura-ai__tts { font-size: .75rem; padding: 0 10px 10px; color: #6b5a4a; }

.ztour { position: fixed; inset: 0; z-index: 9996; }
.ztour[hidden] { display: none; }
.ztour__spot { position: fixed; border-radius: 10px; pointer-events: none; display: none;
    box-shadow: 0 0 0 9999px rgba(0,0,0,.55), 0 0 0 3px #F7941D;
    transition: left .18s ease, top .18s ease, width .18s ease, height .18s ease; }
.ztour__card { position: fixed; width: 330px; max-width: calc(100vw - 24px); background: #fff; color: #2b1a0f;
    border-radius: 12px; padding: 16px; box-shadow: 0 14px 40px rgba(0,0,0,.35); }
.ztour__card h3 { margin: 2px 0 6px; font-size: 1.05rem; }
.ztour__card p { margin: 0 0 14px; font-size: .875rem; color: #5b4a3c; line-height: 1.5; }
.ztour__step { font-size: .7rem; letter-spacing: .04em; text-transform: uppercase; color: #B7791F; font-weight: 700; }
.ztour__actions { display: flex; align-items: center; gap: 6px; }
.ztour__nav { margin-left: auto; display: flex; gap: 6px; }
.ztour__nav .btn[disabled] { opacity: .45; cursor: not-allowed; }
</style>
