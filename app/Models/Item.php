<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    protected $fillable = ['code', 'name', 'category', 'uom', 'stock', 'min_stock', 'description'];

    protected function casts(): array
    {
        return ['stock' => 'integer', 'min_stock' => 'integer'];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function ticketLines(): HasMany
    {
        return $this->hasMany(TicketLine::class);
    }

    /** Menambahkan kolom available_stock = total qty batch yang belum kedaluwarsa. */
    public function scopeWithAvailable(Builder $query): Builder
    {
        return $query->withSum([
            'batches as available_stock' => fn ($b) => $b->where(
                fn ($w) => $w->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()->toDateString())
            ),
        ], 'qty');
    }

    /** Menambahkan kolom stock_value = SUM(qty x harga satuan) seluruh batch. */
    public function scopeWithStockValue(Builder $query): Builder
    {
        return $query->addSelect(['stock_value' => Batch::query()
            ->selectRaw('coalesce(sum(qty * unit_price), 0)')
            ->whereColumn('batches.item_id', 'items.id')]);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"));
    }

    public function statusLabel(): string
    {
        if ($this->stock <= 0) {
            return 'Habis';
        }

        return $this->stock <= $this->min_stock ? 'Menipis' : 'Aman';
    }

    public function statusClasses(): string
    {
        return match ($this->statusLabel()) {
            'Habis' => 'bg-red-100 text-red-700 ring-red-200',
            'Menipis' => 'bg-amber-100 text-amber-700 ring-amber-200',
            default => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
        };
    }
}
