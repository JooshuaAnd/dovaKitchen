<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Allergen;
use App\Models\DailyMenu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\RfmService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

// Controller Dashboard Admin: menangani [GET] /admin (name: admin.dashboard) -> Admin/Dashboard/Index.vue
// Menggabungkan ringkasan finansial, target operasional dapur minggu ini, kesehatan RFM pelanggan, & insight teratas.
class DashboardController extends Controller
{
    public function __construct(private RfmService $rfmService)
    {
    }

    // [GET] /admin (admin.dashboard): kumpulkan 4 kelompok metrik utama lalu kirim ke Inertia
    public function index()
    {
        $now = Carbon::now('Asia/Jakarta');
        $todayStr = $now->toDateString();
        $tomorrowStr = $now->copy()->addDay()->toDateString();
        $startOfWeek = $now->copy()->startOfWeek();
        $endOfWeek = $startOfWeek->copy()->addDays(4);
        $startOfMonth = $now->copy()->startOfMonth();

        // 1. Finansial & Arus Kas (Hanya pesanan berstatus paid & awaiting_verification)
        $paidOrders = Order::where('payment_status', 'paid')->get();
        $awaitingOrders = Order::where('payment_status', 'awaiting_verification')->get();

        $todayRevenue = (float) Order::where('payment_status', 'paid')
            ->whereDate('created_at', $todayStr)
            ->sum('total_amount');

        $weekRevenue = (float) Order::where('payment_status', 'paid')
            ->whereBetween('created_at', [$startOfWeek->copy()->startOfDay(), $endOfWeek->copy()->endOfDay()])
            ->sum('total_amount');

        $monthRevenue = (float) Order::where('payment_status', 'paid')
            ->where('created_at', '>=', $startOfMonth)
            ->sum('total_amount');

        $allTimeRevenue = (float) $paidOrders->sum('total_amount');
        $awaitingAmount = (float) $awaitingOrders->sum('total_amount');
        $totalDiscounts = (float) $paidOrders->sum('discount_amount');

        $totalPortionsSold = (int) OrderItem::whereHas('order', fn ($q) => $q->where('payment_status', 'paid'))
            ->sum('portion_quantity');

        $financials = [
            'today_revenue' => $todayRevenue,
            'week_revenue' => $weekRevenue,
            'month_revenue' => $monthRevenue,
            'all_time_revenue' => $allTimeRevenue,
            'awaiting_verification_amount' => $awaitingAmount,
            'awaiting_verification_count' => $awaitingOrders->count(),
            'total_discounts_given' => $totalDiscounts,
            'paid_orders_count' => $paidOrders->count(),
            'total_portions_sold' => $totalPortionsSold,
        ];

        // 2. Operasional Dapur: Porsi Hari Ini, Besok & Mingguan (Hanya pesanan lunas / paid)
        $portionsByDateAndMenu = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.payment_status', 'paid')
            ->whereBetween('order_items.service_date', [$startOfWeek->toDateString(), $endOfWeek->toDateString()])
            ->select(
                'order_items.service_date',
                'order_items.menu_id',
                DB::raw('SUM(order_items.portion_quantity) as total_portions')
            )
            ->groupBy('order_items.service_date', 'order_items.menu_id')
            ->get();

        $dailyMenusOfWeek = DailyMenu::with('menu:id,name,price,photo_path')
            ->whereBetween('service_date', [$startOfWeek->toDateString(), $endOfWeek->toDateString()])
            ->get();

        $formatDayPortions = function (string $targetDate) use ($dailyMenusOfWeek, $portionsByDateAndMenu) {
            $menus = $dailyMenusOfWeek->filter(function ($dm) use ($targetDate) {
                $d = $dm->service_date instanceof Carbon ? $dm->service_date->toDateString() : substr((string)$dm->service_date, 0, 10);
                return $d === $targetDate;
            })->map(function ($dm) use ($portionsByDateAndMenu, $targetDate) {
                $agg = $portionsByDateAndMenu->first(function ($r) use ($dm, $targetDate) {
                    $rDate = $r->service_date instanceof Carbon ? $r->service_date->toDateString() : substr((string)$r->service_date, 0, 10);
                    return $rDate === $targetDate && (int)$r->menu_id === (int)$dm->menu_id;
                });
                return [
                    'id' => $dm->menu?->id,
                    'name' => $dm->menu?->name ?? 'Menu',
                    'price' => (float) ($dm->menu?->price ?? 0),
                    'portions' => $agg ? (int) $agg->total_portions : 0,
                ];
            })->values();

            return [
                'date' => $targetDate,
                'day_name' => Carbon::parse($targetDate)->format('l'),
                'total_portions' => (int) $menus->sum('portions'),
                'menus' => $menus,
            ];
        };

        $kitchenToday = $formatDayPortions($todayStr);
        $kitchenTomorrow = $formatDayPortions($tomorrowStr);

        $weeklySchedule = [];
        for ($i = 0; $i < 5; $i++) {
            $date = $startOfWeek->copy()->addDays($i);
            $weeklySchedule[] = $formatDayPortions($date->toDateString());
        }

        $kitchen = [
            'today' => $kitchenToday,
            'tomorrow' => $kitchenTomorrow,
            'weekly_schedule' => $weeklySchedule,
            'week_range' => [
                'start' => $startOfWeek->format('d M Y'),
                'end' => $endOfWeek->format('d M Y'),
            ],
            'pending_verification_count' => $awaitingOrders->count(),
        ];

        // 3. Kesehatan Basis Pelanggan (CRM & RFM)
        $customers = User::where('is_admin', false)
            ->with([
                'allergens:id,name,category',
                'orders' => fn ($q) => $q->where('payment_status', 'paid')->with('orderItems.menu.allergens'),
            ])
            ->latest()
            ->get();

        $rfmAnalysis = $this->rfmService->analyzeUsers($customers, $now);
        $rfmSummary = $rfmAnalysis['summary'];

        $customerHealth = [
            'total_customers' => $rfmSummary['total_customers'],
            'active_customers' => $rfmSummary['active_customers'],
            'inactive_customers' => $rfmSummary['inactive_customers_count'],
            'unpurchased_customers' => $rfmSummary['unpurchased_customers_count'],
            'loyal_customers' => $rfmSummary['loyal_customers_count'],
            'big_spenders' => $rfmSummary['big_spenders_count'],
            'regular_customers' => $rfmSummary['regular_customers_count'],
            'new_customers' => $rfmSummary['new_customers_count'],
            'active_rate' => $rfmSummary['total_customers'] > 0
                ? round(($rfmSummary['active_customers'] / $rfmSummary['total_customers']) * 100, 1)
                : 0,
        ];

        // 4. Quick Insights (Top 5 Menu, Top 5 Alergen, 5 Transaksi Terakhir Masuk)
        $topMenus = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('menus', 'order_items.menu_id', '=', 'menus.id')
            ->where('orders.payment_status', 'paid')
            ->select(
                'menus.id',
                'menus.name',
                'menus.price',
                'menus.photo_path',
                DB::raw('SUM(order_items.portion_quantity) as total_portions'),
                DB::raw('SUM(order_items.subtotal) as total_revenue')
            )
            ->groupBy('menus.id', 'menus.name', 'menus.price', 'menus.photo_path')
            ->orderByDesc('total_portions')
            ->limit(5)
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'price' => (float) $m->price,
                'photo_path' => $m->photo_path,
                'total_portions' => (int) $m->total_portions,
                'total_revenue' => (float) $m->total_revenue,
            ]);

        $topAllergens = Allergen::withCount('users')
            ->orderByDesc('users_count')
            ->limit(5)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'category' => $a->category,
                'users_count' => $a->users_count,
            ]);

        $recentOrders = Order::with(['user:id,name,phone', 'orderItems.menu:id,name'])
            ->whereIn('payment_status', ['awaiting_verification', 'paid', 'rejected'])
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn ($o) => [
                'id' => $o->id,
                'order_code' => $o->order_code,
                'user_name' => $o->user?->name ?? 'Pelanggan',
                'user_phone' => $o->user?->phone,
                'total_amount' => (float) $o->total_amount,
                'discount_amount' => (float) $o->discount_amount,
                'payment_status' => $o->payment_status,
                'created_at' => $o->created_at?->format('d M Y, H:i'),
                'items_count' => (int) $o->orderItems->sum('portion_quantity'),
            ]);

        // Kirim ke frontend Vue: resources/js/Pages/Admin/Dashboard/Index.vue
        return Inertia::render('Admin/Dashboard/Index', [
            'financials' => $financials,
            'kitchen' => $kitchen,
            'customerHealth' => $customerHealth,
            'insights' => [
                'top_menus' => $topMenus,
                'top_allergens' => $topAllergens,
                'recent_orders' => $recentOrders,
            ],
        ]);
    }
}
