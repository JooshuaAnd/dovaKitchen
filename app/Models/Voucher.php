<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Model Voucher: representasi tabel 'vouchers' (kupon diskon milik masing-masing pelanggan).
// Dipakai oleh VoucherController (admin terbitkan voucher), CheckoutController (pelanggan pakai saat bayar), & OrderHistoryController.
class Voucher extends Model
{
    protected $fillable = [
        'user_id',
        'code',
        'discount_type',
        'discount_value',
        'min_purchase',
        'valid_until',
        'rfm_segment',
        'title',
        'notes',
        'is_used',
        'used_at',
        'used_in_order_id',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'min_purchase' => 'decimal:2',
        'valid_until' => 'datetime',
        'is_used' => 'boolean',
        'used_at' => 'datetime',
    ];

    // Atribut virtual yang otomatis disertakan ke Vue agar status & format diskon langsung siap tampil
    protected $appends = [
        'is_expired',
        'status_label',
        'formatted_discount',
    ];

    // Relasi ke User pemilik voucher
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke Order tempat voucher ini dipakai (jika sudah digunakan)
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'used_in_order_id');
    }

    // Accessor: cek apakah tanggal berlaku voucher sudah lewat
    public function getIsExpiredAttribute(): bool
    {
        return Carbon::now()->greaterThan($this->valid_until);
    }

    // Accessor: label status siap pakai untuk UI ('Sudah Digunakan', 'Kedaluwarsa', atau 'Tersedia')
    public function getStatusLabelAttribute(): string
    {
        if ($this->is_used) {
            return 'Sudah Digunakan';
        }
        if ($this->is_expired) {
            return 'Kedaluwarsa';
        }
        return 'Tersedia';
    }

    // Accessor: memformat nilai diskon menjadi '15%' atau 'Rp 10.000'
    public function getFormattedDiscountAttribute(): string
    {
        if ($this->discount_type === 'percentage') {
            return round((float) ($this->discount_value ?? 0)) . '%';
        }
        return 'Rp ' . number_format((float) ($this->discount_value ?? 0), 0, ',', '.');
    }
}
