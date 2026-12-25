@extends('layouts.panel')

@section('title', 'Pengaturan Pembayaran')
@section('heading', 'Pengaturan Pembayaran')

@section('content')
    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>Metode & instruksi</h2>
                    <x-badge :label="$qrisValid ? 'QRIS siap' : 'QRIS belum diatur'" :tone="$qrisValid ? 'success' : 'warning'" />
                </div>
                <div class="card__body">
                    <form method="POST" action="{{ route('admin.settings.update') }}" data-async>
                        @csrf
                        @method('PUT')

                        <div class="form-grid">
                            <div class="field">
                                <label for="ewallet_number">Nomor HP e-wallet merchant</label>
                                <input id="ewallet_number" type="tel" name="ewallet_number" value="{{ $ewalletNumber }}" placeholder="08xxxxxxxxxx">
                                <div class="field__hint">Diubah sistem menjadi nomor Virtual Account per pesanan.</div>
                            </div>
                            <div class="field">
                                <label for="instructions">Instruksi pembayaran singkat</label>
                                <input id="instructions" type="text" name="instructions" value="{{ $instructions }}" maxlength="500">
                            </div>
                        </div>

                        <div class="field">
                            <label for="qris_payload">Payload QRIS statis (diawali 000201)</label>
                            <textarea id="qris_payload" name="qris_payload" rows="4" placeholder="00020101021126...">{{ $qrisPayload }}</textarea>
                            <div class="field__hint">Nominal pesanan disisipkan otomatis (tag 54) sehingga pembeli tidak salah ketik nominal.</div>
                        </div>

                        <h3 style="font-size:1rem;">Field form konfirmasi</h3>
                        <p class="small muted">
                            Field email pemesan selalu diambil dari data order dan tidak bisa diubah pembeli.
                        </p>

                        @foreach ($fieldCatalog as $index => $catalog)
                            @php($saved = collect($fields)->firstWhere('key', $catalog['key']))
                            <div class="card mb-1" style="box-shadow:none;">
                                <div class="card__body">
                                    <input type="hidden" name="fields[{{ $index }}][key]" value="{{ $catalog['key'] }}">
                                    <div class="form-grid">
                                        <div class="field">
                                            <label for="label-{{ $catalog['key'] }}">Label</label>
                                            <input id="label-{{ $catalog['key'] }}" type="text" name="fields[{{ $index }}][label]"
                                                   value="{{ $saved['label'] ?? $catalog['label'] }}" required>
                                        </div>
                                        <div class="field">
                                            <label for="type-{{ $catalog['key'] }}">Tipe</label>
                                            <select id="type-{{ $catalog['key'] }}" name="fields[{{ $index }}][type]">
                                                @foreach (['text' => 'Teks', 'email' => 'Email', 'number' => 'Angka', 'textarea' => 'Catatan', 'file' => 'Upload file', 'select' => 'Dropdown'] as $type => $label)
                                                    <option value="{{ $type }}" @selected(($saved['type'] ?? $catalog['type']) === $type)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label class="check" style="margin-top:28px;">
                                                <input type="checkbox" name="fields[{{ $index }}][enabled]" value="1" @checked($saved !== null || $catalog['required'])>
                                                <span>Tampilkan</span>
                                            </label>
                                        </div>
                                        <div class="field">
                                            <label class="check" style="margin-top:28px;">
                                                <input type="checkbox" name="fields[{{ $index }}][required]" value="1" @checked($saved['required'] ?? $catalog['required'])>
                                                <span>Wajib diisi</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan pengaturan</button>
                    </form>
                </div>
            </div>
        </div>

        <aside>
            <div class="card mb-2">
                <div class="card__head"><h2 style="font-size:1rem;">Gambar QRIS</h2></div>
                <div class="card__body">
                    @if ($qrisImage)
                        <img src="{{ asset('storage/' . $qrisImage) }}" alt="QRIS toko" style="width:100%;max-width:200px;border-radius:10px;border:1px solid var(--line);">
                    @else
                        <p class="small muted">Belum ada gambar QRIS.</p>
                    @endif

                    <form method="POST" action="{{ route('admin.settings.qris') }}" enctype="multipart/form-data" class="stack-sm mt-2" data-async>
                        @csrf
                        <div class="field mb-0">
                            <label for="qris_image">Unggah gambar QRIS</label>
                            <input id="qris_image" type="file" name="qris_image" accept="image/*" required>
                        </div>
                        <button class="btn btn--sm" type="submit">Unggah</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card__body small muted">
                    <h3 style="font-size:1rem;">Alur verifikasi</h3>
                    <ol style="padding-left:18px;">
                        <li>Pembeli mengirim bukti di halaman terima kasih.</li>
                        <li>Bakul/Admin menekan <strong>Verifikasi</strong>.</li>
                        <li>Order otomatis berubah ke <strong>Diproses</strong> dan pembeli menerima email.</li>
                    </ol>
                </div>
            </div>
        </aside>
    </div>
@endsection
