# Dokumentasi Manajemen Voucher dan RFM

// Dokumen ini menjelaskan alur manajemen voucher dan analisis RFM pada halaman admin.
// Sumber utama: VoucherController, UserController, dan RfmService.
// Semua catatan di dalam contoh kode ditulis menggunakan komentar // agar mudah dibaca sebagai catatan.

## 1. File yang Terlibat

```text
// Route admin.
routes/web.php

// Controller untuk template voucher dan voucher pelanggan.
app/Http/Controllers/Admin/VoucherController.php

// Controller halaman manajemen pelanggan dan pemanggil analisis RFM.
app/Http/Controllers/Admin/UserController.php

// Mesin perhitungan RFM, segmentasi, rekomendasi CRM, dan KPI.
app/Services/RfmService.php

// Model template voucher yang dapat dipakai berkali-kali.
app/Models/VoucherTemplate.php

// Model voucher unik yang sudah diterbitkan untuk pelanggan.
app/Models/Voucher.php

// Tampilan admin.
resources/js/Pages/Admin/Vouchers/Index.vue
resources/js/Pages/Admin/Users/Index.vue
resources/js/Pages/Admin/Users/Partials/UserDetailModal.vue
```

## 2. Konsep Data Voucher

```text
// VoucherTemplate adalah pola voucher milik admin.
// Contoh: "Reward Eksklusif Pelanggan Champion" untuk segmen Champions.
// Satu template dapat diterbitkan kepada banyak pelanggan yang sesuai.

VoucherTemplate
    -> title
    -> code_prefix
    -> rfm_segment
    -> discount_type
    -> discount_value
    -> min_purchase
    -> valid_until
    -> notes

// Voucher adalah kode unik yang benar-benar dimiliki satu pelanggan.
// Data diskon disalin dari template saat voucher diterbitkan.

Voucher
    -> user_id
    -> code
    -> discount_type
    -> discount_value
    -> min_purchase
    -> valid_until
    -> rfm_segment
    -> title
    -> notes
    -> is_used
    -> used_at
    -> used_in_order_id
```

## 3. Route Manajemen Voucher

```php
// Semua route berikut berada di dalam middleware auth dan is_admin.
Route::get('/vouchers', [VoucherController::class, 'index'])
    ->name('vouchers.index');
// Menampilkan template voucher dan kategori RFM.

Route::post('/vouchers', [VoucherController::class, 'storeSegment'])
    ->name('vouchers.store');
// Membuat template voucher baru.

Route::post('/users/{user}/vouchers/{voucherTemplate}', [VoucherController::class, 'assignTemplate'])
    ->name('users.vouchers.assign');
// Menerbitkan voucher dari template kepada satu user.

Route::post('/users/{user}/vouchers', [VoucherController::class, 'store'])
    ->name('users.vouchers.store');
// Membuat voucher manual untuk satu user.

Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])
    ->name('vouchers.destroy');
// Menghapus voucher pelanggan yang belum dipakai.

Route::delete('/voucher-templates/{voucherTemplate}', [VoucherController::class, 'destroyTemplate'])
    ->name('voucher-templates.destroy');
// Menghapus template voucher.
```

## 4. Konfigurasi Segmen dan Prefix Kode Voucher

```php
// Daftar ini menjadi sumber validasi kategori RFM di controller voucher.
private const RFM_SEGMENTS = [
    'Belum Bertransaksi',
    'Champions',
    'Loyal Repeaters',
    'Big Spenders (Baru)',
    'New / Recent Customers',
    'At Risk VIP',
    'At Risk Routine',
    'Previously Big Spenders',
    'Hibernating / Pasif',
];

// Prefix digunakan saat sistem membuat kode voucher otomatis.
private const RFM_CODE_PREFIXES = [
    'Belum Bertransaksi' => 'PERDANA',
    'Champions' => 'CHAMP',
    'Loyal Repeaters' => 'LOYAL',
    'Big Spenders (Baru)' => 'SPEND',
    'New / Recent Customers' => 'WELCOME',
    'At Risk VIP' => 'VIPWIN',
    'At Risk Routine' => 'MISSYOU',
    'Previously Big Spenders' => 'COMEBACK',
    'Hibernating / Pasif' => 'WINBACK',
];
```

## 5. Menampilkan Halaman Manajemen Voucher

```php
public function index(Request $request)
{
    // Ambil filter kategori dari query string.
    $selectedSegment = $request->query('rfm_segment');

    // Tolak filter yang tidak termasuk kategori RFM resmi.
    if ($selectedSegment !== null && !in_array($selectedSegment, self::RFM_SEGMENTS, true)) {
        abort(422, 'Kategori RFM tidak valid.');
    }

    // Cleanup dijalankan saat halaman manajemen voucher dibuka.
    $now = now('Asia/Jakarta');

    // Template yang sudah melewati masa berlaku tidak lagi diperlukan.
    VoucherTemplate::where('valid_until', '<', $now)->delete();

    // Voucher pelanggan yang expired dan belum dipakai dihapus.
    // Voucher yang sudah dipakai dipertahankan untuk riwayat transaksi.
    Voucher::where('valid_until', '<', $now)
        ->where('is_used', false)
        ->delete();

    return Inertia::render('Admin/Vouchers/Index', [
        // Kategori dipakai oleh dropdown filter dan form template.
        'segments' => self::RFM_SEGMENTS,

        // Nilai filter yang sedang aktif.
        'selectedSegment' => $selectedSegment ?? '',

        // Kirim template terbaru, bisa difilter berdasarkan segmen.
        'templates' => VoucherTemplate::query()
            ->when($selectedSegment, fn ($query) => $query->where('rfm_segment', $selectedSegment))
            ->latest()
            ->get(),
    ]);
}
```

