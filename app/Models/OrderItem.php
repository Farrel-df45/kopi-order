<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    public const SIZES = [
        'small' => 'Small',
        'medium' => 'Medium',
        'large' => 'Large',
    ];

    public const SUGARS = [
        'less' => 'Less sugar',
        'normal' => 'Normal sugar',
        'extra' => 'Extra sugar',
    ];

    public $timestamps = false;

    protected $fillable = [
        'menu_id',
        'menu_name',
        'size',
        'sugar',
        'size_extra',
        'price',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'size_extra' => 'integer',
            'quantity' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function getSizeLabelAttribute(): ?string
    {
        return $this->size ? (self::SIZES[$this->size] ?? $this->size) : null;
    }

    public function getSugarLabelAttribute(): ?string
    {
        return $this->sugar ? (self::SUGARS[$this->sugar] ?? $this->sugar) : null;
    }

    /** Contoh: "Large · Less sugar" (kosong untuk pesanan lama tanpa pilihan). */
    public function getOptionsLabelAttribute(): string
    {
        return collect([$this->size_label, $this->sugar_label])->filter()->implode(' · ');
    }

    public function getSubtotalAttribute(): int
    {
        return $this->price * $this->quantity;
    }
}
