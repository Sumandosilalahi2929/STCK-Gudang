<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Satu baris buku besar stok. Tidak bisa diubah dan tidak bisa dihapus.
 */
class StockTransaction extends Model
{
    public const UPDATED_AT = null;

    public const KIND_IN = 'in';
    public const KIND_OUT = 'out';
    public const KIND_CORRECTION = 'correction';
    public const KIND_OPNAME = 'opname';

    protected $fillable = [
        'item_id', 'kind', 'delta', 'transaction_date', 'supplier', 'destination',
        'note', 'user_id', 'corrects_id', 'idempotency_key',
    ];

    // transaction_date sengaja TIDAK di-cast: disimpan sebagai teks 'Y-m-d'
    // agar perbandingan tanggal konsisten di SQLite maupun MySQL.
    protected function casts(): array
    {
        return ['delta' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Transaksi stok tidak boleh diubah. Buat transaksi koreksi.');
        });
        static::deleting(function () {
            throw new LogicException('Transaksi stok tidak boleh dihapus. Buat transaksi koreksi.');
        });
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function corrects(): BelongsTo
    {
        return $this->belongsTo(self::class, 'corrects_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(self::class, 'corrects_id');
    }

    public function quantity(): int
    {
        return abs($this->delta);
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            self::KIND_IN => 'Masuk',
            self::KIND_OUT => 'Keluar',
            self::KIND_CORRECTION => 'Koreksi',
            self::KIND_OPNAME => 'Opname',
            default => $this->kind,
        };
    }

    /** Tanggal tampilan dd/mm/yyyy. */
    public function dateLabel(): string
    {
        return date('d/m/Y', strtotime($this->transaction_date));
    }

    /** Pihak terkait: supplier (masuk) atau tujuan (keluar). */
    public function party(): ?string
    {
        return $this->supplier ?: $this->destination;
    }

    /**
     * Jumlah efektif transaksi masuk/keluar setelah semua koreksi atasnya.
     * Contoh: masuk 100, dikoreksi -20 → 80.
     */
    public function effectiveQuantity(): int
    {
        $sign = $this->delta >= 0 ? 1 : -1;
        $correctionSum = (int) $this->corrections()->sum('delta');

        return $this->quantity() + ($sign * $correctionSum);
    }
}
