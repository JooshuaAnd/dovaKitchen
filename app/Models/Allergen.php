<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Model Allergen: representasi dari tabel 'allergens' (daftar bahan baku / pantangan diet).
// Dipakai oleh MenuController (create & edit) dan AllergenController (index & store).
class Allergen extends Model
{
    // Kolom tabel 'allergens' yang boleh diisi secara massal
    protected $fillable = ['name', 'category'];

    // Relasi Many-to-Many ke Model User melalui tabel pivot 'user_allergens' (pantangan milik pelanggan)
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_allergens');
    }

    // Relasi Many-to-Many ke Model Menu melalui tabel pivot 'menu_allergens' (bahan yang terkandung di menu)
    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(Menu::class, 'menu_allergens');
    }
}
