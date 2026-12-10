<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Risk extends Model
{
    protected $fillable = [
        'program_id',
        'owner_id',
        'category',
        'description',
        'likelihood',
        'impact',
        'mitigation',
        'residual_likelihood',
        'residual_impact',
        'status',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Stakeholder::class, 'owner_id');
    }

    public function getRiskScoreAttribute(): int
    {
        return (int) $this->likelihood * (int) $this->impact;
    }

    public function getResidualScoreAttribute(): ?int
    {
        if ($this->residual_likelihood === null || $this->residual_impact === null) {
            return null;
        }

        return (int) $this->residual_likelihood * (int) $this->residual_impact;
    }

    public function levelFromSettings(): array
    {
        $score = $this->risk_score;
        $high = (int) SystemSetting::getValue('risk_threshold_high', 15);
        $medium = (int) SystemSetting::getValue('risk_threshold_medium', 8);

        if ($score >= $high) {
            return ['label' => 'Tinggi / Kritis', 'badge' => 'danger'];
        }
        if ($score >= $medium) {
            return ['label' => 'Sedang', 'badge' => 'warning'];
        }

        return ['label' => 'Rendah', 'badge' => 'success'];
    }
}
