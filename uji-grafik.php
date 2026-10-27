<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Carbon;

$now = Carbon::now();
$paid = ['waiting_confirmation', 'packing', 'shipped', 'completed'];

// Persis seperti Admin\DashboardController
$revenueByMonth = App\Models\Order::whereIn('status', $paid)
    ->where('created_at', '>=', $now->copy()->subMonths(11)->startOfMonth())
    ->selectRaw("date_format(created_at, '%Y-%m') as ym, sum(total) as revenue")
    ->groupBy('ym')
    ->pluck('revenue', 'ym');

echo "Tipe: ".get_class($revenueByMonth)."\n";
echo "Count: ".$revenueByMonth->count()."\n";
echo "Keys: ".json_encode($revenueByMonth->keys())."\n";
echo "ToArray: ".json_encode($revenueByMonth->toArray())."\n";

$probe = $now->copy()->startOfMonth()->format('Y-%m');
echo "Probe key: {$probe}\n";
echo "Probe lookup: ".var_export($revenueByMonth[$probe] ?? 'MISSING', true)."\n";