// Catatan: cleanup saat ini terjadi ketika endpoint halaman dibuka.
// Customer tetap tidak dapat memakai voucher expired karena checkout juga memeriksa valid_until.

## 6. Membuat Template Voucher

```php
public function storeSegment(Request $request)
{
    // Validasi menjaga agar template tidak memiliki nilai diskon atau segmen yang salah.
    $validated = $request->validate([
        'title' => 'required|string|max:255',
        'rfm_segment' => ['required', 'string', Rule::in(self::RFM_SEGMENTS)],
        'discount_type' => 'required|in:percentage,fixed',
        'discount_value' => 'required|numeric|min:1',
        'min_purchase' => 'nullable|numeric|min:0',
        'valid_until' => 'required|date|after_or_equal:today',
        'notes' => 'nullable|string|max:500',
    ]);

    // Prefix tidak diterima bebas dari frontend.
    // Prefix selalu ditentukan berdasarkan segmen yang dipilih.
    VoucherTemplate::create([
        ...$validated,
        'code_prefix' => self::RFM_CODE_PREFIXES[$validated['rfm_segment']],
        'min_purchase' => $validated['min_purchase'] ?? 0,
        'valid_until' => Carbon::parse($validated['valid_until'])->endOfDay(),
    ]);

    return back()->with(
        'success',
        "Template voucher untuk segmen {$validated['rfm_segment']} berhasil dibuat."
    );
}
```

// Alur singkat:
// 1. Admin mengisi nama, segmen, diskon, minimal belanja, dan masa berlaku.
// 2. Backend memvalidasi semua input.
// 3. Backend memilih code_prefix berdasarkan segmen.
// 4. Template disimpan dan dapat dipakai dari detail pelanggan.

## 7. Menerbitkan Voucher dari Template Berdasarkan RFM

```php
public function assignTemplate(User $user, VoucherTemplate $voucherTemplate)
{
    // Template expired tidak boleh diterbitkan.
    abort_if(
        $voucherTemplate->valid_until->isPast(),
        422,
        'Template voucher sudah kedaluwarsa.'
    );

    // Analisis satu user memakai pesanan user yang sudah dimuat.
    $rfm = $this->rfmService->analyzeSingleUser(
        $user->load('orders'),
        Carbon::now('Asia/Jakarta')
    );

    // Template hanya boleh diberikan jika segmennya sama dengan hasil RFM terbaru.
    abort_unless(
        $rfm['segment'] === $voucherTemplate->rfm_segment,
        422,
        'Voucher ini tidak sesuai dengan segmen RFM pelanggan.'
    );

    // Data diskon dan masa berlaku disalin dari template ke voucher unik user.
    Voucher::create([
        'user_id' => $user->id,
        'code' => $this->generateVoucherCode($voucherTemplate, $user),
        'discount_type' => $voucherTemplate->discount_type,
        'discount_value' => $voucherTemplate->discount_value,
        'min_purchase' => $voucherTemplate->min_purchase,
        'valid_until' => $voucherTemplate->valid_until,
        'rfm_segment' => $voucherTemplate->rfm_segment,
        'title' => $voucherTemplate->title,
        'notes' => $voucherTemplate->notes,
    ]);

    return back()->with(
        'success',
        "Voucher {$voucherTemplate->title} berhasil diterbitkan untuk {$user->name}."
    );
}
```

```php
private function generateVoucherCode(VoucherTemplate $template, User $user): string
{
    do {
        // Contoh hasil: CHAMP-12-A7K9QX.
        $code = "{$template->code_prefix}-{$user->id}-" . Str::upper(Str::random(6));
    } while (Voucher::where('code', $code)->exists());

    // Loop memastikan kode yang dihasilkan unik.
    return $code;
}
```

// Kenapa pengecekan RFM dilakukan lagi di backend?
// Karena filter di Vue hanya untuk tampilan dan tidak boleh menjadi pengaman utama.
// Backend tetap menghitung ulang segmentasi sebelum voucher dibuat.

## 8. Membuat Voucher Manual

```php
public function store(Request $request, User $user)
{
    // Endpoint ini dipakai jika admin ingin memasukkan voucher secara manual.
    $validated = $request->validate([
        'code' => 'required|string|max:50|unique:vouchers,code',
        'discount_type' => 'required|in:percentage,fixed',
        'discount_value' => 'required|numeric|min:1',
        'min_purchase' => 'nullable|numeric|min:0',
        'valid_until' => 'required|date',
        'rfm_segment' => 'nullable|string|max:100',
        'title' => 'nullable|string|max:255',
        'notes' => 'nullable|string|max:500',
    ]);

    // Kode selalu disimpan dalam huruf besar agar pencarian konsisten.
    $code = strtoupper(trim($validated['code']));

    $voucher = Voucher::create([
        'user_id' => $user->id,
        'code' => $code,
        'discount_type' => $validated['discount_type'],
        'discount_value' => (float) $validated['discount_value'],
        'min_purchase' => (float) ($validated['min_purchase'] ?? 0),
        'valid_until' => Carbon::parse($validated['valid_until'])->endOfDay(),
        'rfm_segment' => $validated['rfm_segment'] ?? null,
        'title' => $validated['title'] ?? 'Voucher CRM Segmen ' . ($validated['rfm_segment'] ?? 'Spesial'),
        'notes' => $validated['notes'] ?? null,
        'is_used' => false,
    ]);

    return back()->with(
        'success',
        "Voucher {$voucher->code} berhasil diterbitkan untuk {$user->name}!"
    );
}
```

