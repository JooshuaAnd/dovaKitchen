<?php

namespace App\Services;

use App\Jobs\SendCrmSegmentCampaignJob;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Service Analisis RFM (Recency, Frequency, Monetary) & Otomasi CRM:
// Dipanggil oleh DashboardController, UserController, CatalogController, VoucherController, CustomerAccessController, ProfileController, & Console Commands.
// Menghitung skor R/F/M tiap pelanggan, menentukan segmen (Loyal, Big Spender, Reguler, Baru, Tidak Aktif, Belum Belanja),
// menyinkronkan voucher RFM, dan mengirim email Welcome/CRM Campaign.
class RfmService
{
    /**
     * Default configurable fixed thresholds.
     */
    protected array $thresholds = [
        'recency' => [
            5 => 7,   // <= 7 days
            4 => 14,  // <= 14 days
            3 => 30,  // <= 30 days
            2 => 60,  // <= 60 days
            // 1 => > 60 days
        ],
        'frequency' => [
            5 => 10,  // >= 10 orders
            4 => 5,   // >= 5 orders
            3 => 3,   // >= 3 orders
            2 => 2,   // >= 2 orders
            // 1 => 1 order
        ],
        'monetary' => [
            5 => 750000, // >= Rp 750.000
            4 => 500000,  // >= Rp 500.000
            3 => 250000,  // >= Rp 250.000
            2 => 100000,  // >= Rp 100.000
            // 1 => < Rp 100.000
        ],
    ];

    public function __construct(array $customThresholds = [])
    {
        if (!empty($customThresholds)) {
            $this->thresholds = array_replace_recursive($this->thresholds, $customThresholds);
        }
    }

    /**
     * Process all users and compute RFM metrics, scores, segments, preferences, and summary KPI.
     *
     * @param Collection|array $users
     * @param Carbon|null $analysisDate
     * @param array $options ['force_method' => 'quintile'|'fixed_threshold']
     * @return array ['users' => Collection, 'summary' => array]
     */
    public function analyzeUsers(Collection|array $users, ?Carbon $analysisDate = null, array $options = []): array
    {
        $usersCollection = $users instanceof Collection ? $users : collect($users);
        $analysisDate = $analysisDate ? $analysisDate->copy() : Carbon::now();

        // 1. Calculate raw metrics for all users
        $rawRecords = $usersCollection->map(function ($user) use ($analysisDate) {
            $raw = $this->computeRawMetrics($user, $analysisDate);
            return [
                'user' => $user,
                'raw' => $raw,
            ];
        });

        // 2. Separate users with valid transactions
        $validRecords = $rawRecords->filter(fn ($item) => $item['raw']['has_valid_orders'])->values();

        // 3. Determine scoring method (Quintile vs Fixed Threshold)
        $scoringMethod = $this->determineScoringMethod($validRecords, $options);

        // 4. Compute quintile cutoffs if quintile method is eligible and chosen
        $quintileCutoffs = [];
        if ($scoringMethod === 'quintile') {
            $quintileCutoffs = [
                'recency' => $this->calculateQuintileCutoffs($validRecords->pluck('raw.recency_days')->all()),
                'frequency' => $this->calculateQuintileCutoffs($validRecords->pluck('raw.frequency_paid_orders')->all()),
                'monetary' => $this->calculateQuintileCutoffs($validRecords->pluck('raw.monetary_total_spent')->all()),
            ];
        }

        // 5. Score and segment each user
        $processedUsers = $rawRecords->map(function ($item) use ($scoringMethod, $quintileCutoffs) {
            $user = $item['user'];
            $raw = $item['raw'];

            if (!$raw['has_valid_orders']) {
                $segmentData = $this->determineSegment(null, null, null, $raw);
                $rfmData = array_merge($raw, [
                    'score_r' => null,
                    'score_f' => null,
                    'score_m' => null,
                    'rfm_code' => null,
                    'rfm_total_score' => null,
                    'segment' => $segmentData['segment'],
                    'segment_description' => $segmentData['segment_description'],
                    'crm_recommendation' => $segmentData['crm_recommendation'],
                    'badge_color' => $segmentData['badge_color'],
                    'voucher_preset' => $segmentData['voucher_preset'] ?? null,
                    'scoring_method' => null,
                ]);
            } else {
                $scoreR = $this->scoreRecency($raw['recency_days'], $scoringMethod, $quintileCutoffs['recency'] ?? []);
                $scoreF = $this->scoreFrequency($raw['frequency_paid_orders'], $scoringMethod, $quintileCutoffs['frequency'] ?? []);
                $scoreM = $this->scoreMonetary($raw['monetary_total_spent'], $scoringMethod, $quintileCutoffs['monetary'] ?? []);

                $rfmCode = sprintf('%d%d%d', $scoreR, $scoreF, $scoreM);
                $rfmTotalScore = $scoreR + $scoreF + $scoreM;

                $segmentData = $this->determineSegment($scoreR, $scoreF, $scoreM, $raw);

                $rfmData = array_merge($raw, [
                    'score_r' => $scoreR,
                    'score_f' => $scoreF,
                    'score_m' => $scoreM,
                    'rfm_code' => $rfmCode,
                    'rfm_total_score' => $rfmTotalScore,
                    'segment' => $segmentData['segment'],
                    'segment_description' => $segmentData['segment_description'],
                    'crm_recommendation' => $segmentData['crm_recommendation'],
                    'badge_color' => $segmentData['badge_color'],
                    'voucher_preset' => $segmentData['voucher_preset'] ?? null,
                    'scoring_method' => $scoringMethod,
                ]);
            }

            // Format for Inertia & Vue
            $userData = is_array($user) ? $user : $user->toArray();
            $userData['orders_count'] = $raw['total_orders'];
            $userData['orders_max_created_at'] = $raw['recency_last_order_at'];
            $userData['rfm'] = $rfmData;

            return $userData;
        });

        // 6. Generate summary KPI
        $summary = $this->generateSummary($processedUsers);

        return [
            'users' => $processedUsers,
            'summary' => $summary,
            'scoring_method' => $scoringMethod,
        ];
    }

