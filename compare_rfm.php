<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Services\RfmService;
use Carbon\Carbon;

$analysisDate = Carbon::parse('2026-10-31 23:59:59');
$rfmService = app(RfmService::class);

$users = User::where('is_admin', false)
    ->with([
        'orders' => function ($q) {
            $q->with(['orderItems.menu.allergens'])->orderBy('created_at', 'desc');
        }
    ])
    ->get();

$res = $rfmService->analyzeUsers($users, $analysisDate);
$usersById = [];
foreach ($res['users'] as $u) {
    $usersById[$u['id']] = $u;
}

$csvPath = 'C:/Users/LENOVO/Katalon Studio/My First Web Recording Project/Data Files/dataset_rfm_74_pelanggan.csv';
$csvLines = file($csvPath, FILE_IGNORE_NEW_LINES);
$header = str_getcsv(array_shift($csvLines));

$stats = [
    'recency' => ['cocok' => 0, 'beda' => 0, 'diffs' => []],
    'frequency' => ['cocok' => 0, 'beda' => 0, 'diffs' => []],
    'monetary' => ['cocok' => 0, 'beda' => 0, 'diffs' => []],
    'score_rfm' => ['cocok' => 0, 'beda' => 0, 'diffs' => []],
    'segment' => ['cocok' => 0, 'beda' => 0, 'diffs' => []],
];

foreach ($csvLines as $line) {
    $cols = str_getcsv($line);
    if (count($cols) < 15) continue;
    $id = (int)$cols[1];
    $nama = $cols[2];
    $csvR = (int)$cols[6];
    $csvF = (int)$cols[7];
    $csvM = (float)$cols[8];
    $csvCode = trim($cols[13]);
    $csvSeg = trim($cols[15]);

    if (!isset($usersById[$id])) {
        echo "User not found in DB: $id - $nama\n";
        continue;
    }

    $sysUser = $usersById[$id];
    $rfm = $sysUser['rfm'];

    $sysF = (int)$rfm['frequency_paid_orders'];
    $sysM = (float)$rfm['monetary_total_spent'];
    $sysR = (int)$rfm['recency_days'];
    $sysSeg = trim($rfm['segment']);
    $sysCode = trim($rfm['rfm_code'] ?? '');

    // Check Recency
    if ($csvR === $sysR) {
        $stats['recency']['cocok']++;
    } else {
        $stats['recency']['beda']++;
        $stats['recency']['diffs'][] = ['id' => $id, 'nama' => $nama, 'csv' => $csvR, 'sys' => $sysR];
    }

    // Check Frequency
    if ($csvF === $sysF) {
        $stats['frequency']['cocok']++;
    } else {
        $stats['frequency']['beda']++;
        $stats['frequency']['diffs'][] = ['id' => $id, 'nama' => $nama, 'csv' => $csvF, 'sys' => $sysF];
    }

    // Check Monetary
    if (abs($csvM - $sysM) < 1.0) {
        $stats['monetary']['cocok']++;
    } else {
        $stats['monetary']['beda']++;
        $stats['monetary']['diffs'][] = ['id' => $id, 'nama' => $nama, 'csv' => $csvM, 'sys' => $sysM];
    }

    // Check Segmentasi
    if (strcasecmp($csvSeg, $sysSeg) === 0) {
        $stats['segment']['cocok']++;
    } else {
        $stats['segment']['beda']++;
        $stats['segment']['diffs'][] = ['id' => $id, 'nama' => $nama, 'csv' => $csvSeg, 'sys' => $sysSeg];
    }
}

echo "=== STATISTIK KESESUAIAN PARAMETER DATASET BARU ===\n";
echo "Recency   : Cocok = " . $stats['recency']['cocok'] . ", Beda = " . $stats['recency']['beda'] . " (" . round($stats['recency']['cocok'] / 92 * 100, 2) . "%)\n";
echo "Frequency : Cocok = " . $stats['frequency']['cocok'] . ", Beda = " . $stats['frequency']['beda'] . " (" . round($stats['frequency']['cocok'] / 92 * 100, 2) . "%)\n";
echo "Monetary  : Cocok = " . $stats['monetary']['cocok'] . ", Beda = " . $stats['monetary']['beda'] . " (" . round($stats['monetary']['cocok'] / 92 * 100, 2) . "%)\n";
echo "Segmentasi: Cocok = " . $stats['segment']['cocok'] . ", Beda = " . $stats['segment']['beda'] . " (" . round($stats['segment']['cocok'] / 92 * 100, 2) . "%)\n";

if (!empty($stats['segment']['diffs'])) {
    echo "\nDiffs Segmentasi:\n" . json_encode($stats['segment']['diffs'], JSON_PRETTY_PRINT) . "\n";
}
