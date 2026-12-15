<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Model Order: representasi tabel 'orders' (header transaksi pesanan pelanggan).
// Dipakai oleh CheckoutController, PaymentProofController, OrderHistoryController, OrderVerificationController, & DashboardController.
class Order extends Model
{
    // Kolom yang boleh diisi massal saat checkout, apply voucher, upload bukti bayar, atau verifikasi admin
    protected $fillable = [
        'user_id',
        'order_code',
        'subtotal_amount',
        'discount_amount',
        'discount_type',
        'total_amount',
        'payment_status',
        'payment_proof_path',
    ];

    // Konversi kolom nominal uang menjadi desimal 2 angka di belakang koma
    protected $casts = [
        'subtotal_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    // Atribut virtual tambahan yang otomatis ikut dikirim saat Model diubah ke array/JSON untuk Vue
    protected $appends = [
        'payment_proof_url',
    ];

    // Accessor 'payment_proof_url': menormalisasi path bukti bayar agar selalu siap tampil sebagai URL gambar di frontend
    protected function paymentProofUrl(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: function () {
                if (!$this->payment_proof_path) {
                    return null;
                }
                if (str_starts_with($this->payment_proof_path, 'http://') || str_starts_with($this->payment_proof_path, 'https://')) {
                    return $this->payment_proof_path;
                }
                if (str_starts_with($this->payment_proof_path, '/storage/')) {
                    return $this->payment_proof_path;
                }
                return '/storage/' . ltrim($this->payment_proof_path, '/');
            }
        );
    }

    // Relasi Many-to-One ke Model User: siapa pelanggan pemilik pesanan ini
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi One-to-Many ke Model OrderItem: daftar menu + tanggal + jumlah porsi dalam 1 pesanan ini
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