    /**
     * Compute RFM and segment discount for a single user using deterministic thresholds.
     */
    public function analyzeSingleUser($user, ?Carbon $analysisDate = null): array
    {
        $analysisDate = $analysisDate ? $analysisDate->copy() : Carbon::now('Asia/Jakarta');
        $raw = $this->computeRawMetrics($user, $analysisDate);

        if (!$raw['has_valid_orders']) {
            $segmentData = $this->determineSegment(null, null, null, $raw);
            return array_merge($raw, [
                'score_r' => null,
                'score_f' => null,
                'score_m' => null,
                'rfm_code' => null,
                'rfm_total_score' => null,
                'segment' => $segmentData['segment'],
                'segment_description' => $segmentData['segment_description'],
                'crm_recommendation' => $segmentData['crm_recommendation'],
                'badge_color' => $segmentData['badge_color'],
                'voucher_preset' => $segmentData['voucher_preset'] ?? null,
                'scoring_method' => 'fixed_threshold',
            ]);
        }

        $rScore = $this->scoreRecencyFixed($raw['recency_days']);
        $fScore = $this->scoreFrequencyFixed($raw['frequency_paid_orders']);
        $mScore = $this->scoreMonetaryFixed($raw['monetary_total_spent']);

        $segmentData = $this->determineSegment($rScore, $fScore, $mScore, $raw);

        return array_merge($raw, [
            'score_r' => $rScore,
            'score_f' => $fScore,
            'score_m' => $mScore,
            'rfm_code' => "{$rScore}{$fScore}{$mScore}",
            'rfm_total_score' => $rScore + $fScore + $mScore,
            'segment' => $segmentData['segment'],
            'segment_description' => $segmentData['segment_description'],
            'crm_recommendation' => $segmentData['crm_recommendation'],
            'badge_color' => $segmentData['badge_color'],
            'voucher_preset' => $segmentData['voucher_preset'] ?? null,
            'scoring_method' => 'fixed_threshold',
        ]);
    }

    /**
     * Compute raw RFM metrics and preferences for a single user.
     */
    public function computeRawMetrics(User|array $user, Carbon $analysisDate): array
    {
        $orders = [];
        if (is_array($user)) {
            $orders = $user['orders'] ?? [];
        } else {
            $orders = $user->orders ?? [];
        }

        $allOrders = collect($orders);
        if ($analysisDate) {
            $allOrders = $allOrders->filter(function ($order) use ($analysisDate) {
                $orderDate = is_array($order) ? ($order['created_at'] ?? null) : ($order->created_at ?? null);
                return $orderDate ? Carbon::parse($orderDate)->lte($analysisDate) : true;
            });
        }

        $createdAt = is_array($user) ? ($user['created_at'] ?? null) : ($user->created_at ?? null);
        $accountAgeDays = $createdAt
            ? max(0, (int) Carbon::parse($createdAt)->diffInDays($analysisDate))
            : null;

        // Valid orders strictly have payment_status === 'paid' and created on or before analysisDate
        $paidOrders = $allOrders->filter(function ($order) {
            $status = is_array($order) ? ($order['payment_status'] ?? null) : ($order->payment_status ?? null);
            return $status === 'paid';
        })->sortByDesc(function ($order) {
            $createdAt = is_array($order) ? ($order['created_at'] ?? null) : ($order->created_at ?? null);
            return $createdAt ? Carbon::parse($createdAt)->timestamp : 0;
        })->values();

        $totalOrdersCount = $allOrders->count();
        $frequencyPaidCount = $paidOrders->count();

        if ($frequencyPaidCount === 0) {
            return [
                'has_valid_orders' => false,
                'account_age_days' => $accountAgeDays,
                'recency_last_order_at' => null,
                'recency_days' => null,
                'recency_label' => 'Belum pernah beli',
                'frequency_paid_orders' => 0,
                'total_orders' => $totalOrdersCount,
                'monetary_total_spent' => 0.0,
                'monetary_avg_order' => 0.0,
                'top_ingredients' => [],
                'top_categories' => [],
                'top_menus' => [],
            ];
        }

        // Recency calculation
        $latestOrder = $paidOrders->first();
        $latestOrderCreatedAt = is_array($latestOrder)
            ? ($latestOrder['created_at'] ?? null)
            : ($latestOrder->created_at ?? null);

        $lastOrderDate = $latestOrderCreatedAt ? Carbon::parse($latestOrderCreatedAt) : null;
        $recencyDays = null;
        $recencyLabel = 'Belum pernah beli';

        if ($lastOrderDate) {
            // Days difference up to analysisDate (0 if on same day, non-negative)
            $diff = (int) $lastOrderDate->diffInDays($analysisDate);
            $recencyDays = max(0, $diff);
            $recencyLabel = $recencyDays === 0 ? 'Hari ini' : ($recencyDays . ' hari lalu');
        }

        // Monetary calculation
        $monetaryTotalSpent = (float) $paidOrders->sum(function ($order) {
            return is_array($order) ? (float) ($order['total_amount'] ?? 0) : (float) ($order->total_amount ?? 0);
        });

        $monetaryAvgOrder = $frequencyPaidCount > 0 ? round($monetaryTotalSpent / $frequencyPaidCount, 0) : 0.0;

        // Preferences extraction (top menus, ingredients, categories)
        $preferences = $this->extractPreferences($paidOrders);

        return [
            'has_valid_orders' => true,
            'account_age_days' => $accountAgeDays,
            'recency_last_order_at' => $lastOrderDate ? $lastOrderDate->toDateTimeString() : null,
            'recency_days' => $recencyDays,
            'recency_label' => $recencyLabel,
            'frequency_paid_orders' => $frequencyPaidCount,
            'total_orders' => $totalOrdersCount,
            'monetary_total_spent' => $monetaryTotalSpent,
            'monetary_avg_order' => $monetaryAvgOrder,
            'top_ingredients' => $preferences['top_ingredients'],
            'top_categories' => $preferences['top_categories'],
            'top_menus' => $preferences['top_menus'],
        ];
    }

