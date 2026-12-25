@extends('layouts.panel')

@section('title', 'Laporan Ekspor')
@section('heading', 'Laporan Ekspor')

@section('content')
    <p class="small muted">
        Ekspor laporan penjualan. Pilih mitra (opsional), rentang tanggal, dan format keluaran.
        Format <strong>PDF</strong> membuka halaman cetak yang bisa disimpan sebagai PDF dari browser.
    </p>

    <div class="card mb-2">
        <div class="card__body">
            <form method="GET" action="{{ route('admin.reports.export') }}" class="row" style="flex-wrap:wrap;gap:12px;align-items:flex-end;">
                <div class="field" style="min-width:220px;">
                    <label>Mitra UMKM</label>
                    <select name="mitra_id" class="input">
                        <option value="">Semua mitra</option>
                        @foreach ($mitras as $m)
                            <option value="{{ $m->id }}">{{ $m->business_name }} — {{ $m->user?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Dari tanggal</label>
                    <input type="date" name="from" class="input">
                </div>
                <div class="field">
                    <label>Sampai tanggal</label>
                    <input type="date" name="to" class="input">
                </div>
                <div class="field" style="min-width:180px;">
                    <label>Format</label>
                    <select name="format" class="input">
                        <option value="csv">Excel/CSV (tabel + ringkasan)</option>
                        <option value="pdf">PDF (halaman cetak)</option>
                        <option value="sql">Cadangan database (.sql)</option>
                    </select>
                </div>
                <button type="submit" class="btn btn--primary" data-no-instant>
                    <i class="fa-solid fa-file-export"></i> Ekspor
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card__body">
            <h3 style="margin:0 0 8px;">Isi laporan</h3>
            <ul class="small muted" style="margin:0;padding-left:18px;">
                <li>Nama pembeli, nama mitra UMKM, nama bakul ingser.</li>
                <li>Rincian pesanan: nomor, tanggal, status, subtotal, ongkir, biaya layanan, total.</li>
                <li>Metode pembayaran dan waktu dibayar.</li>
                <li>Ringkasan: jumlah pesanan, total penjualan, pesanan selesai/dibatalkan.</li>
                <li>Format .sql mengekspor seluruh database (struktur + data) untuk cadangan/pindah server.</li>
            </ul>
        </div>
    </div>
@endsection