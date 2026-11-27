<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminMenuPurchaseCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menus_index_includes_accurate_purchase_and_portion_counts(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin-menu-test@example.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $customer = User::create([
            'name' => 'Customer A',
            'email' => 'customer-a@example.com',
            'password' => bcrypt('password'),
        ]);

        $menu1 = Menu::create([
            'name' => 'Nasi Bakar Tongkol',
            'price' => 25000,
            'is_active' => true,
        ]);

        $menu2 = Menu::create([
            'name' => 'Sop Iga Sapi',
            'price' => 50000,
            'is_active' => true,
        ]);

        // Order 1: Lunas (paid) -> menu1: 2 porsi, menu2: 1 porsi
        $orderPaid1 = Order::create([
            'user_id' => $customer->id,
            'order_code' => 'ORD-TEST-01',
            'subtotal_amount' => 100000,
            'discount_amount' => 0,
            'total_amount' => 100000,
            'payment_status' => 'paid',
        ]);
        OrderItem::create([
            'order_id' => $orderPaid1->id,
            'menu_id' => $menu1->id,
            'portion_quantity' => 2,
            'unit_price' => 25000,
            'subtotal' => 50000,
        ]);
        OrderItem::create([
            'order_id' => $orderPaid1->id,
            'menu_id' => $menu2->id,
            'portion_quantity' => 1,
            'unit_price' => 50000,
            'subtotal' => 50000,
        ]);

        // Order 2: Lunas (paid) -> menu1: 3 porsi lagi
        $orderPaid2 = Order::create([
            'user_id' => $customer->id,
            'order_code' => 'ORD-TEST-02',
            'subtotal_amount' => 75000,
            'discount_amount' => 0,
            'total_amount' => 75000,
            'payment_status' => 'paid',
        ]);
        OrderItem::create([
            'order_id' => $orderPaid2->id,
            'menu_id' => $menu1->id,
            'portion_quantity' => 3,
            'unit_price' => 25000,
            'subtotal' => 75000,
        ]);

        // Order 3: Belum bayar / pending -> tidak boleh dihitung
        $orderPending = Order::create([
            'user_id' => $customer->id,
            'order_code' => 'ORD-TEST-03',
            'subtotal_amount' => 50000,
            'discount_amount' => 0,
            'total_amount' => 50000,
            'payment_status' => 'pending_payment',
        ]);
        OrderItem::create([
            'order_id' => $orderPending->id,
            'menu_id' => $menu2->id,
            'portion_quantity' => 1,
            'unit_price' => 50000,
            'subtotal' => 50000,
        ]);

        // Request ke menu admin index
        $this->actingAs($admin)
            ->get(route('admin.menus.index'))
            ->assertStatus(200)
            ->assertInertia(function (Assert $page) use ($menu1, $menu2) {
                $page->component('Admin/Menus/Index')
                    ->has('menus', 2)
                    ->where('menus', function ($menus) use ($menu1, $menu2) {
                        $m1 = collect($menus)->firstWhere('id', $menu1->id);
                        $m2 = collect($menus)->firstWhere('id', $menu2->id);

                        // Menu 1: dibeli di 2 pesanan lunas, total 5 porsi
                        $validM1 = ($m1['orders_count'] === 2 && (int)$m1['total_portions'] === 5);

                        // Menu 2: dibeli di 1 pesanan lunas, total 1 porsi (order pending diabaikan)
                        $validM2 = ($m2['orders_count'] === 1 && (int)$m2['total_portions'] === 1);

                        return $validM1 && $validM2;
                    });
            });
    }
}