    /**
     * Determine scoring method based on data distribution or options.
     */
    public function determineScoringMethod(Collection $validRecords, array $options = []): string
    {
        if (isset($options['force_method']) && in_array($options['force_method'], ['quintile', 'fixed_threshold'], true)) {
            return $options['force_method'];
        }

        // Need at least 5 distinct customers with valid transactions
        $count = $validRecords->count();
        if ($count < 5) {
            return 'fixed_threshold';
        }

        // Check if each metric has at least 5 distinct values and strictly ascending cutoffs
        $metrics = [
            'recency_days',
            'frequency_paid_orders',
            'monetary_total_spent',
        ];

        foreach ($metrics as $metric) {
            $values = $validRecords->pluck("raw.{$metric}")->all();
            $uniqueCount = count(array_unique($values));
            if ($uniqueCount < 5) {
                return 'fixed_threshold';
            }

            $cutoffs = $this->calculateQuintileCutoffs($values);
            // Must have 4 strictly increasing cutoffs (q20 < q40 < q60 < q80)
            if (count($cutoffs) < 4) {
                return 'fixed_threshold';
            }
            if ($cutoffs[0] >= $cutoffs[1] || $cutoffs[1] >= $cutoffs[2] || $cutoffs[2] >= $cutoffs[3]) {
                return 'fixed_threshold';
            }
        }

        return 'quintile';
    }

    /**
     * Calculate 20th, 40th, 60th, 80th percentiles for an array of values.
     * Returns array [q20, q40, q60, q80].
     */
    public function calculateQuintileCutoffs(array $values): array
    {
        if (empty($values)) {
            return [];
        }

        sort($values, SORT_NUMERIC);
        $n = count($values);

        $percentiles = [0.20, 0.40, 0.60, 0.80];
        $cutoffs = [];

        foreach ($percentiles as $p) {
            $index = $p * ($n - 1);
            $lower = (int) floor($index);
            $upper = (int) ceil($index);
            $fraction = $index - $lower;

            $val = $values[$lower] + $fraction * ($values[$upper] - $values[$lower]);
            $cutoffs[] = (float) $val;
        }

        return $cutoffs;
    }

    /**
     * Score Recency (Reversed direction: smaller days => higher score).
     */
    public function scoreRecency(?int $days, string $method = 'fixed_threshold', array $cutoffs = []): int
    {
        if ($days === null) {
            return 1;
        }

        if ($method === 'quintile' && count($cutoffs) === 4) {
            [$q20, $q40, $q60, $q80] = $cutoffs;
            if ($days <= $q20) return 5;
            if ($days <= $q40) return 4;
            if ($days <= $q60) return 3;
            if ($days <= $q80) return 2;
            return 1;
        }

        // Fixed threshold fallback
        $t = $this->thresholds['recency'];
        if ($days <= $t[5]) return 5;
        if ($days <= $t[4]) return 4;
        if ($days <= $t[3]) return 3;
        if ($days <= $t[2]) return 2;
        return 1;
    }

    public function scoreRecencyFixed(?int $days): int
    {
        return $this->scoreRecency($days, 'fixed_threshold');
    }

    /**
     * Score Frequency (Normal direction: higher count => higher score).
     */
    public function scoreFrequency(int $count, string $method = 'fixed_threshold', array $cutoffs = []): int
    {
        if ($count <= 0) {
            return 1;
        }

        if ($method === 'quintile' && count($cutoffs) === 4) {
            [$q20, $q40, $q60, $q80] = $cutoffs;
            if ($count >= $q80) return 5;
            if ($count >= $q60) return 4;
            if ($count >= $q40) return 3;
            if ($count >= $q20) return 2;
            return 1;
        }

        // Fixed threshold fallback
        $t = $this->thresholds['frequency'];
        if ($count >= $t[5]) return 5;
        if ($count >= $t[4]) return 4;
        if ($count >= $t[3]) return 3;
        if ($count >= $t[2]) return 2;
        return 1;
    }