## 9. Menghapus Voucher dan Template

```php
public function destroy(Voucher $voucher)
{
    // Voucher yang sudah dipakai tidak boleh dihapus agar riwayat tetap ada.
    if ($voucher->is_used) {
        return back()->with('error', 'Voucher yang sudah terpakai tidak dapat dihapus.');
    }

    // Voucher yang belum dipakai boleh dibatalkan oleh admin.
    $voucher->delete();

    return back()->with('success', 'Voucher berhasil dibatalkan dan dihapus.');
}

public function destroyTemplate(VoucherTemplate $voucherTemplate)
{
    // Template dapat dihapus langsung oleh admin.
    $voucherTemplate->delete();

    return back()->with('success', 'Template voucher berhasil dihapus.');
}
```

## 10. Controller Manajemen User dan Pemanggilan RFM

```php
public function index()
{
    // Ambil hanya user customer, bukan akun admin.
    $users = User::where('is_admin', false)
        ->with([
            // Dipakai untuk memberi tanda alergi dan rekomendasi menu.
            'allergens',

            // Voucher ditampilkan di detail pelanggan.
            'vouchers' => function ($query) {
                $query->orderBy('created_at', 'desc');
            },

            // RFM membutuhkan order dan item menu beserta allergen-nya.
            'orders' => function ($query) {
                $query->with(['orderItems.menu.allergens'])
                    ->orderBy('created_at', 'desc');
            },
        ])
        ->orderBy('created_at', 'desc')
        ->get();

    // Tanggal ini menjadi titik acuan perhitungan recency.
    $analysisDate = Carbon::now();

    // Satu service menghitung RFM untuk seluruh user dan membuat summary dashboard.
    $analysisResult = $this->rfmService->analyzeUsers($users, $analysisDate);

    return Inertia::render('Admin/Users/Index', [
        // Data customer sudah berisi profil, order_count, RFM, segment, dan preferensi.
        'users' => $analysisResult['users'],

        // KPI agregat untuk kartu summary dan grafik.
        'summary' => $analysisResult['summary'],

        // Template dikirim agar dapat diterbitkan dari detail user.
        'voucherTemplates' => VoucherTemplate::orderBy('title')->get(),
    ]);
}
```

## 11. Arti RFM

```text
// R = Recency.
// Berapa hari sejak transaksi paid terakhir.
// Semakin sedikit hari, semakin tinggi skor.

// F = Frequency.
// Berapa banyak order dengan payment_status = paid.
// Semakin banyak order, semakin tinggi skor.

// M = Monetary.
// Total nilai total_amount dari semua order paid.
// Semakin besar nilai belanja, semakin tinggi skor.

// Contoh kode RFM 534:
// R = 5, pelanggan baru bertransaksi sangat dekat dengan hari analisis.
// F = 3, frekuensi order masuk kategori menengah.
// M = 4, total belanja masuk kategori tinggi.
```

## 12. Threshold Fixed RFM

```php
protected array $thresholds = [
    'recency' => [
        5 => 7,   // 0 sampai 7 hari lalu mendapat R5.
        4 => 14,  // 8 sampai 14 hari lalu mendapat R4.
        3 => 30,  // 15 sampai 30 hari lalu mendapat R3.
        2 => 60,  // 31 sampai 60 hari lalu mendapat R2.
                   // Lebih dari 60 hari mendapat R1.
    ],
    'frequency' => [
        5 => 10,  // Minimal 10 order paid mendapat F5.
        4 => 5,   // Minimal 5 order paid mendapat F4.
        3 => 3,   // Minimal 3 order paid mendapat F3.
        2 => 2,   // Minimal 2 order paid mendapat F2.
                   // 1 order paid mendapat F1.
    ],
    'monetary' => [
        5 => 750000, // Minimal Rp750.000 mendapat M5.
        4 => 500000, // Minimal Rp500.000 mendapat M4.
        3 => 250000, // Minimal Rp250.000 mendapat M3.
        2 => 100000, // Minimal Rp100.000 mendapat M2.
                      // Di bawah Rp100.000 mendapat M1.
    ],
];
```

## 13. Alur Analisis Banyak User

