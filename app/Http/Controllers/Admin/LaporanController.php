<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\UmkmProfile;
use App\Services\DatabaseBrowser;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LaporanController extends Controller
{
    public function __construct(private readonly DatabaseBrowser $browser)
    {
    }

    public function index()
    {
        return view('admin.laporan.index', [
            'mitras' => UmkmProfile::query()->with('user')->orderBy('business_name')->get(),
        ]);
    }

    public function export(Request $request)
    {
        $format = (string) $request->input('format', 'csv');
        $mitraId = $request->input('mitra_id');
        $from = $request->input('from');
        $to = $request->input('to');

        if ($format === 'sql') {
            return response($this->browser->dump(), 200, [
                'Content-Type' => 'application/sql; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="zyura01-backup-'.now()->format('Ymd-His').'.sql"',
            ]);
        }

        $orders = $this->filteredOrders($mitraId, $from, $to);

        if ($format === 'pdf') {
            return view('admin.laporan.print', [
                'orders' => $orders,
                'mitra' => $mitraId ? UmkmProfile::find($mitraId) : null,
                'from' => $from,
                'to' => $to,
                'summary' => $this->summary($orders),
            ]);
        }

        // CSV (Excel-compatible)
        $filename = 'zyura01-laporan-penjualan-'.now()->format('Ymd-His').'.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function () use ($orders): void {
            $handle = fopen('php://output', 'w');
            // BOM agar Excel membaca UTF-8 dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No', 'No. Pesanan', 'Tanggal', 'Status',
                'Pembeli', 'Mitra (UMKM)', 'Bakul Ingser',
                'Subtotal', 'Ongkir', 'Biaya Layanan', 'Total',
                'Metode Bayar', 'Dibayar Pada',
            ]);

            $no = 1;
            foreach ($orders as $order) {
                fputcsv($handle, [
                    $no++,
                    $order->order_number,
                    optional($order->created_at)->format('d/m/Y H:i'),
                    $order->statusLabel(),
                    $order->buyer?->name ?? '-',
                    $order->umkmProfile?->business_name ?? '-',
                    $order->bakulUser?->name ?? '-',
                    (float) $order->subtotal,
                    (float) $order->shipping_cost,
                    (float) $order->platform_fee,
                    (float) $order->total,
                    $order->payment?->method ?? '-',
                    optional($order->paid_at)->format('d/m/Y H:i') ?? '-',
                ]);
            }

            // Ringkasan
            fputcsv($handle, []);
            $summary = $this->summary($orders);
            fputcsv($handle, ['RINGKASAN']);
            fputcsv($handle, ['Jumlah Pesanan', $summary['count']]);
            fputcsv($handle, ['Total Subtotal', $summary['subtotal']]);
            fputcsv($handle, ['Total Ongkir', $summary['shipping']]);
            fputcsv($handle, ['Total Biaya Layanan', $summary['fee']]);
            fputcsv($handle, ['Total Penjualan', $summary['total']]);
            fputcsv($handle, ['Pesanan Selesai', $summary['completed']]);
            fputcsv($handle, ['Pesanan Dibatalkan', $summary['cancelled']]);

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function filteredOrders($mitraId, $from, $to)
    {
        $query = Order::query()
            ->with(['buyer', 'umkmProfile.user', 'bakulUser', 'payment'])
            ->orderByDesc('created_at');

        if ($mitraId) {
            $query->where('umkm_profile_id', $mitraId);
        }

        if ($from) {
            $query->whereDate('created_at', '>=', Carbon::parse($from)->toDateString());
        }

        if ($to) {
            $query->whereDate('created_at', '<=', Carbon::parse($to)->toDateString());
        }

        return $query->get();
    }

    private function summary($orders): array
    {
        return [
            'count'      => $orders->count(),
            'subtotal'   => (float) $orders->sum('subtotal'),
            'shipping'   => (float) $orders->sum('shipping_cost'),
            'fee'        => (float) $orders->sum('platform_fee'),
            'total'      => (float) $orders->sum('total'),
            'completed'  => $orders->where('status', Order::COMPLETED)->count(),
            'cancelled'  => $orders->where('status', Order::CANCELLED)->count(),
        ];
    }
}