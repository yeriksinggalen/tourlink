<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentScore extends Model
{
    protected $fillable = [
        'assessment_id',
        'indicator_id',
        'observed_value',
        'normalized_score',
        'target_snapshot',
        'weight_snapshot',
        'evidence_path',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'observed_value' => 'decimal:2',
            'normalized_score' => 'decimal:2',
            'target_snapshot' => 'decimal:2',
            'weight_snapshot' => 'decimal:4',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class);
    }
}