```php
public function analyzeUsers(Collection|array $users, ?Carbon $analysisDate = null, array $options = []): array
{
    // Pastikan input dapat diproses sebagai Collection.
    $usersCollection = $users instanceof Collection ? $users : collect($users);
    $analysisDate = $analysisDate ? $analysisDate->copy() : Carbon::now();

    // Hitung metrik mentah R, F, M untuk setiap user.
    $rawRecords = $usersCollection->map(function ($user) use ($analysisDate) {
        return [
            'user' => $user,
            'raw' => $this->computeRawMetrics($user, $analysisDate),
        ];
    });

    // Hanya user dengan transaksi paid yang ikut menentukan distribusi skor.
    $validRecords = $rawRecords
        ->filter(fn ($item) => $item['raw']['has_valid_orders'])
        ->values();

    // Jika data cukup banyak dan beragam, gunakan quintile.
    // Jika tidak, gunakan threshold tetap agar hasil tetap stabil.
    $scoringMethod = $this->determineScoringMethod($validRecords, $options);

    $quintileCutoffs = [];
    if ($scoringMethod === 'quintile') {
        // Hitung batas Q20, Q40, Q60, dan Q80 untuk setiap metrik.
        $quintileCutoffs = [
            'recency' => $this->calculateQuintileCutoffs($validRecords->pluck('raw.recency_days')->all()),
            'frequency' => $this->calculateQuintileCutoffs($validRecords->pluck('raw.frequency_paid_orders')->all()),
            'monetary' => $this->calculateQuintileCutoffs($validRecords->pluck('raw.monetary_total_spent')->all()),
        ];
    }

    // Gabungkan metrik, skor, kode RFM, segment, dan rekomendasi CRM ke data user.
    $processedUsers = $rawRecords->map(function ($item) use ($scoringMethod, $quintileCutoffs) {
        $raw = $item['raw'];

        // User tanpa transaksi valid tidak diberi skor RFM.
        if (!$raw['has_valid_orders']) {
            $segmentData = $this->determineSegment(null, null, null);

            return array_merge(is_array($item['user']) ? $item['user'] : $item['user']->toArray(), [
                'orders_count' => $raw['total_orders'],
                'rfm' => array_merge($raw, [
                    'score_r' => null,
                    'score_f' => null,
                    'score_m' => null,
                    'rfm_code' => null,
                    'rfm_total_score' => null,
                    'segment' => $segmentData['segment'],
                    'voucher_preset' => $segmentData['voucher_preset'],
                    'scoring_method' => null,
                ]),
            ]);
        }

        // Konversi metrik mentah menjadi skor 1 sampai 5.
        $scoreR = $this->scoreRecency($raw['recency_days'], $scoringMethod, $quintileCutoffs['recency'] ?? []);
        $scoreF = $this->scoreFrequency($raw['frequency_paid_orders'], $scoringMethod, $quintileCutoffs['frequency'] ?? []);
        $scoreM = $this->scoreMonetary($raw['monetary_total_spent'], $scoringMethod, $quintileCutoffs['monetary'] ?? []);

        // Kode terdiri dari urutan R, F, M. Contoh: 543.
        $rfmCode = sprintf('%d%d%d', $scoreR, $scoreF, $scoreM);

        // Segment ditentukan dari kombinasi tinggi/rendah ketiga skor.
        $segmentData = $this->determineSegment($scoreR, $scoreF, $scoreM);

        $userData = is_array($item['user']) ? $item['user'] : $item['user']->toArray();
        $userData['orders_count'] = $raw['total_orders'];
        $userData['rfm'] = array_merge($raw, [
            'score_r' => $scoreR,
            'score_f' => $scoreF,
            'score_m' => $scoreM,
            'rfm_code' => $rfmCode,
            'rfm_total_score' => $scoreR + $scoreF + $scoreM,
            'segment' => $segmentData['segment'],
            'segment_description' => $segmentData['segment_description'],
            'crm_recommendation' => $segmentData['crm_recommendation'],
            'badge_color' => $segmentData['badge_color'],
            'voucher_preset' => $segmentData['voucher_preset'] ?? null,
            'scoring_method' => $scoringMethod,
        ]);

        return $userData;
    });

    // Summary dihitung dari data user yang sudah diproses.
    return [
        'users' => $processedUsers,
        'summary' => $this->generateSummary($processedUsers),
        'scoring_method' => $scoringMethod,
    ];
}
```

## 14. Mengambil Metrik Mentah RFM

```php
public function computeRawMetrics(User|array $user, Carbon $analysisDate): array
{
    // Ambil order dari model User atau dari array hasil API/test.
    $orders = is_array($user) ? ($user['orders'] ?? []) : ($user->orders ?? []);
    $allOrders = collect($orders);

    // Hanya payment_status paid yang dianggap transaksi valid.
    $paidOrders = $allOrders
        ->filter(function ($order) {
            $status = is_array($order)
                ? ($order['payment_status'] ?? null)
                : ($order->payment_status ?? null);

            return $status === 'paid';
        })
        ->sortByDesc(function ($order) {
            // Order terbaru dipakai untuk menghitung recency.
            $createdAt = is_array($order)
                ? ($order['created_at'] ?? null)
                : ($order->created_at ?? null);

            return $createdAt ? Carbon::parse($createdAt)->timestamp : 0;
        })
        ->values();

    $totalOrdersCount = $allOrders->count();
    $frequencyPaidCount = $paidOrders->count();

    // Jika tidak pernah ada order paid, user masuk kategori Belum Bertransaksi.
    if ($frequencyPaidCount === 0) {
        return [
            'has_valid_orders' => false,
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

    // R / Recency: selisih hari dari order paid terakhir ke tanggal analisis.
    $latestOrder = $paidOrders->first();
    $latestOrderCreatedAt = is_array($latestOrder)
        ? ($latestOrder['created_at'] ?? null)
        : ($latestOrder->created_at ?? null);
    $lastOrderDate = $latestOrderCreatedAt ? Carbon::parse($latestOrderCreatedAt) : null;
    $recencyDays = $lastOrderDate ? max(0, (int) $lastOrderDate->diffInDays($analysisDate)) : null;

    // F / Frequency: jumlah order paid.
    $frequencyPaidCount = $paidOrders->count();

    // M / Monetary: jumlah total_amount dari order paid.
    $monetaryTotalSpent = (float) $paidOrders->sum(function ($order) {
        return is_array($order)
            ? (float) ($order['total_amount'] ?? 0)
            : (float) ($order->total_amount ?? 0);
    });

    // Rata-rata order hanya untuk informasi tambahan.
    $monetaryAvgOrder = round($monetaryTotalSpent / $frequencyPaidCount, 0);

    // Ambil menu, bahan, dan kategori yang paling sering muncul.
    $preferences = $this->extractPreferences($paidOrders);

    return [
        'has_valid_orders' => true,
        'recency_last_order_at' => $lastOrderDate?->toDateTimeString(),
        'recency_days' => $recencyDays,
        'recency_label' => $recencyDays === 0 ? 'Hari ini' : $recencyDays . ' hari lalu',
        'frequency_paid_orders' => $frequencyPaidCount,
        'total_orders' => $totalOrdersCount,
        'monetary_total_spent' => $monetaryTotalSpent,
        'monetary_avg_order' => $monetaryAvgOrder,
        'top_ingredients' => $preferences['top_ingredients'],
        'top_categories' => $preferences['top_categories'],
        'top_menus' => $preferences['top_menus'],
    ];
}
```