    public function scoreFrequencyFixed(int $count): int
    {
        return $this->scoreFrequency($count, 'fixed_threshold');
    }

    /**
     * Score Monetary (Normal direction: higher spent => higher score).
     */
    public function scoreMonetary(float $spent, string $method = 'fixed_threshold', array $cutoffs = []): int
    {
        if ($spent <= 0) {
            return 1;
        }

        if ($method === 'quintile' && count($cutoffs) === 4) {
            [$q20, $q40, $q60, $q80] = $cutoffs;
            if ($spent >= $q80) return 5;
            if ($spent >= $q60) return 4;
            if ($spent >= $q40) return 3;
            if ($spent >= $q20) return 2;
            return 1;
        }

        // Fixed threshold fallback
        $t = $this->thresholds['monetary'];
        if ($spent >= $t[5]) return 5;
        if ($spent >= $t[4]) return 4;
        if ($spent >= $t[3]) return 3;
        if ($spent >= $t[2]) return 2;
        return 1;
    }

    public function scoreMonetaryFixed(float $spent): int
    {
        return $this->scoreMonetary($spent, 'fixed_threshold');
    }

    /**
     * Ambil pemetaan kriteria perilaku segmen RFM yang dikonfigurasi admin dari database.
     */
    public function getCriteriaMap(): array
    {
        try {
            $rows = \App\Models\RfmSegmentCriterion::all();
            if ($rows->isNotEmpty()) {
                return $rows->keyBy('segment_name')->toArray();
            }
        } catch (\Throwable) {
        }

        // Nilai fallback pengaman jika tabel database belum termigrasi
        return [
            'Pelanggan Baru' => ['account_age_days' => 14],
            'Belum Pernah Belanja' => ['account_age_days' => 14],
            'Tidak Aktif' => ['inactive_days' => 30],
            'Pelanggan Loyal' => ['inactive_days' => 30, 'min_frequency' => 3],
            'Big Spender' => ['inactive_days' => 30, 'min_monetary' => 150000],
            'Pembeli Reguler' => ['inactive_days' => 30],
        ];
    }

    /**
     * Determine the six business segments in priority order using RFM metrics.
     * Menggunakan ambang batas kriteria yang dapat dikonfigurasi Admin dari database.
     */
    public function determineSegment(?int $r, ?int $f, ?int $m, array $context = []): array
    {
        $accountAgeDays = $context['account_age_days'] ?? null;
        $hasValidOrders = $context['has_valid_orders'] ?? ($r !== null && $f !== null && $m !== null);
        $frequency = $context['frequency_paid_orders'] ?? $f;
        $recencyDays = $context['recency_days'] ?? null;
        $averageOrder = $context['monetary_avg_order'] ?? null;

        $criteria = $this->getCriteriaMap();

        $maxAccountAgeNew = (int) ($criteria['Pelanggan Baru']['account_age_days'] ?? 14);
        $maxInactiveDays = (int) ($criteria['Tidak Aktif']['inactive_days'] ?? 30);
        $minLoyalFrequency = (int) ($criteria['Pelanggan Loyal']['min_frequency'] ?? 3);
        $minBigSpenderMonetary = (float) ($criteria['Big Spender']['min_monetary'] ?? 150000);

        // 1. Pelanggan Baru: Usia akun <= batas admin DAN frekuensi transaksi <= 1x
        if ($accountAgeDays !== null && $accountAgeDays <= $maxAccountAgeNew && (!$hasValidOrders || $frequency === null || $frequency <= 1)) {
            return $this->segmentDefinition('Pelanggan Baru');
        }

        // 2. Belum Belanja: Tanpa transaksi valid (dan usia akun > batas akun baru)
        if (!$hasValidOrders || $frequency === null || $frequency === 0 || ($r === null && $f === null && $m === null)) {
            return $this->segmentDefinition('Belum Pernah Belanja');
        }

        // 3. Tidak Aktif: Tidak ada transaksi dalam > batas tidak aktif (atau skor R <= 2)
        $isInactive = $recencyDays !== null ? $recencyDays > $maxInactiveDays : ($r !== null && $r <= 2);
        if ($isInactive) {
            return $this->segmentDefinition('Tidak Aktif');
        }

        // 4. Pelanggan Loyal: Aktif (<= batas tidak aktif) DAN total frekuensi order >= batas loyal admin
        $isLoyal = $frequency !== null ? $frequency >= $minLoyalFrequency : ($f !== null && $f >= 3);
        if ($isLoyal) {
            return $this->segmentDefinition('Pelanggan Loyal');
        }

        // 5. Big Spender: Aktif (<= batas tidak aktif) DAN rata-rata belanja >= batas nominal admin (atau skor M >= 3)
        $isBigSpender = $averageOrder !== null ? $averageOrder >= $minBigSpenderMonetary : ($m !== null && $m >= 3);
        if ($isBigSpender) {
            return $this->segmentDefinition('Big Spender');
        }

        // 6. Pembeli Reguler: Aktif (<= batas tidak aktif), belanja standar
        return $this->segmentDefinition('Pembeli Reguler');
    }

