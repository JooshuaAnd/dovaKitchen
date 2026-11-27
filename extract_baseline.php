<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Carbon\Carbon;

$csvLines = file('C:/Users/LENOVO/Katalon Studio/My First Web Recording Project/Data Files/dataset_rfm_74_pelanggan.csv', FILE_IGNORE_NEW_LINES);
array_shift($csvLines);

$data = [];
foreach ($csvLines as $line) {
    $cols = str_getcsv($line);
    if (count($cols) < 10) continue;
    $id = (int)$cols[0];
    $u = User::with(['orders' => function($q) { 
        $q->where('payment_status', 'paid')
          ->where('created_at', '<=', '2026-10-31 23:59:59')
          ->orderBy('created_at', 'desc'); 
    }])->find($id);
    if (!$u) continue;

    $createdAt = Carbon::parse($u->created_at)->format('Y-m-d');
    $orders = $u->orders;
    $latestOrder = $orders->first();
    $lastOrderAt = $latestOrder ? Carbon::parse($latestOrder->created_at)->format('Y-m-d') : '';
    $totalPaid = $orders->sum('total_amount');
    $paidCount = $orders->count();

    $data[] = [
        'id' => $u->id,
        'nama' => $u->name,
        'telp' => $u->phone,
        'tgl_daftar' => $createdAt,
        'tgl_transaksi_terakhir' => $lastOrderAt,
        'frekuensi' => $paidCount,
        'total_belanja' => (float)$totalPaid,
    ];
}

file_put_contents('d:/Web Dova Kitchen/scratch_customers.json', json_encode($data, JSON_PRETTY_PRINT));
echo 'Exported ' . count($data) . ' customers.' . PHP_EOL;
