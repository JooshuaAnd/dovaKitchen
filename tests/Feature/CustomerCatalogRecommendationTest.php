<?php

namespace Tests\Feature;

use App\Models\Allergen;
use App\Models\DailyMenu;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\RecommendationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerCatalogRecommendationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_best_seller_only_includes_menus_bought_by_at_least_20_distinct_customers(): void
    {
        $serviceDate = '2026-11-26'; // Kamis

        $menuBest = Menu::create([
            'name' => 'Ayam Geprek Spesial',
            'price' => 25000,
            'is_active' => true,
        ]);
        $menuNormal = Menu::create([
            'name' => 'Sayur Sop Rumahan',
            'price' => 15000,
            'is_active' => true,
        ]);

        // Daily menus for this week
        $dailyBest = DailyMenu::create([
            'menu_id' => $menuBest->id,
            'service_date' => $serviceDate,
            'portion_capacity' => 100,
        ]);
        $dailyNormal = DailyMenu::create([
            'menu_id' => $menuNormal->id,
            'service_date' => $serviceDate,
            'portion_capacity' => 100,
        ]);

        // Create 20 distinct users buying $menuBest with paid orders
        for ($i = 1; $i <= 20; $i++) {
            $buyer = User::create([
                'name' => 'Customer ' . $i,
                'email' => "cust{$i}@example.com",
                'phone_number' => '0812000000' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'password' => bcrypt('password'),
            ]);
            $order = Order::create([
                'user_id' => $buyer->id,
                'order_code' => 'ORD-BEST-' . $i,
                'subtotal_amount' => 25000,
                'discount_amount' => 0,
                'total_amount' => 25000,
                'payment_status' => 'paid',
            ]);
            OrderItem::create([
                'order_id' => $order->id,
                'menu_id' => $menuBest->id,
                'service_date' => $serviceDate,
                'portion_quantity' => 1,
                'unit_price' => 25000,
                'subtotal' => 25000,
            ]);
        }

        // Create only 5 distinct users buying $menuNormal
        for ($i = 21; $i <= 25; $i++) {
            $buyer = User::create([
                'name' => 'Customer ' . $i,
                'email' => "cust{$i}@example.com",
                'phone_number' => '0812000000' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'password' => bcrypt('password'),
            ]);
            $order = Order::create([
                'user_id' => $buyer->id,
                'order_code' => 'ORD-NORM-' . $i,
                'subtotal_amount' => 15000,
                'discount_amount' => 0,
                'total_amount' => 15000,
                'payment_status' => 'paid',
            ]);
            OrderItem::create([
                'order_id' => $order->id,
                'menu_id' => $menuNormal->id,
                'service_date' => $serviceDate,
                'portion_quantity' => 1,
                'unit_price' => 15000,
                'subtotal' => 15000,
            ]);
        }

        $service = app(RecommendationService::class);
        $weeklyMenus = [
            [
                'id' => $menuBest->id,
                'daily_menu_id' => $dailyBest->id,
                'name' => $menuBest->name,
                'service_date' => $serviceDate,
                'service_day' => 'Kamis',
                'is_orderable' => true,
                'price' => 25000,
            ],
            [
                'id' => $menuNormal->id,
                'daily_menu_id' => $dailyNormal->id,
                'name' => $menuNormal->name,
                'service_date' => $serviceDate,
                'service_day' => 'Kamis',
                'is_orderable' => true,
                'price' => 15000,
            ],
        ];

        $bestSellers = $service->getBestSellerMenus($weeklyMenus);

        $this->assertCount(1, $bestSellers);
        $this->assertEquals($menuBest->id, $bestSellers[0]['id']);
        $this->assertEquals(20, $bestSellers[0]['unique_buyers']);
        $this->assertEquals(20, $bestSellers[0]['total_sold']);
        $this->assertStringContainsString('Best Seller (20 Kali Dipesan)', $bestSellers[0]['best_seller_badge']);
        $this->assertNotEmpty($bestSellers[0]['service_day_label']);
    }

    public function test_personalized_recommendation_matches_past_ordered_ingredients_and_menus(): void
    {
        $user = User::create([
            'name' => 'Pelanggan Setia',
            'email' => 'setia@example.com',
            'phone_number' => '081122334455',
            'password' => bcrypt('password'),
        ]);

        $ayamAllergen = Allergen::create(['name' => 'Ayam', 'category' => 'Daging']);
        $udangAllergen = Allergen::create(['name' => 'Udang', 'category' => 'Seafood']);

        $pastMenu = Menu::create([
            'name' => 'Ayam Bakar Madu',
            'price' => 30000,
            'is_active' => true,
        ]);
        $pastMenu->allergens()->attach($ayamAllergen->id);

        // User bought pastMenu twice (ingredient score = 2, still <= 2)
        for ($i = 1; $i <= 2; $i++) {
            $order = Order::create([
                'user_id' => $user->id,
                'order_code' => "ORD-SETIA-{$i}",
                'subtotal_amount' => 60000,
                'discount_amount' => 0,
                'total_amount' => 60000,
                'payment_status' => 'paid',
            ]);
            OrderItem::create([
                'order_id' => $order->id,
                'menu_id' => $pastMenu->id,
                'service_date' => '2026-11-20',
                'portion_quantity' => 2,
                'unit_price' => 30000,
                'subtotal' => 60000,
            ]);
        }

        // Weekly schedule has:
        // 1. Menu with same ingredient (Ayam)
        $newAyamMenu = Menu::create([
            'name' => 'Ayam Goreng Lengkuas',
            'price' => 28000,
            'is_active' => true,
        ]);
        $newAyamMenu->allergens()->attach($ayamAllergen->id);

        // 2. Menu with unrelated ingredient (Udang)
        $udangMenu = Menu::create([
            'name' => 'Udang Asam Manis',
            'price' => 35000,
            'is_active' => true,
        ]);
        $udangMenu->allergens()->attach($udangAllergen->id);

        $weeklyMenus = [
            [
                'id' => $newAyamMenu->id,
                'daily_menu_id' => 101,
                'name' => $newAyamMenu->name,
                'service_date' => '2026-11-27',
                'service_day' => 'Jumat',
                'is_orderable' => true,
                'is_recommended' => true,
                'allergens' => [['name' => 'Ayam']],
                'price' => 28000,
            ],
            [
                'id' => $udangMenu->id,
                'daily_menu_id' => 102,
                'name' => $udangMenu->name,
                'service_date' => '2026-11-27',
                'service_day' => 'Jumat',
                'is_orderable' => true,
                'is_recommended' => true,
                'allergens' => [['name' => 'Udang']],
                'price' => 35000,
            ],
        ];

        $service = app(RecommendationService::class);

        // Score <= 2 must not be recommended
        $this->assertCount(0, $service->getPersonalizedRecommendations($user, $weeklyMenus));

        // 3rd paid order pushes ingredient score to 3 (> 2)
        $thirdOrder = Order::create([
            'user_id' => $user->id,
            'order_code' => 'ORD-SETIA-3',
            'subtotal_amount' => 60000,
            'discount_amount' => 0,
            'total_amount' => 60000,
            'payment_status' => 'paid',
        ]);
        OrderItem::create([
            'order_id' => $thirdOrder->id,
            'menu_id' => $pastMenu->id,
            'service_date' => '2026-11-21',
            'portion_quantity' => 1,
            'unit_price' => 30000,
            'subtotal' => 30000,
        ]);

        $recs = $service->getPersonalizedRecommendations($user, $weeklyMenus);

        $this->assertCount(1, $recs);
        $this->assertEquals($newAyamMenu->id, $recs[0]['id']);
        $this->assertSame(3, $recs[0]['relevance_score']);
        $this->assertSame('Sesuai Riwayat', $recs[0]['recommendation_badge']);
        $this->assertSame('Sesuai riwayat pesananmu (Ayam)', $recs[0]['recommendation_reason']);
        $this->assertNotEmpty($recs[0]['service_day_label']);

        // Direct past menu with only 1 order (+ 1 ingredient = 2 <= 2) is not recommended yet
        $singleOrderUser = User::create([
            'name' => 'Pelanggan Sekali',
            'email' => 'sekali@example.com',
            'phone_number' => '081122334477',
            'password' => bcrypt('password'),
        ]);
        $oneOrder = Order::create([
            'user_id' => $singleOrderUser->id,
            'order_code' => 'ORD-SEKALI-1',
            'subtotal_amount' => 30000,
            'discount_amount' => 0,
            'total_amount' => 30000,
            'payment_status' => 'paid',
        ]);
        OrderItem::create([
            'order_id' => $oneOrder->id,
            'menu_id' => $pastMenu->id,
            'service_date' => '2026-11-20',
            'portion_quantity' => 1,
            'unit_price' => 30000,
            'subtotal' => 30000,
        ]);
        $pastMenuCandidate = [[
            'id' => $pastMenu->id,
            'daily_menu_id' => 103,
            'name' => $pastMenu->name,
            'service_date' => '2026-11-27',
            'service_day' => 'Jumat',
            'is_orderable' => true,
            'is_recommended' => true,
            'allergens' => [['name' => 'Ayam']],
            'price' => 30000,
        ]];
        $this->assertCount(0, $service->getPersonalizedRecommendations($singleOrderUser, $pastMenuCandidate));
    }

    public function test_personalized_recommendation_marks_frequent_items_at_threshold_five(): void
    {
        $user = User::create([
            'name' => 'Pelanggan Sering',
            'email' => 'sering@example.com',
            'phone_number' => '081122334466',
            'password' => bcrypt('password'),
        ]);

        $ayamAllergen = Allergen::create(['name' => 'Ayam', 'category' => 'Daging']);
        $sapiMenu = Menu::create(['name' => 'Rendang Sapi', 'price' => 35000, 'is_active' => true]);
        $pastAyamMenu = Menu::create(['name' => 'Ayam Bakar', 'price' => 30000, 'is_active' => true]);
        $pastAyamMenu->allergens()->attach($ayamAllergen->id);
        $newAyamMenu = Menu::create(['name' => 'Ayam Kremes', 'price' => 28000, 'is_active' => true]);
        $newAyamMenu->allergens()->attach($ayamAllergen->id);

        for ($i = 1; $i <= 5; $i++) {
            $order = Order::create([
                'user_id' => $user->id,
                'order_code' => "ORD-FREQ-{$i}",
                'subtotal_amount' => 65000,
                'discount_amount' => 0,
                'total_amount' => 65000,
                'payment_status' => 'paid',
            ]);
            OrderItem::create([
                'order_id' => $order->id,
                'menu_id' => $pastAyamMenu->id,
                'service_date' => '2026-11-20',
                'portion_quantity' => 1,
                'unit_price' => 30000,
                'subtotal' => 30000,
            ]);
            OrderItem::create([
                'order_id' => $order->id,
                'menu_id' => $sapiMenu->id,
                'service_date' => '2026-11-20',
                'portion_quantity' => 1,
                'unit_price' => 35000,
                'subtotal' => 35000,
            ]);
        }

        $weeklyMenus = [
            [
                'id' => $newAyamMenu->id,
                'daily_menu_id' => 201,
                'name' => $newAyamMenu->name,
                'service_date' => '2026-11-27',
                'service_day' => 'Jumat',
                'is_orderable' => true,
                'is_recommended' => true,
                'allergens' => [['name' => 'Ayam']],
                'price' => 28000,
            ],
            [
                'id' => $sapiMenu->id,
                'daily_menu_id' => 202,
                'name' => $sapiMenu->name,
                'service_date' => '2026-11-27',
                'service_day' => 'Jumat',
                'is_orderable' => true,
                'is_recommended' => true,
                'allergens' => [],
                'price' => 35000,
            ],
        ];

        $recs = app(RecommendationService::class)->getPersonalizedRecommendations($user, $weeklyMenus);

        $this->assertCount(2, $recs);
        $this->assertSame('Pernah Dipesan', $recs[0]['recommendation_badge']);
        $this->assertSame('Menu favoritmu (5x dipesan)', $recs[0]['recommendation_reason']);
        $this->assertSame('Bahan Kesukaan', $recs[1]['recommendation_badge']);
        $this->assertSame('Sering pesan menu berbahan Ayam', $recs[1]['recommendation_reason']);
    }

    public function test_catalog_endpoint_provides_recommendations_and_discounts(): void
    {
        $user = User::create([
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.com',
            'phone_number' => '089988776655',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($user)->get(route('catalog'));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Customer/Catalog/Index')
            ->has('menus')
            ->where('currentDay', 'wednesday')
            ->where('currentDate', '2026-11-25')
            ->has('birthdayReward')
            ->has('availableDiscounts')
            ->has('personalizedRecommendations')
            ->has('bestSellerMenus')
            ->has('isNewCustomer')
        );
    }

    public function test_catalog_displays_matching_current_day_for_tuesday(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-24 09:00:00')); // Selasa / Tuesday

        $user = User::create([
            'name' => 'Pelanggan Selasa',
            'email' => 'selasa@example.com',
            'phone_number' => '089911223344',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($user)->get(route('catalog'));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Customer/Catalog/Index')
            ->where('currentDay', 'tuesday')
            ->where('currentDate', '2026-11-24')
        );
    }
}