    private function segmentDefinition(string $segment): array
    {
        $criteria = $this->getCriteriaMap();
        $dbCriterion = $criteria[$segment] ?? null;

        $pattern = $dbCriterion['behavior_label'] ?? match ($segment) {
            'Pelanggan Baru' => 'Usia akun ≤ 14 hari, transaksi ≤ 1x',
            'Belum Pernah Belanja' => 'Akun > 14 hari tanpa transaksi',
            'Tidak Aktif' => 'Tidak ada transaksi > 30 hari',
            'Pelanggan Loyal' => 'Aktif (≤ 30 hari), transaksi ≥ 3x',
            'Big Spender' => 'Aktif (≤ 30 hari), rata-rata belanja ≥ Rp 150.000',
            default => 'Aktif (≤ 30 hari), belanja 1–2x standar',
        };

        $description = $dbCriterion['description'] ?? match ($segment) {
            'Pelanggan Baru' => 'Akun baru yang masih berada dalam masa pengenalan katering (≤ 14 hari).',
            'Belum Pernah Belanja' => 'Akun berusia lebih dari 14 hari yang belum pernah memiliki transaksi lunas.',
            'Tidak Aktif' => 'Pelanggan yang pernah bertransaksi tetapi tidak membeli lagi selama lebih dari 30 hari.',
            'Pelanggan Loyal' => 'Pelanggan aktif yang setia dengan frekuensi pembelian minimal 3 transaksi.',
            'Big Spender' => 'Pelanggan aktif dengan rata-rata nilai transaksi tinggi (≥ Rp 150.000).',
            default => 'Pelanggan aktif yang berbelanja 1–2 kali dengan nilai standar.',
        };

        $recommendation = $dbCriterion['crm_recommendation'] ?? match ($segment) {
            'Pelanggan Baru' => 'Dorong transaksi berulang dengan perkenalan menu mingguan dan voucher sambutan.',
            'Belum Pernah Belanja' => 'Tawarkan voucher transaksi pertama untuk mendorong konversi menjadi pembeli.',
            'Tidak Aktif' => 'Lakukan reaktivasi melalui pengingat menu favorit dan voucher kembali belanja.',
            'Pelanggan Loyal' => 'Pertahankan loyalitas dengan apresiasi, paket langganan, dan menu eksklusif.',
            'Big Spender' => 'Dorong pembelian berulang dengan penawaran menu porsi besar dan paket bernilai tinggi.',
            default => 'Dorong pembelian berikutnya dengan rekomendasi menu mingguan dan promo ringan.',
        };

        $badgeColor = $dbCriterion['badge_color'] ?? match ($segment) {
            'Tidak Aktif' => 'red',
            'Pelanggan Loyal', 'Big Spender' => 'black',
            default => 'gray',
        };

        $definition = match ($segment) {
            'Pelanggan Baru' => [
                'segment' => $segment,
                'pattern' => $pattern,
                'segment_description' => $description,
                'crm_recommendation' => $recommendation,
                'badge_color' => $badgeColor,
                'voucher_preset' => [
                    'code_prefix' => 'WELCOME',
                    'title' => 'Diskon Sambutan Pelanggan Baru',
                    'discount_type' => 'percentage',
                    'discount_value' => 10,
                    'min_purchase' => 40000,
                    'validity_days' => 7,
                    'notes' => 'Penawaran awal untuk pelanggan dengan akun baru (≤ 14 hari).',
                    'crm_action_label' => 'Diskon Sambutan 10% (Min. Rp 40.000)',
                ],
            ],
            'Belum Pernah Belanja' => [
                'segment' => $segment,
                'pattern' => $pattern,
                'segment_description' => $description,
                'crm_recommendation' => $recommendation,
                'badge_color' => $badgeColor,
                'voucher_preset' => [
                    'code_prefix' => 'PERDANA',
                    'title' => 'Voucher Pesanan Perdana',
                    'discount_type' => 'percentage',
                    'discount_value' => 15,
                    'min_purchase' => 30000,
                    'validity_days' => 7,
                    'notes' => 'Diskon transaksi pertama untuk akun yang belum pernah belanja.',
                    'crm_action_label' => 'Diskon Pesanan Perdana 15% (Min. Rp 30.000)',
                ],
            ],
            'Pelanggan Loyal' => [
                'segment' => $segment,
                'pattern' => $pattern,
                'segment_description' => $description,
                'crm_recommendation' => $recommendation,
                'badge_color' => $badgeColor,
                'voucher_preset' => [
                    'code_prefix' => 'LOYAL',
                    'title' => 'Voucher Apresiasi Pelanggan Loyal',
                    'discount_type' => 'percentage',
                    'discount_value' => 15,
                    'min_purchase' => 50000,
                    'validity_days' => 14,
                    'notes' => 'Apresiasi untuk pelanggan aktif dengan frekuensi pembelian minimal 3 transaksi.',
                    'crm_action_label' => 'Diskon Loyal 15% (Min. Rp 50.000)',
                ],
            ],
            'Big Spender' => [
                'segment' => $segment,
                'pattern' => $pattern,
                'segment_description' => $description,
                'crm_recommendation' => $recommendation,
                'badge_color' => $badgeColor,
                'voucher_preset' => [
                    'code_prefix' => 'SPEND',
                    'title' => 'Voucher Pelanggan Big Spender',
                    'discount_type' => 'percentage',
                    'discount_value' => 15,
                    'min_purchase' => 75000,
                    'validity_days' => 10,
                    'notes' => 'Penawaran untuk pelanggan aktif dengan rata-rata transaksi minimal Rp 150.000.',
                    'crm_action_label' => 'Diskon Big Spender 15% (Min. Rp 75.000)',
                ],
            ],
            'Pembeli Reguler' => [
                'segment' => $segment,
                'pattern' => $pattern,
                'segment_description' => $description,
                'crm_recommendation' => $recommendation,
                'badge_color' => $badgeColor,
                'voucher_preset' => [
                    'code_prefix' => 'REGULER',
                    'title' => 'Voucher Pembeli Reguler',
                    'discount_type' => 'percentage',
                    'discount_value' => 10,
                    'min_purchase' => 30000,
                    'validity_days' => 7,
                    'notes' => 'Penawaran untuk menjaga pelanggan reguler tetap bertransaksi.',
                    'crm_action_label' => 'Diskon Reguler 10% (Min. Rp 30.000)',
                ],
            ],
            'Tidak Aktif' => [
                'segment' => $segment,
                'pattern' => $pattern,
                'segment_description' => $description,
                'crm_recommendation' => $recommendation,
                'badge_color' => $badgeColor,
                'voucher_preset' => [
                    'code_prefix' => 'WINBACK',
                    'title' => 'Voucher Reaktivasi Pelanggan',
                    'discount_type' => 'percentage',
                    'discount_value' => 20,
                    'min_purchase' => 40000,
                    'validity_days' => 10,
                    'notes' => 'Penawaran untuk pelanggan yang tidak bertransaksi selama lebih dari 30 hari.',
                    'crm_action_label' => 'Diskon Reaktivasi 20% (Min. Rp 40.000)',
                ],
            ],
            default => throw new \InvalidArgumentException("Unknown RFM segment: {$segment}"),
        };

        // Prioritaskan template voucher aktif yang diatur oleh Admin di database (tabel voucher_templates)
        try {
            $dbTemplate = $this->getActiveVoucherTemplate($segment);
            if ($dbTemplate) {
                $definition['voucher_preset'] = [
                    'id' => $dbTemplate->id,
                    'code_prefix' => $dbTemplate->code_prefix,
                    'title' => $dbTemplate->title,
                    'discount_type' => $dbTemplate->discount_type,
                    'discount_value' => (float) $dbTemplate->discount_value,
                    'min_purchase' => (float) $dbTemplate->min_purchase,
                    'valid_until' => $dbTemplate->valid_until,
                    'notes' => $dbTemplate->notes,
                    'crm_action_label' => $dbTemplate->title . ' (' . ($dbTemplate->discount_type === 'percentage' ? round($dbTemplate->discount_value) . '%' : 'Rp ' . number_format($dbTemplate->discount_value, 0, ',', '.')) . ')',
                ];
            }
        } catch (\Throwable) {
            // Abaikan jika tabel belum siap saat proses testing/migrasi
        }

        return $definition;
    }

