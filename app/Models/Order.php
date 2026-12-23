<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'baru' => 'Pesanan masuk',
        'diproses' => 'Sedang dibuat',
        'siap' => 'Siap diambil',
        'diambil' => 'Sudah diambil',
        'dibatalkan' => 'Dibatalkan',
    ];

    /** Status yang sudah selesai: tidak berubah lagi. */
    public const FINISHED = ['diambil', 'dibatalkan'];

    protected $fillable = [
        'code',
        'customer_name',
        'phone',
        'pickup_time',
        'note',
        'total',
        'discount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'discount' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Kode pendek yang gampang dibaca/diketik pembeli, mis. KK7F3Q.
     * Huruf yang mirip (0/O, 1/I/L) sengaja tidak dipakai.
     */
    public static function generateCode(): string
    {
        $chars = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $code = 'KK';
            for ($i = 0; $i < 4; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
        } while (self::where('code', $code)->exists());

        return $code;
    }
}
