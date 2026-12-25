<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPE_IN = 'in';
    public const TYPE_OUT = 'out';
    public const TYPE_ADJUST = 'adjust';
    public const TYPE_DISPOSE = 'dispose';
    public const TYPE_REPRICE = 'reprice';

    protected $fillable = [
        'item_id', 'batch_id', 'ticket_id', 'user_id', 'type', 'qty',
        'balance_after', 'unit_price', 'reference', 'notes',
    ];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'balance_after' => 'integer', 'unit_price' => 'float'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Nilai rupiah mutasi (bertanda, mengikuti qty). */
    public function value(): float
    {
        return $this->qty * (float) $this->unit_price;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_IN => 'Masuk',
            self::TYPE_OUT => 'Keluar',
            self::TYPE_DISPOSE => 'Dibuang',
            self::TYPE_REPRICE => 'Ubah Harga',
            default => 'Opname',
        };
    }

    public function typeClasses(): string
    {
        return match ($this->type) {
            self::TYPE_IN => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
            self::TYPE_OUT => 'bg-sky-100 text-sky-700 ring-sky-200',
            self::TYPE_DISPOSE => 'bg-rose-100 text-rose-700 ring-rose-200',
            self::TYPE_REPRICE => 'bg-amber-100 text-amber-700 ring-amber-200',
            default => 'bg-violet-100 text-violet-700 ring-violet-200',
        };
    }
}
