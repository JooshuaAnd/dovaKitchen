<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\DailyMenu;
use App\Services\RecommendationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

// Controller Katalog Pelanggan: menangani [GET] /catalog (route: catalog) -> merender Customer/Catalog/Index.vue
class CatalogController extends Controller
{
    protected RecommendationService $recommendationService;

    // Dependency Injection: Laravel otomatis menyuntikkan RecommendationService
    public function __construct(RecommendationService $recommendationService)
    {
        $this->recommendationService = $recommendationService;
    }

    // 1. MENAMPILKAN HALAMAN UTAMA KATALOG KUSTOMER
    // Dipanggil oleh: Route [GET] /catalog (name: catalog, middleware: auth)
    public function index(Request $request)
    {
        // Mengambil daftar ID alergi yang dimiliki oleh pengguna yang sedang login saat ini
        $userAllergens = $request->user()->allergens->pluck('id')->toArray();

        // Mendapatkan waktu saat ini di zona waktu Jakarta
        $now = Carbon::now('Asia/Jakarta');

        // Menentukan rentang tanggal minggu yang ditampilkan (Senin sampai Jumat):
        // 1. Jika ada parameter query 'date', gunakan tanggal tersebut sebagai awal minggu.
        // 2. Jika ada query 'week' === 'current', gunakan minggu berjalan saat ini.
        // 3. Jika hari ini akhir pekan (Sabtu & Minggu) atau Jumat setelah jam 17:00 (cut-off minggu berjalan sudah selesai),
        //    otomatis default ke minggu depan agar pelanggan dapat memesan menu Senin - Jumat minggu depan.
        if ($request->has('date')) {
            $startOfWeek = Carbon::parse($request->query('date'), 'Asia/Jakarta')->startOfWeek();
        } elseif ($request->query('week') === 'current') {
            $startOfWeek = $now->copy()->startOfWeek();
        } elseif ($request->query('week') === 'next' || $now->isWeekend() || ($now->isFriday() && $now->hour >= 17)) {
            $startOfWeek = $now->copy()->addWeek()->startOfWeek();
        } else {
            $startOfWeek = $now->copy()->startOfWeek();
        }
        $endOfWeek = $startOfWeek->copy()->addDays(4);

        // 2. Mengambil seluruh menu aktif. Kecocokan dietary ditandai pada data menu,
        // bukan disembunyikan, agar pelanggan tetap dapat melihat pilihan yang tersedia.
        $dailyMenus = DailyMenu::with('menu.allergens') // Ambil jadwal harian berserta menu dan data alergi dari menu tersebut
            ->whereDate('service_date', '>=', $startOfWeek->toDateString())
            ->whereDate('service_date', '<=', $endOfWeek->toDateString())
            ->whereHas('menu', function ($query) {
                $query->where('is_active', true);
            })
            ->get();

        // 3. MEMFORMAT DATA MENU UNTUK DITAMPILKAN & PENGECEKAN BATAS WAKTU (CUT-OFF) PESANAN
        $menus = collect(); // Membuat collection kosong untuk menyimpan hasil format menu
        foreach ($dailyMenus as $dm) {
            $menuData = $dm->menu->toArray(); // Mengubah data model Menu menjadi array
            $date = Carbon::parse($dm->service_date->format('Y-m-d'), 'Asia/Jakarta'); // Mendapatkan tanggal menu tersebut disajikan
            
            // Menyisipkan beberapa info tambahan untuk frontend
            $menuData['daily_menu_id'] = $dm->id; 
            $menuData['service_date'] = $date->toDateString();
            $menuData['service_day'] = strtolower($date->format('l'));
            $conflictingAllergens = $dm->menu->allergens->whereIn('id', $userAllergens)->pluck('name')->values();
            $menuData['is_recommended'] = $conflictingAllergens->isEmpty();
            $menuData['dietary_warnings'] = $conflictingAllergens;
            
            // Menentukan batas waktu (Cut-off Time) pemesanan:
            // Khusus menu Senin: batas cut-off adalah hari Minggu pukul 23:59 WIB.
            // Untuk hari layanan lainnya: batas pemesanan maksimal H-1 pada jam 17:00 WIB.
            if ($date->isMonday()) {
                $cutOffTime = $date->copy()->subDay()->setTime(23, 59, 59);
            } else {
                $cutOffTime = $date->copy()->subDay()->setTime(17, 0, 0);
            }
            
            // Mengecek apakah pesanan masih bisa dilakukan (waktu saat ini belum melewati cut-off)
            $menuData['is_orderable'] = $now->lessThan($cutOffTime);
            
            $menus->push($menuData); // Memasukkan menu yang sudah diformat ke dalam collection
        }

        // 4. MENGHITUNG STATUS REWARD ULANG TAHUN (CRM FITUR ULANG TAHUN)
        $user = $request->user();
        $isBirthday = false; // Status apakah hari ini ulang tahun pengguna
        $hasUsedThisYear = false; // Status apakah kado sudah digunakan tahun ini
        $isClaimedInSession = session()->get('claimed_birthday_voucher', false); // Cek apakah kado sedang aktif di dalam sesi

        // Memastikan pengguna telah mengisi data tanggal lahir
        if ($user && $user->date_of_birth) {
            $dob = Carbon::parse($user->date_of_birth, 'Asia/Jakarta');
            
            // Mengecek apakah tanggal dan bulan lahirnya sama persis dengan tanggal hari ini
            if ($dob->month === $now->month && $dob->day === $now->day) {
                $isBirthday = true; // Tandai bahwa hari ini ulang tahunnya
                
                // Mengecek ke database apakah pengguna sudah mengklaim kadonya pada tahun ini
                $hasUsedThisYear = ($user->birthday_reward_claimed_year === $now->year);
            }
        }

        // Menyusun konfigurasi reward ulang tahun untuk dikirim ke frontend (Vue.js)
        $birthdayReward = [
            'is_birthday' => $isBirthday,
            'has_used_this_year' => $hasUsedThisYear,
            'is_claimed' => $isClaimedInSession,
            'discount_percentage' => 20, // Besaran diskon 20%
            'min_purchase' => 50000,
            'user_name' => $user ? $user->name : '',
        ];

        // 5. SINKRONISASI VOUCHER & PESAN CRM BERDASARKAN SEGMEN RFM (RfmService)
        $rfmService = app(\App\Services\RfmService::class);
        $rfmReward = null;

        // Otomatis sinkronisasi voucher RFM untuk pelanggan dan kirim notifikasi email
        if ($user) {
            $rfmService->syncCustomerVoucher($user, $now);

            $rfmData = $rfmService->analyzeSingleUser($user, $now);
            if (!empty($rfmData['voucher_preset'])) {
                $rfmReward = array_merge($rfmData['voucher_preset'], [
                    'segment' => $rfmData['segment'],
                ]);
            }
        }

        $userVouchers = $user ? \App\Models\Voucher::where('user_id', $user->id)
            ->where('is_used', false)
            ->where('valid_until', '>=', $now)
            ->orderBy('valid_until', 'asc')
            ->get() : [];

        $crmEngagement = null;
        if ($user && isset($rfmData)) {
            $criteria = DB::table('rfm_segment_criteria')
                ->where('segment_name', $rfmData['segment'] ?? '')
                ->first();

            $recencyDays = $rfmData['recency_days'] ?? null;
            $frequency = $rfmData['frequency_paid_orders'] ?? 0;

            $replacements = [
                '{nama}' => $user->name,
                '{name}' => $user->name,
                '{hari_terakhir}' => $recencyDays !== null ? (string)$recencyDays : 'beberapa',
                '{recency_days}' => $recencyDays !== null ? (string)$recencyDays : 'beberapa',
                '{jumlah_pesan}' => (string)max(1, $frequency),
                '{frequency}' => (string)max(1, $frequency),
            ];

            $rawTitle = $criteria->greeting_title ?? "Hai {$user->name}, Selamat Datang di Dova Kitchen!";
            $rawMsg = $criteria->crm_message ?? "Nikmati hidangan lezat dan higienis pilihan kami hari ini.";
            $rawStreak = $criteria->streak_label ?? ($frequency > 0 ? "{$frequency}x Langganan" : "Pelanggan Baru");

            $crmEngagement = [
                'segment' => $rfmData['segment'] ?? 'Pelanggan',
                'greeting_title' => str_replace(array_keys($replacements), array_values($replacements), $rawTitle),
                'crm_message' => str_replace(array_keys($replacements), array_values($replacements), $rawMsg),
                'streak_label' => str_replace(array_keys($replacements), array_values($replacements), $rawStreak),
                'icon_name' => $criteria->icon_name ?? 'Sparkles',
                'recency_days' => $recencyDays,
                'frequency' => $frequency,
                'vouchers_count' => count($userVouchers),
            ];
        }

        // 6. Rekomendasi Menu Personal (Pengguna Lama) & Best Seller (Pengguna Baru & Semua)
        $personalizedRecommendations = $this->recommendationService->getPersonalizedRecommendations($user, $menus);
        $bestSellerMenus = $this->recommendationService->getBestSellerMenus($menus);

        $isNewCustomer = $user
            ? !DB::table('orders')->where('user_id', $user->id)->where('payment_status', 'paid')->exists()
            : true;

        // 7. Menyusun Kartu Diskon (Promo Bar ala GoFood/Rocket Chicken)
        $availableDiscounts = [];

        // Promo Ulang Tahun (Kado Spesial)
        if ($birthdayReward['is_birthday'] && !$birthdayReward['has_used_this_year']) {
            $availableDiscounts[] = [
                'id' => 'birthday-reward',
                'title' => 'Diskon Ulang Tahun 20%',
                'subtitle' => 'Kado spesial hari lahirmu · Min. pembelian Rp 50.000',
                'tag' => 'Spesial',
                'badge' => 'Ultah',
                'code' => 'KADO-ULTAH',
                'discount_type' => 'percentage',
                'discount_value' => 20,
                'min_purchase' => 50000,
            ];
        }

        // Voucher CRM & RFM Khusus Pelanggan
        foreach ($userVouchers as $v) {
            $discountText = $v->discount_type === 'percentage'
                ? round($v->discount_value) . '%'
                : 'Rp ' . number_format($v->discount_value, 0, ',', '.');
            $minSpend = number_format($v->min_purchase, 0, ',', '.');

            $availableDiscounts[] = [
                'id' => 'voucher-' . $v->id,
                'title' => $v->title ?: "Diskon Kupon {$discountText}",
                'subtitle' => "Min. beli Rp {$minSpend} · Berlaku s.d " . Carbon::parse($v->valid_until)->format('d M'),
                'tag' => $v->rfm_segment ?: 'Kupon',
                'badge' => $v->rfm_segment ? 'RFM' : 'Voucher',
                'code' => $v->code,
                'discount_type' => $v->discount_type,
                'discount_value' => (float) $v->discount_value,
                'min_purchase' => (float) $v->min_purchase,
            ];
        }

        // Jika belum ada voucher khusus, berikan promo selamat datang / promo reguler
        if (empty($availableDiscounts)) {
            $availableDiscounts[] = [
                'id' => 'welcome-promo',
                'title' => 'Katering Harian Berkualitas & Sehat',
                'subtitle' => 'Pre-order H-1 sebelum jam 17:00 WIB · Bebas atur menu & pantangan alergi',
                'tag' => 'Info',
                'badge' => 'Dova',
                'code' => null,
            ];
        }

        // 8. Cek apakah ada pesanan pending yang siap dibayar via pop up
        $activePendingOrder = null;
        $orderId = session('payment_order_id') ?? $request->query('payment_order_id');
        if ($orderId && $user) {
            $activePendingOrder = \App\Models\Order::with('orderItems.menu')
                ->where('id', $orderId)
                ->where('user_id', $user->id)
                ->where('payment_status', 'pending_payment')
                ->first();
        }
        if (!$activePendingOrder && $user) {
            $activePendingOrder = \App\Models\Order::with('orderItems.menu')
                ->where('user_id', $user->id)
                ->where('payment_status', 'pending_payment')
                ->latest('id')
                ->first();
        }

        $latestUserOrder = $user ? \App\Models\Order::where('user_id', $user->id)
            ->whereIn('payment_status', ['pending_payment', 'awaiting_verification', 'paid'])
            ->latest('id')
            ->first() : null;

        // 9. MENGIRIM KESELURUHAN DATA KE HALAMAN KATALOG
        // Merender resources/js/Pages/Customer/Catalog/Index.vue beserta seluruh props katalog, promo, rekomendasi, & modal pembayaran
        return Inertia::render('Customer/Catalog/Index', [
            'menus' => $menus,
            'currentDay' => strtolower($now->format('l')),
            'currentDate' => $now->toDateString(),
            'currentWeekStart' => $startOfWeek->toDateString(),
            'currentWeekEnd' => $endOfWeek->toDateString(),
            'isNextWeek' => $startOfWeek->toDateString() > $now->copy()->startOfWeek()->toDateString(),
            'birthdayReward' => $birthdayReward, // Data untuk menampilkan atau menyembunyikan pop-up ulang tahun
            'userVouchers' => $userVouchers,
            'rfmReward' => $rfmReward,
            'personalizedRecommendations' => $personalizedRecommendations,
            'bestSellerMenus' => $bestSellerMenus,
            'availableDiscounts' => $availableDiscounts,
            'isNewCustomer' => $isNewCustomer,
            'autoClaimedVoucher' => session()->pull('auto_claimed_voucher', null),
            'activePendingOrder' => $activePendingOrder,
            'openPaymentModal' => (bool) session('payment_order_id'),
            'latestOrderId' => $latestUserOrder?->id,
            'latestOrderStatus' => $latestUserOrder?->payment_status,
            'customerEmail' => $user ? $user->email : null,
            'crmEngagement' => $crmEngagement,
        ]);
    }
}
