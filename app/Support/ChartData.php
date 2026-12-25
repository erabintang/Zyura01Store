<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Collection;

class ChartData
{
    public const STATUS_COLORS = [
        Order::PENDING_PAYMENT      => '#F7941D',
        Order::WAITING_CONFIRMATION => '#B8860B',
        Order::PROCESSING           => '#2F7BB5',
        Order::SHIPPED              => '#8B5CF6',
        Order::COMPLETED            => '#6DA544',
        Order::CANCELLED            => '#D9534F',
    ];

    /** Diagram bulat komposisi status pesanan (hanya status yang ada isinya). */
    public static function orderStatus(Collection|array $counts): array
    {
        return collect(Order::LABELS)
            ->map(fn ($label, $status) => [
                'label' => $label,
                'value' => (int) (is_array($counts) ? ($counts[$status] ?? 0) : $counts->get($status, 0)),
                'color' => self::STATUS_COLORS[$status] ?? '#A98E78',
            ])
            ->filter(fn ($row) => $row['value'] > 0)
            ->values()
            ->all();
    }

    /** Deret omzet & jumlah pesanan per hari selama $days hari terakhir (hari kosong tetap tampil). */
    public static function dailyOrders($query, int $days = 7): array
    {
        $rows = (clone $query)
            ->where('created_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->selectRaw('DATE(created_at) as tanggal, COUNT(*) as jumlah, SUM(total) as total')
            ->groupBy('tanggal')
            ->get()
            ->keyBy('tanggal');

        return collect(range($days - 1, 0))
            ->map(function (int $i) use ($rows) {
                $date = now()->subDays($i);
                $row  = $rows->get($date->toDateString());

                return [
                    'label' => $date->format('d/m'),
                    'value' => (float) ($row->total ?? 0),
                    'hint'  => (int) ($row->jumlah ?? 0) . ' pesanan',
                ];
            })
            ->all();
    }
}
