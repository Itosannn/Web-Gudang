<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ROLE_GUDANG = 'gudang';
    public const ROLE_POLI = 'poli';
    public const ROLE_MANAJEMEN = 'manajemen';

    public const ROLES = [
        self::ROLE_GUDANG => 'Petugas Gudang',
        self::ROLE_POLI => 'Staf Poli / Unit',
        self::ROLE_MANAJEMEN => 'Manajemen / Admin',
    ];

    protected $fillable = ['name', 'email', 'password', 'role', 'unit_id', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'requester_id');
    }

    public function isGudang(): bool
    {
        return $this->role === self::ROLE_GUDANG;
    }

    public function isPoli(): bool
    {
        return $this->role === self::ROLE_POLI;
    }

    public function isManajemen(): bool
    {
        return $this->role === self::ROLE_MANAJEMEN;
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst($this->role);
    }

    /**
     * Halaman daftar tiket yang sesuai hak akses role (dipakai oleh tombol "Kembali").
     * gudang & manajemen -> antrean tiket, role lain (poli) -> tiket pribadi.
     */
    public function ticketsHomeUrl(): string
    {
        return in_array($this->role, [self::ROLE_GUDANG, self::ROLE_MANAJEMEN], true)
            ? route('tickets.index')
            : route('my-tickets');
    }
}
