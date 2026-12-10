<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const ADMIN = 'admin';
    public const PEMDA = 'pemda';
    public const DMO = 'dmo';
    public const POKDARWIS = 'pokdarwis';
    public const UMKM = 'umkm';
    public const OPERATOR_TUR = 'operator_tur';
    public const HOMESTAY = 'homestay';

    public const OPERATIONAL_ROLES = [
        self::POKDARWIS,
        self::UMKM,
        self::OPERATOR_TUR,
        self::HOMESTAY,
    ];

    protected $fillable = [
        'code',
        'name',
        'description',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
