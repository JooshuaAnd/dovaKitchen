<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// Model User: representasi tabel 'users' (mencakup Admin dan Pelanggan, dibedakan oleh kolom 'is_admin').
// Dipakai untuk autentikasi, profil diet/alergi, riwayat pesanan, dan pemberian voucher/CRM.
class User extends Authenticatable
{
    use Notifiable;

    // Helper statis untuk menormalkan format nomor WhatsApp (misal '0812...' atau '812...' -> '62812...')
    public static function normalizePhone(?string $phone): ?string
    {
        $cleaned = preg_replace('/[^0-9]/', '', (string) $phone);

        if ($cleaned === '') {
            return null;
        }

        if (str_starts_with($cleaned, '0')) {
            return '62' . substr($cleaned, 1);
        }

        return str_starts_with($cleaned, '8') ? '62' . $cleaned : $cleaned;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'phone',
        'email',
        'date_of_birth',
        'birthday_reward_claimed_year',
        'last_crm_email_at',
        'password',
        'is_admin',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'last_crm_email_at' => 'datetime',
            'birthday_reward_claimed_year' => 'integer',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    // Kolom remember_token dihapus karena fitur Remember Me tidak dipakai.
    public function getRememberTokenName(): string
    {
        return '';
    }

    // Relasi Many-to-Many ke Model Allergen via tabel pivot 'user_allergens' (daftar pantangan makan pelanggan)
    public function allergens(): BelongsToMany
    {
        return $this->belongsToMany(Allergen::class, 'user_allergens');
    }

    // Relasi One-to-Many ke Model Order: seluruh riwayat pesanan milik user ini
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // Relasi One-to-Many ke Model Voucher: seluruh voucher diskon yang dimiliki user ini
    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }
}
