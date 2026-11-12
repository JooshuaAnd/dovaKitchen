<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

use Inertia\Inertia;

class OrderVerificationController extends Controller
{
    // 1. MENAMPILKAN DAFTAR SEMUA PESANAN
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
    public function update(Request $request, Order $order)
    {
        // Melakukan validasi input dari request yang dikirimkan oleh admin
        // Memastikan field 'status' wajib diisi dan nilainya hanya boleh 'paid' (lunas) atau 'rejected' (ditolak)
        $validated = $request->validate([
            'status' => 'required|in:paid,rejected',
        ]);

        abort_unless($order->payment_status === 'awaiting_verification', 422, 'Pesanan belum mengunggah bukti pembayaran.');

        // Memperbarui kolom 'payment_status' pada database pesanan sesuai dengan status yang divalidasi
        $order->update([
            'payment_status' => $validated['status'],
        ]);

        // Mengembalikan pengguna (admin) ke halaman sebelumnya dengan membawa pesan sukses (session flash message)
        return back()->with('success', 'Order status updated to ' . $validated['status']);
    }
}
