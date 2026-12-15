<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Model OrderItem: representasi tabel 'order_items' (detail baris menu & tanggal yang dipesan dalam satu Order).
// Dipakai oleh CheckoutController, KitchenReportController, MenuController, dan OrderHistoryController.
class OrderItem extends Model
{
    // Kolom detail item pesanan yang boleh diisi massal
    protected $fillable = [
        'order_id',
        'menu_id',
        'service_date',
        'portion_quantity',
        'unit_price',
        'subtotal',
    ];

    // Konversi tipe data otomatis saat dibaca dari database
    protected $casts = [
        'service_date' => 'date',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'portion_quantity' => 'integer',
    ];

    // Relasi Many-to-One ke Order induknya
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // Relasi Many-to-One ke Menu yang dipesan
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }
}
