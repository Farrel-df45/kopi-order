<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    public const CATEGORIES = [
        'kopi' => 'Kopi',
        'non-kopi' => 'Non-Kopi',
    ];

    protected $fillable = [
        'name',
        'category',
        'description',
        'image_path',
        'price',
        'extra_medium',
        'extra_large',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'extra_medium' => 'integer',
            'extra_large' => 'integer',
            'is_available' => 'boolean',
        ];
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    /** URL gambar (butuh `php artisan storage:link`), null kalau belum ada gambar. */
    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : null;
    }

    /** Tambahan harga untuk ukuran cup tertentu. Small = harga dasar. */
    public function extraFor(string $size): int
    {
        return match ($size) {
            'medium' => $this->extra_medium,
            'large' => $this->extra_large,
            default => 0,
        };
    }

    /** Pilihan ukuran untuk dikirim ke halaman pembeli. */
    public function sizeOptions(): array
    {
        return collect(OrderItem::SIZES)
            ->map(fn ($label, $key) => [
                'key' => $key,
                'label' => $label,
                'extra' => $this->extraFor($key),
                'price' => $this->price + $this->extraFor($key),
            ])
            ->values()
            ->all();
    }
}
