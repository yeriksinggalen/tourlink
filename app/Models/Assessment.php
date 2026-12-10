<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    protected $fillable = [
        'program_id',
        'stakeholder_id',
        'assessor_id',
        'assessment_type',
        'period',
        'status',
        'summary_notes',
        'evidence_path',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function stakeholder(): BelongsTo
    {
        return $this->belongsTo(Stakeholder::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class);
    }

    public function getWeightedIndexAttribute(): float
    {
        $scores = $this->scores;
        if ($scores->isEmpty()) {
            return 0.0;
        }

        $totalWeight = (float) $scores->sum('weight_snapshot');
        if ($totalWeight <= 0) {
            return round((float) $scores->avg('normalized_score'), 2);
        }

        $weightedSum = $scores->sum(fn (AssessmentScore $s) => (float) $s->normalized_score * (float) $s->weight_snapshot);

        return round($weightedSum / $totalWeight, 2);
    }
}