    /**
     * Ambil template voucher aktif dari database untuk segmen RFM tertentu.
     */
    public function getActiveVoucherTemplate(string $segment, ?Carbon $now = null): ?\App\Models\VoucherTemplate
    {
        $now = $now ? $now->copy()->timezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');

        return \App\Models\VoucherTemplate::where('rfm_segment', $segment)
            ->where('valid_until', '>=', $now)
            ->latest()
            ->first();
    }

    /**
     * Extract favorite ingredients, categories, and menus from valid paid orders.
     */
    public function extractPreferences(Collection $paidOrders): array
    {
        $ingredientCounts = [];
        $categoryCounts = [];
        $menuCounts = [];

        foreach ($paidOrders as $order) {
            $orderItems = is_array($order) ? ($order['order_items'] ?? []) : ($order->orderItems ?? []);

            foreach ($orderItems as $item) {
                $menu = is_array($item) ? ($item['menu'] ?? null) : ($item->menu ?? null);
                if (!$menu) {
                    continue;
                }

                $menuName = is_array($menu) ? ($menu['name'] ?? 'Menu') : ($menu->name ?? 'Menu');
                $photoPath = is_array($menu) ? ($menu['photo_path'] ?? null) : ($menu->photo_path ?? null);
                $unitPrice = is_array($item) ? (float) ($item['unit_price'] ?? 0) : (float) ($item->unit_price ?? 0);
                $portionQuantity = is_array($item) ? ($item['portion_quantity'] ?? 1) : ($item->portion_quantity ?? 1);
                $portion = (int) ($portionQuantity ?: 1);

                // Menu tally
                if (!isset($menuCounts[$menuName])) {
                    $menuCounts[$menuName] = [
                        'name' => $menuName,
                        'photo_path' => $photoPath,
                        'unit_price' => $unitPrice,
                        'total_portions' => 0,
                        'times_ordered' => 0,
                    ];
                }
                $menuCounts[$menuName]['total_portions'] += $portion;
                $menuCounts[$menuName]['times_ordered'] += 1;

                // Allergens / Ingredients tally
                $allergens = is_array($menu) ? ($menu['allergens'] ?? []) : ($menu->allergens ?? []);
                foreach ($allergens as $allergen) {
                    $id = is_array($allergen) ? ($allergen['id'] ?? null) : ($allergen->id ?? null);
                    $name = is_array($allergen) ? ($allergen['name'] ?? 'Bahan') : ($allergen->name ?? 'Bahan');
                    $category = is_array($allergen) ? ($allergen['category'] ?? 'Lainnya') : ($allergen->category ?? 'Lainnya');
                    $category = $category ?: 'Lainnya';

                    if (!isset($ingredientCounts[$id])) {
                        $ingredientCounts[$id] = [
                            'id' => $id,
                            'name' => $name,
                            'category' => $category,
                            'total_portions' => 0,
                            'times_ordered' => 0,
                        ];
                    }
                    $ingredientCounts[$id]['total_portions'] += $portion;
                    $ingredientCounts[$id]['times_ordered'] += 1;

                    $categoryCounts[$category] = ($categoryCounts[$category] ?? 0) + $portion;
                }
            }
        }

        // Sort descending
        $sortedIngredients = array_values($ingredientCounts);
        usort($sortedIngredients, fn ($a, $b) => $b['total_portions'] <=> $a['total_portions']);

        $sortedMenus = array_values($menuCounts);
        usort($sortedMenus, fn ($a, $b) => $b['total_portions'] <=> $a['total_portions']);

        arsort($categoryCounts);

        return [
            'top_ingredients' => array_slice($sortedIngredients, 0, 5),
            'top_categories' => $categoryCounts,
            'top_menus' => array_slice($sortedMenus, 0, 4),
        ];
    }

