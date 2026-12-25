<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan — ZYURA01 Store</title>
    <style>
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #2b1a0f; margin: 24px; }
        h1 { margin: 0 0 4px; font-size: 1.4rem; }
        .meta { color: #6b5a4a; font-size: .85rem; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: .8rem; }
        th, td { border: 1px solid #d8cfc3; padding: 6px 8px; }
        th { background: #f3e9dc; }
        .num { text-align: right; }
        .summary { margin-top: 14px; }
        .summary div { margin: 2px 0; }
        @media print { .noprint { display: none; } }
    </style>
</head>
<body>
    <h1>Laporan Penjualan — ZYURA01 Store</h1>
    <div class="meta">
        Mitra: {{ $mitra?->business_name ?? 'Semua mitra' }} ·
        Periode: {{ $from ?: 'awal' }} s/d {{ $to ?: 'sekarang' }} ·
        Dicetak: {{ now()->format('d/m/Y H:i') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th><th>No. Pesanan</th><th>Tanggal</th><th>Status</th>
                <th>Pembeli</th><th>Mitra</th><th>Bakul</th>
                <th class="num">Subtotal</th><th class="num">Ongkir</th>
                <th class="num">Biaya</th><th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orders as $i => $order)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $order->order_number }}</td>
                    <td>{{ optional($order->created_at)->format('d/m/Y H:i') }}</td>
                    <td>{{ $order->statusLabel() }}</td>
                    <td>{{ $order->buyer?->name ?? '-' }}</td>
                    <td>{{ $order->umkmProfile?->business_name ?? '-' }}</td>
                    <td>{{ $order->bakulUser?->name ?? '-' }}</td>
                    <td class="num">{{ number_format((float)$order->subtotal, 0, ',', '.') }}</td>
                    <td class="num">{{ number_format((float)$order->shipping_cost, 0, ',', '.') }}</td>
                    <td class="num">{{ number_format((float)$order->platform_fee, 0, ',', '.') }}</td>
                    <td class="num">{{ number_format((float)$order->total, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary">
        <strong>Ringkasan</strong>
        <div>Jumlah pesanan: {{ $summary['count'] }}</div>
        <div>Total subtotal: Rp {{ number_format($summary['subtotal'], 0, ',', '.') }}</div>
        <div>Total ongkir: Rp {{ number_format($summary['shipping'], 0, ',', '.') }}</div>
        <div>Total biaya layanan: Rp {{ number_format($summary['fee'], 0, ',', '.') }}</div>
        <div><strong>Total penjualan: Rp {{ number_format($summary['total'], 0, ',', '.') }}</strong></div>
        <div>Pesanan selesai: {{ $summary['completed'] }} · Dibatalkan: {{ $summary['cancelled'] }}</div>
    </div>

    <p class="noprint" style="margin-top:18px;">
        <button onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </p>
</body>
</html>