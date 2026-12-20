<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    protected $fillable = ['code', 'name', 'unit', 'min_stock', 'balance'];

    protected function casts(): array
    {
        return ['min_stock' => 'integer', 'balance' => 'integer'];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    /** Stok di bawah minimum (strictly kurang dari). */
    public function isBelowMinimum(): bool
    {
        return $this->balance < $this->min_stock;
    }

    public function isEmpty(): bool
    {
        return $this->balance <= 0;
    }

    public function scopeBelowMinimum(Builder $query): Builder
    {
        return $query->whereColumn('balance', '<', 'min_stock');
    }

    public function label(): string
    {
        return "{$this->code} — {$this->name}";
    }
}
