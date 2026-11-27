<?php

namespace Tests\Feature;

use App\Mail\RfmVoucherMail;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Voucher;
use App\Services\RfmService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RfmVoucherFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_receives_automatic_rfm_voucher_and_email(): void
    {
        Mail::fake();

        $customer = User::create([
            'name' => 'Clara Pelanggan Baru',
            'phone' => '081234567890',
            'email' => 'clara@example.com',
            'is_admin' => false,
            'created_at' => now()->subDays(2),
        ]);

        $rfmService = app(RfmService::class);
        $voucher = $rfmService->syncCustomerVoucher($customer);

        $this->assertNotNull($voucher);
        $this->assertEquals($customer->id, $voucher->user_id);
        $this->assertEquals('Pelanggan Baru', $voucher->rfm_segment);
        $this->assertFalse((bool) $voucher->is_used);

        Mail::assertSent(RfmVoucherMail::class, function ($mail) use ($customer, $voucher) {
            return $mail->hasTo('clara@example.com') &&
                   $mail->user->id === $customer->id &&
                   $mail->voucher->id === $voucher->id &&
                   !empty($mail->magicLoginUrl);
        });
    }

    public function test_magic_login_logs_in_customer_without_entering_credentials(): void
    {
        $customer = User::create([
            'name' => 'Budi Santoso',
            'phone' => '081298765432',
            'email' => 'budi@example.com',
            'is_admin' => false,
        ]);

        $voucher = Voucher::create([
            'user_id' => $customer->id,
            'code' => 'WELCOME-TEST',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'min_purchase' => 40000,
            'valid_until' => now()->addDays(7),
            'rfm_segment' => 'Pelanggan Baru',
            'title' => 'Diskon Sambutan',
            'is_used' => false,
        ]);

        $magicUrl = URL::temporarySignedRoute(
            'customer-access.magic-login',
            now()->addDays(7),
            ['user' => $customer->id, 'voucher' => $voucher->code]
        );

        $response = $this->get($magicUrl);
        $response->assertRedirect(route('catalog'));
        $this->assertAuthenticatedAs($customer);
        $this->assertEquals('WELCOME-TEST', session('auto_claimed_voucher'));
    }

    public function test_tampered_magic_login_is_rejected(): void
    {
        $customer = User::create([
            'name' => 'Hacker Target',
            'phone' => '081211112222',
            'email' => 'target@example.com',
            'is_admin' => false,
        ]);

        $tamperedUrl = route('customer-access.magic-login', [
            'user' => $customer->id,
            'signature' => 'invalid_signature_xyz'
        ]);

        $response = $this->get($tamperedUrl);
        $response->assertRedirect(route('customer-access.start'));
        $this->assertGuest();
    }

    public function test_checkout_applies_single_voucher_and_burns_it_immediately(): void
    {
        $customer = User::create([
            'name' => 'Dewi Maharani',
            'phone' => '081233334444',
            'email' => 'dewi@example.com',
            'is_admin' => false,
        ]);

        $menu = Menu::create([
            'name' => 'Nasi Gudeg Komplit',
            'price' => 30000,
            'is_active' => true,
        ]);

        $voucher = Voucher::create([
            'user_id' => $customer->id,
            'code' => 'PROMO15-DEWI',
            'discount_type' => 'percentage',
            'discount_value' => 15,
            'min_purchase' => 50000,
            'valid_until' => now()->addDays(7),
            'is_used' => false,
        ]);

        $checkoutData = [
            'items' => [
                [
                    'menu_id' => $menu->id,
                    'service_date' => now()->addDays(2)->format('Y-m-d'),
                    'portion_quantity' => 2, // 2 x 30.000 = 60.000
                ]
            ],
            'voucher_code' => 'PROMO15-DEWI',
        ];

        $response = $this->actingAs($customer)->post(route('checkout.store'), $checkoutData);
        $response->assertRedirect();

        // 60.000 - 15% (9.000) = 51.000
        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $this->assertEquals(60000, $order->subtotal_amount);
        $this->assertEquals(9000, $order->discount_amount);
        $this->assertEquals(51000, $order->total_amount);

        // Voucher must be immediately marked used
        $voucher->refresh();
        $this->assertTrue((bool) $voucher->is_used);
        $this->assertEquals($order->id, $voucher->used_in_order_id);

        // Attempting to apply another voucher to this order must be rejected (1 voucher only)
        $secondVoucher = Voucher::create([
            'user_id' => $customer->id,
            'code' => 'EXTRA10',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'min_purchase' => 20000,
            'valid_until' => now()->addDays(7),
            'is_used' => false,
        ]);

        $applyResponse = $this->actingAs($customer)->put(route('orders.voucher.apply', $order), [
            'voucher_code' => 'EXTRA10'
        ]);
        $applyResponse->assertSessionHasErrors('voucher_code');
        $this->assertFalse((bool) $secondVoucher->fresh()->is_used);
    }

    public function test_birthday_voucher_burns_after_one_use_and_cannot_be_reused(): void
    {
        $today = Carbon::now('Asia/Jakarta');

        $customer = User::create([
            'name' => 'Andi Ultah',
            'phone' => '081255556666',
            'email' => 'andi@example.com',
            'date_of_birth' => $today->copy()->subYears(25)->toDateString(),
            'birthday_reward_claimed_year' => null,
            'is_admin' => false,
        ]);

        $menu = Menu::create([
            'name' => 'Paket Nasi Tumpeng Mini',
            'price' => 50000,
            'is_active' => true,
        ]);

        // Customer uses birthday reward
        $checkoutData = [
            'items' => [
                [
                    'menu_id' => $menu->id,
                    'service_date' => $today->copy()->addDays(2)->format('Y-m-d'),
                    'portion_quantity' => 2, // 100.000
                ]
            ],
            'voucher_code' => 'KADO-ULTAH',
        ];

        $response = $this->actingAs($customer)->post(route('checkout.store'), $checkoutData);
        $response->assertRedirect();

        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $this->assertEquals(100000, $order->subtotal_amount);
        $this->assertEquals(20000, $order->discount_amount); // 20%
        $this->assertEquals(80000, $order->total_amount);

        // User profile must record birthday_reward_claimed_year as this year
        $customer->refresh();
        $this->assertEquals($today->year, $customer->birthday_reward_claimed_year);

        // Attempting to use birthday reward a second time this year must be rejected
        $checkoutDataSecond = [
            'items' => [
                [
                    'menu_id' => $menu->id,
                    'service_date' => $today->copy()->addDays(3)->format('Y-m-d'),
                    'portion_quantity' => 2,
                ]
            ],
            'voucher_code' => 'KADO-ULTAH',
        ];

        $responseSecond = $this->actingAs($customer)->post(route('checkout.store'), $checkoutDataSecond);
        $responseSecond->assertRedirect();

        $secondOrder = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
        $this->assertEquals(0, $secondOrder->discount_amount); // No discount granted!
        $this->assertEquals(100000, $secondOrder->total_amount);
    }

    public function test_artisan_command_sends_rfm_vouchers(): void
    {
        Mail::fake();

        $customer = User::create([
            'name' => 'Rina Reguler',
            'phone' => '081277778888',
            'email' => 'rina@example.com',
            'is_admin' => false,
            'created_at' => now()->subDays(5),
        ]);

        $this->artisan('rfm:send-vouchers')
            ->expectsOutputToContain('Sinkronisasi selesai!')
            ->assertExitCode(0);

        $this->assertDatabaseHas('vouchers', [
            'user_id' => $customer->id,
            'rfm_segment' => 'Pelanggan Baru',
        ]);

        Mail::assertSent(RfmVoucherMail::class);
    }

    public function test_sync_customer_voucher_uses_admin_database_template_instead_of_hardcoded_values(): void
    {
        Mail::fake();

        // Admin membuat template kustom di database tabel voucher_templates
        \App\Models\VoucherTemplate::create([
            'title' => 'Promo Spesial Admin Baru',
            'code_prefix' => 'ADMINPROMO',
            'rfm_segment' => 'Pelanggan Baru',
            'discount_type' => 'fixed',
            'discount_value' => 25000,
            'min_purchase' => 60000,
            'valid_until' => now()->addDays(10)->endOfDay(),
            'notes' => 'Aturan promo dari admin di database',
        ]);

        $customer = User::create([
            'name' => 'Budi Baru',
            'phone' => '081299990000',
            'email' => 'budi.baru@example.com',
            'is_admin' => false,
            'created_at' => now()->subDays(1),
        ]);

        $rfmService = app(RfmService::class);
        $voucher = $rfmService->syncCustomerVoucher($customer);

        $this->assertNotNull($voucher);
        // Memastikan voucher yang diterbitkan membaca data dari database admin, BUKAN nilai default hardcode!
        $this->assertEquals('Promo Spesial Admin Baru', $voucher->title);
        $this->assertEquals('fixed', $voucher->discount_type);
        $this->assertEquals(25000, (float) $voucher->discount_value);
        $this->assertEquals(60000, (float) $voucher->min_purchase);
        $this->assertStringStartsWith('ADMINPROMO-', $voucher->code);
    }
}
