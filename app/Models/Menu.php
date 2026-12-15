<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Model Menu: representasi dari tabel 'menus' di database.
// Dipanggil oleh MenuController (dan controller lainnya) untuk menerjemahkan perintah PHP (Eloquent) menjadi query SQL.
class Menu extends Model
{
    // Daftar kolom pada tabel 'menus' yang diizinkan untuk diisi massal lewat Menu::create() / $menu->update()
    protected $fillable = [
        'name',
        'description',
        'price',
        'photo_path',
        'is_active',
    ];

    // Konversi tipe data otomatis saat dibaca/disimpan dari database:
    // 'price' dibaca sebagai desimal 2 angka di belakang koma, 'is_active' dikonversi menjadi boolean (true/false)
    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    // Relasi Many-to-Many ke Model Allergen melalui tabel penghubung (pivot) 'menu_allergens'.
    // Satu menu bisa memiliki banyak bahan/alergen, dan satu bahan bisa ada di banyak menu.
    // Dipakai di MenuController@index (with('allergens')), edit (load('allergens')), dan store/update (sync()).
    public function allergens(): BelongsToMany
    {
        return $this->belongsToMany(Allergen::class, 'menu_allergens');
    }

    // Relasi One-to-Many ke Model DailyMenu (tabel 'daily_menus'): jadwal mingguan kapan menu ini tampil.
    public function dailyMenus()
    {
        return $this->hasMany(DailyMenu::class);
    }

    // Relasi One-to-Many ke Model OrderItem (tabel 'order_items'): catatan item menu yang pernah dibeli pelanggan.
    // Dipakai di MenuController@index untuk menghitung 'orders_count' dan 'total_portions'.
    public function orderItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