## 15. Memilih Metode Scoring

```php
public function determineScoringMethod(Collection $validRecords, array $options = []): string
{
    // Opsi force_method dapat dipakai oleh test atau kebutuhan khusus.
    if (isset($options['force_method']) && in_array($options['force_method'], ['quintile', 'fixed_threshold'], true)) {
        return $options['force_method'];
    }

    // Kurang dari 5 customer valid terlalu sedikit untuk distribusi quintile.
    if ($validRecords->count() < 5) {
        return 'fixed_threshold';
    }

    // Setiap metrik harus punya minimal 5 nilai berbeda.
    foreach (['recency_days', 'frequency_paid_orders', 'monetary_total_spent'] as $metric) {
        $values = $validRecords->pluck("raw.{$metric}")->all();

        if (count(array_unique($values)) < 5) {
            return 'fixed_threshold';
        }

        // Cutoff harus meningkat ketat agar lima kelompok dapat dibedakan.
        $cutoffs = $this->calculateQuintileCutoffs($values);
        if (
            count($cutoffs) < 4 ||
            $cutoffs[0] >= $cutoffs[1] ||
            $cutoffs[1] >= $cutoffs[2] ||
            $cutoffs[2] >= $cutoffs[3]
        ) {
            return 'fixed_threshold';
        }
    }

    // Data cukup beragam, sehingga scoring relatif antar-customer dapat digunakan.
    return 'quintile';
}
```

// Fixed threshold cocok untuk data sedikit karena batasnya tetap.
// Quintile cocok saat data customer banyak dan distribusi nilainya beragam.

## 16. Konversi Metrik Menjadi Skor 1-5

```php
public function scoreRecency(?int $days, string $method = 'fixed_threshold', array $cutoffs = []): int
{
    // User tanpa transaksi diberi nilai terendah jika fungsi dipanggil langsung.
    if ($days === null) {
        return 1;
    }

    // Recency terbalik: semakin kecil jumlah hari, semakin tinggi skor.
    if ($method === 'quintile' && count($cutoffs) === 4) {
        [$q20, $q40, $q60, $q80] = $cutoffs;
        if ($days <= $q20) return 5;
        if ($days <= $q40) return 4;
        if ($days <= $q60) return 3;
        if ($days <= $q80) return 2;
        return 1;
    }

    // Fallback fixed threshold.
    $t = $this->thresholds['recency'];
    if ($days <= $t[5]) return 5;
    if ($days <= $t[4]) return 4;
    if ($days <= $t[3]) return 3;
    if ($days <= $t[2]) return 2;
    return 1;
}

public function scoreFrequency(int $count, string $method = 'fixed_threshold', array $cutoffs = []): int
{
    // Tidak ada order valid berarti F1.
    if ($count <= 0) {
        return 1;
    }

    // Frequency normal: semakin besar jumlah order, semakin tinggi skor.
    if ($method === 'quintile' && count($cutoffs) === 4) {
        [$q20, $q40, $q60, $q80] = $cutoffs;
        if ($count >= $q80) return 5;
        if ($count >= $q60) return 4;
        if ($count >= $q40) return 3;
        if ($count >= $q20) return 2;
        return 1;
    }

    $t = $this->thresholds['frequency'];
    if ($count >= $t[5]) return 5;
    if ($count >= $t[4]) return 4;
    if ($count >= $t[3]) return 3;
    if ($count >= $t[2]) return 2;
    return 1;
}

public function scoreMonetary(float $spent, string $method = 'fixed_threshold', array $cutoffs = []): int
{
    // Tidak ada nilai belanja berarti M1.
    if ($spent <= 0) {
        return 1;
    }

    // Monetary normal: semakin besar total belanja, semakin tinggi skor.
    if ($method === 'quintile' && count($cutoffs) === 4) {
        [$q20, $q40, $q60, $q80] = $cutoffs;
        if ($spent >= $q80) return 5;
        if ($spent >= $q60) return 4;
        if ($spent >= $q40) return 3;
        if ($spent >= $q20) return 2;
        return 1;
    }

    $t = $this->thresholds['monetary'];
    if ($spent >= $t[5]) return 5;
    if ($spent >= $t[4]) return 4;
    if ($spent >= $t[3]) return 3;
    if ($spent >= $t[2]) return 2;
    return 1;
}
```

## 17. Menentukan Segment Pelanggan

