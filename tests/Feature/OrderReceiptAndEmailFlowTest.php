<?php

namespace Tests\Feature;

use App\Mail\OrderReceiptMail;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderReceiptAndEmailFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_proof_upload_allows_optional_email_and_sends_receipt_when_email_provided(): void
    {
        Mail::fake();
        Storage::fake('public');

        $customer = User::create([
            'name' => 'Budi Baru',
            'phone' => '628111222333',
            'email' => null,
            'password' => null,
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_code' => 'ORD-NEW-01',
            'subtotal_amount' => 50000,
            'discount_amount' => 0,
            'total_amount' => 50000,
            'payment_status' => 'pending_payment',
        ]);

        $file = UploadedFile::fake()->image('bukti.jpg');

        // Email opsional: unggah bukti tanpa email tetap berhasil
        $this->actingAs($customer)
            ->post(route('payment-proof.store', $order), [
                'payment_proof' => $file,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('history.index'));

        $this->assertNull($customer->fresh()->email);
        $this->assertEquals('awaiting_verification', $order->fresh()->payment_status);
        Mail::assertNothingSent();

        // Pesanan kedua: jika menyertakan email, email disimpan & struk langsung terkirim otomatis
        $order2 = Order::create([
            'user_id' => $customer->id,
            'order_code' => 'ORD-NEW-02',
            'subtotal_amount' => 60000,
            'discount_amount' => 0,
            'total_amount' => 60000,
            'payment_status' => 'pending_payment',
        ]);

        $this->actingAs($customer)
            ->post(route('payment-proof.store', $order2), [
                'payment_proof' => $file,
                'email' => 'budi.baru@example.com',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('history.index'));

        // Email tersimpan di profil customer
        $this->assertEquals('budi.baru@example.com', $customer->fresh()->email);
        $this->assertEquals('awaiting_verification', $order2->fresh()->payment_status);

        // Struk otomatis terkirim ke email pelanggan
        Mail::assertSent(OrderReceiptMail::class, function (OrderReceiptMail $mail) use ($order2) {
            return $mail->hasTo('budi.baru@example.com') && $mail->order->id === $order2->id;
        });
    }

    public function test_second_order_automatically_sends_email_to_saved_email(): void
    {
        Mail::fake();
        Storage::fake('public');

        // Customer yang sudah punya email dari transaksi sebelumnya
        $customer = User::create([
            'name' => 'Siti Pelanggan',
            'phone' => '628111222444',
            'email' => 'siti@example.com',
            'password' => null,
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_code' => 'ORD-REPEAT-02',
            'subtotal_amount' => 75000,
            'discount_amount' => 0,
            'total_amount' => 75000,
            'payment_status' => 'pending_payment',
        ]);

        $file = UploadedFile::fake()->image('bukti2.jpg');

        // Tanpa input email lagi, struk otomatis dikirimkan ke email yang sudah tersimpan
        $this->actingAs($customer)
            ->post(route('payment-proof.store', $order), [
                'payment_proof' => $file,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('history.index'));

        $this->assertEquals('awaiting_verification', $order->fresh()->payment_status);
        $this->assertEquals('siti@example.com', $customer->fresh()->email);

        Mail::assertSent(OrderReceiptMail::class, function (OrderReceiptMail $mail) use ($order) {
            return $mail->hasTo('siti@example.com') && $mail->order->id === $order->id;
        });
    }

    public function test_customer_can_update_email_in_profile(): void
    {
        $customer = User::create([
            'name' => 'Andi',
            'phone' => '628111222555',
            'email' => 'andi.lama@example.com',
            'date_of_birth' => '1990-01-01',
        ]);

        $this->actingAs($customer)
            ->put(route('profile.update'), [
                'name' => 'Andi Pratama',
                'email' => 'andi.baru@example.com',
                'date_of_birth' => '1990-01-01',
            ])
            ->assertRedirect();

        $this->assertEquals('andi.baru@example.com', $customer->fresh()->email);
        $this->assertEquals('Andi Pratama', $customer->fresh()->name);
    }

    public function test_admin_acc_triggers_automatic_receipt_email(): void
    {
        Mail::fake();

        $admin = User::create([
            'name' => 'Admin Dova',
            'email' => 'admin-acc@example.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $customer = User::create([
            'name' => 'Rina',
            'phone' => '628111222666',
            'email' => 'rina.customer@example.com',
        ]);

        $menu = Menu::create([
            'name' => 'Ayam Bakar Madu',
            'description' => 'Ayam bakar dengan bumbu madu lezat',
            'price' => 35000,
            'is_active' => true,
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_code' => 'ORD-RECEIPT-99',
            'subtotal_amount' => 70000,
            'discount_amount' => 10000,
            'discount_type' => 'Diskon Ulang Tahun',
            'total_amount' => 60000,
            'payment_status' => 'awaiting_verification',
            'payment_proof_path' => 'payment_proofs/sample.png',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'menu_id' => $menu->id,
            'service_date' => '2026-12-01',
            'portion_quantity' => 2,
            'unit_price' => 35000,
            'subtotal' => 70000,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.orders.verify', $order), [
                'status' => 'paid',
            ])
            ->assertRedirect();

        $this->assertEquals('paid', $order->fresh()->payment_status);

        // Verifikasi email struk terkirim ke email pelanggan
        Mail::assertSent(OrderReceiptMail::class, function (OrderReceiptMail $mail) use ($customer, $order) {
            return $mail->hasTo('rina.customer@example.com') &&
                   $mail->order->id === $order->id;
        });
    }

    public function test_email_template_renders_properly(): void
    {
        $customer = User::create([
            'name' => 'Dewi Pelanggan',
            'phone' => '628111222777',
            'email' => 'dewi@example.com',
        ]);

        $menu = Menu::create([
            'name' => 'Nasi Liwet Komplit',
            'description' => 'Nasi liwet gurih komplit',
            'price' => 40000,
            'is_active' => true,
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_code' => 'ORD-VIEW-100',
            'subtotal_amount' => 80000,
            'discount_amount' => 8000,
            'discount_type' => 'Voucher 10%',
            'total_amount' => 72000,
            'payment_status' => 'paid',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'menu_id' => $menu->id,
            'service_date' => '2026-12-05',
            'portion_quantity' => 2,
            'unit_price' => 40000,
            'subtotal' => 80000,
        ]);

        $mailable = new OrderReceiptMail($order);
        $mailable->assertSeeInHtml('DOVA KITCHEN');
        $mailable->assertSeeInHtml('ORD-VIEW-100');
        $mailable->assertSeeInHtml('Dewi Pelanggan');
        $mailable->assertSeeInHtml('Nasi Liwet Komplit');
        $mailable->assertSeeInHtml('72.000');
    }

    public function test_checkout_in_modal_redirects_to_catalog_with_payment_modal_session(): void
    {
        $customer = User::create([
            'name' => 'Modal User',
            'phone' => '628999888777',
            'email' => null,
            'password' => null,
        ]);

        $menu = Menu::create([
            'name' => 'Paket Ayam Bakar',
            'description' => 'Paket hemat ayam bakar',
            'price' => 30000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'items' => [
                    [
                        'menu_id' => $menu->id,
                        'service_date' => now()->addDay()->toDateString(),
                        'portion_quantity' => 2,
                    ]
                ],
                'in_modal' => true,
            ]);

        $response->assertRedirect(route('catalog'));
        $response->assertSessionHas('payment_order_id');

        $orderId = session('payment_order_id');
        $this->assertNotNull($orderId);

        // Akses halaman catalog memuat modal pembayaran aktif
        $catalogResponse = $this->actingAs($customer)->get(route('catalog'));
        $catalogResponse->assertOk();
        $catalogResponse->assertInertia(fn ($page) => $page
            ->component('Customer/Catalog/Index')
            ->where('openPaymentModal', true)
            ->has('activePendingOrder')
        );
    }
}
