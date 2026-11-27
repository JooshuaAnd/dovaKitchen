<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentProofController extends Controller
{
    // 1. MENYIMPAN BUKTI PEMBAYARAN YANG DIUNGGAH OLEH KUSTOMER
    public function store(Request $request, Order $order)
    {
        // Pengecekan Keamanan (Otorisasi)
        // Memastikan bahwa pesanan (order) yang sedang diunggah buktinya ini benar-benar milik user yang sedang login
        // Jika ID pemilik pesanan berbeda dengan ID kustomer yang mengakses fungsi ini, lemparkan error 403 (Forbidden/Dilarang)
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        // Memvalidasi file gambar yang diunggah
        // Syarat: wajib diisi, format gambar (JPG, PNG, WEBP, HEIC), ukuran maksimal 10MB (10240 KB)
        $validated = $request->validate([
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic', 'max:10240'],
        ], [
            'payment_proof.required' => 'Silakan pilih gambar bukti pembayaran terlebih dahulu.',
            'payment_proof.file' => 'File bukti pembayaran tidak valid.',
            'payment_proof.mimes' => 'Format file harus berupa gambar (JPG, JPEG, PNG, WEBP, HEIC).',
            'payment_proof.max' => 'Ukuran file bukti pembayaran tidak boleh lebih dari 10MB.',
        ]);

        // Memastikan bahwa ada file yang terlampir pada request dengan nama 'payment_proof'
        if ($request->hasFile('payment_proof')) {
            // Jika ada, simpan file gambar tersebut ke dalam direktori 'storage/app/public/payment_proofs'
            $path = $request->file('payment_proof')->store('payment_proofs', 'public');
            
            // Memperbarui data pesanan (Order) di database
            $order->update([
                'payment_proof_path' => $path, // Menyimpan lokasi/path file buktinya
                'payment_status' => 'awaiting_verification', // Mengubah status pesanan dari 'Menunggu Pembayaran' menjadi 'Menunggu Verifikasi Admin'
            ]);
        }

        // Mengarahkan pengguna (kustomer) ke halaman riwayat pesanan (/history) dengan membawa pesan sukses
        return redirect()->route('history.index')->with('success', 'Bukti pembayaran berhasil dikirim dan sedang menunggu verifikasi.');
    }
}