```php
public function determineSegment(?int $r, ?int $f, ?int $m): array
{
    // User tanpa transaksi valid selalu menjadi target welcome voucher.
    if ($r === null || $f === null || $m === null) {
        return [
            'segment' => 'Belum Bertransaksi',
            'pattern' => 'Tanpa Transaksi',
            'segment_description' => 'Pelanggan terdaftar yang belum memiliki riwayat transaksi valid.',
            'crm_recommendation' => 'Penawaran voucher selamat datang untuk transaksi pertama.',
            'badge_color' => 'gray',
            'voucher_preset' => [
                'code_prefix' => 'PERDANA',
                'title' => 'Voucher Diskon Pesanan Perdana',
                'discount_type' => 'percentage',
                'discount_value' => 15,
                'min_purchase' => 30000,
                'validity_days' => 7,
            ],
        ];
    }

    // R4-R5 dianggap tinggi, F3-F5 dianggap tinggi, M3-M5 dianggap tinggi.
    $isRHigh = $r >= 4;
    $isFHigh = $f >= 3;
    $isMHigh = $m >= 3;

    // R+ F+ M+ = Champions.
    if ($isRHigh && $isFHigh && $isMHigh) {
        return $this->segmentResult(
            'Champions',
            'RFM Tinggi',
            'Pelanggan aktif dengan transaksi sering dan kontribusi belanja tinggi.',
            'Apresiasi loyalitas, penawaran menu eksklusif, dan prioritas layanan.',
            'black',
            'CHAMP',
            'Reward Eksklusif Pelanggan Champion',
            20,
            75000,
            14
        );
    }

    // R+ F+ M- = Loyal Repeaters.
    if ($isRHigh && $isFHigh && !$isMHigh) {
        return $this->segmentResult(
            'Loyal Repeaters',
            'RF Tinggi, M Rendah',
            'Pelanggan aktif dan rutin memesan, namun nominal belanja per pesanan masih rendah.',
            'Tawarkan paket katering mingguan atau bundling menu untuk meningkatkan nilai belanja.',
            'black',
            'LOYAL',
            'Voucher Paket Langganan Mingguan',
            15,
            50000,
            14
        );
    }

    // R+ F- M+ = Big Spenders (Baru).
    if ($isRHigh && !$isFHigh && $isMHigh) {
        return $this->segmentResult(
            'Big Spenders (Baru)',
            'RM Tinggi, F Rendah',
            'Pelanggan baru bertransaksi dengan nominal belanja tinggi namun frekuensi pemesanan masih sedikit.',
            'Dorong pemesanan berulang dengan promo paket menu untuk pesanan kedua.',
            'black',
            'SPEND',
            'Voucher Pemesanan Berulang',
            15,
            75000,
            10
        );
    }

    // R+ F- M- = New / Recent Customers.
    if ($isRHigh && !$isFHigh && !$isMHigh) {
        return $this->segmentResult(
            'New / Recent Customers',
            'R Tinggi, FM Rendah',
            'Pelanggan baru dengan frekuensi dan nominal transaksi tahap awal.',
            'Pengenalan variasi menu katering dan promosi pemesanan berikutnya.',
            'gray',
            'WELCOME',
            'Diskon Sambutan Pembelian Berikutnya',
            10,
            40000,
            7
        );
    }

    // R- F+ M+ = At Risk VIP.
    if (!$isRHigh && $isFHigh && $isMHigh) {
        return $this->segmentResult(
            'At Risk VIP',
            'FM Tinggi, R Rendah',
            'Pelanggan bernilai tinggi dan sering belanja di masa lalu, namun sudah lama tidak bertransaksi.',
            'Pendekatan personal via WhatsApp dan insentif diskon reaktivasi.',
            'red',
            'VIPWIN',
            'Promo Reaktivasi Pelanggan VIP',
            25,
            50000,
            10
        );
    }

    // R- F+ M- = At Risk Routine.
    if (!$isRHigh && $isFHigh && !$isMHigh) {
        return $this->segmentResult(
            'At Risk Routine',
            'F Tinggi, RM Rendah',
            'Pelanggan yang sebelumnya rutin memesan namun mulai pasif.',
            'Pengingat menu favorit dan penawaran khusus untuk mendorong pesanan kembali.',
            'red',
            'MISSYOU',
            'Voucher Pemesanan Kembali',
            20,
            40000,
            10
        );
    }

    // R- F- M+ = Previously Big Spenders.
    if (!$isRHigh && !$isFHigh && $isMHigh) {
        return $this->segmentResult(
            'Previously Big Spenders',
            'M Tinggi, RF Rendah',
            'Pelanggan yang pernah melakukan transaksi besar namun frekuensi rendah dan sudah lama tidak aktif.',
            'Penawaran paket katering acara atau porsi keluarga untuk mengaktifkan kembali.',
            'red',
            'COMEBACK',
            'Penawaran Spesial Pesanan Kembali',
            20,
            60000,
            10
        );
    }

    // R- F- M- = Hibernating / Pasif.
    return $this->segmentResult(
        'Hibernating / Pasif',
        'RFM Rendah',
        'Pelanggan pasif dengan frekuensi dan nominal belanja rendah.',
        'Pengiriman informasi promo menu hemat secara berkala.',
        'gray',
        'WINBACK',
        'Voucher Diskon Pelanggan Pasif',
        15,
        30000,
        7
    );
}
```

// Catatan: kode sumber saat ini mengembalikan array preset voucher langsung di setiap cabang.
// Nama segmentResult di atas adalah bentuk pseudocode dokumentasi agar pola hasilnya mudah dilihat.
// Implementasi aktual di RfmService menulis array voucher_preset secara langsung.

### Ringkasan Segment dan Preset Voucher

