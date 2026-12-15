<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Model DailyMenu: representasi tabel 'daily_menus' (jadwal menu harian yang tampil pada tanggal tertentu).
// Dipakai oleh WeeklyManagementController (admin atur jadwal) dan CatalogController (pelanggan lihat katalog harian).
class DailyMenu extends Model
{
    use HasFactory;

    // Kolom yang boleh diisi massal: ID menu & tanggal layanan
    protected $fillable = [
        'menu_id',
        'service_date',
    ];

    // Konversi otomatis kolom 'service_date' menjadi object Carbon Date
    protected $casts = [
        'service_date' => 'date',
    ];

    // Relasi Many-to-One (belongsTo) ke Model Menu: 1 jadwal harian merujuk ke 1 data Menu
    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}
