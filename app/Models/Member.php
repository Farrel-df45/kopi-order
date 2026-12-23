<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    public const STATUSES = [
        'menunggu' => 'Menunggu verifikasi',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
    ];

    /** Potongan harga untuk member yang sudah diterima (persen). */
    public const DISCOUNT_PERCENT = 20;

    protected $fillable = ['name', 'phone', 'status'];

    /** true kalau nomor ini milik member yang sudah diterima admin. */
    public static function isActive(string $phone): bool
    {
        return self::where('phone', self::normalizePhone($phone))
            ->where('status', 'diterima')
            ->exists();
    }

    /** Potongan dalam rupiah, dibulatkan ke bawah. */
    public static function discountFor(int $subtotal): int
    {
        return intdiv($subtotal * self::DISCOUNT_PERCENT, 100);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Samakan format nomor supaya "+62812..." dan "0812..."
     * dianggap nomor yang sama saat cek pendaftaran dobel.
     */
    public static function normalizePhone(string $phone): string
    {
        return preg_replace('/^\+62/', '0', trim($phone));
    }
}