| Segmen | Kondisi | Prefix | Diskon | Minimal Belanja | Masa Berlaku |
|---|---|---:|---:|---:|---:|
| Belum Bertransaksi | Tidak ada order paid | PERDANA | 15% | Rp30.000 | 7 hari |
| Champions | R tinggi, F tinggi, M tinggi | CHAMP | 20% | Rp75.000 | 14 hari |
| Loyal Repeaters | R tinggi, F tinggi, M rendah | LOYAL | 15% | Rp50.000 | 14 hari |
| Big Spenders (Baru) | R tinggi, F rendah, M tinggi | SPEND | 15% | Rp75.000 | 10 hari |
| New / Recent Customers | R tinggi, F rendah, M rendah | WELCOME | 10% | Rp40.000 | 7 hari |
| At Risk VIP | R rendah, F tinggi, M tinggi | VIPWIN | 25% | Rp50.000 | 10 hari |
| At Risk Routine | R rendah, F tinggi, M rendah | MISSYOU | 20% | Rp40.000 | 10 hari |
| Previously Big Spenders | R rendah, F rendah, M tinggi | COMEBACK | 20% | Rp60.000 | 10 hari |
| Hibernating / Pasif | R rendah, F rendah, M rendah | WINBACK | 15% | Rp30.000 | 7 hari |

## 18. Analisis Satu User untuk Penerbitan Voucher

```php
public function analyzeSingleUser($user, ?Carbon $analysisDate = null): array
{
    // Assignment voucher selalu memakai threshold fixed agar hasil deterministik.
    $analysisDate = $analysisDate
        ? $analysisDate->copy()
        : Carbon::now('Asia/Jakarta');

    // Hitung metrik user yang sedang dipilih admin.
    $raw = $this->computeRawMetrics($user, $analysisDate);

    // User tanpa transaksi langsung masuk Belum Bertransaksi.
    if (!$raw['has_valid_orders']) {
        $segmentData = $this->determineSegment(null, null, null);
        return array_merge($raw, [
            'score_r' => null,
            'score_f' => null,
            'score_m' => null,
            'rfm_code' => null,
            'rfm_total_score' => null,
            'segment' => $segmentData['segment'],
            'voucher_preset' => $segmentData['voucher_preset'],
            'scoring_method' => 'fixed_threshold',
        ]);
    }

    // Gunakan threshold fixed untuk R, F, dan M.
    $rScore = $this->scoreRecencyFixed($raw['recency_days']);
    $fScore = $this->scoreFrequencyFixed($raw['frequency_paid_orders']);
    $mScore = $this->scoreMonetaryFixed($raw['monetary_total_spent']);

    // Hasil ini dibandingkan dengan rfm_segment pada template voucher.
    $segmentData = $this->determineSegment($rScore, $fScore, $mScore);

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
```

## 19. Preferensi Menu dan Bahan

```php
public function extractPreferences(Collection $paidOrders): array
{
    // Counter disusun berdasarkan porsi yang dipesan.
    $ingredientCounts = [];
    $categoryCounts = [];
    $menuCounts = [];

    foreach ($paidOrders as $order) {
        // Ambil item order dari model atau array.
        $orderItems = is_array($order)
            ? ($order['order_items'] ?? [])
            : ($order->orderItems ?? []);

        foreach ($orderItems as $item) {
            $menu = is_array($item) ? ($item['menu'] ?? null) : ($item->menu ?? null);
            if (!$menu) {
                continue;
            }

            // Satu menu dihitung berdasarkan total porsi dan berapa kali muncul di order.
            $menuName = is_array($menu) ? ($menu['name'] ?? 'Menu') : ($menu->name ?? 'Menu');
            $portion = (int) (is_array($item)
                ? ($item['portion_quantity'] ?? 1)
                : ($item->portion_quantity ?? 1));

            $menuCounts[$menuName]['name'] = $menuName;
            $menuCounts[$menuName]['total_portions'] = ($menuCounts[$menuName]['total_portions'] ?? 0) + $portion;
            $menuCounts[$menuName]['times_ordered'] = ($menuCounts[$menuName]['times_ordered'] ?? 0) + 1;

            // Setiap allergen/bahan dihitung berdasarkan porsi menu.
            $allergens = is_array($menu) ? ($menu['allergens'] ?? []) : ($menu->allergens ?? []);
            foreach ($allergens as $allergen) {
                $id = is_array($allergen) ? ($allergen['id'] ?? null) : ($allergen->id ?? null);
                $name = is_array($allergen) ? ($allergen['name'] ?? 'Bahan') : ($allergen->name ?? 'Bahan');
                $category = is_array($allergen) ? ($allergen['category'] ?? 'Lainnya') : ($allergen->category ?? 'Lainnya');

                $ingredientCounts[$id]['id'] = $id;
                $ingredientCounts[$id]['name'] = $name;
                $ingredientCounts[$id]['category'] = $category ?: 'Lainnya';
                $ingredientCounts[$id]['total_portions'] = ($ingredientCounts[$id]['total_portions'] ?? 0) + $portion;
                $ingredientCounts[$id]['times_ordered'] = ($ingredientCounts[$id]['times_ordered'] ?? 0) + 1;

                $categoryCounts[$category] = ($categoryCounts[$category] ?? 0) + $portion;
            }
        }
    }

    // Urutkan dari yang paling banyak dipesan.
    $sortedIngredients = array_values($ingredientCounts);
    usort($sortedIngredients, fn ($a, $b) => $b['total_portions'] <=> $a['total_portions']);

    $sortedMenus = array_values($menuCounts);
    usort($sortedMenus, fn ($a, $b) => $b['total_portions'] <=> $a['total_portions']);

    arsort($categoryCounts);

    return [
        // Lima bahan teratas untuk insight dietary dan CRM.
        'top_ingredients' => array_slice($sortedIngredients, 0, 5),

        // Semua kategori bahan yang sudah diurutkan.
        'top_categories' => $categoryCounts,

        // Empat menu teratas untuk preferensi pelanggan.
        'top_menus' => array_slice($sortedMenus, 0, 4),
    ];
}
```

