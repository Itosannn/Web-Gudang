<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    public const STATUS_PENDING = 'Menunggu';
    public const STATUS_DONE = 'Selesai';
    public const STATUS_PARTIAL = 'Selesai Sebagian';
    public const STATUS_REJECTED = 'Ditolak';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_DONE,
        self::STATUS_PARTIAL,
        self::STATUS_REJECTED,
    ];

    protected $fillable = [
        'code', 'unit_id', 'requester_id', 'type', 'status', 'notes',
        'reject_reason', 'processed_by', 'processed_at',
    ];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(TicketLine::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public static function generateCode(): string
    {
        $prefix = 'TKT-'.now()->format('Ymd').'-';
        $next = static::where('code', 'like', $prefix.'%')->count() + 1;

        do {
            $code = $prefix.str_pad((string) $next++, 4, '0', STR_PAD_LEFT);
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