    /**
     * Generate summary KPI dashboard and segment distributions.
     */
    public function generateSummary(Collection $processedUsers): array
    {
        $totalCustomers = $processedUsers->count();
        $totalRevenue = (float) $processedUsers->sum('rfm.monetary_total_spent');
        $totalTransactions = (int) $processedUsers->sum('rfm.frequency_paid_orders');

        // Active customers: has valid orders and bought again within the last 30 days.
        $activeCustomers = $processedUsers->filter(function ($u) {
            $days = $u['rfm']['recency_days'] ?? null;
            return $days !== null && $days <= 30 && ($u['rfm']['frequency_paid_orders'] ?? 0) > 0;
        })->count();

        // Segments breakdown (6 ordered business categories)
        $newCustomersCount = $processedUsers->where('rfm.segment', 'Pelanggan Baru')->count();
        $unpurchasedCount = $processedUsers->where('rfm.segment', 'Belum Pernah Belanja')->count();
        $loyalCount = $processedUsers->where('rfm.segment', 'Pelanggan Loyal')->count();
        $bigSpendersCount = $processedUsers->where('rfm.segment', 'Big Spender')->count();
        $regularCount = $processedUsers->where('rfm.segment', 'Pembeli Reguler')->count();
        $inactiveCount = $processedUsers->where('rfm.segment', 'Tidak Aktif')->count();

        // RFM code distribution
        $rfmCodeDistribution = [];
        foreach ($processedUsers as $u) {
            $code = $u['rfm']['rfm_code'] ?? null;
            if ($code) {
                $rfmCodeDistribution[$code] = ($rfmCodeDistribution[$code] ?? 0) + 1;
            }
        }
        ksort($rfmCodeDistribution);

        return [
            // Core KPIs
            'total_customers' => $totalCustomers,
            'total_revenue' => $totalRevenue,
            'total_transactions' => $totalTransactions,
            'active_customers' => $activeCustomers,

            'new_customers_count' => $newCustomersCount,
            'unpurchased_customers_count' => $unpurchasedCount,
            'loyal_customers_count' => $loyalCount,
            'big_spenders_count' => $bigSpendersCount,
            'regular_customers_count' => $regularCount,
            'inactive_customers_count' => $inactiveCount,

            // RFM Code Distribution
            'rfm_code_distribution' => $rfmCodeDistribution,
        ];
    }

    /**
     * Synchronize and automatically provision the RFM voucher for a customer.
     * If the customer does not have an active unused voucher for their current segment,
     * create one and immediately send an email notification if they have an email.
     */
    public function syncCustomerVoucher(User $user, ?Carbon $now = null): ?\App\Models\Voucher
    {
        if ($user->is_admin) {
            return null;
        }

        $now = $now ? $now->copy()->timezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');

        $rfmData = $this->analyzeSingleUser($user, $now);
        $segment = $rfmData['segment'] ?? null;
        $preset = $rfmData['voucher_preset'] ?? null;

        if (!$segment || !$preset) {
            return null;
        }

        // Check if the user already has an active, unused voucher for this segment
        $activeVoucher = \App\Models\Voucher::where('user_id', $user->id)
            ->where('rfm_segment', $segment)
            ->where('is_used', false)
            ->where('valid_until', '>=', $now)
            ->first();

        if ($activeVoucher) {
            return $activeVoucher;
        }

        // Avoid issuing duplicate vouchers if one was already issued within the last 3 days
        $recentlyIssued = \App\Models\Voucher::where('user_id', $user->id)
            ->where('rfm_segment', $segment)
            ->where('created_at', '>=', $now->copy()->subDays(3))
            ->exists();

        if ($recentlyIssued) {
            return null;
        }

        $codePrefix = $preset['code_prefix'] ?? 'PROMO';
        $code = $codePrefix . '-' . strtoupper(\Illuminate\Support\Str::random(4)) . $user->id;
        $validUntil = isset($preset['valid_until']) && $preset['valid_until'] instanceof Carbon
            ? $preset['valid_until']
            : (isset($preset['valid_until']) && is_string($preset['valid_until'])
                ? Carbon::parse($preset['valid_until'])
                : $now->copy()->addDays($preset['validity_days'] ?? 7)->endOfDay());

        $voucher = \App\Models\Voucher::create([
            'user_id' => $user->id,
            'code' => $code,
            'title' => $preset['title'],
            'rfm_segment' => $segment,
            'discount_type' => $preset['discount_type'],
            'discount_value' => $preset['discount_value'],
            'min_purchase' => $preset['min_purchase'],
            'valid_until' => $validUntil,
            'notes' => $preset['notes'] ?? null,
            'is_used' => false,
        ]);

        // Send email automatically if user has an email
        if ($user->email) {
            try {
                \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\RfmVoucherMail($user, $voucher));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Gagal mengirim email voucher RFM ke {$user->email}: " . $e->getMessage());
            }
        }

