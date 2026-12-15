<?php

namespace Tests\Feature;

use App\Jobs\SendCrmSegmentCampaignJob;
use App\Mail\CrmCampaignMail;
use App\Models\User;
use App\Models\VoucherTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CrmCampaignManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed default segment criteria
        $defaults = [
            'Pelanggan Baru',
            'Belum Pernah Belanja',
            'Pembeli Reguler',
            'Pelanggan Loyal',
            'Big Spender',
            'Tidak Aktif',
        ];

        foreach ($defaults as $seg) {
            DB::table('rfm_segment_criteria')->insertOrIgnore([
                'segment_name' => $seg,
                'behavior_label' => 'Label ' . $seg,
                'description' => 'Desc ' . $seg,
                'badge_color' => 'gray',
                'greeting_title' => 'Hai {nama}!',
                'crm_message' => 'Pesan rayuan untuk ' . $seg,
                'streak_label' => 'Streak ' . $seg,
                'icon_name' => 'Sparkles',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function test_admin_can_access_crm_campaigns_page(): void
    {
        $admin = User::create([
            'name' => 'Admin Dova',
            'email' => 'admin@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.crm-campaigns.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/CrmCampaigns/Index')
                ->has('campaigns', 6)
            );
    }

    public function test_admin_can_update_crm_campaign_rayuan_message(): void
    {
        $admin = User::create([
            'name' => 'Admin Dova',
            'email' => 'admin@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $loyalCriteria = DB::table('rfm_segment_criteria')->where('segment_name', 'Pelanggan Loyal')->first();

        $this->actingAs($admin)
            ->put(route('admin.crm-campaigns.update', $loyalCriteria->id), [
                'greeting_title' => 'Keren Banget {nama}, Sudah {jumlah_pesan}x Langganan!',
                'crm_message' => 'Terima kasih atas kesetiaanmu, kami siapkan voucher eksklusif!',
                'streak_label' => 'Sultan Katering',
                'icon_name' => 'Crown',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('rfm_segment_criteria', [
            'id' => $loyalCriteria->id,
            'greeting_title' => 'Keren Banget {nama}, Sudah {jumlah_pesan}x Langganan!',
            'streak_label' => 'Sultan Katering',
        ]);
    }

    public function test_admin_can_broadcast_crm_campaign_to_queue(): void
    {
        Queue::fake();

        $admin = User::create([
            'name' => 'Admin Dova',
            'email' => 'admin@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $customer = User::create([
            'name' => 'Budi Baru',
            'email' => 'budi@example.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
            'created_at' => now()->subDays(2),
        ]);

        $newCriteria = DB::table('rfm_segment_criteria')->where('segment_name', 'Pelanggan Baru')->first();

        $this->actingAs($admin)
            ->post(route('admin.crm-campaigns.broadcast', $newCriteria->id))
            ->assertRedirect();

        Queue::assertPushed(SendCrmSegmentCampaignJob::class, function ($job) use ($customer) {
            return $job->userId === $customer->id && $job->segment === 'Pelanggan Baru';
        });
    }

    public function test_customer_catalog_receives_dynamic_crm_engagement_banner(): void
    {
        $customer = User::create([
            'name' => 'Siti Khadijah',
            'email' => 'siti@example.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
            'created_at' => now()->subDays(5),
        ]);

        $this->actingAs($customer)
            ->get(route('catalog'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Catalog/Index')
                ->has('crmEngagement')
                ->where('crmEngagement.segment', 'Pelanggan Baru')
                ->where('crmEngagement.greeting_title', 'Hai Siti Khadijah!')
            );
    }

    public function test_crm_segment_campaign_job_sends_email(): void
    {
        Mail::fake();

        $customer = User::create([
            'name' => 'Rina Cantik',
            'email' => 'rina@example.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
            'created_at' => now()->subDays(2),
        ]);

        $job = new SendCrmSegmentCampaignJob(
            $customer->id,
            'Pelanggan Baru',
            'Hai {nama}, Diskon Menunggumu!',
            'Yuk nikmati hidangan lezat hari ini!'
        );

        $job->handle(app(\App\Services\RfmService::class));

        Mail::assertSent(CrmCampaignMail::class, function ($mail) use ($customer) {
            return $mail->hasTo('rina@example.com') && str_contains($mail->greetingTitle, 'Rina Cantik');
        });
    }

    public function test_admin_can_attach_and_detach_voucher_template(): void
    {
        $admin = User::create([
            'name' => 'Admin Dova',
            'email' => 'admin@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $template = VoucherTemplate::create([
            'title' => 'Voucher Diskon Spesial',
            'code_prefix' => 'PROMO',
            'rfm_segment' => 'Umum',
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'min_purchase' => 50000,
            'valid_until' => now()->addDays(30),
        ]);

        $regulerCriteria = DB::table('rfm_segment_criteria')->where('segment_name', 'Pembeli Reguler')->first();

        // 1. Attach voucher to Pembeli Reguler
        $this->actingAs($admin)
            ->post(route('admin.crm-campaigns.attach-voucher', $regulerCriteria->id), [
                'voucher_template_id' => $template->id,
            ])
            ->assertRedirect();

        $this->assertEquals('Pembeli Reguler', $template->fresh()->rfm_segment);

        // 2. Detach voucher
        $this->actingAs($admin)
            ->post(route('admin.crm-campaigns.detach-voucher', $template->id))
            ->assertRedirect();

        $this->assertEquals('Umum', $template->fresh()->rfm_segment);
    }

    public function test_automated_weekly_crm_campaigns_skips_customer_with_active_unused_voucher(): void
    {
        Queue::fake();

        $customer1 = User::create([
            'name' => 'Customer With Voucher',
            'email' => 'hasvoucher@example.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);
        $customer1->forceFill(['created_at' => now()->subDays(60)])->save();

        // Place a paid order so they become Pembeli Reguler
        $order1 = \App\Models\Order::create([
            'user_id' => $customer1->id,
            'order_code' => 'ORD-TEST-001',
            'total_amount' => 50000,
            'payment_status' => 'paid',
        ]);
        $order1->forceFill(['created_at' => now()->subDays(5)])->save();

        // Give them an active, unused voucher
        \App\Models\Voucher::create([
            'user_id' => $customer1->id,
            'code' => 'REG-001',
            'title' => 'Voucher Reguler Aktif',
            'rfm_segment' => 'Pembeli Reguler',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'min_purchase' => 30000,
            'valid_until' => now()->addDays(7),
            'is_used' => false,
        ]);

        $this->artisan('crm:send-automated-campaigns')
            ->expectsOutputToContain('Dilewati 1 pelanggan karena masih memiliki voucher aktif belum terpakai.')
            ->assertSuccessful();

        Queue::assertNotPushed(SendCrmSegmentCampaignJob::class);
    }

    public function test_automated_weekly_crm_campaigns_dispatches_for_eligible_customer_without_active_voucher(): void
    {
        Queue::fake();

        $customer = User::create([
            'name' => 'Customer Ready',
            'email' => 'ready@example.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);
        $customer->forceFill(['created_at' => now()->subDays(60)])->save();

        // Place a paid order so they become Pembeli Reguler
        $order = \App\Models\Order::create([
            'user_id' => $customer->id,
            'order_code' => 'ORD-TEST-002',
            'total_amount' => 50000,
            'payment_status' => 'paid',
        ]);
        $order->forceFill(['created_at' => now()->subDays(5)])->save();

        $this->artisan('crm:send-automated-campaigns')
            ->expectsOutputToContain('Dispatched 1 email ke queue worker.')
            ->assertSuccessful();

        Queue::assertPushed(SendCrmSegmentCampaignJob::class, function ($job) use ($customer) {
            return $job->userId === $customer->id && $job->segment === 'Pembeli Reguler';
        });
    }

    public function test_crm_job_issues_and_sends_all_multiple_vouchers_attached_to_segment(): void
    {
        Mail::fake();

        $customer = User::create([
            'name' => 'Siti Spender',
            'email' => 'siti.spender@example.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);

        // Create 2 voucher templates for Big Spender
        VoucherTemplate::create([
            'title' => 'Voucher Big Spender Diskon 20%',
            'code_prefix' => 'SPEND20',
            'rfm_segment' => 'Big Spender',
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'min_purchase' => 150000,
            'valid_until' => now()->addDays(30),
        ]);

        VoucherTemplate::create([
            'title' => 'Voucher Ongkir Gratis Big Spender',
            'code_prefix' => 'FREEONGKIR',
            'rfm_segment' => 'Big Spender',
            'discount_type' => 'fixed',
            'discount_value' => 25000,
            'min_purchase' => 100000,
            'valid_until' => now()->addDays(30),
        ]);

        $job = new SendCrmSegmentCampaignJob(
            $customer->id,
            'Big Spender',
            'Hai {nama}, Ada 2 Voucher Buat Kamu!',
            'Nikmati benefit katering eksklusif hari ini.'
        );

        $job->handle(app(\App\Services\RfmService::class));

        // Both vouchers should be created for this user
        $this->assertEquals(2, \App\Models\Voucher::where('user_id', $customer->id)->count());

        // Both vouchers should be included in the email
        Mail::assertSent(CrmCampaignMail::class, function ($mail) use ($customer) {
            return $mail->hasTo('siti.spender@example.com') && count($mail->vouchers) === 2;
        });
    }

    public function test_admin_can_send_crm_email_to_specific_individual_user(): void
    {
        Queue::fake();

        $admin = User::create([
            'name' => 'Admin Dova',
            'email' => 'admin@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $customer = User::create([
            'name' => 'Wawan Bengkel',
            'email' => 'wawan@example.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);

        $regulerCriteria = DB::table('rfm_segment_criteria')->where('segment_name', 'Pembeli Reguler')->first();

        $this->actingAs($admin)
            ->post(route('admin.crm-campaigns.send-user', [$regulerCriteria->id, $customer->id]))
            ->assertRedirect();

        Queue::assertPushed(SendCrmSegmentCampaignJob::class, function ($job) use ($customer) {
            return $job->userId === $customer->id && $job->segment === 'Pembeli Reguler';
        });
    }
}
