<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderReceiptMail;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class OrderVerificationController extends Controller
{
    // 1. MENAMPILKAN DAFTAR SEMUA PESANAN
    // Dipanggil oleh: Route [GET] /admin/orders (name: admin.orders.index) -> Admin/Orders/Index.vue
    public function index()
    {
        // Admin hanya menerima pesanan setelah bukti pembayaran diunggah.
        $orders = Order::with(['user.allergens', 'orderItems.menu'])
            ->whereIn('payment_status', ['awaiting_verification', 'paid', 'rejected'])
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Mengirimkan data pesanan tersebut ke halaman frontend (Vue.js) menggunakan Inertia
        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders
        ]);
    }

    // 2. MEMPERBARUI STATUS PEMBAYARAN PESANAN
    // Dipanggil oleh: Route [PUT] /admin/orders/{order}/verify (name: admin.orders.verify) dari Admin/Orders/Index.vue
    // Jika di-ACC ('paid'), otomatis mengirim email struk resmi (OrderReceiptMail) & pesanan masuk ke KitchenReport.
    public function update(Request $request, Order $order)
    {
        // Melakukan validasi input dari request yang dikirimkan oleh admin
        // Memastikan field 'status' wajib diisi dan nilainya hanya boleh 'paid' (lunas) atau 'rejected' (ditolak)
        $validated = $request->validate([
            'status' => 'required|in:paid,rejected',
        ]);

        // 1. Jika pesanan sudah memiliki status yang sama (misal terklik ganda / sudah diverifikasi sebelumnya)
        if ($order->payment_status === $validated['status']) {
            return back()->with('success', 'Pesanan #' . $order->order_code . ' sudah berstatus ' . ($validated['status'] === 'paid' ? 'lunas' : 'ditolak') . '.');
        }

        // 2. Pesanan yang belum mengunggah bukti transfer tidak dapat diverifikasi
        if ($order->payment_status === 'pending_payment' || empty($order->payment_proof_path)) {
            abort(422, 'Pesanan belum mengunggah bukti pembayaran.');
        }

        // 3. Memperbarui kolom 'payment_status' pada database pesanan sesuai dengan status yang divalidasi
        $order->update([
            'payment_status' => $validated['status'],
        ]);

        // 4. Jika pesanan di-ACC (lunas), kirim struk pemesanan otomatis ke email pelanggan
        if ($validated['status'] === 'paid') {
            $order->loadMissing(['user', 'orderItems.menu']);
            $customerEmail = $order->user?->email;

            if (!empty($customerEmail)) {
                try {
                    Mail::to($customerEmail)->send(new OrderReceiptMail($order));
                } catch (\Throwable $e) {
                    Log::error("Gagal mengirim email struk untuk order {$order->order_code}: " . $e->getMessage());
                }
            }
        }

        // Mengembalikan pengguna (admin) ke halaman sebelumnya dengan membawa pesan sukses (session flash message)
        return back()->with('success', 'Status pesanan #' . $order->order_code . ' berhasil diperbarui.');
    }
}
