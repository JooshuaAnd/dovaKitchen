<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VoucherManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_voucher_template_for_an_rfm_segment(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'voucher-admin@example.com', 'password' => bcrypt('password'), 'is_admin' => true]);
        $customer = User::create(['name' => 'New Customer', 'email' => 'voucher-customer@example.com', 'password' => bcrypt('password')]);

        $this->actingAs($admin)->get(route('admin.vouchers.index'))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Vouchers/Index')
            ->has('segments')
        );

        $this->actingAs($admin)->post(route('admin.vouchers.store'), [
            'title' => 'Promo Sambutan',
            'rfm_segment' => 'Belum Pernah Belanja',
            'discount_type' => 'percentage',
            'discount_value' => 15,
            'min_purchase' => 30000,
            'valid_until' => now()->addWeek()->toDateString(),
        ])->assertRedirect();

        $this->assertDatabaseHas('voucher_templates', [
            'title' => 'Promo Sambutan',
            'rfm_segment' => 'Belum Pernah Belanja',
            'code_prefix' => 'PERDANA',
            'discount_value' => 15,
        ]);
    }

    public function test_voucher_categories_are_available_without_customer_data(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'category-admin@example.com', 'password' => bcrypt('password'), 'is_admin' => true]);

        $this->actingAs($admin)->get(route('admin.vouchers.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('segments', [
                    'Pelanggan Baru',
                    'Belum Pernah Belanja',
                    'Pelanggan Loyal',
                    'Big Spender',
                    'Pembeli Reguler',
                    'Tidak Aktif',
                ])
            );
    }

    public function test_voucher_list_can_be_filtered_by_rfm_category(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'filter-admin@example.com', 'password' => bcrypt('password'), 'is_admin' => true]);
        VoucherTemplate::create([
            'title' => 'Voucher Loyal', 'code_prefix' => 'LOYAL', 'rfm_segment' => 'Pelanggan Loyal',
            'discount_type' => 'percentage', 'discount_value' => 20, 'min_purchase' => 50000,
            'valid_until' => now()->addWeek(),
        ]);
        VoucherTemplate::create([
            'title' => 'Voucher Reguler', 'code_prefix' => 'REGULER', 'rfm_segment' => 'Pembeli Reguler',
            'discount_type' => 'percentage', 'discount_value' => 15, 'min_purchase' => 30000,
            'valid_until' => now()->addWeek(),
        ]);

        $this->actingAs($admin)->get(route('admin.vouchers.index', ['rfm_segment' => 'Pelanggan Loyal']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('selectedSegment', 'Pelanggan Loyal')
                ->has('templates', 1)
                ->where('templates.0.rfm_segment', 'Pelanggan Loyal')
            );
    }

    public function test_expired_vouchers_are_removed_when_management_page_is_opened(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'cleanup-admin@example.com', 'password' => bcrypt('password'), 'is_admin' => true]);
        $customer = User::create(['name' => 'Customer', 'email' => 'cleanup-customer@example.com', 'password' => bcrypt('password')]);

        $expiredTemplate = VoucherTemplate::create([
            'title' => 'Template Kedaluwarsa', 'code_prefix' => 'EXPIRED', 'rfm_segment' => 'Pelanggan Loyal',
            'discount_type' => 'percentage', 'discount_value' => 10, 'min_purchase' => 0,
            'valid_until' => now()->subDay(),
        ]);
        $expiredVoucher = Voucher::create([
            'user_id' => $customer->id, 'code' => 'EXPIRED-001', 'discount_type' => 'percentage',
            'discount_value' => 10, 'min_purchase' => 0, 'valid_until' => now()->subDay(),
        ]);
        $usedExpiredVoucher = Voucher::create([
            'user_id' => $customer->id, 'code' => 'USED-EXPIRED-001', 'discount_type' => 'percentage',
            'discount_value' => 10, 'min_purchase' => 0, 'valid_until' => now()->subDay(), 'is_used' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.vouchers.index'))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Vouchers/Index')
            ->has('templates', 0)
        );

        $this->assertDatabaseMissing('voucher_templates', ['id' => $expiredTemplate->id]);
        $this->assertDatabaseMissing('vouchers', ['id' => $expiredVoucher->id]);
        $this->assertDatabaseHas('vouchers', ['id' => $usedExpiredVoucher->id]);
    }

    public function test_admin_can_update_rfm_segment_criteria_in_database(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'criteria-admin@example.com', 'password' => bcrypt('password'), 'is_admin' => true]);

        $criterion = \App\Models\RfmSegmentCriterion::create([
            'segment_name' => 'Pelanggan Baru',
            'behavior_label' => 'Usia akun <= 14 hari',
            'account_age_days' => 14,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.vouchers.criteria.update', $criterion), [
            'behavior_label' => 'Usia akun <= 7 hari (aturan baru admin)',
            'account_age_days' => 7,
            'description' => 'Deskripsi baru dari admin',
            'crm_recommendation' => 'Kirim diskon khusus hari ke-3',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('rfm_segment_criteria', [
            'id' => $criterion->id,
            'segment_name' => 'Pelanggan Baru',
            'behavior_label' => 'Usia akun <= 7 hari (aturan baru admin)',
            'account_age_days' => 7,
            'description' => 'Deskripsi baru dari admin',
            'crm_recommendation' => 'Kirim diskon khusus hari ke-3',
        ]);
    }
}