## 20. Summary KPI Manajemen User

```php
public function generateSummary(Collection $processedUsers): array
{
    // KPI utama dihitung dari user yang sudah memiliki data RFM.
    $totalCustomers = $processedUsers->count();
    $totalRevenue = (float) $processedUsers->sum('rfm.monetary_total_spent');
    $totalTransactions = (int) $processedUsers->sum('rfm.frequency_paid_orders');

    // Customer aktif: pernah transaksi dan order terakhir maksimal 14 hari lalu.
    $activeCustomers = $processedUsers->filter(function ($user) {
        $days = $user['rfm']['recency_days'] ?? null;
        return $days !== null
            && $days <= 14
            && ($user['rfm']['frequency_paid_orders'] ?? 0) > 0;
    })->count();

    // Hitung jumlah user pada setiap segmen.
    $segmentCount = fn (string $segment) => $processedUsers->where('rfm.segment', $segment)->count();

    $atRiskVipCount = $segmentCount('At Risk VIP');
    $atRiskRoutineCount = $segmentCount('At Risk Routine');

    return [
        'total_customers' => $totalCustomers,
        'total_revenue' => $totalRevenue,
        'total_transactions' => $totalTransactions,
        'active_customers' => $activeCustomers,
        'champions_count' => $segmentCount('Champions'),
        'loyal_repeaters_count' => $segmentCount('Loyal Repeaters'),
        'big_spenders_count' => $segmentCount('Big Spenders (Baru)'),
        'new_customers_count' => $segmentCount('New / Recent Customers'),
        'at_risk_vip_count' => $atRiskVipCount,
        'at_risk_routine_count' => $atRiskRoutineCount,
        'previously_big_spenders_count' => $segmentCount('Previously Big Spenders'),
        'hibernating_count' => $segmentCount('Hibernating / Pasif'),
        'unpurchased_customers_count' => $segmentCount('Belum Bertransaksi'),
        'at_risk_customers_count' => $atRiskVipCount + $atRiskRoutineCount,
    ];
}
```

// Catatan: implementasi aktual juga mengembalikan alias backward compatibility
// seperti at_risk_customers, loyal_customers, loyal_customers_count,
// serta rfm_code_distribution yang diurutkan berdasarkan kode RFM.

## 21. Alur Lengkap Admin

```text
// 1. Admin membuka /admin/users.
// 2. UserController mengambil customer, alergi, voucher, order, dan item menu.
// 3. UserController memanggil RfmService::analyzeUsers().
// 4. RfmService hanya memakai order dengan payment_status = paid.
// 5. RfmService menghitung Recency, Frequency, dan Monetary.
// 6. Setiap metrik diubah menjadi skor 1 sampai 5.
// 7. Kombinasi skor menentukan segment dan rekomendasi CRM.
// 8. Admin membuka detail user dan melihat segmentasi serta template yang cocok.
// 9. Admin memilih template voucher.
// 10. VoucherController menghitung ulang RFM user.
// 11. Jika segmen cocok, voucher unik dibuat untuk user tersebut.
// 12. Voucher dapat dikirim melalui WhatsApp dari detail user.
// 13. Saat voucher expired, cleanup dilakukan ketika /admin/vouchers dibuka.
```

## 22. Contoh Hasil Data ke Vue

```php
// Bentuk ringkas data user yang dikirim UserController ke Inertia.
[
    'name' => 'Budi Santoso',
    'orders_count' => 6,
    'rfm' => [
        'recency_days' => 5,
        'frequency_paid_orders' => 6,
        'monetary_total_spent' => 625000,
        'score_r' => 5,
        'score_f' => 4,
        'score_m' => 4,
        'rfm_code' => '544',
        'rfm_total_score' => 13,
        'segment' => 'Champions',
        'segment_description' => 'Pelanggan aktif dengan transaksi sering dan kontribusi belanja tinggi.',
        'crm_recommendation' => 'Apresiasi loyalitas, penawaran menu eksklusif, dan prioritas layanan.',
        'voucher_preset' => [
            'code_prefix' => 'CHAMP',
            'discount_value' => 20,
            'min_purchase' => 75000,
            'validity_days' => 14,
        ],
    ],
]
```

// Data ini dipakai UserDetailModal untuk menampilkan badge segment,
// rekomendasi tindakan, template yang cocok, dan daftar voucher user.

## 23. Catatan Perubahan dan Batasan

```text
// Voucher expired dibersihkan ketika halaman manajemen voucher dibuka.
// Belum ada scheduler/cron khusus untuk menghapusnya di background.

// Voucher yang sudah digunakan tidak ikut dihapus saat expired.
// Tujuannya menjaga riwayat voucher dan keterkaitannya dengan order.

// RFM memakai hanya order paid.
// Order pending_payment, awaiting_verification, rejected, atau status lain tidak dihitung.

// analyzeUsers dapat memakai quintile jika minimal 5 customer valid
// dan setiap metrik memiliki minimal 5 nilai berbeda dengan cutoff yang meningkat.

// analyzeSingleUser selalu memakai fixed threshold agar validasi template voucher stabil.

// Jika ingin mengubah strategi CRM, ubah preset di RfmService::determineSegment.
// Jika ingin mengubah batas skor, ubah property thresholds di RfmService.
```
