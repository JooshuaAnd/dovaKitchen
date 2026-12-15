<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Mail\OrderReceiptMail;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PaymentProofController extends Controller
{
    // 1. MENYIMPAN BUKTI PEMBAYARAN YANG DIUNGGAH OLEH KUSTOMER
    // Dipanggil oleh: Route [POST] /orders/{order}/payment-proof (name: payment-proof.store)
    // Sumber request: PaymentModal.vue (di Catalog) atau Customer/Checkout/Payment.vue
    // Alur: validasi kepemilikan & file -> simpan foto bukti ke storage -> ubah status order menjadi 'awaiting_verification'
    // -> kirim email struk (OrderReceiptMail) -> redirect ke /history (history.index).
    public function store(Request $request, Order $order)
    {
        // Pengecekan Keamanan (Otorisasi)
        // Memastikan bahwa pesanan (order) yang sedang diunggah buktinya ini benar-benar milik user yang sedang login
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        $user = $request->user();

        // Validasi bukti bayar & input email (opsional, jika diisi akan disimpan dan dikirimi struk)
        $validated = $request->validate([
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic', 'max:10240'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ], [
            'payment_proof.required' => 'Silakan pilih gambar bukti pembayaran terlebih dahulu.',
            'payment_proof.file' => 'File bukti pembayaran tidak valid.',
            'payment_proof.mimes' => 'Format file harus berupa gambar (JPG, JPEG, PNG, WEBP, HEIC).',
            'payment_proof.max' => 'Ukuran file bukti pembayaran tidak boleh lebih dari 10MB.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar oleh akun lain.',
        ]);

        // Simpan email ke profil user jika diisi dan belum ada atau berbeda
        if (!empty($validated['email']) && $user->email !== $validated['email']) {
            $user->update(['email' => $validated['email']]);
            // Kirim voucher RFM & kampanye CRM otomatis ke email yang baru didaftarkan
            app(\App\Services\RfmService::class)->sendAutomatedWelcomeCampaign($user);
            app(\App\Services\RfmService::class)->syncCustomerVoucher($user);
        }

        // Memastikan bahwa ada file yang terlampir pada request dengan nama 'payment_proof'
        if ($request->hasFile('payment_proof')) {
            // Simpan file gambar tersebut ke direktori storage public
            $path = $request->file('payment_proof')->store('payment_proofs', 'public');
            
            // Memperbarui data pesanan (Order) di database
            $order->update([
                'payment_proof_path' => $path,
                'payment_status' => 'awaiting_verification',
            ]);
        }

        // Jika pelanggan memiliki email (baik dari input atau profil akun), kirim struk pemesanan otomatis
        $customerEmail = $user->fresh()->email;
        if (!empty($customerEmail)) {
            try {
                $order->loadMissing(['user', 'orderItems.menu']);
                Mail::to($customerEmail)->send(new OrderReceiptMail($order));
            } catch (\Throwable $e) {
                Log::error("Gagal mengirim email struk untuk order {$order->order_code}: " . $e->getMessage());
            }
        }

        // Mengarahkan pengguna (kustomer) ke halaman riwayat pesanan (/history) dengan membawa pesan sukses
        return redirect()->route('history.index')->with('success', 'Bukti pembayaran berhasil dikirim dan sedang menunggu verifikasi.');
    }
}