        return $voucher;
    }

    /**
     * Automatically send CRM welcome campaign & single-use voucher to a new customer upon registration/email entry.
     */
    public function sendAutomatedWelcomeCampaign(User $user): bool
    {
        if ($user->is_admin || empty($user->email)) {
            return false;
        }

        // Only send if never sent before
        if ($user->last_crm_email_at !== null) {
            return false;
        }

        $now = Carbon::now('Asia/Jakarta');
        $rfmData = $this->analyzeSingleUser($user, $now);
        $segment = $rfmData['segment'] ?? null;

        if ($segment !== 'Pelanggan Baru' && $segment !== 'Belum Pernah Belanja') {
            return false;
        }

        $criteria = DB::table('rfm_segment_criteria')->where('segment_name', 'Pelanggan Baru')->first();
        $greetingTitle = $criteria->greeting_title ?? 'Selamat Datang di Dova Kitchen, {nama}!';
        $crmMessage = $criteria->crm_message ?? 'Nikmati hidangan lezat Dova Kitchen dengan voucher spesial sambutan!';

        SendCrmSegmentCampaignJob::dispatch(
            $user->id,
            'Pelanggan Baru',
            $greetingTitle,
            $crmMessage
        );

        return true;
    }

    /**
     * Automatically send weekly CRM campaign & single-use voucher to active customers.
     * Covers: Pembeli Reguler, Pelanggan Loyal, Big Spender (excludes Pelanggan Baru & Tidak Aktif).
     * Single-use voucher rule: If customer already holds an active, unused voucher of that segment within its validity period,
     * do NOT send duplicate email/voucher.
     */
    public function sendWeeklyAutomatedCampaigns(?Carbon $now = null): array
    {
        $now = $now ? $now->copy() : Carbon::now('Asia/Jakarta');
        $weeklySegments = ['Pembeli Reguler', 'Pelanggan Loyal', 'Big Spender'];

        $criteriaMap = DB::table('rfm_segment_criteria')->get()->keyBy('segment_name');

        $customers = User::where('is_admin', false)
            ->whereNotNull('email')
            ->where(function ($q) use ($now) {
                $q->whereNull('last_crm_email_at')
                  ->orWhere('last_crm_email_at', '<=', $now->copy()->subDays(7));
            })
            ->with('orders')
            ->get();

        $rfmAnalysis = $this->analyzeUsers($customers, $now);
        $dispatched = 0;
        $skippedActiveVoucher = 0;

        foreach ($rfmAnalysis['users'] as $record) {
            $segmentName = $record['rfm']['segment'] ?? null;
            if (!in_array($segmentName, $weeklySegments, true)) {
                continue;
            }

            $userId = $record['id'];
            $user = $customers->firstWhere('id', $userId);
            if (!$user) {
                continue;
            }

            // Check active templates attached to this segment
            $activeTemplates = \App\Models\VoucherTemplate::where('rfm_segment', $segmentName)
                ->where('valid_until', '>=', $now)
                ->get();

            if ($activeTemplates->isNotEmpty()) {
                $userUnusedTitles = \App\Models\Voucher::where('user_id', $userId)
                    ->where('rfm_segment', $segmentName)
                    ->where('is_used', false)
                    ->where('valid_until', '>=', $now)
                    ->pluck('title');

                $hasMissingTemplate = $activeTemplates->contains(fn ($tpl) => !$userUnusedTitles->contains($tpl->title));

                // If user already has active unused vouchers for all templates of this segment, skip duplicate
                if (!$hasMissingTemplate) {
                    $skippedActiveVoucher++;
                    continue;
                }
            } else {
                $hasActiveUnusedVoucher = \App\Models\Voucher::where('user_id', $userId)
                    ->where('rfm_segment', $segmentName)
                    ->where('is_used', false)
                    ->where('valid_until', '>=', $now)
                    ->exists();

                if ($hasActiveUnusedVoucher) {
                    $skippedActiveVoucher++;
                    continue;
                }
            }

            $crit = $criteriaMap->get($segmentName);
            $title = $crit->greeting_title ?? 'Ada Kejutan Spesial Buat Kamu, {nama}!';
            $msg = $crit->crm_message ?? 'Yuk pesan lagi di Dova Kitchen dan nikmati voucher eksklusifmu!';

            SendCrmSegmentCampaignJob::dispatch(
                $userId,
                $segmentName,
                $title,
                $msg
            );

            $dispatched++;
        }

        return [
            'dispatched' => $dispatched,
            'skipped_active_voucher' => $skippedActiveVoucher,
        ];
    }
}
