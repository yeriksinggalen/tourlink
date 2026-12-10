<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stakeholder extends Model
{
    protected $fillable = [
        'name',
        'type',
        'classification',
        'contact',
        'address',
        'status',
        'capacity_score',
        'interest_score',
        'power_score',
        'chse_readiness_score',
        'description',
        'image_path',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'chse_readiness_score' => 'decimal:2',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function proposedPartnerships(): HasMany
    {
        return $this->hasMany(Partnership::class, 'proposer_id');
    }

    public function partnershipParties(): HasMany
    {
        return $this->hasMany(PartnershipParty::class);
    }

    public function ledPrograms(): HasMany
    {
        return $this->hasMany(Program::class, 'lead_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(Allocation::class);
    }

    public function risks(): HasMany
    {
        return $this->hasMany(Risk::class, 'owner_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function actionItems(): HasMany
    {
        return $this->hasMany(ActionItem::class, 'owner_id');
    }

    public function getPowerInterestQuadrantAttribute(): string
    {
        $highPower = $this->power_score >= 50;
        $highInterest = $this->interest_score >= 50;

        return match (true) {
            $highPower && $highInterest => 'Kelola Erat (Pemain Kunci)',
            $highPower && ! $highInterest => 'Jaga Kepuasan (Keep Satisfied)',
            ! $highPower && $highInterest => 'Beri Informasi Rutin (Keep Informed)',
            default => 'Pantau Berkala (Minimal Effort)',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'verified' => 'Terverifikasi',
            'pending' => 'Menunggu Verifikasi',
            'suspended' => 'Ditangguhkan',
            default => ucfirst($this->status),
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'pemda' => 'Pemerintah Daerah',
            'dmo' => 'DMO / Forum Destinasi',
            'pokdarwis' => 'Pokdarwis',
            'umkm' => 'UMKM Wisata',
            'operator_tur' => 'Operator Tur',
            'homestay' => 'Pengelola Homestay',
            default => 'Mitra Lainnya',
        };
    }
}
