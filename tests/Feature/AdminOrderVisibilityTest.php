<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminOrderVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_only_sees_orders_with_uploaded_payment_proof(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-orders@example.com', 'password' => bcrypt('password'), 'is_admin' => true]);
        $customer = User::create(['name' => 'Customer', 'email' => 'customer-orders@example.com', 'password' => bcrypt('password')]);

        Order::create(['user_id' => $customer->id, 'order_code' => 'ORD-PENDING', 'subtotal_amount' => 10000, 'discount_amount' => 0, 'total_amount' => 10000, 'payment_status' => 'pending_payment']);
        Order::create(['user_id' => $customer->id, 'order_code' => 'ORD-PROOF', 'subtotal_amount' => 20000, 'discount_amount' => 0, 'total_amount' => 20000, 'payment_status' => 'awaiting_verification']);

        $this->actingAs($admin)->get(route('admin.orders.index'))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Orders/Index')
            ->has('orders', 1)
            ->where('orders.0.order_code', 'ORD-PROOF')
        );
    }

    public function test_admin_dashboard_reads_all_application_data(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-dash@example.com', 'password' => bcrypt('password'), 'is_admin' => true]);
        $customer = User::create(['name' => 'Customer', 'email' => 'customer-dash@example.com', 'password' => bcrypt('password')]);

        Order::create(['user_id' => $customer->id, 'order_code' => 'ORD-PAID', 'subtotal_amount' => 50000, 'discount_amount' => 5000, 'total_amount' => 45000, 'payment_status' => 'paid']);
        Order::create(['user_id' => $customer->id, 'order_code' => 'ORD-PEND', 'subtotal_amount' => 25000, 'discount_amount' => 0, 'total_amount' => 25000, 'payment_status' => 'pending_payment']);
        Order::create(['user_id' => $customer->id, 'order_code' => 'ORD-AWAIT', 'subtotal_amount' => 30000, 'discount_amount' => 0, 'total_amount' => 30000, 'payment_status' => 'awaiting_verification']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard/Index')
            ->where('financials.all_time_revenue', 45000)
            ->where('financials.paid_orders_count', 1)
            ->where('financials.awaiting_verification_count', 1)
            ->where('financials.awaiting_verification_amount', 30000)
            ->where('financials.total_discounts_given', 5000)
            ->has('financials.today_revenue')
            ->has('financials.week_revenue')
            ->has('financials.month_revenue')
            ->where('customerHealth.total_customers', 1)
            ->has('kitchen.today')
            ->has('kitchen.tomorrow')
            ->has('kitchen.weekly_schedule', 5)
            ->has('insights.top_menus')
            ->has('insights.top_allergens')
            ->where('insights.recent_orders.0.order_code', 'ORD-AWAIT')
            ->where('insights.recent_orders.1.order_code', 'ORD-PAID')
            ->has('insights.recent_orders', 2) // excludes ORD-PEND
        );
    }

    public function test_admin_can_verify_awaiting_order_to_paid(): void
    {
        $admin = User::create(['name' => 'Admin Verify', 'email' => 'admin-verify@example.com', 'password' => bcrypt('password'), 'is_admin' => true]);
        $customer = User::create(['name' => 'Customer Verify', 'email' => 'customer-verify@example.com', 'password' => bcrypt('password')]);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_code' => 'ORD-PROOF-1',
            'subtotal_amount' => 50000,
            'discount_amount' => 0,
            'total_amount' => 50000,
            'payment_status' => 'awaiting_verification',
            'payment_proof_path' => 'proofs/test.png',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.orders.verify', $order), ['status' => 'paid'])
            ->assertRedirect();

        $this->assertEquals('paid', $order->fresh()->payment_status);

        // Repeating approval request (e.g. double click) does not crash with 422
        $this->actingAs($admin)
            ->put(route('admin.orders.verify', $order), ['status' => 'paid'])
            ->assertRedirect();
    }

    public function test_order_without_proof_cannot_be_verified(): void
    {
        $admin = User::create(['name' => 'Admin NoProof', 'email' => 'admin-noproof@example.com', 'password' => bcrypt('password'), 'is_admin' => true]);
        $customer = User::create(['name' => 'Customer NoProof', 'email' => 'customer-noproof@example.com', 'password' => bcrypt('password')]);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_code' => 'ORD-NO-PROOF',
            'subtotal_amount' => 50000,
            'discount_amount' => 0,
            'total_amount' => 50000,
            'payment_status' => 'pending_payment',
            'payment_proof_path' => null,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.orders.verify', $order), ['status' => 'paid'])
            ->assertStatus(422);
    }
}
